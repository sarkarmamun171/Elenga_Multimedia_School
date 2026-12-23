<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    protected $fillable = [
        'academic_session_id', 'name', 'full_marks',
        'start_date', 'end_date', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'start_date'   => 'date:Y-m-d',
            'end_date'     => 'date:Y-m-d',
            'is_published' => 'boolean',
        ];
    }

    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }
}