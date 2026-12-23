<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentGatewayService
{
    protected BookingService $bookingService;

    public function __construct(BookingService $bookingService)
    {
        $this->bookingService = $bookingService;
    }

    /**
     * Cek apakah payment gateway Midtrans sudah dikonfigurasi aktif.
     */
    public function isConfigured(): bool
    {
        $serverKey = config('payment.midtrans.server_key');

        return ! empty($serverKey) && $serverKey !== 'your-midtrans-server-key';
    }

    /**
     * Buat transaksi Snap / Gateway charge token.
     */
    public function createSnapTransaction(Invoice $invoice): array
    {
        if (! $this->isConfigured()) {
            return [
                'status' => 'manual',
                'message' => 'Payment gateway sandbox belum dikonfigurasi. Menggunakan metode transfer langsung.',
                'redirect_url' => null,
                'token' => null,
            ];
        }

        $serverKey = config('payment.midtrans.server_key');
        $isProduction = config('payment.midtrans.is_production');
        $apiUrl = $isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $payload = [
            'transaction_details' => [
                'order_id' => $invoice->invoice_number,
                'gross_amount' => (int) round((float) $invoice->total_amount),
            ],
            'customer_details' => [
                'first_name' => $invoice->customer->name ?? 'Penyewa',
                'email' => $invoice->customer->email ?? 'tenant@example.com',
                'phone' => $invoice->customer->phone ?? '08123456789',
            ],
            'item_details' => [
                [
                    'id' => 'KOS-'.$invoice->kos_id,
                    'price' => (int) round((float) $invoice->amount),
                    'quantity' => 1,
                    'name' => mb_substr($invoice->kos->title ?? 'Sewa Kos', 0, 50),
                ],
                [
                    'id' => 'ADMIN-FEE',
                    'price' => (int) round((float) $invoice->admin_fee),
                    'quantity' => 1,
                    'name' => 'Biaya Layanan & Administrasi',
                ],
            ],
        ];

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($apiUrl, $payload);

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'status' => 'success',
                    'token' => $data['token'] ?? null,
                    'redirect_url' => $data['redirect_url'] ?? null,
                ];
            }

            Log::error('Midtrans Snap Error', ['response' => $response->body()]);

            return [
                'status' => 'error',
                'message' => 'Gagal membuat pembayaran otomatis ke gateway.',
                'redirect_url' => null,
                'token' => null,
            ];
        } catch (\Throwable $e) {
            Log::error('Midtrans Exception: '.$e->getMessage());

            return [
                'status' => 'error',
                'message' => $e->getMessage(),
                'redirect_url' => null,
                'token' => null,
            ];
        }
    }

    /**
     * Validasi signature resmi Midtrans callback.
     */
    public function verifyMidtransSignature(array $payload): bool
    {
        $signatureKey = $payload['signature_key'] ?? null;
        $serverKey = config('payment.midtrans.server_key');

        if (! is_string($signatureKey) || $signatureKey === '' || ! is_string($serverKey) || $serverKey === '') {
            return false;
        }

        $orderId = is_scalar($payload['order_id'] ?? null) ? (string) $payload['order_id'] : '';
        $statusCode = is_scalar($payload['status_code'] ?? null) ? (string) $payload['status_code'] : '';
        $grossAmount = is_scalar($payload['gross_amount'] ?? null) ? (string) $payload['gross_amount'] : '';

        $computedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($computedSignature, $signatureKey);
    }

    /**
     * Memproses notifikasi callback webhook resmi dari gateway.
     */
    public function handleNotification(array $payload): array
    {
        $orderId = $payload['order_id'] ?? null;
        if (! $orderId) {
            return ['status' => 'error', 'message' => 'Order ID tidak ditemukan.'];
        }

        $invoice = Invoice::where('invoice_number', $orderId)->first();
        if (! $invoice) {
            return ['status' => 'error', 'message' => 'Invoice tidak ditemukan.'];
        }

        // 1. Verifikasi konfigurasi gateway: jangan pernah lewati validasi signature jika kredensial tidak aktif
        if (! $this->isConfigured()) {
            Log::warning('Midtrans Webhook Ditolak: Gateway belum dikonfigurasi atau server key kosong.', [
                'order_id' => $orderId,
            ]);

            return ['status' => 'error', 'message' => 'Payment gateway belum dikonfigurasi.'];
        }

        // 2. Validasi keaslian signature SHA-512 resmi Midtrans
        if (! $this->verifyMidtransSignature($payload)) {
            Log::warning('Midtrans Webhook Invalid Signature', ['order_id' => $orderId]);

            return ['status' => 'error', 'message' => 'Invalid signature key.'];
        }

        // 3. Validasi pencocokan nominal transaksi terhadap total tagihan invoice
        $payloadGrossAmount = (float) ($payload['gross_amount'] ?? 0);
        $invoiceTotal = (float) $invoice->total_amount;
        if (abs($payloadGrossAmount - $invoiceTotal) > 0.01) {
            Log::warning('Midtrans Webhook Amount Mismatch', [
                'order_id' => $orderId,
                'payload_amount' => $payloadGrossAmount,
                'invoice_amount' => $invoiceTotal,
            ]);

            return ['status' => 'error', 'message' => 'Nominal transaksi tidak sesuai dengan tagihan invoice.'];
        }

        // 4. Penanganan callback duplikat (Idempotency): jika invoice sudah lunas, jangan proses ulang
        if ($invoice->status === 'paid') {
            return ['status' => 'success', 'message' => 'Invoice telah terbayar sebelumnya (idempotent).'];
        }

        $transactionStatus = $payload['transaction_status'] ?? '';
        $fraudStatus = $payload['fraud_status'] ?? 'accept';
        $paymentType = $payload['payment_type'] ?? 'gateway';
        $transactionId = $payload['transaction_id'] ?? null;

        // 5. Transisi status pembayaran yang aman
        if ($transactionStatus === 'capture' || $transactionStatus === 'settlement') {
            if ($fraudStatus === 'accept') {
                $this->bookingService->processPaymentSuccess(
                    $invoice,
                    $paymentType,
                    $payload['bank'] ?? ($payload['issuer'] ?? $paymentType),
                    $transactionId
                );

                return ['status' => 'success', 'message' => 'Pembayaran berhasil dikonfirmasi.'];
            }

            return ['status' => 'pending', 'message' => 'Transaksi dalam status tantangan fraud.'];
        } elseif (in_array($transactionStatus, ['cancel', 'expire'])) {
            if ($invoice->status === 'unpaid') {
                $this->bookingService->expireBooking($invoice->booking);

                return ['status' => 'expired', 'message' => 'Transaksi dibatalkan atau kedaluwarsa.'];
            }

            return ['status' => 'ignored', 'message' => 'Pembatalan diabaikan karena status invoice: '.$invoice->status];
        }

        return ['status' => 'pending', 'message' => 'Status transaksi: '.$transactionStatus];
    }
}
