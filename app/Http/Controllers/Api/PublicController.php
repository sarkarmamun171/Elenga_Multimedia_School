<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\StaffProfile;
use App\Models\Student;
use Illuminate\Http\Request;

// এখানকার সবকিছু লগইন ছাড়া সবাই দেখতে পারে।
// তাই শুধু যা সত্যিই Public, সেটুকুই পাঠানো হয়, ফোন, বেতন, ইমেইল কখনো নয়।
class PublicController extends Controller
{
    public function school()
    {
        $s = SchoolSetting::current();
        $active = fn ($q) => $q->where('is_active', true);

        return response()->json([
            'school' => $s->only([
                'name', 'address', 'phone', 'email', 'established_year',
                'tagline', 'about_text', 'principal_name', 'principal_message', 'facebook_url',
            ]),
            'session' => AcademicSession::where('is_current', true)->value('name'),
            'stats'   => [
                'students' => Student::whereHas('user', $active)->count(),
                'teachers' => StaffProfile::where('type', 'teacher')->whereHas('user', $active)->count(),
                'classes'  => SchoolClass::count(),
            ],
        ]);
    }

    public function teachers()
    {
        $teachers = StaffProfile::with('user:id,name')
            ->where('type', 'teacher')
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->get()
            ->map(fn ($t) => [
                'id'            => $t->id,
                'name'          => $t->user->name,
                'designation'   => $t->designation,
                'qualification' => $t->qualification,
            ])
            ->sortBy('name')
            ->values();

        return response()->json(['teachers' => $teachers]);
    }

    public function notices(Request $request)
    {
        $limit = min((int) $request->get('limit', 20), 50);

        $notices = Notice::active()
            ->where('audience', 'all')
            ->where('show_on_website', true)
            ->orderByDesc('is_pinned')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn ($n) => [
                'id'         => $n->id,
                'title'      => $n->title,
                'body'       => $n->body,
                'is_pinned'  => $n->is_pinned,
                'created_at' => $n->created_at->toDateString(),
            ]);

        return response()->json(['notices' => $notices]);
    }
}