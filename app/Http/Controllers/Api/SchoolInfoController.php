<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolSetting;

class SchoolInfoController extends Controller
{
    // GET /api/school-info
    public function show()
    {
        return response()->json([
            'school'  => SchoolSetting::current()->only(['name', 'address', 'phone', 'email']),
            'session' => AcademicSession::where('is_current', true)->first()?->only(['id', 'name']),
            
        ]);
    }
}