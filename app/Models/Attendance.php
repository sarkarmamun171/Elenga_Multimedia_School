<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'student_id', 'school_class_id', 'section_id',
        'date', 'status', 'note', 'taken_by',
    ];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d'];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}