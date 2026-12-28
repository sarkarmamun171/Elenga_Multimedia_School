<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\RoutineEntry;
use App\Services\RoutineService;
use Illuminate\Http\Request;

class RoutineController extends Controller
{
    // GET /api/student/routine — শুধু নিজের Section-এর রুটিন
    public function index(Request $request)
    {
        $student = $request->user()->student;

        if (!$student) {
            return response()->json(['message' => 'Student-এর তথ্য পাওয়া যায়নি।'], 404);
        }

        return response()->json([
            'section' => "{$student->schoolClass->name} — {$student->section->name}",
        ] + RoutineService::weekPayload(
            RoutineEntry::where('section_id', $student->section_id)
        ));
    }
}