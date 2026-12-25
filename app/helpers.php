<?php

use Illuminate\Support\Number;

/** Format an amount in the store currency. */
function money(float $amount): string
{
    return Number::currency($amount, config('resellerspanel.currency'), 'en');
}

/** Text from user input, treating arrays and other unexpected types as empty. */
function input_text(mixed $value): string
{
    return is_string($value) ? trim($value) : '';
}

function billing_period(int $months): string
{
    return match (true) {
        $months === 1 => '1 month',
        $months % 12 === 0 => ($months / 12).($months === 12 ? ' year' : ' years'),
        default => "$months months",
    };
}
