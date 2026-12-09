<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Enums\SlotStatus;
use App\Models\Payment;
use App\Models\Slot;
use App\Services\BookingService;
use App\Services\Paymob\PaymobSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesBookablePitches;
use Tests\TestCase;

class PaymobWebhookTest extends TestCase
{
    use CreatesBookablePitches;
    use RefreshDatabase;

    private const HMAC_SECRET = 'hmac_test_secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.paymob.hmac_secret' => self::HMAC_SECRET]);
    }

    private function booking(): Booking
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1, priceCents: 45000);

        return app(BookingService::class)->book($this->player(), $pitch, [$slots[0]->id]);
    }

    /**
     * A transaction callback shaped like the one Paymob posts: everything lives
     * under `obj`, and `order.merchant_order_id` carries our special_reference.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function callback(string $reference, array $overrides = []): array
    {
        return [
            'type' => 'TRANSACTION',
            'obj' => array_merge([
                'id' => 901234567,
                'amount_cents' => 45000,
                'created_at' => '2026-12-09T17:00:00.000000',
                'currency' => 'EGP',
                'error_occured' => false,
                'has_parent_transaction' => false,
                'integration_id' => 4569876,
                'is_3d_secure' => true,
                'is_auth' => false,
                'is_capture' => false,
                'is_refunded' => false,
                'is_standalone_payment' => true,
                'is_voided' => false,
                'owner' => 2346,
                'pending' => false,
                'success' => true,
                'order' => ['id' => 217503754302852, 'merchant_order_id' => $reference],
                'source_data' => ['pan' => '2346', 'sub_type' => 'MasterCard', 'type' => 'card'],
            ], $overrides),
        ];
    }

    /** @param array<string, mixed> $payload */
    private function send(array $payload, ?string $hmac = null): TestResponse
    {
        $hmac ??= PaymobSignature::calculate($payload, PaymobSignature::PROCESSED_FIELDS, self::HMAC_SECRET);
        $url = route('api.payments.paymob.webhook').($hmac === '' ? '' : '?hmac='.$hmac);

        return $this->call(
            'POST',
            $url,
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
            ],
            json_encode($payload, JSON_THROW_ON_ERROR),
        );
    }

    public function test_a_signed_paymob_callback_confirms_the_booking(): void
    {
        $booking = $this->booking();

        $this->send($this->callback($booking->reference))
            ->assertOk()
            ->assertJsonPath('booking.status', 'confirmed')
            ->assertJsonPath('payment.status', 'paid');

        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);
        $this->assertNull($booking->expires_at);

        $payment = Payment::query()->sole();

        $this->assertSame('paymob', $payment->provider);
        $this->assertSame('901234567', $payment->provider_reference);
        $this->assertSame(45000, $payment->amount_cents);
        $this->assertSame(PaymentStatus::Paid, $payment->status);
    }

    public function test_a_callback_with_a_bad_hmac_is_refused(): void
    {
        $booking = $this->booking();

        $this->send($this->callback($booking->reference), 'not-the-hmac')->assertUnauthorized();

        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(BookingStatus::Pending, $booking->refresh()->status);
    }

    public function test_a_callback_without_an_hmac_is_refused(): void
    {
        $booking = $this->booking();

        $this->send($this->callback($booking->reference), '')->assertUnauthorized();

        $this->assertSame(0, Payment::query()->count());
    }

    public function test_a_refund_cancels_the_booking(): void
    {
        $booking = $this->booking();

        $this->send($this->callback($booking->reference))->assertOk();

        $this->send($this->callback($booking->reference, ['is_refunded' => true, 'success' => false]))
            ->assertOk()
            ->assertJsonPath('booking.status', 'cancelled');

        $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);
        $this->assertSame(PaymentStatus::Refunded, Payment::query()->sole()->status);
    }

    public function test_a_failed_payment_leaves_the_booking_pending(): void
    {
        $booking = $this->booking();

        $this->send($this->callback($booking->reference, ['success' => false]))
            ->assertOk()
            ->assertJsonPath('booking.status', 'pending');

        $this->assertSame(PaymentStatus::Failed, Payment::query()->sole()->status);
        $this->assertSame(BookingStatus::Pending, $booking->refresh()->status);
    }

    public function test_a_payment_that_does_not_match_the_total_is_rejected(): void
    {
        $booking = $this->booking();

        $this->send($this->callback($booking->reference, ['amount_cents' => 100]))->assertStatus(422);

        $this->assertSame(BookingStatus::Pending, $booking->refresh()->status);
    }

    public function test_a_payment_after_the_hold_expired_is_recorded_but_never_reconfirms_the_booking(): void
    {
        $booking = $this->booking();
        $slotId = $booking->slots()->first()->id;

        // The hold ran out and the scheduler released the slots.
        app(BookingService::class)->expire($booking);
        $booking->refresh();

        $this->assertSame(BookingStatus::Expired, $booking->status);
        $this->assertSame(0, $booking->bookingSlots()->count());

        $this->send($this->callback($booking->reference))
            ->assertOk()
            ->assertJsonPath('booking.status', 'expired')
            ->assertJsonPath('payment.status', 'paid');

        // The money is on the books for reconciliation and a refund, but the
        // slot it was paid for stays free: nothing is confirmed or re-held.
        $this->assertSame(BookingStatus::Expired, $booking->refresh()->status);
        $this->assertSame(PaymentStatus::Paid, Payment::query()->sole()->status);
        $this->assertSame(0, $booking->bookingSlots()->count());
        $this->assertSame(SlotStatus::Available, Slot::query()->findOrFail($slotId)->status);
    }

    public function test_a_retried_callback_does_not_create_a_second_payment(): void
    {
        $booking = $this->booking();

        $this->send($this->callback($booking->reference))->assertOk();
        $this->send($this->callback($booking->reference))->assertOk();

        $this->assertSame(1, Payment::query()->count());
    }

    public function test_an_unknown_reference_is_a_404(): void
    {
        $this->send($this->callback('PB-NOPE1234'))->assertNotFound();
    }

    public function test_the_callback_reports_503_when_paymob_is_not_configured(): void
    {
        config(['services.paymob.hmac_secret' => '']);

        $booking = $this->booking();

        $this->send($this->callback($booking->reference))->assertStatus(503);

        $this->assertSame(BookingStatus::Pending, $booking->refresh()->status);
    }
}
