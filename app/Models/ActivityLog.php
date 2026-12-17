<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'description', 'icon'];

    // কে করেছে: $log->user->name
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // এক লাইনে log লেখার shortcut: ActivityLog::record(...)
    public static function record(string $action, string $description, string $icon = '📝'): void
    {
        static::create([
            'user_id'     => auth()->id(),
            'action'      => $action,
            'description' => $description,
            'icon'        => $icon,
        ]);
    }
}