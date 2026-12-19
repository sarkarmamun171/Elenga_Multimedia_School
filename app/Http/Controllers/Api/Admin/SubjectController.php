<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubjectRequest;
use App\Models\ActivityLog;
use App\Models\Subject;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    // GET /api/admin/subjects?class_id=3
    public function index(Request $request)
    {
        $subjects = Subject::with('schoolClass:id,name')
            ->when($request->filled('class_id'), fn ($q) => $q->where('school_class_id', $request->class_id))
            ->orderBy('school_class_id')
            ->orderBy('name')
            ->get();

        return response()->json(['subjects' => $subjects]);
    }

    public function store(SubjectRequest $request)
    {
        $subject = Subject::create($request->validated());
        ActivityLog::record('subject.created', "নতুন বিষয়: {$subject->name}", '📖');

        return response()->json(['message' => 'বিষয় তৈরি হয়েছে।', 'subject' => $subject], 201);
    }

    public function update(SubjectRequest $request, Subject $subject)
    {
        $subject->update($request->validated());

        return response()->json(['message' => 'বিষয় হালনাগাদ হয়েছে।', 'subject' => $subject]);
    }

    public function destroy(Subject $subject)
    {
        // পরে Result যুক্ত হলে এখানে "নম্বর আছে কি না" শর্ত বসবে
        $subject->delete();

        return response()->json(['message' => 'বিষয় মুছে ফেলা হয়েছে।']);
    }
}