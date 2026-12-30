<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    protected $fillable = [
        'name', 'address', 'phone', 'email', 'established_year',
        'school_code', 'tagline', 'about_text',
        'principal_name', 'principal_message', 'facebook_url','show_results_on_website',
    ];

    // একটাই সারি: না থাকলে নিজে তৈরি করে দেয়
    public static function current(): self
    {
        return static::firstOrCreate([], ['name' => 'Elenga Multimedia School']);
    }
}