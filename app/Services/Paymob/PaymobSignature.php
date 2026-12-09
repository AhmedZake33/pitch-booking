<?php

namespace App\Services\Paymob;

/**
 * Paymob does not sign the raw request body. It picks a fixed list of fields
 * from the transaction, joins their values in a fixed order with no separator,
 * and signs that string with HMAC-SHA512 using the account's HMAC secret.
 *
 * The order below is the one in Paymob's docs (HMAC Transaction Callback) and
 * it differs between the two callback types: the POST "processed" callback
 * nests everything under `obj` and uses `obj.id` / `obj.order.id`, while the
 * GET "response" callback is flat and uses `id` / `order_id`.
 *
 * This class is framework free on purpose: the ordering is the part that breaks
 * silently, so it is unit tested on its own.
 */
final class PaymobSignature
{
    /** @var list<string> */
    public const PROCESSED_FIELDS = [
        'obj.amount_cents',
        'obj.created_at',
        'obj.currency',
        'obj.error_occured',
        'obj.has_parent_transaction',
        'obj.id',
        'obj.integration_id',
        'obj.is_3d_secure',
        'obj.is_auth',
        'obj.is_capture',
        'obj.is_refunded',
        'obj.is_standalone_payment',
        'obj.is_voided',
        'obj.order.id',
        'obj.owner',
        'obj.pending',
        'obj.source_data.pan',
        'obj.source_data.sub_type',
        'obj.source_data.type',
        'obj.success',
    ];

    /** @var list<string> */
    public const RESPONSE_FIELDS = [
        'amount_cents',
        'created_at',
        'currency',
        'error_occured',
        'has_parent_transaction',
        'id',
        'integration_id',
        'is_3d_secure',
        'is_auth',
        'is_capture',
        'is_refunded',
        'is_standalone_payment',
        'is_voided',
        'order_id',
        'owner',
        'pending',
        'source_data.pan',
        'source_data.sub_type',
        'source_data.type',
        'success',
    ];

    /**
     * The exact string Paymob signs, for the given callback shape.
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     */
    public static function payload(array $data, array $fields): string
    {
        $joined = '';

        foreach ($fields as $field) {
            $joined .= self::stringify(self::value($data, $field));
        }

        return $joined;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     */
    public static function calculate(array $data, array $fields, string $secret): string
    {
        return hash_hmac('sha512', self::payload($data, $fields), $secret);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     */
    public static function verify(array $data, array $fields, string $secret, string $hmac): bool
    {
        if ($secret === '' || $hmac === '') {
            return false;
        }

        return hash_equals(self::calculate($data, $fields, $secret), strtolower(trim($hmac)));
    }

    /**
     * Paymob documents the order id of the flat redirect as `order_id`, but the
     * redirect it actually sends carries `order`. Both hold the same value, so
     * either key satisfies the field.
     *
     * @var array<string, list<string>>
     */
    private const FIELD_ALIASES = [
        'order_id' => ['order_id', 'order'],
        // PHP turns the dots in query-string keys into underscores before the
        // request reaches us, so a real redirect carries `source_data_pan`.
        'source_data.pan' => ['source_data.pan', 'source_data_pan'],
        'source_data.sub_type' => ['source_data.sub_type', 'source_data_sub_type'],
        'source_data.type' => ['source_data.type', 'source_data_type'],
    ];

    /**
     * Resolve a field, tolerating the flat query-parameter shape where the key
     * itself contains a dot (`source_data.pan`).
     *
     * @param  array<string, mixed>  $data
     */
    private static function value(array $data, string $path): mixed
    {
        foreach (array_unique([$path, ...(self::FIELD_ALIASES[$path] ?? [])]) as $candidate) {
            $found = self::lookup($data, $candidate);

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /** @param  array<string, mixed>  $data */
    private static function lookup(array $data, string $path): mixed
    {
        if (array_key_exists($path, $data)) {
            return $data[$path];
        }

        $node = $data;

        foreach (explode('.', $path) as $part) {
            if (! is_array($node) || ! array_key_exists($part, $node)) {
                return null;
            }

            $node = $node[$part];
        }

        return $node;
    }

    /** Paymob signs booleans as the words true/false and missing values as nothing. */
    private static function stringify(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if ($value === null) {
            return '';
        }

        // Paymob ids are long numbers. A JSON number above PHP_INT_MAX (or any
        // number on 32-bit PHP) arrives as a float, and casting a float to
        // string follows the precision setting, which turns 1920364654097558
        // into "1.9203646540976E+15" and breaks the signature.
        if (is_float($value)) {
            return sprintf('%.0f', $value);
        }

        return is_scalar($value) ? (string) $value : '';
    }
}
