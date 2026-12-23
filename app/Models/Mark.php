<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mark extends Model
{
    protected $fillable = ['exam_id', 'student_id', 'subject_id', 'marks', 'is_absent', 'entered_by'];

    protected function casts(): array
    {
        return ['is_absent' => 'boolean'];
    }
}