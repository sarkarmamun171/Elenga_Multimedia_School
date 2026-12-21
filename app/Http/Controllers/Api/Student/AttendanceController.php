<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    // GET /api/student/attendance — শুধু নিজের, URL-এ id নেই
    public function index(Request $request)
    {
        $student = $request->user()->student;
        if (!$student) {
            return response()->json(['summary' => null, 'months' => [], 'recent' => []]);
        }

        $all = $student->attendances()->orderByDesc('date')->get();

        // উপস্থিত ও দেরিকে উপস্থিত ধরছি, ছুটি হিসাবের বাইরে
        $counted = $all->where('status', '!=', 'leave');
        $present = $counted->whereIn('status', ['present', 'late'])->count();
        $total   = $counted->count();

        $months = $counted->groupBy(fn ($a) => $a->date->format('Y-m'))
            ->map(function ($rows, $ym) {
                $p = $rows->whereIn('status', ['present', 'late'])->count();
                return ['month' => $ym, 'percent' => round($p / $rows->count() * 100)];
            })
            ->sortKeys()->values()->take(-6)->values();

        return response()->json([
            'summary' => [
                'percent' => $total ? round($present / $total * 100) : null,
                'present' => $present,
                'absent'  => $counted->where('status', 'absent')->count(),
                'late'    => $counted->where('status', 'late')->count(),
                'total'   => $total,
            ],
            'months' => $months,
            'recent' => $all->take(10)->map(fn ($a) => [
                'date' => $a->date->format('Y-m-d'), 'status' => $a->status,
            ])->values(),
        ]);
    }
}