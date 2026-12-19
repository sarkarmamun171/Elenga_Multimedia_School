<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolClassRequest;
use App\Models\ActivityLog;
use App\Models\SchoolClass;

class SchoolClassController extends Controller
{
    // GET /api/admin/classes — section ও subject-এর সংখ্যা সহ
    public function index()
    {
        $classes = SchoolClass::withCount(['sections', 'subjects'])
            ->with('sections:id,school_class_id,name,capacity')
            ->orderBy('numeric_order')
            ->get();

        return response()->json(['classes' => $classes]);
    }

    // POST /api/admin/classes
    public function store(SchoolClassRequest $request)
    {
        $class = SchoolClass::create($request->validated());
        ActivityLog::record('class.created', "নতুন Class: {$class->name}", '📚');

        return response()->json(['message' => 'Class তৈরি হয়েছে।', 'class' => $class], 201);
    }

    // PUT /api/admin/classes/{class}
    public function update(SchoolClassRequest $request, SchoolClass $class)
    {
        $class->update($request->validated());
        ActivityLog::record('class.updated', "Class হালনাগাদ: {$class->name}", '✏️');

        return response()->json(['message' => 'Class হালনাগাদ হয়েছে।', 'class' => $class]);
    }

    // DELETE /api/admin/classes/{class}
    public function destroy(SchoolClass $class)
    {
        // section বা subject থাকলে মোছা যাবে না
        if ($class->sections()->exists() || $class->subjects()->exists()) {
            return response()->json([
                'message' => 'এই Class-এ Section বা Subject আছে। আগে সেগুলো মুছুন।'
            ], 422);
        }

        $name = $class->name;
        $class->delete();
        ActivityLog::record('class.deleted', "Class মুছে ফেলা হয়েছে: {$name}", '🗑️');

        return response()->json(['message' => 'Class মুছে ফেলা হয়েছে।']);
    }
}