<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request) {
        $request->validate([
             'name' => 'required|string|max:255',
             'email' => 'required|email|unique:users,email',
             'password' => 'required|min:8',
        ]);

            $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        return response()->json([
                'message' => 'Registration successful',
                'user' => $user,
        ],201);
    }
//Login Check
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();
            if (!$user) {
        return response()->json([
            'message' => 'Invalid email or password'
        ], 401);
    }
            if (!Hash::check($request->password, $user->password)) {
        return response()->json([
            'message' => 'Invalid email or password'
        ], 401);
    }

       // ===== নতুন: বন্ধ account login করতে পারবে না =====
       if (!$user->is_active) {
        return response()->json([
            'message' => 'আপনার account বন্ধ করা হয়েছে। Admin-এর সাথে যোগাযোগ করুন।'
        ], 403);
    }
    \App\Models\ActivityLog::create([
    'user_id' => $user->id, 'action' => 'auth.login',
    'description' => "{$user->name} login করেছে", 'icon' => '🔑',
]);
       // ====================================================

       $token = $user->createToken('auth_token')->plainTextToken;
                return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ], 200);
    }


    //Profile and Logout Section
    public function profile(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ]
        ], 200);
    }

    public function logout(Request $request){
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message'=>'Logout Seccessful'
        ],201);
    }

 

}
