<?php

declare(strict_types=1);

namespace Helpers;

use Core\HttpException;

/**
 * Validation for the online exam endpoints. All methods are pure so they can
 * be tested without a database connection.
 */
final class ExamInput
{
    public const QUESTION_TYPES = ['multiple_choice', 'true_false'];

    public const MAX_SCORE = 1000.0;

    public const MAX_DURATION = 1440;

    public const MAX_QUESTIONS = 100;

    public const MAX_EXTEND_MINUTES = 1440;

    private const OPTION_COUNTS = [
        'multiple_choice' => 4,
        'true_false' => 2,
    ];

    /**
     * Validates the full exam header and builds DATETIME strings in Tehran time.
     *
     * @return array{class_id:int, title:string, description:?string, date:string,
     *               start_at:string, end_at:string, duration_minutes:int, total_score:float}
     */
    public static function header(array $input): array
    {
        $errors = [];

        $classId = self::positiveId($input['class_id'] ?? null);
        if ($classId === null) {
            $errors['class_id'] = 'شناسه‌ی دوره الزامی است';
        }

        $title = self::title($input['title'] ?? null, $errors);
        $description = self::description($input['description'] ?? null, $errors);
        $date = self::date($input['date'] ?? null, $errors);
        $startTime = self::time($input['start_time'] ?? null, 'start_time', $errors);
        $endTime = self::time($input['end_time'] ?? null, 'end_time', $errors);
        $duration = self::duration($input['duration_minutes'] ?? null, $errors);
        $totalScore = self::totalScore($input['total_score'] ?? null, $errors);

        if ($startTime !== null && $endTime !== null && $endTime <= $startTime) {
            $errors['end_time'] = 'ساعت پایان باید بعد از ساعت شروع باشد';
        }

        if ($errors !== []) {
            self::fail($errors);
        }

        return [
            'class_id' => $classId,
            'title' => $title,
            'description' => $description,
            'date' => $date,
            'start_at' => $date . ' ' . $startTime . ':00',
            'end_at' => $date . ' ' . $endTime . ':00',
            'duration_minutes' => $duration,
            'total_score' => $totalScore,
        ];
    }

    /**
     * Validates the full question list. The sum of question scores must equal
     * the exam total score exactly.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function questions(mixed $value, float $totalScore): array
    {
        $errors = [];
        $questions = self::parseQuestions($value, $errors);

        if ($questions !== null) {
            $sum = 0.0;

            foreach ($questions as $question) {
                $sum += $question['score'];
            }

            if (self::cents($sum) !== self::cents($totalScore)) {
                $errors['questions'] = 'مجموع نمرات سؤالات باید دقیقاً برابر نمره‌ی کل آزمون باشد';
            }
        }

        if ($errors !== []) {
            self::fail($errors);
        }

        return $questions ?? [];
    }

    /** Status accepted by PATCH .../status. */
    public static function status(array $body): string
    {
        $status = $body['status'] ?? null;

        if (!is_string($status) || !in_array($status, ['draft', 'published'], true)) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'status' => 'وضعیت باید draft یا published باشد',
            ]);
        }

        return $status;
    }

    /** Optional extend_minutes of reactivate. */
    public static function extendMinutes(array $body): ?int
    {
        if (!array_key_exists('extend_minutes', $body) || $body['extend_minutes'] === null) {
            return null;
        }

        $value = self::wholeNumber($body['extend_minutes']);

        if ($value === null || $value < 1 || $value > self::MAX_EXTEND_MINUTES) {
            throw new HttpException('اطلاعات ارسالی نامعتبر است', 422, [
                'extend_minutes' => 'زمان تمدید باید عدد صحیح بین ۱ تا ۱۴۴۰ دقیقه باشد',
            ]);
        }

        return $value;
    }

    /**
     * @return array{question_id:int, selected_option_id:int}
     */
    public static function answer(array $body): array
    {
        $errors = [];

        $questionId = self::positiveId($body['question_id'] ?? null);
        if ($questionId === null) {
            $errors['question_id'] = 'شناسه‌ی سوال نامعتبر است';
        }

        $optionId = self::positiveId($body['selected_option_id'] ?? null);
        if ($optionId === null) {
            $errors['selected_option_id'] = 'گزینه‌ی انتخاب‌شده نامعتبر است';
        }

        if ($errors !== []) {
            self::fail($errors);
        }

        return [
            'question_id' => $questionId,
            'selected_option_id' => $optionId,
        ];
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

    public static function fail(array $errors, string $message = 'اطلاعات ارسالی نامعتبر است'): never
    {
        throw new HttpException($message, 422, $errors);
    }

    private static function parseQuestions(mixed $value, array &$errors): ?array
    {
        if (!is_array($value) || !array_is_list($value)) {
            $errors['questions'] = 'لیست سوالات الزامی است';

            return null;
        }

        if ($value === []) {
            $errors['questions'] = 'حداقل یک سوال باید ثبت شود';

            return null;
        }

        if (count($value) > self::MAX_QUESTIONS) {
            $errors['questions'] = 'تعداد سوالات بیش از حد مجاز است';

            return null;
        }

        $questions = [];
        $seenQuestions = [];
        $seenOptions = [];

        foreach ($value as $index => $item) {
            $prefix = 'questions.' . $index;

            if (!is_array($item)) {
                $errors[$prefix] = 'هر سوال باید یک آبجکت باشد';

                continue;
            }

            $before = count($errors);
            $question = [];

            if (array_key_exists('question_id', $item) && $item['question_id'] !== null) {
                $questionId = self::positiveId($item['question_id']);

                if ($questionId === null) {
                    $errors[$prefix . '.question_id'] = 'شناسه‌ی سوال نامعتبر است';
                } elseif (isset($seenQuestions[$questionId])) {
                    $errors[$prefix . '.question_id'] = 'این شناسه‌ی سوال تکراری است';
                } else {
                    $seenQuestions[$questionId] = true;
                    $question['question_id'] = $questionId;
                }
            } else {
                $question['question_id'] = null;
            }

            $question['question_text'] = self::text(
                $item['question_text'] ?? null,
                2000,
                'متن سوال الزامی است',
                'متن سوال حداکثر ۲۰۰۰ کاراکتر باشد',
                $prefix . '.question_text',
                $errors
            );

            $type = $item['question_type'] ?? null;
            if (!is_string($type) || !in_array($type, self::QUESTION_TYPES, true)) {
                $errors[$prefix . '.question_type'] = 'نوع سوال باید multiple_choice یا true_false باشد';
                $type = null;
            }
            $question['question_type'] = $type;

            $score = self::positiveNumber($item['score'] ?? null);
            if ($score === null) {
                $errors[$prefix . '.score'] = 'نمره‌ی سوال باید عددی بین ۰.۰۱ تا ۱۰۰۰ با حداکثر دو رقم اعشار باشد';
            }
            $question['score'] = $score;

            $sortOrder = self::sortOrder($item['sort_order'] ?? null, $index + 1);
            if ($sortOrder === null) {
                $errors[$prefix . '.sort_order'] = 'ترتیب نمایش نامعتبر است';
                $sortOrder = $index + 1;
            }
            $question['sort_order'] = $sortOrder;

            $question['options'] = self::parseOptions(
                $item['options'] ?? null,
                $type,
                $prefix,
                $errors,
                $seenOptions
            );

            if (count($errors) === $before) {
                $questions[] = $question;
            }
        }

        return $errors === [] ? $questions : null;
    }

    private static function parseOptions(
        mixed $value,
        ?string $type,
        string $prefix,
        array &$errors,
        array &$seenOptions
    ): array {
        if (!is_array($value) || !array_is_list($value)) {
            $errors[$prefix . '.options'] = 'گزینه‌های سوال الزامی است';

            return [];
        }

        if ($type !== null && count($value) !== self::OPTION_COUNTS[$type]) {
            $errors[$prefix . '.options'] = $type === 'multiple_choice'
                ? 'سوال چهارگزینه‌ای باید دقیقاً ۴ گزینه داشته باشد'
                : 'سوال درست و نادرست باید دقیقاً ۲ گزینه داشته باشد';
        }

        $options = [];
        $correctCount = 0;

        foreach ($value as $index => $item) {
            $optionPrefix = $prefix . '.options.' . $index;

            if (!is_array($item)) {
                $errors[$optionPrefix] = 'هر گزینه باید یک آبجکت باشد';

                continue;
            }

            $option = [];

            if (array_key_exists('option_id', $item) && $item['option_id'] !== null) {
                $optionId = self::positiveId($item['option_id']);

                if ($optionId === null) {
                    $errors[$optionPrefix . '.option_id'] = 'شناسه‌ی گزینه نامعتبر است';
                } elseif (isset($seenOptions[$optionId])) {
                    $errors[$optionPrefix . '.option_id'] = 'این شناسه‌ی گزینه تکراری است';
                } else {
                    $seenOptions[$optionId] = true;
                    $option['option_id'] = $optionId;
                }
            } else {
                $option['option_id'] = null;
            }

            $option['option_text'] = self::text(
                $item['option_text'] ?? null,
                500,
                'متن گزینه الزامی است',
                'متن گزینه حداکثر ۵۰۰ کاراکتر باشد',
                $optionPrefix . '.option_text',
                $errors
            );

            $isCorrect = false;

            if (array_key_exists('is_correct', $item)) {
                $parsed = self::boolValue($item['is_correct']);

                if ($parsed === null) {
                    $errors[$optionPrefix . '.is_correct'] = 'مقدار صحیح یا غلط بودن گزینه نامعتبر است';
                } else {
                    $isCorrect = $parsed;
                }
            }

            $option['is_correct'] = $isCorrect;
            if ($isCorrect) {
                $correctCount++;
            }

            $sortOrder = self::sortOrder($item['sort_order'] ?? null, $index + 1);
            if ($sortOrder === null) {
                $errors[$optionPrefix . '.sort_order'] = 'ترتیب نمایش نامعتبر است';
                $sortOrder = $index + 1;
            }
            $option['sort_order'] = $sortOrder;

            $options[] = $option;
        }

        if ($correctCount !== 1) {
            $errors[$prefix . '.options'] = 'دقیقاً یک گزینه باید به عنوان پاسخ صحیح انتخاب شود';
        }

        return $options;
    }

    private static function title(mixed $value, array &$errors): ?string
    {
        if (!is_string($value)) {
            $errors['title'] = 'عنوان آزمون الزامی است';

            return null;
        }

        $clean = Normalizer::text($value);

        if ($clean === '') {
            $errors['title'] = 'عنوان آزمون الزامی است';

            return null;
        }

        if (mb_strlen($clean, 'UTF-8') > 150) {
            $errors['title'] = 'عنوان آزمون حداکثر ۱۵۰ کاراکتر باشد';

            return null;
        }

        return $clean;
    }

    private static function description(mixed $value, array &$errors): ?string
    {
        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            $errors['description'] = 'توضیحات باید متن باشد';

            return null;
        }

        $clean = Normalizer::text($value);

        if ($clean === '') {
            return null;
        }

        if (mb_strlen($clean, 'UTF-8') > 2000) {
            $errors['description'] = 'توضیحات حداکثر ۲۰۰۰ کاراکتر باشد';

            return null;
        }

        return $clean;
    }

    private static function text(
        mixed $value,
        int $max,
        string $requiredMessage,
        string $maxMessage,
        string $key,
        array &$errors
    ): ?string {
        if (!is_string($value)) {
            $errors[$key] = $requiredMessage;

            return null;
        }

        $clean = Normalizer::text($value);

        if ($clean === '') {
            $errors[$key] = $requiredMessage;

            return null;
        }

        if (mb_strlen($clean, 'UTF-8') > $max) {
            $errors[$key] = $maxMessage;

            return null;
        }

        return $clean;
    }

    private static function date(mixed $value, array &$errors): ?string
    {
        if (!is_string($value) && !is_int($value)) {
            $errors['date'] = 'تاریخ آزمون الزامی است (فرمت YYYY/MM/DD)';

            return null;
        }

        $gregorian = JalaliDate::toGregorian((string) $value);

        if ($gregorian === null) {
            $errors['date'] = 'تاریخ شمسی نامعتبر است (فرمت YYYY/MM/DD)';

            return null;
        }

        return $gregorian;
    }

    private static function time(mixed $value, string $field, array &$errors): ?string
    {
        $time = is_scalar($value) ? Normalizer::digits(trim((string) $value)) : '';

        if ($time === '') {
            $errors[$field] = 'این فیلد الزامی است';

            return null;
        }

        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $time, $matches) !== 1) {
            $errors[$field] = 'ساعت نامعتبر است (فرمت HH:MM)';

            return null;
        }

        return sprintf('%02d:%s', (int) $matches[1], $matches[2]);
    }

    private static function duration(mixed $value, array &$errors): ?int
    {
        $number = self::wholeNumber($value);

        if ($number === null || $number < 1 || $number > self::MAX_DURATION) {
            $errors['duration_minutes'] = 'مدت آزمون باید عدد صحیح بین ۱ تا ۱۴۴۰ دقیقه باشد';

            return null;
        }

        return $number;
    }

    private static function totalScore(mixed $value, array &$errors): ?float
    {
        $number = self::positiveNumber($value);

        if ($number === null) {
            $errors['total_score'] = 'نمره‌ی کل باید عددی بین ۰.۰۱ تا ۱۰۰۰ با حداکثر دو رقم اعشار باشد';

            return null;
        }

        return $number;
    }

    private static function positiveNumber(mixed $value): ?float
    {
        if (is_bool($value) || $value === null || is_array($value) || is_object($value)) {
            return null;
        }

        if (is_float($value)) {
            if (!is_finite($value) || $value <= 0) {
                return null;
            }

            $text = rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');

            if ($text === '') {
                $text = '0';
            }
        } elseif (is_int($value)) {
            if ($value <= 0) {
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

        $number = (float) $text;

        if ($number <= 0 || $number > self::MAX_SCORE) {
            return null;
        }

        return round($number, 2);
    }

    private static function wholeNumber(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_float($value) && is_finite($value) && floor($value) === $value) {
            return (int) $value;
        }

        if (is_string($value)) {
            $digits = trim(Normalizer::digits($value));

            if (preg_match('/^-?\d{1,9}$/', $digits) === 1) {
                return (int) $digits;
            }
        }

        return null;
    }

    private static function sortOrder(mixed $value, int $default): ?int
    {
        if ($value === null || $value === '') {
            return $default;
        }

        $number = self::wholeNumber($value);

        if ($number === null || $number < 0 || $number > 65535) {
            return null;
        }

        return $number;
    }

    private static function boolValue(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === 0 || $value === 1 || $value === '0' || $value === '1') {
            return (bool) (int) $value;
        }

        if (is_string($value)) {
            $lower = strtolower(trim($value));

            if ($lower === 'true') {
                return true;
            }

            if ($lower === 'false') {
                return false;
            }
        }

        return null;
    }

    private static function cents(float $value): int
    {
        return (int) round($value * 100);
    }
}
