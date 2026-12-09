<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    use ApiResponse;

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:20',
        ]);

        $currentUser = Auth::guard('api')->user();
        if ($currentUser && !$currentUser->can('register-patient')) {
            return $this->error('??? ???? ?????? ????? ??????', 403);
        }

        $user = User::create($data);
        $user->assignRole('patient');

        $token = Auth::guard('api')->login($user);

        return $this->success([
            'user' => $user,
            'role' => 'patient',
            'token' => $currentUser ? null : $token,
        ], '?? ????? ???? ?????? ?????', 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (!$token = Auth::guard('api')->attempt($credentials)) {
            return $this->error('?????? ?????????? ?? ???? ?????? ??? ?????', 401);
        }

        $user = Auth::guard('api')->user();

        return $this->success([
            'token' => $token,
            'token_type' => 'bearer',
            'user' => $user,
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ], '?? ????? ?????? ?????');
    }

    public function me()
    {
        $user = Auth::guard('api')->user();
        return $this->success([
            'user' => $user,
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ]);
    }

    public function logout()
    {
        Auth::guard('api')->logout();
        return $this->success(null, '?? ????? ?????? ?????');
    }
}
