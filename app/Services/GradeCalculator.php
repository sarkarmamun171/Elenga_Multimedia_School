<?php

namespace App\Services;

use Illuminate\Support\Collection;

class GradeCalculator
{
    // শতাংশ থেকে [grade, point]
    public static function grade(float $percent): array
    {
        return match (true) {
            $percent >= 80 => ['A+', 5.00],
            $percent >= 70 => ['A', 4.00],
            $percent >= 60 => ['A-', 3.50],
            $percent >= 50 => ['B', 3.00],
            $percent >= 40 => ['C', 2.00],
            $percent >= 33 => ['D', 1.00],
            default        => ['F', 0.00],
        };
    }

    /**
     * একজন Student-এর একটি পরীক্ষার সারসংক্ষেপ।
     * $subjects: ওই Class-এর সব বিষয়
     * $marksBySubject: [subject_id => Mark] (যা এ পর্যন্ত দেওয়া হয়েছে)
     */
    public static function summarize(Collection $subjects, Collection $marksBySubject, int $fullMarks): array
    {
        $rows = [];
        $points = 0.0;
        $total = 0.0;
        $entered = 0;
        $failed = false;

        foreach ($subjects as $subject) {
            $mark = $marksBySubject[$subject->id] ?? null;

            // নম্বর এখনো দেওয়া হয়নি
            if (!$mark || (!$mark->is_absent && $mark->marks === null)) {
                $rows[] = ['subject' => $subject->name, 'marks' => null, 'grade' => null, 'point' => null, 'absent' => false];
                continue;
            }

            $entered++;

            if ($mark->is_absent) {
                $obtained = null;
                [$grade, $point] = ['F', 0.00];
            } else {
                $obtained = (float) $mark->marks;
                [$grade, $point] = self::grade($obtained / $fullMarks * 100);
                $total += $obtained;
            }

            if ($grade === 'F') {
                $failed = true;
            }
            $points += $point;

            $rows[] = [
                'subject' => $subject->name,
                'marks'   => $obtained,
                'grade'   => $grade,
                'point'   => $point,
                'absent'  => $mark->is_absent,
            ];
        }

        $complete = $entered > 0 && $entered === $subjects->count();

        return [
            'subjects' => $rows,
            'total'    => $total,
            'complete' => $complete,
            // সব বিষয়ের নম্বর না থাকলে GPA দেখানো হয় না, ভুল ফল দেখানোর চেয়ে ফাঁকা ভালো
            'gpa'      => $complete ? ($failed ? 0.00 : round($points / $entered, 2)) : null,
            'passed'   => $complete ? !$failed : null,
        ];
    }
}