<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class TunisianPhone implements ValidationRule
{
    /**
     * Normalize a phone number to +216XXXXXXXX format.
     */
    public static function normalize(string $value): string
    {
        $digits = preg_replace('/[^0-9]/', '', $value);

        if (in_array(strlen($digits), [11, 12], true) && str_starts_with($digits, '216')) {
            return '+'.$digits;
        }

        if (strlen($digits) === 8) {
            return '+216'.$digits;
        }

        return $value;
    }

    /**
     * Format a phone number for display: +216 XX XXX XXX
     */
    public static function format(string $value): string
    {
        $normalized = static::normalize($value);

        $digits = preg_replace('/[^0-9]/', '', $normalized);

        if (in_array(strlen($digits), [11, 12], true) && str_starts_with($digits, '216')) {
            $local = substr($digits, 3);

            return '+216 '.substr($local, 0, 2).' '.substr($local, 2, 3).' '.substr($local, 5, 3);
        }

        return $value;
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (string) $value;

        if ($value === '' || $value === null) {
            return;
        }

        $digits = preg_replace('/[^0-9]/', '', $value);

        $length = strlen($digits);

        if (in_array($length, [11, 12], true) && str_starts_with($digits, '216')) {
            return;
        }

        if ($length === 8) {
            return;
        }

        $fail(__('Please enter a valid Tunisian phone number (+216XXXXXXXX).'));
    }
}
