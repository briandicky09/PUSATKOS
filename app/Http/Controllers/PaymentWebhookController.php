<?php

namespace App\Http\Controllers;

use App\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    /**
     * Endpoint callback / webhook dari payment gateway resmi.
     */
    public function handle(Request $request, PaymentGatewayService $gatewayService): JsonResponse
    {
        $payload = $request->all();

        $result = $gatewayService->handleNotification($payload);

        $status = ($result['status'] === 'error') ? 400 : 200;

        return response()->json($result, $status);
    }
}
