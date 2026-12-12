<?php

declare(strict_types=1);

namespace UniFlow;

final class Dates
{
    private const FIELD_KEY_SUBJECT = 'subject';

    private const FIELD_KEY_IMPORTANCE = 'importance';

    private const FIELD_KEY_ESTIMATED_MINUTES = 'estimated_minutes';

    private const FIELD_KEY_DEADLINE = 'deadline';

    public const MONTHS = [
        'января',
        'февраля',
        'марта',
        'апреля',
        'мая',
        'июня',
        'июля',
        'августа',
        'сентября',
        'октября',
        'ноября',
        'декабря',
    ];
    public const DAY = 'понедельник\w*|вторник\w*|сред[ауы]|четверг\w*|пятниц\w*|суббот\w*|воскресень\w*';
    public const EN_DAY = 'monday|tuesday|wednesday|thursday|friday|saturday|sunday';
    public const EN_MONTH = 'january|february|march|april|may|june|july|august|september|october|november|december';
    public const DURATION = '~(?<![\w.,-])(?:\d+(?:[.,]\d+)?\s*(?:час(?:а|ов)?|ч\.?|минут(?:а|ы|у)?|мин\.?|hours?|hrs?|h|minutes?|mins?)|полтора\s+часа|полчаса|час|one\s+and\s+a\s+half\s+hours?|half\s+an\s+hour)(?!\w)~iu';

    public static function pattern(): string
    {
        $clock = '(?:\d{1,2}(?::\d{2})?\s*(?:am|pm)?|\d{1,2}:\d{2})';
        $englishDate = '(?:day\s+after\s+tomorrow|tomorrow|today|yesterday|(?:next\s+)?(?:' .
            self::EN_DAY .
            ')|\d{1,2}\s+(?:' .
            self::EN_MONTH .
            ')(?:\s+\d{4})?|(?:' .
            self::EN_MONTH .
            ')\s+\d{1,2}(?:,?\s+\d{4})?)';
        $russianDate = '(?:(?:сегодня\s+)?через\s+(?:\d+\s+)?(?:минут\w*|час(?:а|ов)?)|через\s+\d+\s+(?:дня|дней|день|неделю|недели|недель)|послезавтра|завтра|сегодня|вчера|(?:следующ\w*\s+)?(?:' .
            self::DAY .
            ')|\d{4}-\d{2}-\d{2}|\d{1,2}\.\d{1,2}(?:\.\d{4})?|\d{1,2}\s+(?:' .
            implode('|', self::MONTHS) .
            ')(?:\s+\d{4})?)';
        $russianTime = '(?:\s+(?:(?:в|к)\s+\d{1,2}(?::\d{2})?|\d{1,2}:\d{2}))?';
        return '(?:' .
            $russianDate .
            $russianTime .
            '|(?:' .
            $englishDate .
            ')(?:\s+(?:at\s+)?' .
            $clock .
            ')?|' .
            $clock .
            '\s+(?:' .
            $englishDate .
            '))';
    }

    public static function utc(\DateTimeImmutable $d): string
    {
        return $d->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.uP');
    }

    public static function label(string $iso, \DateTimeImmutable $now): string
    {
        return (new \DateTimeImmutable($iso))
            ->setTimezone($now->getTimezone())
            ->format('d.m.Y H:i');
    }

    public static function parse(string $text, \DateTimeImmutable $now): ?string
    {
        $s = preg_replace('~^(?:до|к|в)\s+~u', '', mb_strtolower(trim($text)));
        $s = preg_replace_callback(
            '~\b(1[0-2]|0?\d)(?::([0-5]\d))?\s*(am|pm)\b~u',
            function (array $m): string {
                $hour = (int) $m[1] % 12 + ($m[3] === 'pm' ? 12 : 0);
                return sprintf(
                    '%02d:%02d',
                    $hour,
                    isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0,
                );
            },
            $s,
        );
        $englishDate = '(?:day\s+after\s+tomorrow|tomorrow|today|yesterday|(?:next\s+)?(?:' .
            self::EN_DAY .
            ')|\d{1,2}\s+(?:' .
            self::EN_MONTH .
            ')(?:\s+\d{4})?|(?:' .
            self::EN_MONTH .
            ')\s+\d{1,2}(?:,?\s+\d{4})?)';
        if (preg_match('~^(\d{1,2}:\d{2})\s+(' . $englishDate . ')$~uD', $s, $ordered)) {
            $s = $ordered[2] . ' ' . $ordered[1];
        }
        if (
            preg_match(
                '~^(' . self::EN_MONTH . ')\s+(\d{1,2})(?:,?\s+(\d{4}))?(.*)$~uD',
                $s,
                $monthFirst,
            )
        ) {
            $s =
                $monthFirst[2] .
                ' ' .
                $monthFirst[1] .
                ($monthFirst[3] !== '' ? ' ' . $monthFirst[3] : '') .
                $monthFirst[4];
        }
        $s = preg_replace('~\bat\s+(?=\d)~u', 'в ', $s);
        $translations = [
            'day after tomorrow' => 'послезавтра',
            'tomorrow' => 'завтра',
            'today' => 'сегодня',
            'yesterday' => 'вчера',
            'next' => 'следующая',
            'monday' => 'понедельник',
            'tuesday' => 'вторник',
            'wednesday' => 'среда',
            'thursday' => 'четверг',
            'friday' => 'пятница',
            'saturday' => 'суббота',
            'sunday' => 'воскресенье',
        ];
        $englishMonths = explode('|', self::EN_MONTH);
        foreach (self::MONTHS as $index => $month) {
            $translations[$englishMonths[$index]] = $month;
        }
        $s = strtr($s, $translations);
        $s = preg_replace('~\s+~u', ' ', trim($s));
        if (!preg_match('~^' . self::pattern() . '$~uD', $s)) {
            return null;
        }
        if (
            preg_match(
                '~^(?:сегодня\s+)?через\s+(?:(\d+)\s+)?(минут\w*|час(?:а|ов)?)$~uD',
                $s,
                $relativeTime,
            )
        ) {
            $amount = isset($relativeTime[1]) && $relativeTime[1] !== ''
                ? (int) $relativeTime[1]
                : 1;
            $minutes = strpos($relativeTime[2], 'час') === 0 ? $amount * 60 : $amount;
            if ($minutes < 1 || $minutes > 5256000) {
                return null;
            }
            return self::utc($now->modify('+' . $minutes . ' minutes'));
        }
        $h = 23;
        $min = 59;
        if (
            preg_match(
                '~\s+(?:(?:в|к)\s+(\d{1,2})(?::(\d{2}))?|(\d{1,2}):(\d{2}))$~u',
                $s,
                $m,
                PREG_OFFSET_CAPTURE,
            )
        ) {
            $firstHour = isset($m[1][0]) && $m[1][0] !== '';
            if ($firstHour) {
                $h = (int) $m[1][0];
                $min = isset($m[2][0]) && $m[2][0] !== '' ? (int) $m[2][0] : 0;
            } else {
                $h = (int) $m[3][0];
                $min = (int) $m[4][0];
            }
            $s = trim(substr($s, 0, $m[0][1]));
        }
        if ($h > 23 || $min > 59) {
            return null;
        }
        $relative = ['сегодня' => 0, 'завтра' => 1, 'послезавтра' => 2, 'вчера' => -1];
        if (isset($relative[$s])) {
            $d = $now->modify(sprintf('%+d days', $relative[$s]));
        } elseif (preg_match('~^через\s+(\d+)\s+(\w+)$~u', $s, $m)) {
            $days = (int) $m[1] * (strpos($m[2], 'недел') === 0 ? 7 : 1);
            if ($days > 3660) {
                return null;
            }
            $d = $now->modify('+' . $days . ' days');
        } elseif (preg_match('~^(?:следующ\w*\s+)?(?:' . self::DAY . ')$~u', $s)) {
            $stems = [
                'понедельник',
                'вторник',
                'сред',
                'четверг',
                'пятниц',
                'суббот',
                'воскресень',
            ];
            foreach ($stems as $i => $stem) {
                if (strpos($s, $stem) !== false) {
                    $delta = ($i + 1 - (int) $now->format('N') + 7) % 7;
                    break;
                }
            }
            if ($delta === 0 && strpos($s, 'следующ') !== false) {
                $delta = 7;
            }
            $d = $now->modify('+' . $delta . ' days');
        } else {
            $year = null;
            if (preg_match('~^(\d{4})-(\d{2})-(\d{2})$~', $s, $m)) {
                $year = (int) $m[1];
                $month = (int) $m[2];
                $day = (int) $m[3];
            } elseif (preg_match('~^(\d{1,2})\.(\d{1,2})(?:\.(\d{4}))?$~', $s, $m)) {
                $day = (int) $m[1];
                $month = (int) $m[2];
                $year = isset($m[3]) ? (int) $m[3] : null;
            } else {
                preg_match(
                    '~^(\d{1,2})\s+(' . implode('|', self::MONTHS) . ')(?:\s+(\d{4}))?$~u',
                    $s,
                    $m,
                );
                $day = (int) $m[1];
                $month = array_search($m[2], self::MONTHS, true) + 1;
                $year = isset($m[3]) ? (int) $m[3] : null;
            }
            $d = null;
            for (
                $y = $year ?? (int) $now->format('Y'), $last = $year ?? $y + 8;
                $y <= $last;
                $y++
            ) {
                if (!checkdate($month, $day, $y)) {
                    continue;
                }
                $candidate = $now->setDate($y, $month, $day);
                if ($year !== null || $candidate->format('Y-m-d') >= $now->format('Y-m-d')) {
                    $d = $candidate;
                    break;
                }
            }
            if ($d === null) {
                return null;
            }
        }
        $expected = $d->format('Y-m-d') . sprintf(' %02d:%02d', $h, $min);
        $d = $d->setTime($h, $min, 0, 0);
        return $d->format('Y-m-d H:i') === $expected ? self::utc($d) : null;
    }

    public static function duration(string $s): ?int
    {
        $s = preg_replace('~^(?:примерно|около|подготовка|about|approximately)\s+~u', '', mb_strtolower(trim($s)));
        if (ctype_digit($s)) {
            $n = (float) $s;
        } else {
            preg_match_all(self::DURATION, $s, $m);
            $rest = trim(preg_replace(self::DURATION, '', $s), " ,+\t");
            if (!$m[0] || ($rest !== '' && $rest !== 'и')) {
                return null;
            }
            $n = 0;
            foreach ($m[0] as $part) {
                if ($part === 'полчаса' || $part === 'half an hour') {
                    $n += 30;
                } elseif (preg_match('~^(?:полтора|one\s+and\s+a\s+half)~u', $part)) {
                    $n += 90;
                } elseif ($part === 'час') {
                    $n += 60;
                } else {
                    $n +=
                        (float) str_replace(',', '.', $part) *
                        (preg_match('~(?:ч|hours?|hrs?|h)~u', $part) ? 60 : 1);
                }
            }
        }
        return $n > 0 && $n <= 10080 ? (int) ceil($n) : null;
    }

    public static function validate(array $t, \DateTimeImmutable $now): void
    {
        if (
            !isset($t['title']) ||
            !is_string($t['title']) ||
            mb_strlen(trim($t['title'])) < 1 ||
            mb_strlen($t['title']) > 200
        ) {
            throw new \InvalidArgumentException('Название: от 1 до 200 символов.');
        }
        if (
            isset($t[self::FIELD_KEY_SUBJECT]) &&
            (!is_string($t['subject']) ||
                mb_strlen($t['subject']) > 100 ||
                trim($t['subject']) === '')
        ) {
            throw new \InvalidArgumentException('Предмет: от 1 до 100 символов.');
        }
        if (
            !isset($t[self::FIELD_KEY_DEADLINE]) ||
            !is_string($t[self::FIELD_KEY_DEADLINE]) ||
            !preg_match(
                '~^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$~D',
                $t[self::FIELD_KEY_DEADLINE],
            ) ||
            strtotime($t['deadline']) <= $now->getTimestamp()
        ) {
            throw new \InvalidArgumentException('Укажи будущий дедлайн.');
        }
        if (
            !isset($t[self::FIELD_KEY_ESTIMATED_MINUTES]) ||
            !is_int($t[self::FIELD_KEY_ESTIMATED_MINUTES]) ||
            $t['estimated_minutes'] < 1 ||
            $t['estimated_minutes'] > 10080
        ) {
            throw new \InvalidArgumentException('Время: от 1 до 10080 минут.');
        }
        if (
            !isset($t[self::FIELD_KEY_IMPORTANCE]) ||
            !is_int($t[self::FIELD_KEY_IMPORTANCE]) ||
            $t['importance'] < 1 ||
            $t['importance'] > 3
        ) {
            throw new \InvalidArgumentException('Не удалось сохранить задачу.');
        }
    }
}
