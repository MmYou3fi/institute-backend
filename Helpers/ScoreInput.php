<?php

declare(strict_types=1);

namespace Helpers;

use Core\HttpException;

final class ScoreInput
{
    public const STATUSES = ['initial', 'protested', 'finalized'];

    private const MAX_SCORE = 1000.0;

    private const MAX_ITEMS = 200;

    /**
     * Parses assessment header fields.
     * When $partial is false, title/date/max_score are required.
     * When $partial is true, only keys present in $body are returned.
     */
    public static function assessmentFields(array $body, array &$errors, bool $partial): array
    {
        $result = [];

        if (!$partial || array_key_exists('title', $body)) {
            $title = self::title($body['title'] ?? null, $errors, 'title');

            if ($title !== null) {
                $result['title'] = $title;
            }
        }

        if (!$partial || array_key_exists('date', $body)) {
            $date = self::date($body['date'] ?? null, $errors, 'date');

            if ($date !== null) {
                $result['date'] = $date;
            }
        }

        if (!$partial || array_key_exists('max_score', $body)) {
            $maxScore = self::maxScore($body['max_score'] ?? null, $errors, 'max_score');

            if ($maxScore !== null) {
                $result['max_score'] = $maxScore;
            }
        }

        if (!$partial || array_key_exists('note', $body)) {
            $result['note'] = self::note($body['note'] ?? null, $errors, 'note');
        }

        return $result;
    }

    public static function title(mixed $value, array &$errors, string $key): ?string
    {
        if (!is_string($value)) {
            $errors[$key] = 'عنوان ارزیابی الزامی است';

            return null;
        }

        $clean = Normalizer::text($value);

        if ($clean === '') {
            $errors[$key] = 'عنوان ارزیابی الزامی است';

            return null;
        }

        if (mb_strlen($clean, 'UTF-8') > 150) {
            $errors[$key] = 'عنوان ارزیابی حداکثر ۱۵۰ کاراکتر باشد';

            return null;
        }

        return $clean;
    }

    /**
     * Validates a Jalali date (YYYY/MM/DD) and returns the Gregorian date (YYYY-MM-DD).
     */
    public static function date(mixed $value, array &$errors, string $key): ?string
    {
        if (!is_string($value) && !is_int($value)) {
            $errors[$key] = 'تاریخ ارزیابی الزامی است (فرمت YYYY/MM/DD)';

            return null;
        }

        $gregorian = JalaliDate::toGregorian((string) $value);

        if ($gregorian === null) {
            $errors[$key] = 'تاریخ شمسی نامعتبر است (فرمت YYYY/MM/DD)';

            return null;
        }

        return $gregorian;
    }

    public static function maxScore(mixed $value, array &$errors, string $key): ?float
    {
        $number = self::number($value);

        if ($number === null) {
            $errors[$key] = 'حداکثر نمره باید عددی با حداکثر دو رقم اعشار باشد';

            return null;
        }

        $max = (float) $number;

        if ($max <= 0 || $max > self::MAX_SCORE) {
            $errors[$key] = 'حداکثر نمره باید بزرگ‌تر از صفر و حداکثر ۱۰۰۰ باشد';

            return null;
        }

        return round($max, 2);
    }

    public static function note(mixed $value, array &$errors, string $key): ?string
    {
        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            $errors[$key] = 'یادداشت باید متن باشد';

            return null;
        }

        $clean = Normalizer::text($value);

        if ($clean === '') {
            return null;
        }

        if (mb_strlen($clean, 'UTF-8') > 2000) {
            $errors[$key] = 'یادداشت حداکثر ۲۰۰۰ کاراکتر باشد';

            return null;
        }

        return $clean;
    }

    public static function score(mixed $value, float $maxScore, array &$errors, string $key): ?float
    {
        $number = self::number($value);

        if ($number === null) {
            $errors[$key] = 'نمره باید عددی با حداکثر دو رقم اعشار باشد';

            return null;
        }

        $score = (float) $number;

        if ($score < 0) {
            $errors[$key] = 'نمره نباید منفی باشد';

            return null;
        }

        if ($score > $maxScore + 0.00001) {
            $errors[$key] = 'نمره نباید از حداکثر نمره بیشتر باشد';

            return null;
        }

        return round($score, 2);
    }

    /**
     * Parses POST scores: [{ user_id, score }]. Score is required.
     */
    public static function parseScores(mixed $value, float $maxScore, array &$errors, string $key = 'scores'): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            $errors[$key] = 'لیست نمرات زبان‌آموزان الزامی است';

            return [];
        }

        if ($value === []) {
            $errors[$key] = 'حداقل باید نمره‌ی یک زبان‌آموز ثبت شود';

            return [];
        }

        if (count($value) > self::MAX_ITEMS) {
            $errors[$key] = 'تعداد نمرات بیش از حد مجاز است';

            return [];
        }

        return self::parseItems($value, $maxScore, $errors, $key, false);
    }

    /**
     * Parses score update rows: [{ score_id, user_id, score?, status? }].
     * For teacher updates ($requireScore = true) score is required and status is ignored.
     * For admin updates ($requireScore = false) score and status are optional.
     */
    public static function parseEntries(
        mixed $value,
        float $maxScore,
        array &$errors,
        string $key = 'entries',
        bool $requireScore = true,
        bool $allowStatus = false
    ): array {
        if (!is_array($value) || !array_is_list($value)) {
            $errors[$key] = 'لیست نمرات باید به صورت آرایه باشد';

            return [];
        }

        if (count($value) > self::MAX_ITEMS) {
            $errors[$key] = 'تعداد نمرات بیش از حد مجاز است';

            return [];
        }

        return self::parseItems($value, $maxScore, $errors, $key, true, $requireScore, $allowStatus);
    }

    public static function protest(mixed $value, array &$errors, string $key = 'protest'): ?string
    {
        if (!is_string($value)) {
            $errors[$key] = 'متن اعتراض الزامی است';

            return null;
        }

        $clean = Normalizer::text($value);

        if ($clean === '') {
            $errors[$key] = 'متن اعتراض الزامی است';

            return null;
        }

        $length = mb_strlen($clean, 'UTF-8');

        if ($length < 5) {
            $errors[$key] = 'متن اعتراض باید حداقل ۵ کاراکتر باشد';

            return null;
        }

        if ($length > 1000) {
            $errors[$key] = 'متن اعتراض حداکثر ۱۰۰۰ کاراکتر باشد';

            return null;
        }

        return $clean;
    }

    public static function status(mixed $value, array &$errors, string $key): ?string
    {
        if (!is_string($value) || !in_array($value, self::STATUSES, true)) {
            $errors[$key] = 'وضعیت باید یکی از initial، protested یا finalized باشد';

            return null;
        }

        return $value;
    }

    public static function positiveId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value)) {
            $digits = trim(Normalizer::digits($value));

            if (preg_match('/^[1-9][0-9]{0,18}$/', $digits) !== 1) {
                return null;
            }

            return (int) $digits;
        }

        return null;
    }

    private static function parseItems(
        array $value,
        float $maxScore,
        array &$errors,
        string $key,
        bool $withIds,
        bool $requireScore = true,
        bool $allowStatus = false
    ): array {
        $items = [];
        $seenUsers = [];
        $seenScores = [];

        foreach ($value as $index => $item) {
            $errorCount = count($errors);

            if (!is_array($item)) {
                $errors[$key . '.' . $index] = 'هر ردیف باید یک آبجکت باشد';

                continue;
            }

            $row = [];

            if ($withIds) {
                $scoreId = self::positiveId($item['score_id'] ?? null);

                if ($scoreId === null) {
                    $errors[$key . '.' . $index . '.score_id'] = 'شناسه نمره نامعتبر است';
                } elseif (isset($seenScores[$scoreId])) {
                    $errors[$key . '.' . $index . '.score_id'] = 'این شناسه نمره در لیست تکراری است';
                } else {
                    $seenScores[$scoreId] = true;
                    $row['score_id'] = $scoreId;
                }
            }

            $userId = self::positiveId($item['user_id'] ?? null);

            if ($userId === null) {
                $errors[$key . '.' . $index . '.user_id'] = 'شناسه زبان‌آموز نامعتبر است';
            } elseif (!$withIds && isset($seenUsers[$userId])) {
                $errors[$key . '.' . $index . '.user_id'] = 'این زبان‌آموز در لیست تکراری است';
            } else {
                $seenUsers[$userId] = true;
                $row['user_id'] = $userId;
            }

            if (array_key_exists('score', $item) || $requireScore) {
                $score = self::score($item['score'] ?? null, $maxScore, $errors, $key . '.' . $index . '.score');

                if ($score !== null) {
                    $row['score'] = $score;
                }
            } elseif (!empty($row)) {
                $row['score'] = null;
            }

            if ($allowStatus && array_key_exists('status', $item)) {
                $status = self::status($item['status'], $errors, $key . '.' . $index . '.status');

                if ($status !== null) {
                    $row['status'] = $status;
                }
            }

            if (count($errors) === $errorCount) {
                $items[] = $row;
            }
        }

        return $items;
    }

    /**
     * Normalizes Persian/Arabic digits and validates a non-negative number with at most 2 decimals.
     */
    private static function number(mixed $value): ?string
    {
        if (is_bool($value) || $value === null || is_array($value) || is_object($value)) {
            return null;
        }

        if (is_float($value)) {
            if (!is_finite($value) || $value < 0) {
                return null;
            }

            $text = rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');

            if ($text === '') {
                $text = '0';
            }
        } elseif (is_int($value)) {
            if ($value < 0) {
                return null;
            }

            $text = (string) $value;
        } elseif (is_string($value)) {
            $text = trim(Normalizer::digits($value));
            $text = str_replace(['٫', '٬', ','], '.', $text);
        } else {
            return null;
        }

        if (preg_match('/^[0-9]{1,7}(\.[0-9]{1,2})?$/', $text) !== 1) {
            return null;
        }

        return $text;
    }

    public static function fail(array $errors, string $message = 'اطلاعات ارسالی نامعتبر است'): never
    {
        throw new HttpException($message, 422, $errors);
    }
}
