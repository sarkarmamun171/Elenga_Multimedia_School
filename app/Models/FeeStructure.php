<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeStructure extends Model
{
    protected $fillable = ['academic_session_id', 'school_class_id', 'name', 'amount', 'frequency', 'due_day'];

    public function schoolClass(): BelongsTo { return $this->belongsTo(SchoolClass::class); }
    public function invoices(): HasMany { return $this->hasMany(Invoice::class); }
}