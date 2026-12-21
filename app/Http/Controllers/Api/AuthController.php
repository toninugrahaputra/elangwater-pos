<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function __construct(protected ActivityLogService $activityLog)
    {
    }

    /**
     * Keluar dari API: mencabut token yang dipakai request ini.
     * Bila request memakai sesi cookie (SPA), sesi web diakhiri.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->activityLog->record('logout', $user->id, $request->ip());

        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        } elseif ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Berhasil keluar.',
        ]);
    }
}
