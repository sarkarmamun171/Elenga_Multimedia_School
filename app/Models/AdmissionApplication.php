<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionApplication extends Model
{
    protected $fillable = [
        'application_no', 'student_name', 'date_of_birth', 'gender', 'school_class_id',
        'guardian_name', 'guardian_phone', 'address', 'previous_school',
        'status', 'reject_reason', 'student_id', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date:Y-m-d',
            'reviewed_at'   => 'datetime',
        ];
    }

    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }

    // +880 1712-345678 / 01712 345678 → 01712345678
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if (str_starts_with($digits, '880') && strlen($digits) === 13) {
            $digits = '0' . substr($digits, 3);
        }
        return $digits;
    }

    // ADM-2026-0001, ADM-2026-0002 ... (transaction-এর ভেতরে ডাকতে হবে)
    public static function nextNumber(): string
    {
        $start = 'ADM-' . now()->year . '-';

        $last = static::where('application_no', 'like', $start . '%')
            ->lockForUpdate()
            ->orderByDesc('application_no')
            ->value('application_no');

        $n = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $start . str_pad($n, 4, '0', STR_PAD_LEFT);
    }
}