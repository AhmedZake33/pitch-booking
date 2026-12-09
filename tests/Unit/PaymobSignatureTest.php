<?php

namespace Tests\Unit;

use App\Services\Paymob\PaymobSignature;
use PHPUnit\Framework\TestCase;

/**
 * The HMAC string is the one thing that fails silently in a payment integration:
 * a field in the wrong place means every real callback is rejected. These tests
 * pin the documented order and the way Paymob writes values into it.
 */
class PaymobSignatureTest extends TestCase
{
    /** @param array<string, mixed> $overrides */
    private function processedCallback(array $overrides = []): array
    {
        $obj = array_merge([
            'id' => 1920364654097558,
            'amount_cents' => 30000,
            'created_at' => '2024-06-13T11:33:44.592345',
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
            'order' => ['id' => 217503754302852, 'merchant_order_id' => 'PB-ABCD1234'],
            'source_data' => ['pan' => '2346', 'sub_type' => 'MasterCard', 'type' => 'card'],
        ], $overrides);

        return ['type' => 'TRANSACTION', 'obj' => $obj];
    }

    public function test_the_signed_string_follows_the_documented_field_order(): void
    {
        $expected = '30000'
            .'2024-06-13T11:33:44.592345'
            .'EGP'
            .'false'
            .'false'
            .'1920364654097558'
            .'4569876'
            .'true'
            .'false'
            .'false'
            .'false'
            .'true'
            .'false'
            .'217503754302852'
            .'2346'
            .'false'
            .'2346'
            .'MasterCard'
            .'card'
            .'true';

        $this->assertSame(
            $expected,
            PaymobSignature::payload($this->processedCallback(), PaymobSignature::PROCESSED_FIELDS),
        );
    }

    public function test_a_correct_hmac_verifies(): void
    {
        $payload = $this->processedCallback();
        $hmac = PaymobSignature::calculate($payload, PaymobSignature::PROCESSED_FIELDS, 'hmac-secret');

        $this->assertTrue(PaymobSignature::verify($payload, PaymobSignature::PROCESSED_FIELDS, 'hmac-secret', $hmac));
        $this->assertTrue(PaymobSignature::verify($payload, PaymobSignature::PROCESSED_FIELDS, 'hmac-secret', strtoupper($hmac)));
    }

    public function test_a_changed_amount_breaks_the_hmac(): void
    {
        $payload = $this->processedCallback();
        $hmac = PaymobSignature::calculate($payload, PaymobSignature::PROCESSED_FIELDS, 'hmac-secret');

        $tampered = $this->processedCallback(['amount_cents' => 100]);

        $this->assertFalse(PaymobSignature::verify($tampered, PaymobSignature::PROCESSED_FIELDS, 'hmac-secret', $hmac));
    }

    public function test_the_wrong_secret_breaks_the_hmac(): void
    {
        $payload = $this->processedCallback();
        $hmac = PaymobSignature::calculate($payload, PaymobSignature::PROCESSED_FIELDS, 'hmac-secret');

        $this->assertFalse(PaymobSignature::verify($payload, PaymobSignature::PROCESSED_FIELDS, 'other-secret', $hmac));
        $this->assertFalse(PaymobSignature::verify($payload, PaymobSignature::PROCESSED_FIELDS, '', $hmac));
        $this->assertFalse(PaymobSignature::verify($payload, PaymobSignature::PROCESSED_FIELDS, 'hmac-secret', ''));
    }

    public function test_the_flat_response_callback_uses_its_own_field_list(): void
    {
        $query = [
            'amount_cents' => '30000',
            'created_at' => '2024-06-13T11:33:44.592345',
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => '1920364654097558',
            'integration_id' => '4569876',
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order_id' => '217503754302852',
            'owner' => '2346',
            'pending' => 'false',
            'source_data.pan' => '2346',
            'source_data.sub_type' => 'MasterCard',
            'source_data.type' => 'card',
            'success' => 'true',
        ];

        $expected = '300002024-06-13T11:33:44.592345EGPfalsefalse19203646540975584569876'
            .'truefalsefalsefalsetruefalse2175037543028522346false2346MasterCardcardtrue';

        $this->assertSame($expected, PaymobSignature::payload($query, PaymobSignature::RESPONSE_FIELDS));

        $hmac = PaymobSignature::calculate($query, PaymobSignature::RESPONSE_FIELDS, 'hmac-secret');
        $this->assertTrue(PaymobSignature::verify($query, PaymobSignature::RESPONSE_FIELDS, 'hmac-secret', $hmac));
    }

    public function test_the_response_order_id_may_arrive_as_order(): void
    {
        // Paymob documents `order_id` for the flat redirect but sends `order`;
        // both must sign the same string, or every real return is rejected.
        $withOrderId = ['amount_cents' => '30000', 'order_id' => '674020051', 'success' => 'true'];
        $withOrder = ['amount_cents' => '30000', 'order' => '674020051', 'success' => 'true'];

        $fields = ['amount_cents', 'order_id', 'success'];

        $this->assertSame('30000674020051true', PaymobSignature::payload($withOrderId, $fields));
        $this->assertSame(
            PaymobSignature::payload($withOrderId, $fields),
            PaymobSignature::payload($withOrder, $fields),
        );
    }

    public function test_dotted_keys_survive_php_mangling_them_to_underscores(): void
    {
        // PHP rewrites `source_data.pan` to `source_data_pan` while parsing a
        // query string, and the signature has to see the same value either way.
        $dotted = ['source_data.pan' => '2346', 'source_data.type' => 'card'];
        $mangled = ['source_data_pan' => '2346', 'source_data_type' => 'card'];
        $fields = ['source_data.pan', 'source_data.type'];

        $this->assertSame('2346card', PaymobSignature::payload($dotted, $fields));
        $this->assertSame('2346card', PaymobSignature::payload($mangled, $fields));
    }

    public function test_long_ids_are_signed_without_scientific_notation(): void
    {
        // A JSON number above PHP_INT_MAX, or any number on 32-bit PHP, lands
        // in a float: the signed string must still carry the plain digits.
        $payload = ['obj' => ['amount_cents' => 30000, 'id' => 1920364654097558.0]];

        $this->assertSame(
            '300001920364654097558',
            PaymobSignature::payload($payload, ['obj.amount_cents', 'obj.id']),
        );
    }

    public function test_missing_values_are_signed_as_nothing(): void
    {
        $payload = ['obj' => ['amount_cents' => 100, 'success' => true]];

        $this->assertSame('100true', PaymobSignature::payload($payload, PaymobSignature::PROCESSED_FIELDS));
    }
}
