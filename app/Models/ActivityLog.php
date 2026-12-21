<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catatan aktivitas. Tabel ini hanya ditambah, tidak pernah diubah,
 * sehingga tidak memakai kolom updated_at.
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'ip'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
