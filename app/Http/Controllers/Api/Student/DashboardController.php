<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\RoutineEntry;
use App\Services\RoutineService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // GET /api/student/dashboard — শুধু নিজের তথ্য
    public function index(Request $request)
    {
        $student = $request->user()->student;

        return response()->json([
            'message' => 'Student Dashboard',
            'profile' => $student ? [
                'class'        => $student->schoolClass->name,
                'section'      => $student->section->name,
                'roll'         => $student->roll,
                'student_code' => $student->student_code,
            ] : null,
            'routine' => $student
                ? RoutineService::todayPayload(RoutineEntry::where('section_id', $student->section_id))
                : null,
        ]);
    }
}