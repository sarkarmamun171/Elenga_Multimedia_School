<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StaffRequest;
use App\Models\ActivityLog;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    // API-র চেহারা এক জায়গায়
    private function format(StaffProfile $s): array
    {
        return [
            'id'            => $s->id,
            'user_id'       => $s->user_id,
            'name'          => $s->user->name,
            'email'         => $s->user->email,
            'is_active'     => $s->user->is_active,
            'type'          => $s->type,
            'designation'   => $s->designation,
            'phone'         => $s->phone,
            'qualification' => $s->qualification,
            'salary'        => $s->salary,
            'joining_date'  => $s->joining_date->format('Y-m-d'),
            'date_of_birth' => $s->date_of_birth?->format('Y-m-d'),
            'gender'        => $s->gender,
            'address'       => $s->address,
        ];
    }

    // GET /api/admin/staff?search=&type=&page=
    public function index(Request $request)
    {
        $page = StaffProfile::with('user:id,name,email,is_active')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(function ($w) use ($s) {
                    $w->where('designation', 'like', "%{$s}%")
                      ->orWhere('phone', 'like', "%{$s}%")
                      ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")
                                                         ->orWhere('email', 'like', "%{$s}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->through(fn ($s) => $this->format($s));

        return response()->json([
            'staff' => $page->items(),
            'meta'  => [
                'current_page' => $page->currentPage(),
                'last_page'    => $page->lastPage(),
                'total'        => $page->total(),
            ],
        ]);
    }

    // POST /api/admin/staff
    public function store(StaffRequest $request)
    {
        $data = $request->validated();

        $profile = DB::transaction(function () use ($data) {
            $user = User::create([
                'name'      => $data['name'],
                'email'     => $data['email'],
                'password'  => Hash::make($data['password']),
                'role'      => 'staff',
                'is_active' => true,
            ]);

            return StaffProfile::create([
                'user_id'       => $user->id,
                'type'          => $data['type'],
                'designation'   => $data['designation'],
                'phone'         => $data['phone'],
                'qualification' => $data['qualification'] ?? null,
                'salary'        => $data['salary'] ?? null,
                'joining_date'  => $data['joining_date'],
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender'        => $data['gender'] ?? null,
                'address'       => $data['address'] ?? null,
            ]);
        });

        $profile->load('user');
        ActivityLog::record('staff.created', "নতুন কর্মী: {$profile->user->name} ({$profile->designation})", '🧑‍💼');

        return response()->json([
            'message' => 'কর্মী যুক্ত হয়েছে।',
            'staff'   => $this->format($profile),
        ], 201);
    }

    // PUT /api/admin/staff/{staff}
    public function update(StaffRequest $request, StaffProfile $staff)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $staff) {
            $staff->user->name  = $data['name'];
            $staff->user->email = $data['email'];
            if (!empty($data['password'])) {
                $staff->user->password = Hash::make($data['password']);
            }
            $staff->user->save();

            $staff->update([
                'type'          => $data['type'],
                'designation'   => $data['designation'],
                'phone'         => $data['phone'],
                'qualification' => $data['qualification'] ?? null,
                'salary'        => $data['salary'] ?? null,
                'joining_date'  => $data['joining_date'],
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender'        => $data['gender'] ?? null,
                'address'       => $data['address'] ?? null,
            ]);
        });

        $staff->refresh()->load('user');
        ActivityLog::record('staff.updated', "কর্মীর তথ্য হালনাগাদ: {$staff->user->name}", '✏️');

        return response()->json([
            'message' => 'কর্মীর তথ্য হালনাগাদ হয়েছে।',
            'staff'   => $this->format($staff),
        ]);
    }

    // PATCH /api/admin/staff/{staff}/toggle-status
    public function toggleStatus(StaffProfile $staff)
    {
        $user = $staff->user;
        $user->is_active = !$user->is_active;
        $user->save();

        if (!$user->is_active) {
            $user->tokens()->delete();
        }

        ActivityLog::record(
            $user->is_active ? 'staff.activated' : 'staff.deactivated',
            $user->is_active ? "{$user->name} আবার চালু" : "{$user->name}-এর account বন্ধ",
            $user->is_active ? '✅' : '🚫'
        );

        return response()->json([
            'message'   => $user->is_active ? 'কর্মী চালু করা হয়েছে।' : 'কর্মীর account বন্ধ করা হয়েছে।',
            'is_active' => $user->is_active,
        ]);
    }
}