<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmsLog;

class SmsLogController extends Controller
{
    // GET /api/admin/sms-logs
    public function index()
    {
        $page = SmsLog::latest('id')->paginate(15);

        return response()->json([
            'logs' => $page->items(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page'    => $page->lastPage(),
                'total'        => $page->total(),
            ],
            'driver' => config('services.sms.driver', 'log'),
        ]);
    }
}