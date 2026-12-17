<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\ActivityLog;

class UserController extends Controller
{
    // GET /api/super-admin/users — তালিকা + search + filter + page
    public function index(Request $request)
    {
        $query = User::query();

        // role filter (যেমন ?role=student)
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        // অবস্থা filter (?status=active বা inactive)
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        // নাম বা email দিয়ে খোঁজা
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // নতুন আগে, ১০ জন করে page
        $users = $query->latest()->paginate(10);

        // role অনুযায়ী মোট সংখ্যা (উপরের কার্ডের জন্য)
        $counts = User::selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return UserResource::collection($users)->additional(['counts' => $counts]);
    }

    // POST /api/super-admin/users — নতুন user
    public function store(StoreUserRequest $request)
    {
        // validated() = শুধু যাচাই-করা data
        $data = $request->validated();

        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => Hash::make($data['password']),
            'role'      => $data['role'],
            'is_active' => true,
        ]);
        ActivityLog::record('user.created', "নতুন {$user->role} account তৈরি: {$user->name}", '➕');

        return response()->json([
            'message' => 'নতুন User সফলভাবে তৈরি হয়েছে।',
            'user'    => new UserResource($user),
        ], 201);
    }

    // PUT /api/super-admin/users/{user} — সম্পাদনা
    public function update(UpdateUserRequest $request, User $user)
    {
        if ($user->role === 'super_admin') {
            return response()->json([
                'message' => 'Super Admin account এখান থেকে পরিবর্তন করা যাবে না।'
            ], 403);
        }

        $data = $request->validated();

        $user->name  = $data['name'];
        $user->email = $data['email'];
        $user->role  = $data['role'];

        // password দিলে তবেই বদলাবে
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();
        ActivityLog::record('user.updated', "{$user->name}-এর তথ্য হালনাগাদ হয়েছে", '✏️');

        return response()->json([
            'message' => 'User-এর তথ্য হালনাগাদ হয়েছে।',
            'user'    => new UserResource($user),
        ]);
    }

    // PATCH /api/super-admin/users/{user}/toggle-status — চালু/বন্ধ
    public function toggleStatus(User $user)
    {
        if ($user->role === 'super_admin') {
            return response()->json([
                'message' => 'Super Admin account বন্ধ করা যাবে না।'
            ], 403);
        }

        $user->is_active = !$user->is_active;
        $user->save();
        ActivityLog::record(
    $user->is_active ? 'user.activated' : 'user.deactivated',
    $user->is_active ? "{$user->name}-এর account চালু করা হয়েছে" : "{$user->name}-এর account বন্ধ করা হয়েছে",
    $user->is_active ? '✅' : '🚫'
);

        // বন্ধ হলে সব token মুছে সাথে সাথে logout
        if (!$user->is_active) {
            $user->tokens()->delete();
        }

        return response()->json([
            'message' => $user->is_active
                ? 'User-এর account চালু করা হয়েছে।'
                : 'User-এর account বন্ধ করা হয়েছে।',
            'user' => new UserResource($user),
        ]);
    }
}