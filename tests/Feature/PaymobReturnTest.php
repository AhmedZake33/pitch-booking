<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\BookingService;
use App\Services\Paymob\PaymobSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesBookablePitches;
use Tests\TestCase;

/**
 * The browser redirect Paymob sends after the checkout.
 *
 * Its query string is field-for-field what a real redirect carries, including
 * the two things the docs get wrong: the order id arrives as `order` rather
 * than `order_id`, and PHP mangles `source_data.pan` into `source_data_pan`.
 */
class PaymobReturnTest extends TestCase
{
    use CreatesBookablePitches;
    use RefreshDatabase;

    private const HMAC_SECRET = 'hmac_test_secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.paymob.secret_key' => 'sk_test_secret',
            'services.paymob.public_key' => 'pk_test_public',
            'services.paymob.hmac_secret' => self::HMAC_SECRET,
            'services.paymob.integration_ids' => ['card' => '4455667', 'wallet' => null],
        ]);
    }

    private function booking(): Booking
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1, priceCents: 30000);

        return app(BookingService::class)->book($this->player(), $pitch, [$slots[0]->id]);
    }

    /** @return array<string, string> */
    private function redirectParams(Booking $booking, array $overrides = []): array
    {
        return array_merge([
            'amount_cents' => (string) $booking->total_cents,
            'created_at' => '2026-12-09T20:00:00.000000',
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => '112233445',
            'integration_id' => '4455667',
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'merchant_order_id' => $booking->reference,
            'order' => '556677889',
            'owner' => '998877',
            'pending' => 'false',
            'source_data.pan' => '2346',
            'source_data.sub_type' => 'MasterCard',
            'source_data.type' => 'card',
            'success' => 'true',
        ], $overrides);
    }

    /** @param array<string, string> $overrides */
    private function signedUrl(Booking $booking, array $overrides = [], ?string $secret = null): string
    {
        $params = $this->redirectParams($booking, $overrides);
        $params['hmac'] = PaymobSignature::calculate($params, PaymobSignature::RESPONSE_FIELDS, $secret ?? self::HMAC_SECRET);

        return route('payments.paymob.return', $booking->reference).'?'.http_build_query($params);
    }

    public function test_a_signed_redirect_confirms_the_payment_even_without_a_webhook(): void
    {
        $booking = $this->booking();

        $this->actingAs($booking->user)
            ->get($this->signedUrl($booking))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Payments/Return')
                ->where('booking.status', 'confirmed')
                ->where('payable', false));

        $booking->refresh();

        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertNull($booking->expires_at);

        $payment = Payment::query()->sole();

        $this->assertSame('paymob', $payment->provider);
        $this->assertSame('112233445', $payment->provider_reference);
        $this->assertSame(30000, $payment->amount_cents);
        $this->assertSame(PaymentStatus::Paid, $payment->status);
    }

    public function test_a_redirect_with_a_bad_hmac_changes_nothing(): void
    {
        $booking = $this->booking();

        $this->actingAs($booking->user)
            ->get($this->signedUrl($booking, [], 'not-the-secret'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('booking.status', 'pending'));

        $this->assertSame(BookingStatus::Pending, $booking->refresh()->status);
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_a_redirect_without_an_hmac_changes_nothing(): void
    {
        $booking = $this->booking();
        $params = $this->redirectParams($booking);

        $this->actingAs($booking->user)
            ->get(route('payments.paymob.return', $booking->reference).'?'.http_build_query($params))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('booking.status', 'pending'));

        $this->assertSame(0, Payment::query()->count());
    }

    public function test_a_valid_redirect_cannot_pay_a_different_booking(): void
    {
        $booking = $this->booking();
        $other = $this->booking();

        // Signed, but for the other booking: it may not move this one.
        $this->actingAs($booking->user)
            ->get($this->signedUrl($other))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('booking.status', 'pending'));

        $this->assertSame(BookingStatus::Pending, $booking->refresh()->status);
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_the_same_redirect_twice_writes_one_payment(): void
    {
        $booking = $this->booking();

        $this->actingAs($booking->user)->get($this->signedUrl($booking))->assertOk();
        $this->actingAs($booking->user)->get($this->signedUrl($booking))->assertOk();

        $this->assertSame(1, Payment::query()->count());
    }

    public function test_a_signed_refund_redirect_cancels_the_booking(): void
    {
        $booking = $this->booking();

        $this->actingAs($booking->user)->get($this->signedUrl($booking))->assertOk();

        $this->actingAs($booking->user)
            ->get($this->signedUrl($booking, ['is_refunded' => 'true', 'success' => 'false']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('booking.status', 'cancelled'));

        $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);
        $this->assertSame(PaymentStatus::Refunded, Payment::query()->sole()->status);
    }

    public function test_without_keys_the_redirect_is_only_displayed(): void
    {
        config(['services.paymob.hmac_secret' => null]);

        $booking = $this->booking();

        $this->actingAs($booking->user)
            ->get($this->signedUrl($booking))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('booking.status', 'pending'));

        $this->assertSame(BookingStatus::Pending, $booking->refresh()->status);
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_another_player_cannot_open_the_return_page(): void
    {
        $booking = $this->booking();

        $this->actingAs($this->player())
            ->get($this->signedUrl($booking))
            ->assertForbidden();

        $this->assertSame(0, Payment::query()->count());
    }
}
