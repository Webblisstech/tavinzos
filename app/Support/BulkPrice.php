<?php

namespace App\Support;

/**
 * Cheaper prices for bigger orders, set per product.
 *
 * Stored on log_products.bulk_prices as JSON: [{"min":10,"price":4000}, …]
 * meaning "buy 10 or more and every account in the order costs 4000".
 *
 * This is the one place that decides the price of an order. Use unit() wherever
 * a buyer is charged, so the page and the payment can never disagree.
 */
final class BulkPrice
{
    /** The most levels one product can have. */
    public const MAX_LEVELS = 5;

    /** @return array<int, array{min: int, price: float}> smallest quantity first */
    public static function levels(mixed $saved): array
    {
        $rows = is_string($saved) ? json_decode($saved, true) : $saved;
        $out  = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $min   = (int) ($row['min'] ?? 0);
            $price = (float) ($row['price'] ?? 0);
            if ($min >= 2 && $price > 0) {
                $out[] = ['min' => $min, 'price' => $price];
            }
        }

        usort($out, fn ($a, $b) => $a['min'] <=> $b['min']);

        return $out;
    }

    /** The price of one account when this many are bought. Never above the normal price. */
    public static function unit(float $normal, mixed $saved, int $quantity): float
    {
        $unit = $normal;

        foreach (self::levels($saved) as $level) {
            if ($quantity >= $level['min']) {
                $unit = min($unit, $level['price']);
            }
        }

        return $unit;
    }

    /**
     * Checks what the admin typed.
     *
     * @return array{0: array<int, array{min: int, price: float}>, 1: ?string} levels, and a message if something is wrong
     */
    public static function check(mixed $rows, float $normal, int $maxPerOrder): array
    {
        $levels = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $min   = is_array($row) ? trim((string) ($row['min'] ?? '')) : '';
            $price = is_array($row) ? trim((string) ($row['price'] ?? '')) : '';

            if ($min === '' && $price === '') {
                continue;                       // an empty row is simply left out
            }
            if (! ctype_digit($min) || (int) $min < 2) {
                return [[], 'Each bulk price needs a quantity of 2 or more.'];
            }
            if (! is_numeric($price) || round((float) $price, 2) <= 0) {
                return [[], "Enter a price for {$min} or more."];
            }
            if ((int) $min > $maxPerOrder) {
                return [[], "Buyers can only take {$maxPerOrder} in one order, so they can never reach {$min}. Raise \"Most in one order\" first."];
            }
            if (isset($levels[(int) $min])) {
                return [[], "There are two bulk prices for {$min}. Keep one."];
            }

            $levels[(int) $min] = ['min' => (int) $min, 'price' => round((float) $price, 2)];
        }

        if (count($levels) > self::MAX_LEVELS) {
            return [[], 'A product can have up to ' . self::MAX_LEVELS . ' bulk prices.'];
        }

        ksort($levels);
        $before = $normal;

        foreach ($levels as $level) {
            if ($level['price'] >= $before) {
                return [[], $before === $normal
                    ? "The price for {$level['min']} or more must be lower than the normal price."
                    : "The price for {$level['min']} or more must be lower than the one before it."];
            }
            $before = $level['price'];
        }

        return [array_values($levels), null];
    }
}