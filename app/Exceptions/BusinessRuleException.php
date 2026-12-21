<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Pelanggaran aturan bisnis (misalnya menghapus data yang masih dipakai).
 * Dibalas sebagai 422 dengan pesan yang bisa ditampilkan ke pengguna.
 */
class BusinessRuleException extends RuntimeException
{
    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'data' => null,
            'message' => $this->getMessage(),
        ], 422);
    }
}
