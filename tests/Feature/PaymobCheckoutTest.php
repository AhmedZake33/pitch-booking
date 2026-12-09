<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesBookablePitches;
use Tests\TestCase;

class PaymobCheckoutTest extends TestCase
{
    use CreatesBookablePitches;
    use RefreshDatabase;

    private function configurePaymob(): void
    {
        config([
            'services.paymob.secret_key' => 'sk_test_secret',
            'services.paymob.public_key' => 'pk_test_public',
            'services.paymob.hmac_secret' => 'hmac_test_secret',
            'services.paymob.integration_ids' => ['card' => '4569876', 'wallet' => ''],
            'services.paymob.base_url' => 'https://accept.paymob.com',
            'services.paymob.checkout_url' => 'https://eg.checkout.paymob.com',
        ]);
    }

    private function forgetPaymob(): void
    {
        config([
            'services.paymob.secret_key' => null,
            'services.paymob.public_key' => null,
            'services.paymob.hmac_secret' => null,
            'services.paymob.integration_ids' => ['card' => null, 'wallet' => null],
        ]);
    }

    private function booking(?int $priceCents = 30000): Booking
    {
        ['pitch' => $pitch, 'slots' => $slots] = $this->pitchWithSlots(1, priceCents: $priceCents);

        return app(BookingService::class)->book($this->player(), $pitch, [$slots[0]->id]);
    }

    public function test_without_keys_the_pay_route_says_so_and_changes_nothing(): void
    {
        $this->forgetPaymob();
        Http::fake();

        $booking = $this->booking();

        $this->actingAs($booking->user)
            ->from(route('bookings.index'))
            ->get(route('bookings.pay', $booking->reference))
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHas('error', __('app.flash.pay_unavailable'));

        Http::assertNothingSent();
        $this->assertSame(BookingStatus::Pending, $booking->refresh()->status);
        $this->assertSame(0, $booking->payments()->count());
    }

    public function test_without_keys_the_bookings_page_still_renders(): void
    {
        $this->forgetPaymob();

        $booking = $this->booking();

        $this->actingAs($booking->user)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Bookings/Index')
                ->where('onlinePayment', false));
    }

    public function test_with_keys_the_player_is_sent_to_the_unified_checkout(): void
    {
        $this->configurePaymob();

        Http::fake([
            'accept.paymob.com/*' => Http::response([
                'client_secret' => 'cs_test_123',
                'intention_order_id' => 217503754302852,
                'id' => 'int_555',
            ], 201),
        ]);

        $booking = $this->booking();

        $this->actingAs($booking->user)
            ->get(route('bookings.pay', $booking->reference))
            ->assertRedirect('https://eg.checkout.paymob.com/?publicKey=pk_test_public&clientSecret=cs_test_123');

        Http::assertSent(function (Request $request) use ($booking): bool {
            return $request->url() === 'https://accept.paymob.com/v1/intention/'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Token sk_test_secret')
                && $request['amount'] === 30000
                && $request['currency'] === 'EGP'
                && $request['payment_methods'] === [4569876]
                && $request['special_reference'] === $booking->reference
                && $request['items'][0]['amount'] === 30000
                && $request['billing_data']['phone_number'] === $booking->user->phone;
        });
    }

    public function test_a_gateway_error_returns_the_player_to_the_bookings_page(): void
    {
        $this->configurePaymob();

        Http::fake(['accept.paymob.com/*' => Http::response(['detail' => 'nope'], 500)]);

        $booking = $this->booking();

        $this->actingAs($booking->user)
            ->from(route('bookings.index'))
            ->get(route('bookings.pay', $booking->reference))
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHas('error', __('app.flash.pay_failed'));

        $this->assertSame(BookingStatus::Pending, $booking->refresh()->status);
    }

    public function test_a_booking_that_no_longer_holds_its_slots_cannot_be_paid(): void
    {
        $this->configurePaymob();
        Http::fake();

        $booking = $this->booking();
        $booking->update(['status' => BookingStatus::Expired, 'expires_at' => now()->subMinute()]);

        $this->actingAs($booking->user)
            ->from(route('bookings.index'))
            ->get(route('bookings.pay', $booking->reference))
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHas('error', __('app.flash.pay_closed'));

        Http::assertNothingSent();
    }

    public function test_another_player_cannot_pay_someone_elses_booking(): void
    {
        $this->configurePaymob();
        Http::fake();

        $booking = $this->booking();

        $this->actingAs($this->player())
            ->get(route('bookings.pay', $booking->reference))
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_the_return_page_reads_the_status_from_the_database(): void
    {
        $this->configurePaymob();

        $booking = $this->booking();

        // Paymob appends its own transaction data to the return URL. None of it
        // is authenticated, so a page that claimed success must still show the
        // booking as it stands in the database.
        $this->actingAs($booking->user)
            ->get(route('payments.paymob.return', $booking->reference).'?success=true&amount_cents=30000&hmac=forged')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Payments/Return')
                ->where('booking.status', 'pending')
                ->where('payable', true));
    }

    public function test_the_return_page_shows_a_confirmed_booking_as_paid(): void
    {
        $this->configurePaymob();

        $booking = $this->booking();
        $booking->update(['status' => BookingStatus::Confirmed, 'expires_at' => null]);

        $this->actingAs($booking->user)
            ->get(route('payments.paymob.return', $booking->reference))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Payments/Return')
                ->where('booking.status', 'confirmed')
                ->where('payable', false));
    }
}
