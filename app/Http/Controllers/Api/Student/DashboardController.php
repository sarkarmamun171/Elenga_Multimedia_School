<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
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
                'class'   => $student->schoolClass->name,
                'section' => $student->section->name,
                'roll'    => $student->roll,
            ] : null,
        ]);
    }
}