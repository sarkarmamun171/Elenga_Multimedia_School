<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    protected $fillable = [
        'title', 'body', 'audience', 'school_class_id',
        'is_pinned', 'expires_on', 'created_by',
    ];

    protected $casts = [
        'is_pinned'  => 'boolean',
        'expires_on' => 'date',
        'show_on_website' => 'boolean',
    ];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // মেয়াদ পার হয়নি এমন নোটিশ
    public function scopeActive(Builder $q): Builder
    {
        return $q->where(function ($w) {
            $w->whereNull('expires_on')->orWhere('expires_on', '>=', today());
        });
    }

    // ব্যবহারকারীর role অনুযায়ী যা দেখার অধিকার আছে
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if (in_array($user->role, ['admin', 'super_admin'])) {
            return $q; // Admin সবই দেখে
        }

        if ($user->role === 'staff') {
            return $q->whereIn('audience', ['all', 'staff']);
        }

        // Student: সবাই + Student + নিজের Class
        $classId = $user->student?->school_class_id;

        return $q->where(function ($w) use ($classId) {
            $w->whereIn('audience', ['all', 'student']);
            if ($classId) {
                $w->orWhere(function ($c) use ($classId) {
                    $c->where('audience', 'class')->where('school_class_id', $classId);
                });
            }
        });
    }
}