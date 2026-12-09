<?php

namespace App\Services\Paymob;

use App\Exceptions\PaymobException;
use App\Models\Booking;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Paymob Intention API client.
 *
 * Nothing here runs unless the merchant keys are present: `isConfigured()` is
 * the guard the controllers check first, so an install without keys keeps the
 * old behaviour (a pending booking that expires after the hold window).
 */
final class PaymobGateway
{
    public function isConfigured(): bool
    {
        return $this->secretKey() !== ''
            && $this->publicKey() !== ''
            && $this->hmacSecret() !== ''
            && $this->paymentMethods() !== [];
    }

    public function hmacSecret(): string
    {
        return trim((string) config('services.paymob.hmac_secret'));
    }

    /**
     * The Integration IDs the intention offers: cards, wallets, or both.
     *
     * @return list<int>
     */
    public function paymentMethods(): array
    {
        $ids = (array) config('services.paymob.integration_ids', []);

        return array_values(array_filter(
            array_map(fn ($id) => (int) trim((string) $id), $ids),
            fn (int $id) => $id > 0,
        ));
    }

    /** @throws PaymobException */
    public function createIntention(Booking $booking): PaymobIntention
    {
        if (! $this->isConfigured()) {
            throw new PaymobException('Paymob is not configured.');
        }

        $booking->loadMissing(['pitch', 'user']);

        $payload = [
            'amount' => $booking->total_cents,
            'currency' => $booking->currency,
            'payment_methods' => $this->paymentMethods(),
            'items' => [[
                'name' => Str::limit((string) ($booking->pitch?->name ?? 'Pitch booking'), 60),
                'amount' => $booking->total_cents,
                'description' => 'Booking '.$booking->reference,
                'quantity' => 1,
            ]],
            'billing_data' => $this->billingData($booking),
            'special_reference' => $booking->reference,
            'notification_url' => route('api.payments.paymob.webhook'),
            'redirection_url' => route('payments.paymob.return', $booking->reference),
            'expiration' => $this->intentionExpiry($booking),
        ];

        try {
            $response = Http::withHeaders(['Authorization' => 'Token '.$this->secretKey()])
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->post($this->baseUrl().'/v1/intention/', $payload);
        } catch (Throwable $exception) {
            throw new PaymobException('The Paymob intention request did not complete.', 0, $exception);
        }

        if ($response->failed()) {
            throw new PaymobException('Paymob refused the intention request: '.$response->status());
        }

        $clientSecret = (string) $response->json('client_secret', '');

        if ($clientSecret === '') {
            throw new PaymobException('Paymob did not return a client secret.');
        }

        return new PaymobIntention(
            clientSecret: $clientSecret,
            orderId: (string) $response->json('intention_order_id', ''),
            intentionId: (string) $response->json('id', ''),
        );
    }

    /** The Unified Checkout URL the browser is sent to. */
    public function checkoutUrl(string $clientSecret): string
    {
        $base = rtrim((string) config('services.paymob.checkout_url', 'https://eg.checkout.paymob.com'), '/');

        return $base.'/?publicKey='.rawurlencode($this->publicKey()).'&clientSecret='.rawurlencode($clientSecret);
    }

    /**
     * The intention lives exactly as long as the booking's hold. There is one
     * hold window in this app (Booking::HOLD_MINUTES), so the payment does not
     * get a second timer of its own.
     */
    private function intentionExpiry(Booking $booking): int
    {
        $seconds = $booking->expires_at
            ? $booking->expires_at->getTimestamp() - now()->getTimestamp()
            : Booking::HOLD_MINUTES * 60;

        return max(60, $seconds);
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.paymob.base_url', 'https://accept.paymob.com'), '/');
    }

    private function secretKey(): string
    {
        return trim((string) config('services.paymob.secret_key'));
    }

    private function publicKey(): string
    {
        return trim((string) config('services.paymob.public_key'));
    }

    /**
     * Paymob wants a full billing block and rejects the intention without a
     * phone number, so missing details fall back to the documented "NA" filler.
     *
     * @return array<string, string>
     */
    private function billingData(Booking $booking): array
    {
        $name = trim((string) ($booking->user?->name ?? ''));
        $parts = preg_split('/\s+/', $name) ?: [];
        $first = $parts[0] ?? '';
        $last = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';

        return [
            'first_name' => $first !== '' ? $first : 'NA',
            'last_name' => $last !== '' ? $last : 'NA',
            'email' => (string) ($booking->user?->email ?? 'na@example.com'),
            'phone_number' => (string) ($booking->user?->phone ?? 'NA'),
            'street' => 'NA',
            'building' => 'NA',
            'floor' => 'NA',
            'apartment' => 'NA',
            'city' => (string) ($booking->pitch?->city ?? 'NA'),
            'state' => 'NA',
            'country' => 'EGY',
            'postal_code' => 'NA',
        ];
    }
}
