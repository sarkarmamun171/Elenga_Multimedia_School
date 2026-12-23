<?php

namespace App\Http\Requests;

use App\Models\Exam;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Foundation\Http\FormRequest;

class MarkRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'exam_id'              => 'required|exists:exams,id',
            'school_class_id'      => 'required|exists:school_classes,id',
            'section_id'           => 'required|exists:sections,id',
            'subject_id'           => 'required|exists:subjects,id',
            'records'              => 'required|array|min:1',
            'records.*.student_id' => 'required|integer|exists:students,id',
            'records.*.marks'      => 'nullable|numeric|min:0',
            'records.*.is_absent'  => 'nullable|boolean',
        ];
    }

    // সাধারণ নিয়মে ধরা যায় না, এমন যাচাই
    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->isNotEmpty()) return;

            $exam = Exam::find($this->exam_id);

            if ($exam->is_published) {
                $v->errors()->add('exam_id', 'ফল প্রকাশিত হয়ে গেছে। নম্বর বদলাতে আগে ফল অপ্রকাশিত করুন।');
                return;
            }

            if (!Section::where('id', $this->section_id)->where('school_class_id', $this->school_class_id)->exists()) {
                $v->errors()->add('section_id', 'এই Section নির্বাচিত Class-এর নয়।');
                return;
            }

            if (!Subject::where('id', $this->subject_id)->where('school_class_id', $this->school_class_id)->exists()) {
                $v->errors()->add('subject_id', 'এই বিষয় নির্বাচিত Class-এর নয়।');
                return;
            }

            $ids = collect($this->records)->pluck('student_id')->unique();
            $valid = Student::whereIn('id', $ids)
                ->where('school_class_id', $this->school_class_id)
                ->where('section_id', $this->section_id)
                ->count();
            if ($valid !== $ids->count()) {
                $v->errors()->add('records', 'তালিকায় এমন Student আছে যে এই Class-Section-এর নয়।');
                return;
            }

            // নম্বর পূর্ণমানের বেশি নয়
            foreach ($this->records as $i => $r) {
                if (isset($r['marks']) && $r['marks'] !== '' && (float) $r['marks'] > $exam->full_marks) {
                    $v->errors()->add("records.$i.marks", "নম্বর পূর্ণমান ({$exam->full_marks})-এর বেশি হতে পারে না।");
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'exam_id.required'       => 'পরীক্ষা বেছে নিন।',
            'subject_id.required'    => 'বিষয় বেছে নিন।',
            'records.required'       => 'কমপক্ষে একজনের নম্বর দিন।',
            'records.*.marks.numeric'=> 'নম্বর সংখ্যায় লিখুন।',
            'records.*.marks.min'    => 'নম্বর ঋণাত্মক হতে পারে না।',
        ];
    }
}