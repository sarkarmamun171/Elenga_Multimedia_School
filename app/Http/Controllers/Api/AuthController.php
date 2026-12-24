<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    // তিন পোর্টালে কোন role ঢুকতে পারবে
    private const PORTALS = [
        'student' => ['student'],
        'staff'   => ['staff'],
        'admin'   => ['admin', 'super_admin'],
    ];

    // Login Check
    public function login(Request $request)
    {
        $request->merge(['login' => $request->input('login', $request->input('email'))]);
        $data = $request->validate([
            'login'    => ['required', 'string'],
            'password' => ['required', 'string'],
            'portal'   => ['nullable', 'in:student,staff,admin'],
        ], [
            'login.required'    => 'ইমেইল বা Student ID দিন।',
            'password.required' => 'পাসওয়ার্ড দিন।',
        ]);

        $login = trim($data['login']);

        // '@' থাকলে ইমেইল, নইলে Student ID
        $user = str_contains($login, '@')
            ? User::where('email', $login)->first()
            : User::whereHas('student', fn ($q) => $q->where('student_code', strtoupper($login)))->first();

        // ইচ্ছাকৃতভাবে একই বার্তা: অ্যাকাউন্ট আছে কি না বাইরে থেকে বোঝা যাবে না
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'ইমেইল/ID বা পাসওয়ার্ড ভুল।'], 422);
        }

        // বন্ধ account login করতে পারবে না
        if (! $user->is_active) {
            return response()->json([
                'message' => 'আপনার account বন্ধ করা হয়েছে। Admin-এর সাথে যোগাযোগ করুন।',
            ], 403);
        }

        if (! empty($data['portal']) && ! in_array($user->role, self::PORTALS[$data['portal']])) {
            return response()->json([
                'message' => 'এই অ্যাকাউন্ট দিয়ে এই পোর্টালে ঢোকা যাবে না। সঠিক ট্যাব বেছে নিন।',
            ], 422);
        }

        ActivityLog::create([
            'user_id'     => $user->id,
            'action'      => 'auth.login',
            'description' => "{$user->name} login করেছে",
            'icon'        => '🔑',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token'   => $token,
            'user'    => $this->userData($user),
        ], 200);
    }

    // Profile and Logout Section
    public function profile(Request $request)
    {
        return response()->json([
            'user' => $this->userData($request->user()),
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout Successful',
        ], 200);
    }

    // পাসওয়ার্ড বদল (প্রথমবার লগইনের পর বাধ্যতামূলক)
    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required' => 'বর্তমান পাসওয়ার্ড দিন।',
            'password.required'         => 'নতুন পাসওয়ার্ড দিন।',
            'password.confirmed'        => 'নতুন পাসওয়ার্ড দুটি মিলছে না।',
            'password.min'              => 'পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।',
            'password.letters'          => 'পাসওয়ার্ডে অন্তত একটি অক্ষর (letter) থাকতে হবে।',
            'password.numbers'          => 'পাসওয়ার্ডে অন্তত একটি সংখ্যা থাকতে হবে।',
        ]);

        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'message' => 'বর্তমান পাসওয়ার্ড ভুল।',
                'errors'  => ['current_password' => ['বর্তমান পাসওয়ার্ড ভুল।']],
            ], 422);
        }

        if (Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'নতুন পাসওয়ার্ড আগেরটির থেকে আলাদা হতে হবে।',
                'errors'  => ['password' => ['নতুন পাসওয়ার্ড আগেরটির থেকে আলাদা হতে হবে।']],
            ], 422);
        }

        $user->update([
            'password'             => Hash::make($data['password']),
            'must_change_password' => false,
        ]);

        // এই ডিভাইস ছাড়া বাকি সব জায়গা থেকে লগআউট
        $user->tokens()
            ->where('id', '!=', $request->user()->currentAccessToken()->id)
            ->delete();

        ActivityLog::record('auth.password', "{$user->name} পাসওয়ার্ড বদলেছে", '🔒');

        return response()->json(['message' => 'পাসওয়ার্ড বদলানো হয়েছে।']);
    }

    private function userData(User $user): array
    {
        return [
            'id'                   => $user->id,
            'name'                 => $user->name,
            'email'                => $user->email,
            'role'                 => $user->role,
            'student_code'         => $user->student?->student_code,
            'must_change_password' => (bool) $user->must_change_password,
        ];
    }
}