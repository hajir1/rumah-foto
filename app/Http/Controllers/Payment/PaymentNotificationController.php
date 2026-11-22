<?php

namespace App\Http\Controllers\Payment;

use App\Exceptions\InvalidPaymentSignatureException;
use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Midtrans HTTP notification (the only JSON endpoint in the app).
 * Set https://<domain>/payments/notify as "Payment Notification URL" in the Midtrans dashboard.
 */
class PaymentNotificationController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments): JsonResponse
    {
        try {
            $payments->handleNotification($request->all());
        } catch (InvalidPaymentSignatureException) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        return response()->json(['message' => 'OK']);
    }
}
