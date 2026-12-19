<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SectionRequest;
use App\Models\ActivityLog;
use App\Models\Section;

class SectionController extends Controller
{
    public function store(SectionRequest $request)
    {
        $section = Section::create($request->validated());
        ActivityLog::record('section.created', "নতুন Section: {$section->schoolClass->name} - {$section->name}", '🏷️');

        return response()->json(['message' => 'Section তৈরি হয়েছে।', 'section' => $section], 201);
    }

    public function update(SectionRequest $request, Section $section)
    {
        $section->update($request->validated());

        return response()->json(['message' => 'Section হালনাগাদ হয়েছে।', 'section' => $section]);
    }

    public function destroy(Section $section)
    {
        // পরে Student যুক্ত হলে এখানে "student আছে কি না" শর্ত বসবে
        $section->delete();

        return response()->json(['message' => 'Section মুছে ফেলা হয়েছে।']);
    }
}