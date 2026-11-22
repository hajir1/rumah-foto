<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidPaymentSignatureException;
use App\Mail\BookingDpReceived;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/**
 * Midtrans Snap for the 30% down payment, and the manual balance payment
 * recorded by staff when the customer comes to the studio.
 *
 * Booking status changes after an online payment only through the
 * notification webhook (handleNotification), never from the browser.
 */
class PaymentService
{
    public function __construct(private BookingService $bookings) {}

    public function isConfigured(): bool
    {
        return filled(config('services.midtrans.server_key')) && filled(config('services.midtrans.client_key'));
    }

    public function clientKey(): ?string
    {
        return config('services.midtrans.client_key');
    }

    public function snapScriptUrl(): string
    {
        return $this->isProduction() ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Snap token for the booking's DP, created once and reused while the hold lasts.
     */
    public function createSnapToken(Booking $booking): ?string
    {
        if (! $this->isConfigured() || $booking->status !== BookingStatus::PendingPayment || ! $booking->expires_at?->isFuture()) {
            return null;
        }

        $payment = $booking->payments()->firstOrCreate(
            ['type' => Payment::TYPE_DP, 'method' => 'midtrans'],
            ['amount' => $booking->dp_amount, 'gateway_ref' => $booking->code.'-DP', 'status' => Payment::STATUS_PENDING],
        );

        if ($payment->snap_token) {
            return $payment->snap_token;
        }

        $booking->loadMissing(['customer', 'package.service']);
        $minutesLeft = max(1, (int) ceil(now()->diffInMinutes($booking->expires_at)));

        $response = Http::withBasicAuth(config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(15)
            ->post($this->snapApiUrl(), [
                'transaction_details' => ['order_id' => $payment->gateway_ref, 'gross_amount' => $payment->amount],
                'item_details' => [[
                    'id' => $booking->code,
                    'price' => $payment->amount,
                    'quantity' => 1,
                    'name' => mb_substr("DP {$booking->price_breakdown['dp_percent']}% {$booking->package->service->name} {$booking->package->name}", 0, 50),
                ]],
                'customer_details' => [
                    'first_name' => $booking->customer->name,
                    'email' => $booking->customer->email,
                    'phone' => $booking->customer->phone,
                ],
                'expiry' => ['start_time' => now()->format('Y-m-d H:i:s O'), 'unit' => 'minute', 'duration' => $minutesLeft],
            ]);

        if (! $response->successful() || ! $response->json('token')) {
            Log::warning('Midtrans Snap token request failed', ['booking' => $booking->code, 'status' => $response->status()]);

            return null;
        }

        $payment->update(['snap_token' => $response->json('token')]);

        return $payment->snap_token;
    }

    /**
     * Applies a Midtrans HTTP notification. Safe to receive the same
     * notification several times: a payment that is already paid stays paid.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws InvalidPaymentSignatureException
     */
    public function handleNotification(array $payload): void
    {
        if (! $this->hasValidSignature($payload)) {
            throw new InvalidPaymentSignatureException;
        }

        $payment = Payment::query()->with('booking')->where('gateway_ref', $payload['order_id'] ?? '')->first();

        if (! $payment) {
            Log::warning('Midtrans notification for unknown order', ['order_id' => $payload['order_id'] ?? null]);

            return;
        }

        $sentToCustomer = false;

        DB::transaction(function () use ($payment, $payload, &$sentToCustomer) {
            $payment = Payment::query()->lockForUpdate()->find($payment->id);
            $payment->payload = $payload;
            $payment->gateway_transaction_id = $payload['transaction_id'] ?? $payment->gateway_transaction_id;

            if ($payment->status === Payment::STATUS_PAID) {
                $payment->save(); // duplicate notification: keep the latest payload only

                return;
            }

            $status = $this->mapStatus($payload);

            if ($status === Payment::STATUS_PAID && (int) round((float) ($payload['gross_amount'] ?? 0)) !== $payment->amount) {
                Log::error('Midtrans amount mismatch', ['order_id' => $payment->gateway_ref]);
                $payment->note = 'Nominal dari Midtrans tidak sesuai, cek manual.';
                $payment->save();

                return;
            }

            $payment->status = $status;

            if ($status === Payment::STATUS_PAID) {
                $payment->paid_at = now();
                $sentToCustomer = $this->confirmDownPayment($payment);
            }

            $payment->save();
        });

        if ($sentToCustomer) {
            Mail::to($payment->booking->customer->email)->queue(new BookingDpReceived($payment->booking->fresh()));
        }
    }

    /**
     * Records the remaining payment made at the studio, matched by booking code.
     */
    public function recordBalance(Booking $booking, string $method, int $amount, User $staff, ?string $note = null): Payment
    {
        return DB::transaction(function () use ($booking, $method, $amount, $staff, $note) {
            $booking = Booking::query()->lockForUpdate()->find($booking->id);

            $payment = $booking->payments()->create([
                'type' => Payment::TYPE_BALANCE,
                'method' => $method,
                'amount' => $amount,
                'status' => Payment::STATUS_PAID,
                'recorded_by' => $staff->id,
                'note' => $note,
                'paid_at' => now(),
            ]);

            $booking->paid_amount += $amount;

            if ($booking->paid_amount >= $booking->total_price) {
                $booking->status = BookingStatus::Paid;
                $booking->fully_paid_at = now();
            }

            $booking->save();

            return $payment;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function hasValidSignature(array $payload): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '' || ! isset($payload['order_id'], $payload['status_code'], $payload['gross_amount'], $payload['signature_key'])) {
            return false;
        }

        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey);

        return hash_equals($expected, (string) $payload['signature_key']);
    }

    /**
     * Moves the booking to "DP received". Returns whether the customer should get the confirmation email.
     */
    private function confirmDownPayment(Payment $payment): bool
    {
        $booking = Booking::query()->lockForUpdate()->find($payment->booking_id);

        if ($booking->status === BookingStatus::Expired) {
            // Paid after the hold ran out: take the slots back if nobody else has them.
            try {
                DB::transaction(fn () => $this->bookings->holdSlots($booking));
            } catch (QueryException) {
                $payment->note = 'DP masuk setelah waktu tahan habis dan jadwal sudah terisi. Hubungi pelanggan untuk jadwal ulang/refund.';
                $booking->increment('paid_amount', $payment->amount);

                return false;
            }
        }

        if (! in_array($booking->status, [BookingStatus::PendingPayment, BookingStatus::Expired], true)) {
            return false;
        }

        $booking->update([
            'status' => BookingStatus::DpPaid,
            'paid_amount' => $booking->paid_amount + $payment->amount,
            'dp_paid_at' => now(),
            'expires_at' => null,
        ]);

        return true;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function mapStatus(array $payload): string
    {
        return match ($payload['transaction_status'] ?? null) {
            'settlement' => Payment::STATUS_PAID,
            'capture' => ($payload['fraud_status'] ?? 'accept') === 'accept' ? Payment::STATUS_PAID : Payment::STATUS_PENDING,
            'pending', 'authorize' => Payment::STATUS_PENDING,
            'deny', 'cancel', 'expire', 'failure' => Payment::STATUS_FAILED,
            default => throw new RuntimeException('Unknown Midtrans transaction status'),
        };
    }

    private function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production');
    }

    private function snapApiUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }
}
