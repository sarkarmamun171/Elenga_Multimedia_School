<?php

namespace App\Services;

use App\Models\RoutineEntry;
use App\Models\RoutinePeriod;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class RoutineService
{
    private const DAY_NAMES = [
        0 => 'রবিবার', 1 => 'সোমবার', 2 => 'মঙ্গলবার', 3 => 'বুধবার',
        4 => 'বৃহস্পতিবার', 5 => 'শুক্রবার', 6 => 'শনিবার',
    ];

    // কর্মদিবসের তালিকা (config-এর ক্রম অনুযায়ী)
    public static function days(): array
    {
        return array_map(
            fn ($d) => ['key' => $d, 'name' => self::DAY_NAMES[$d]],
            config('routine.working_days', [0, 1, 2, 3, 4])
        );
    }

    public static function periods(): array
    {
        return RoutinePeriod::orderBy('start_time')->get()
            ->map(fn ($p) => self::formatPeriod($p))
            ->all();
    }

    public static function formatPeriod(RoutinePeriod $p): array
    {
        return [
            'id'       => $p->id,
            'name'     => $p->name,
            'start'    => substr($p->start_time, 0, 5),
            'end'      => substr($p->end_time, 0, 5),
            'is_break' => $p->is_break,
        ];
    }

    // এখন কোন দিন, কটা বাজে, কোন ঘণ্টা চলছে
    public static function now(): array
    {
        $now  = Carbon::now(config('routine.timezone', 'Asia/Dhaka'));
        $time = $now->format('H:i:s');

        $current = RoutinePeriod::where('start_time', '<=', $time)
            ->where('end_time', '>', $time)
            ->value('id');

        return [
            'day'               => $now->dayOfWeek,   // 0 = রবিবার
            'day_name'          => self::DAY_NAMES[$now->dayOfWeek],
            'time'              => $now->format('H:i'),
            'is_working_day'    => in_array($now->dayOfWeek, config('routine.working_days', [0, 1, 2, 3, 4])),
            'current_period_id' => $current,
        ];
    }

    public static function formatEntry(RoutineEntry $e, bool $withSection = false): array
    {
        $data = [
            'id'         => $e->id,
            'day'        => (int) $e->day,
            'period_id'  => $e->routine_period_id,
            'subject_id' => $e->subject_id,
            'subject'    => $e->subject->name,
            'teacher_id' => $e->teacher_id,
            'teacher'    => $e->teacher?->name,
            'room'       => $e->room,
        ];

        if ($withSection) {
            static $classNames = null;
            $classNames ??= SchoolClass::pluck('name', 'id');

            $data['section_id'] = $e->section_id;
            $data['section']    = $e->section->name;
            $data['class']      = $classNames[$e->section->school_class_id] ?? null;
        }

        return $data;
    }

    // দিন + ঘণ্টা + সব entry: Student ও Staff-এর সাপ্তাহিক রুটিনের কাঠামো
    public static function weekPayload(Builder $query, bool $withSection = false): array
    {
        $entries = $query->with(['subject:id,name', 'teacher:id,name', 'section:id,school_class_id,name'])
            ->get()
            ->map(fn ($e) => self::formatEntry($e, $withSection))
            ->all();

        return [
            'days'    => self::days(),
            'periods' => self::periods(),
            'now'     => self::now(),
            'entries' => $entries,
        ];
    }

    // শুধু আজকের ক্লাস, সময় অনুযায়ী সাজানো: Dashboard-এর জন্য
    public static function todayPayload(Builder $query, bool $withSection = false): array
    {
        $now = self::now();

        $entries = $query->where('day', $now['day'])
            ->with(['period', 'subject:id,name', 'teacher:id,name', 'section:id,school_class_id,name'])
            ->get()
            ->sortBy(fn ($e) => $e->period->start_time)
            ->values()
            ->map(fn ($e) => self::formatEntry($e, $withSection))
            ->all();

        return [
            'now'     => $now,
            'periods' => self::periods(),
            'entries' => $entries,
        ];
    }
}