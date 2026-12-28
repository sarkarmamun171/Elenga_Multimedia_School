<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Models\RoutineEntry;
use App\Services\RoutineService;
use Illuminate\Http\Request;

class RoutineController extends Controller
{
    // GET /api/staff/routine — শুধু নিজের ক্লাসগুলো (কোন Class-Section-এ কখন)
    public function index(Request $request)
    {
        return response()->json(
            RoutineService::weekPayload(
                RoutineEntry::where('teacher_id', $request->user()->id),
                withSection: true
            )
        );
    }
}