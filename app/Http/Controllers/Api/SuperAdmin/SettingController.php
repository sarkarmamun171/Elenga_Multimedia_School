<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAcademicSessionRequest;
use App\Http\Requests\UpdateSchoolSettingRequest;
use App\Models\AcademicSession;
use App\Models\ActivityLog;
use App\Models\SchoolSetting;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    // GET /api/super-admin/settings
    public function show()
    {
        return response()->json(['settings' => SchoolSetting::current()]);
    }

    // PUT /api/super-admin/settings
    public function update(UpdateSchoolSettingRequest $request)
    {
        $setting = SchoolSetting::current();
        $setting->update($request->validated());

        ActivityLog::record('settings.updated', 'স্কুলের তথ্য হালনাগাদ হয়েছে', '⚙️');

        return response()->json([
            'message'  => 'স্কুলের তথ্য সংরক্ষণ হয়েছে।',
            'settings' => $setting,
        ]);
    }

    // GET /api/super-admin/sessions
    public function sessions()
    {
        return response()->json([
            'sessions' => AcademicSession::orderByDesc('start_date')->get(),
        ]);
    }

    // POST /api/super-admin/sessions
    public function storeSession(StoreAcademicSessionRequest $request)
    {
        $session = AcademicSession::create($request->validated());

        // প্রথম session হলে নিজে থেকেই চলতি
        if (AcademicSession::count() === 1) {
            $session->update(['is_current' => true]);
        }

        ActivityLog::record('session.created', "নতুন Session তৈরি: {$session->name}", '📅');

        return response()->json([
            'message' => 'Session তৈরি হয়েছে।',
            'session' => $session->fresh(),
        ], 201);
    }

    // PATCH /api/super-admin/sessions/{session}/set-current
    public function setCurrent(AcademicSession $session)
    {
        // দুটো কাজ একসাথে: হয় দুটোই হবে, নয় কোনোটাই না
        DB::transaction(function () use ($session) {
            AcademicSession::where('is_current', true)->update(['is_current' => false]);
            $session->update(['is_current' => true]);
        });

        ActivityLog::record('session.current', "চলতি Session: {$session->name}", '📅');

        return response()->json([
            'message' => "{$session->name} এখন চলতি session।",
            'session' => $session->fresh(),
        ]);
    }
}