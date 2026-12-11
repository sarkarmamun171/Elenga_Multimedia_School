<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    // Super Admin শুধু এই role-গুলো তৈরি বা পরিবর্তন করতে পারবে
    private const MANAGEABLE_ROLES = ['admin', 'staff', 'student'];

    /**
     * User তালিকা (search, role filter, status filter, page সহ)
     * GET /api/super-admin/users?search=rafi&role=student&status=active&page=1
     */
    public function index(Request $request)
    {
        $query = User::query()->select(['id', 'name', 'email', 'role', 'is_active', 'created_at']);

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(10);

        // Role অনুযায়ী মোট সংখ্যা (Dashboard-এর কার্ডের জন্য)
        $counts = User::selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return response()->json([
            'users' => $users,
            'counts' => $counts,
        ], 200);
    }

    /**
     * নতুন User তৈরি
     * POST /api/super-admin/users
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::in(self::MANAGEABLE_ROLES)],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'নতুন User সফলভাবে তৈরি হয়েছে।',
            'user' => $user->only(['id', 'name', 'email', 'role', 'is_active']),
        ], 201);
    }

    /**
     * User সম্পাদনা (password খালি রাখলে আগেরটাই থাকবে)
     * PUT /api/super-admin/users/{id}
     */
    public function update(Request $request, User $user)
    {
        if ($user->role === 'super_admin') {
            return response()->json([
                'message' => 'Super Admin account এখান থেকে পরিবর্তন করা যাবে না।'
            ], 403);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'role' => ['required', Rule::in(self::MANAGEABLE_ROLES)],
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->role = $data['role'];

        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return response()->json([
            'message' => 'User-এর তথ্য হালনাগাদ হয়েছে।',
            'user' => $user->only(['id', 'name', 'email', 'role', 'is_active']),
        ], 200);
    }

    /**
     * User চালু/বন্ধ করা
     * PATCH /api/super-admin/users/{id}/toggle-status
     */
    public function toggleStatus(User $user)
    {
        if ($user->role === 'super_admin') {
            return response()->json([
                'message' => 'Super Admin account বন্ধ করা যাবে না।'
            ], 403);
        }

        $user->is_active = !$user->is_active;
        $user->save();

        // বন্ধ করলে সাথে সাথে logout (সব token মুছে ফেলা)
        if (!$user->is_active) {
            $user->tokens()->delete();
        }

        return response()->json([
            'message' => $user->is_active
                ? 'User-এর account চালু করা হয়েছে।'
                : 'User-এর account বন্ধ করা হয়েছে।',
            'user' => $user->only(['id', 'name', 'email', 'role', 'is_active']),
        ], 200);
    }
}