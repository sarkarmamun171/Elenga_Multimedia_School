<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // শুধু নিজের তথ্য, বেতন ইচ্ছে করেই বাদ
    public function index(Request $request)
    {
        $p = $request->user()->staffProfile;

        return response()->json([
            'message' => 'Staff Dashboard',
            'profile' => $p ? [
                'designation' => $p->designation,
                'type'        => $p->type,
            ] : null,
        ]);
    }
}