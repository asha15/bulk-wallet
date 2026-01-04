<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/setup', function () {

    $credentials = [
        'email' => 'admin@admin.com',
        'password' => 'password'
    ];

    $user = User::where('email', $credentials['email'])->first();

    if (!$user) {
        $user = new User();
        $user->user_id = (string) Str::uuid();
        $user->username = 'Admin';
        $user->email = $credentials['email'];
        $user->password = Hash::make($credentials['password']);
        $user->save();
    }

    Auth::login($user);

    return response()->json([
        'admin_token'  => $user->createToken('admin-token', ['create','update','delete'])->plainTextToken,
        'update_token' => $user->createToken('update-token', ['create','update'])->plainTextToken,
        'basic_token'  => $user->createToken('basic-token')->plainTextToken,
        'view_token'   => $user->createToken('view-token', ['view'])->plainTextToken,
    ]);
});
