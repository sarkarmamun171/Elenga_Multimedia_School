<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $fillable = [
        'user_id', 'school_class_id', 'section_id', 'academic_session_id',
        'roll', 'guardian_name', 'guardian_phone',
        'date_of_birth', 'gender', 'address', 'admission_date','student_code',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth'  => 'date:Y-m-d',
            'admission_date' => 'date:Y-m-d',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class); }
    public function section(): BelongsTo { return $this->belongsTo(Section::class); }
    public function session(): BelongsTo { return $this->belongsTo(AcademicSession::class, 'academic_session_id'); }

    public function invoices(): HasMany
        {
            return $this->hasMany(Invoice::class);
        }
}

