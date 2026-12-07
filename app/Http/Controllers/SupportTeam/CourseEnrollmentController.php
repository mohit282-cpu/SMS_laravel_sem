<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\MyClass;
use App\Models\StudentCourseEnrollment;
use App\Models\StudentRecord;
use App\Models\Subject;
use Illuminate\Http\Request;

class CourseEnrollmentController extends Controller
{
    public function __construct()
    {
        $this->middleware('teamSA');
    }

    public function index(Request $req)
    {
        $classId = $req->query('my_class_id');
        $session = $req->query('session') ?: Qs::getCurrentSession();

        $d['semesters'] = MyClass::with('program')->orderBy('program_id')->orderBy('semester_number')->orderBy('name')->get();
        $d['selected_class_id'] = $classId;
        $d['session'] = $session;
        $d['students'] = collect();
        $d['courses'] = collect();
        $d['enrollments'] = collect();

        if ($classId) {
            $d['selected_semester'] = MyClass::with('program')->find($classId);
            $d['courses'] = Subject::where('my_class_id', $classId)
                ->orderByDesc('is_elective')
                ->orderBy('course_code')
                ->orderBy('name')
                ->get();

            $d['students'] = StudentRecord::with(['user', 'section'])
                ->where('my_class_id', $classId)
                ->where('grad', 0)
                ->orderBy('roll_no')
                ->get();

            $d['enrollments'] = StudentCourseEnrollment::with(['student', 'subject'])
                ->where('my_class_id', $classId)
                ->where('session', $session)
                ->orderBy('student_id')
                ->get();
        }

        return view('pages.support_team.enrollments.index', $d);
    }

    public function store(Request $req)
    {
        $validated = $req->validate([
            'my_class_id' => 'required|exists:my_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'session' => 'required|string|max:40',
            'enrollment_type' => 'required|in:core,elective,retake,audit',
            'student_record_ids' => 'required|array|min:1',
            'student_record_ids.*' => 'exists:student_records,id',
        ]);

        $subject = Subject::where('id', $validated['subject_id'])
            ->where('my_class_id', $validated['my_class_id'])
            ->first();

        if (!$subject) {
            return back()->with('flash_danger', __('Selected course does not belong to the selected semester.'));
        }

        $count = 0;
        $records = StudentRecord::whereIn('id', $validated['student_record_ids'])->get();

        foreach ($records as $sr) {
            StudentCourseEnrollment::updateOrCreate(
                [
                    'student_id' => $sr->user_id,
                    'my_class_id' => $validated['my_class_id'],
                    'subject_id' => $subject->id,
                    'session' => $validated['session'],
                ],
                [
                    'student_record_id' => $sr->id,
                    'enrollment_type' => $validated['enrollment_type'],
                    'status' => 'enrolled',
                ]
            );
            $count++;
        }

        return back()->with('flash_success', __('Enrolled :count student(s) in :course.', [
            'count' => $count,
            'course' => ($subject->course_code ? $subject->course_code . ' - ' : '') . $subject->name,
        ]));
    }

    public function destroy($id)
    {
        StudentCourseEnrollment::findOrFail($id)->delete();
        return back()->with('flash_success', __('Course enrollment removed.'));
    }
}
