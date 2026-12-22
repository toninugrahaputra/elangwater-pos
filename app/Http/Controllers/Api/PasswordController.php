<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;

class PasswordController extends Controller
{
    public function __construct(protected UserService $users)
    {
    }

    public function update(ChangePasswordRequest $request): JsonResponse
    {
        $this->users->changePassword(
            $request->user(),
            $request->validated('current_password'),
            $request->validated('password'),
            $request->ip(),
        );

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Kata sandi berhasil diubah. Perangkat lain akan diminta masuk kembali.',
        ]);
    }
}
