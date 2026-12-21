<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffProfile extends Model
{
    protected $fillable = [
        'user_id', 'type', 'designation', 'phone', 'qualification',
        'salary', 'joining_date', 'date_of_birth', 'gender', 'address',
    ];

    protected function casts(): array
    {
        return [
            'joining_date'  => 'date:Y-m-d',
            'date_of_birth' => 'date:Y-m-d',
            'salary'        => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}