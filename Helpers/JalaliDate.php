<?php

declare(strict_types=1);

namespace Helpers;

final class JalaliDate
{
    private const PERSIAN_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    private const ARABIC_DIGITS = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

    private const LATIN_DIGITS = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    /**
     * Converts a Jalali date (YYYY/MM/DD) to a Gregorian date (YYYY-MM-DD).
     * Returns null when the date is invalid.
     */
    public static function toGregorian(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = self::latinDigits(trim($value));

        if (preg_match('/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/', $value, $matches) !== 1) {
            return null;
        }

        $jy = (int) $matches[1];
        $jm = (int) $matches[2];
        $jd = (int) $matches[3];

        if ($jy < 1 || $jm < 1 || $jm > 12 || $jd < 1 || $jd > 31) {
            return null;
        }

        [$gy, $gm, $gd] = self::jalaliToGregorian($jy, $jm, $jd);

        if (!checkdate($gm, $gd, $gy)) {
            return null;
        }

        // Round-trip check rejects invalid days such as 1405/07/31.
        if (self::gregorianToJalali($gy, $gm, $gd) !== [$jy, $jm, $jd]) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
    }

    /**
     * Converts a Gregorian date (YYYY-MM-DD) to a Jalali date (YYYY/MM/DD).
     * Returns null when the date is invalid.
     */
    public static function fromGregorian(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($value), $matches) !== 1) {
            return null;
        }

        $gy = (int) $matches[1];
        $gm = (int) $matches[2];
        $gd = (int) $matches[3];

        if (!checkdate($gm, $gd, $gy)) {
            return null;
        }

        [$jy, $jm, $jd] = self::gregorianToJalali($gy, $gm, $gd);

        return sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
    }

    private static function latinDigits(string $value): string
    {
        return str_replace(self::ARABIC_DIGITS, self::LATIN_DIGITS, str_replace(
            self::PERSIAN_DIGITS,
            self::LATIN_DIGITS,
            $value
        ));
    }

    private static function jalaliToGregorian(int $jy, int $jm, int $jd): array
    {
        $jy += 1595;

        $days = -355668
            + (365 * $jy)
            + (intdiv($jy, 33) * 8)
            + intdiv(($jy % 33) + 3, 4)
            + $jd
            + ($jm < 7 ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);

        $gy = 400 * intdiv($days, 146097);
        $days %= 146097;

        if ($days > 36524) {
            $gy += 100 * intdiv(--$days, 36524);
            $days %= 36524;

            if ($days >= 365) {
                $days++;
            }
        }

        $gy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $gy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        $gd = $days + 1;

        $leap = ($gy % 4 === 0 && $gy % 100 !== 0) || $gy % 400 === 0;
        $monthDays = [0, 31, $leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];

        $gm = 0;

        while ($gm < 13 && $gd > $monthDays[$gm]) {
            $gd -= $monthDays[$gm];
            $gm++;
        }

        return [$gy, $gm, $gd];
    }

    private static function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
        $daysInMonth = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = $gm > 2 ? $gy + 1 : $gy;

        $days = 355666
            + (365 * $gy)
            + intdiv($gy2 + 3, 4)
            - intdiv($gy2 + 99, 100)
            + intdiv($gy2 + 399, 400)
            + $gd
            + $daysInMonth[$gm - 1];

        $jy = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;

        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }

        return [$jy, $jm, $jd];
    }
}
