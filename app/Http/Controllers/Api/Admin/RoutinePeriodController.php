<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoutinePeriodRequest;
use App\Models\ActivityLog;
use App\Models\RoutinePeriod;
use App\Services\RoutineService;

class RoutinePeriodController extends Controller
{
    private function format(RoutinePeriod $p): array
    {
        return RoutineService::formatPeriod($p) + ['entries_count' => $p->entries_count ?? 0];
    }

    // দুটি ঘণ্টার সময় যেন ঢুকে না যায়
    private function overlapping(string $start, string $end, ?int $ignoreId = null): ?RoutinePeriod
    {
        return RoutinePeriod::when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('start_time', '<', $end . ':00')
            ->where('end_time', '>', $start . ':00')
            ->first();
    }

    private function overlapResponse(RoutinePeriod $other)
    {
        $s = substr($other->start_time, 0, 5);
        $e = substr($other->end_time, 0, 5);

        return response()->json([
            'message' => "এই সময় \"{$other->name}\" ({$s}–{$e}) ঘণ্টার সাথে মিলে যাচ্ছে।",
            'errors'  => ['start_time' => ['অন্য ঘণ্টার সাথে সময় মিলে যাচ্ছে।']],
        ], 422);
    }

    // GET /api/admin/routine-periods
    public function index()
    {
        $periods = RoutinePeriod::withCount('entries')->orderBy('start_time')->get()
            ->map(fn ($p) => $this->format($p));

        return response()->json(['periods' => $periods]);
    }

    // POST /api/admin/routine-periods
    public function store(RoutinePeriodRequest $request)
    {
        $d = $request->validated();

        if ($other = $this->overlapping($d['start_time'], $d['end_time'])) {
            return $this->overlapResponse($other);
        }

        $period = RoutinePeriod::create([
            'name'       => $d['name'],
            'start_time' => $d['start_time'],
            'end_time'   => $d['end_time'],
            'is_break'   => $d['is_break'] ?? false,
        ]);

        ActivityLog::record('routine.period_created', "নতুন ঘণ্টা: {$period->name}", '⏰');

        return response()->json(['message' => 'ঘণ্টা যুক্ত হয়েছে।', 'period' => $this->format($period)], 201);
    }

    // PUT /api/admin/routine-periods/{period}
    public function update(RoutinePeriodRequest $request, RoutinePeriod $period)
    {
        $d = $request->validated();

        if ($other = $this->overlapping($d['start_time'], $d['end_time'], $period->id)) {
            return $this->overlapResponse($other);
        }

        $period->update([
            'name'       => $d['name'],
            'start_time' => $d['start_time'],
            'end_time'   => $d['end_time'],
            'is_break'   => $d['is_break'] ?? false,
        ]);

        ActivityLog::record('routine.period_updated', "ঘণ্টা হালনাগাদ: {$period->name}", '✏️');

        return response()->json(['message' => 'ঘণ্টা হালনাগাদ হয়েছে।', 'period' => $this->format($period->loadCount('entries'))]);
    }

    // DELETE /api/admin/routine-periods/{period}
    public function destroy(RoutinePeriod $period)
    {
        if ($period->entries()->exists()) {
            return response()->json([
                'message' => 'এই ঘণ্টায় রুটিনে ক্লাস বসানো আছে। আগে সেগুলো সরান।',
            ], 422);
        }

        $name = $period->name;
        $period->delete();
        ActivityLog::record('routine.period_deleted', "ঘণ্টা মুছে ফেলা হয়েছে: {$name}", '🗑️');

        return response()->json(['message' => 'ঘণ্টা মুছে ফেলা হয়েছে।']);
    }
}