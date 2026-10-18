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
        return !empty($serverKey) && $serverKey !== 'your-midtrans-server-key';
    }

    /**
     * Buat transaksi Snap / Gateway charge token.
     */
    public function createSnapTransaction(Invoice $invoice): array
    {
        if (!$this->isConfigured()) {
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
                    'id' => 'KOS-' . $invoice->kos_id,
                    'price' => (int) round((float) $invoice->amount),
                    'quantity' => 1,
                    'name' => substr($invoice->kos->title ?? 'Sewa Kos', 0, 50),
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
            Log::error('Midtrans Exception: ' . $e->getMessage());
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
        $orderId = $payload['order_id'] ?? '';
        $statusCode = $payload['status_code'] ?? '';
        $grossAmount = $payload['gross_amount'] ?? '';
        $signatureKey = $payload['signature_key'] ?? '';
        $serverKey = config('payment.midtrans.server_key');

        $computedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($computedSignature, $signatureKey);
    }

    /**
     * Memproses notifikasi callback webhook resmi dari gateway.
     */
    public function handleNotification(array $payload): array
    {
        $orderId = $payload['order_id'] ?? null;
        if (!$orderId) {
            return ['status' => 'error', 'message' => 'Order ID tidak ditemukan.'];
        }

        $invoice = Invoice::where('invoice_number', $orderId)->first();
        if (!$invoice) {
            return ['status' => 'error', 'message' => 'Invoice tidak ditemukan.'];
        }

        // Cek keaslian signature jika kredensial aktif
        if ($this->isConfigured() && !$this->verifyMidtransSignature($payload)) {
            Log::warning('Midtrans Webhook Invalid Signature', ['order_id' => $orderId]);
            return ['status' => 'error', 'message' => 'Invalid signature.'];
        }

        $transactionStatus = $payload['transaction_status'] ?? '';
        $fraudStatus = $payload['fraud_status'] ?? 'accept';
        $paymentType = $payload['payment_type'] ?? 'gateway';
        $transactionId = $payload['transaction_id'] ?? null;

        if ($transactionStatus === 'capture' || $transactionStatus === 'settlement') {
            if ($fraudStatus === 'accept') {
                $this->bookingService->processPaymentSuccess(
                    $invoice,
                    $paymentType,
                    $payload['bank'] ?? $paymentType,
                    $transactionId
                );
                return ['status' => 'success', 'message' => 'Pembayaran berhasil dikonfirmasi.'];
            }
        } elseif (in_array($transactionStatus, ['cancel', 'expire'])) {
            $this->bookingService->expireBooking($invoice->booking);
            return ['status' => 'expired', 'message' => 'Transaksi dibatalkan atau kedaluwarsa.'];
        }

        return ['status' => 'pending', 'message' => 'Status transaksi: ' . $transactionStatus];
    }
}
