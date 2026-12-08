<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesBookablePitches;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use CreatesBookablePitches;
    use RefreshDatabase;

    private function sendWebhook(array $payload, ?string $secret = null): TestResponse
    {
        $secret ??= config('services.payments.webhook_secret');
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        return $this->call(
            'POST',
            route('api.payments.webhook'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_SIGNATURE' => hash_hmac('sha256', $body, $secret),
            ],
            $body,
        );
    }

    public function test_a_signed_payment_confirms_the_booking(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1, priceCents: 45000);
        $booking = app(BookingService::class)->book($this->player(), $pitch, [$slots[0]->id]);

        $this->sendWebhook([
            'reference' => $booking->reference,
            'provider' => 'demo-gateway',
            'provider_reference' => 'ch_123',
            'amount_cents' => 45000,
            'status' => 'paid',
        ])->assertOk()->assertJsonPath('booking.status', 'confirmed');

        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);
        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(PaymentStatus::Paid, Payment::query()->sole()->status);
    }

    public function test_a_bad_signature_is_refused(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $booking = app(BookingService::class)->book($this->player(), $pitch, [$slots[0]->id]);

        $this->sendWebhook([
            'reference' => $booking->reference,
            'provider' => 'demo-gateway',
            'provider_reference' => 'ch_999',
            'amount_cents' => 30000,
            'status' => 'paid',
        ], 'not-the-secret')->assertUnauthorized();

        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(BookingStatus::Pending, $booking->refresh()->status);
    }

    public function test_a_retried_callback_does_not_create_a_second_payment(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1);
        $booking = app(BookingService::class)->book($this->player(), $pitch, [$slots[0]->id]);

        $payload = [
            'reference' => $booking->reference,
            'provider' => 'demo-gateway',
            'provider_reference' => 'ch_abc',
            'amount_cents' => 30000,
            'status' => 'paid',
        ];

        $this->sendWebhook($payload)->assertOk();
        $this->sendWebhook($payload)->assertOk();

        $this->assertSame(1, Payment::query()->count());
    }

    public function test_a_payment_that_does_not_match_the_total_is_rejected(): void
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1, priceCents: 30000);
        $booking = app(BookingService::class)->book($this->player(), $pitch, [$slots[0]->id]);

        $this->sendWebhook([
            'reference' => $booking->reference,
            'provider' => 'demo-gateway',
            'provider_reference' => 'ch_under',
            'amount_cents' => 100,
            'status' => 'paid',
        ])->assertStatus(422);

        $this->assertSame(BookingStatus::Pending, $booking->refresh()->status);
    }

    public function test_an_unknown_reference_is_a_404(): void
    {
        $this->sendWebhook([
            'reference' => 'PB-NOPE1234',
            'provider' => 'demo-gateway',
            'provider_reference' => 'ch_none',
            'amount_cents' => 30000,
            'status' => 'paid',
        ])->assertNotFound();
    }
}
