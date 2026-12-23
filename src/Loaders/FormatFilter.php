<?php

declare(strict_types=1);

namespace PuyuPe\Qillqay\Loaders;

/**
 * Class FormatFilter
 */
class FormatFilter
{
    public function unitPrice($number, string $thousandsSeparator = ''): string
    {
        $value = trim((string) $number);
        $value = preg_replace('/^([+-]?)\.(?=\d)/', '${1}0.', $value);
        if (!preg_match('/^([+-]?)(\d+)(?:\.(\d*))?(?:[eE]([+-]?\d+))?$/D', $value, $parts)) {
            return $value;
        }
        $integer = $parts[2];
        $fraction = $parts[3] ?? '';
        $exponent = (int) ($parts[4] ?? 0);
        if ($exponent !== 0) {
            // Expand ordinary scientific notation without converting decimal
            // strings to doubles or allocating unbounded exponent padding.
            if ($exponent < -308 || $exponent > 308) {
                return $value;
            }
            $digits = $integer . $fraction;
            $point = strlen($integer) + $exponent;
            if ($point <= 0) {
                $integer = '0';
                $fraction = str_repeat('0', -$point) . $digits;
            } elseif ($point >= strlen($digits)) {
                $integer = $digits . str_repeat('0', $point - strlen($digits));
                $fraction = '';
            } else {
                $integer = substr($digits, 0, $point);
                $fraction = substr($digits, $point);
            }
        }
        $integer = ltrim($integer, '0');
        $integer = $integer === '' ? '0' : $integer;
        if ($thousandsSeparator !== '') {
            $integer = preg_replace_callback('/\B(?=(\d{3})+(?!\d))/', static function () use ($thousandsSeparator) {
                return $thousandsSeparator;
            }, $integer);
        }
        $fraction = str_pad(rtrim($fraction, '0'), 2, '0');
        return $parts[1] . $integer . '.' . $fraction;
    }

    public function number($number, $decimals = 2): ?string
    {
        if ($number == null) {
            return "0.00";
        } else {

            if(is_numeric($number)){
                $number = doubleval($number);
            }

            return number_format($number, $decimals, '.', '');
        }
    }
}
