<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamRecord;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Program;
use App\Models\StudentBacklog;
use App\Services\NepalGradingService;
use App\Services\SemesterAcademicService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BacklogController extends Controller
{
    public function __construct()
    {
        $this->middleware('teamSAT');
    }

    public function index(Request $req)
    {
        $programId = $req->query('program_id');
        $classId = $req->query('my_class_id');
        $status = $req->query('status');

        $query = StudentBacklog::with(['student', 'studentRecord.section', 'program', 'semester', 'subject', 'originalExam', 'latestExam']);

        if ($programId) {
            $query->where('program_id', $programId);
        }
        if ($classId) {
            $query->where('my_class_id', $classId);
        }
        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $d['backlogs'] = $query->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'registered' THEN 2 WHEN 'cleared' THEN 3 ELSE 4 END")
            ->orderByDesc('id')
            ->get();

        $d['programs'] = Program::orderBy('name')->get();
        $d['semesters'] = MyClass::with('program')->orderBy('program_id')->orderBy('semester_number')->orderBy('name')->get();
        $d['back_exams'] = Exam::whereIn('exam_type', ['back_exam', 'supplementary', 'make_up', 'final'])
            ->orderByDesc('id')
            ->get();

        $d['stats'] = [
            'pending' => StudentBacklog::where('status', 'pending')->count(),
            'registered' => StudentBacklog::where('status', 'registered')->count(),
            'cleared' => StudentBacklog::where('status', 'cleared')->count(),
            'students' => StudentBacklog::whereIn('status', ['pending', 'registered'])->distinct('student_id')->count('student_id'),
        ];

        $d['filters'] = compact('programId', 'classId', 'status');

        return view('pages.support_team.backlogs.index', $d);
    }

    public function registerRetake(Request $req, $id)
    {
        $validated = $req->validate([
            'exam_id' => 'required|exists:exams,id',
        ]);

        $backlog = StudentBacklog::with(['studentRecord', 'subject'])->findOrFail($id);
        $exam = Exam::findOrFail($validated['exam_id']);

        DB::transaction(function () use ($backlog, $exam) {
            $backlog->update([
                'latest_exam_id' => $exam->id,
                'status' => 'registered',
                'remarks' => __('Registered for :exam', ['exam' => $exam->name]),
            ]);

            $examYear = $exam->year ?: Qs::getCurrentSession();
            $sectionId = optional($backlog->studentRecord)->section_id;

            Mark::firstOrCreate(
                [
                    'exam_id' => $exam->id,
                    'student_id' => $backlog->student_id,
                    'subject_id' => $backlog->subject_id,
                    'year' => $examYear,
                ],
                [
                    'my_class_id' => $backlog->my_class_id,
                    'section_id' => $sectionId,
                ]
            );

            ExamRecord::firstOrCreate(
                [
                    'exam_id' => $exam->id,
                    'student_id' => $backlog->student_id,
                    'my_class_id' => $backlog->my_class_id,
                    'year' => $examYear,
                ],
                [
                    'section_id' => $sectionId,
                ]
            );
        });

        return back()->with('flash_success', __('Student registered for backlog retake exam.'));
    }

    public function recordResult(Request $req, $id)
    {
        $validated = $req->validate([
            'exam_id' => 'nullable|exists:exams,id',
            'theory_mark' => 'nullable|numeric|min:0|max:200',
            'practical_mark' => 'nullable|numeric|min:0|max:200',
            'is_absent' => 'nullable|boolean',
        ]);

        $backlog = StudentBacklog::with(['studentRecord', 'subject'])->findOrFail($id);
        $subject = $backlog->subject;
        $scheme = $subject ? $subject->getEffectiveScheme() : ['has_theory' => true, 'has_practical' => false, 'theory_max' => 100, 'theory_pass' => 40, 'practical_max' => 0, 'practical_pass' => 0, 'total_max' => 100, 'total_pass' => 40];

        $exam = !empty($validated['exam_id'])
            ? Exam::findOrFail($validated['exam_id'])
            : ($backlog->latestExam ?: Exam::orderByDesc('id')->first());

        if (!$exam) {
            return back()->with('flash_danger', __('Please create a Backlog / Retake Exam first before recording retake results.'));
        }

        $isAbsent = $req->boolean('is_absent');
        $theoryMark = (!$isAbsent && $scheme['has_theory']) ? (float) ($validated['theory_mark'] ?? 0) : null;
        $practicalMark = (!$isAbsent && $scheme['has_practical']) ? (float) ($validated['practical_mark'] ?? 0) : null;

        if ($theoryMark !== null && $theoryMark > $scheme['theory_max']) {
            return back()->with('flash_danger', __('Theory marks cannot exceed :max.', ['max' => $scheme['theory_max']]));
        }
        if ($practicalMark !== null && $practicalMark > $scheme['practical_max']) {
            return back()->with('flash_danger', __('Practical marks cannot exceed :max.', ['max' => $scheme['practical_max']]));
        }

        $totalMax = $scheme['total_max'] > 0 ? $scheme['total_max'] : 100;
        $total = $isAbsent ? 0.0 : round(($theoryMark ?? 0) + ($practicalMark ?? 0), 2);
        $pct = ($totalMax > 0 && !$isAbsent) ? ($total / $totalMax) * 100 : 0.0;

        $grading = app(NepalGradingService::class);
        $gradeResult = $grading->getGradeAndGpa($pct, $isAbsent, false);

        if (!$isAbsent) {
            $failedTheory = $scheme['has_theory'] && $scheme['theory_pass'] > 0 && (($theoryMark ?? 0) < $scheme['theory_pass']);
            $failedPractical = $scheme['has_practical'] && $scheme['practical_pass'] > 0 && (($practicalMark ?? 0) < $scheme['practical_pass']);
            $failedTotal = $scheme['total_pass'] > 0 && ($total < $scheme['total_pass']);
            if ($failedTheory || $failedPractical || $failedTotal) {
                $gradeResult['grade'] = 'NG';
                $gradeResult['gpa'] = 0.0;
                $gradeResult['remark'] = 'Non-Graded';
                $gradeResult['is_passed'] = false;
            }
        }

        $examYear = $exam->year ?: Qs::getCurrentSession();
        $sectionId = optional($backlog->studentRecord)->section_id;

        DB::transaction(function () use ($backlog, $exam, $examYear, $sectionId, $theoryMark, $practicalMark, $total, $isAbsent, $gradeResult, $scheme) {
            Mark::updateOrCreate(
                [
                    'exam_id' => $exam->id,
                    'student_id' => $backlog->student_id,
                    'subject_id' => $backlog->subject_id,
                    'year' => $examYear,
                ],
                [
                    'my_class_id' => $backlog->my_class_id,
                    'section_id' => $sectionId,
                    't1' => ($scheme['has_practical'] && $practicalMark !== null) ? (int) round($practicalMark) : null,
                    'tca' => ($scheme['has_practical'] && $practicalMark !== null) ? (int) round($practicalMark) : null,
                    'exm' => ($scheme['has_theory'] && $theoryMark !== null) ? (int) round($theoryMark) : null,
                    'theory_mark' => $theoryMark,
                    'practical_mark' => $practicalMark,
                    'total_mark' => $total,
                    'gpa_point' => $gradeResult['gpa'],
                    'grade_name' => $gradeResult['grade'],
                    'is_absent' => $isAbsent,
                    'is_exempt' => false,
                    'is_passed' => $gradeResult['is_passed'],
                    'remarks' => $gradeResult['remark'],
                    'updated_by' => Auth::id(),
                ]
            );

            $isCleared = (bool) $gradeResult['is_passed'] && !$isAbsent && $gradeResult['grade'] !== 'NG';
            $backlog->update([
                'latest_exam_id' => $exam->id,
                'latest_marks' => $total,
                'latest_gpa' => $gradeResult['gpa'],
                'latest_grade' => $gradeResult['grade'],
                'attempt_count' => (int) $backlog->attempt_count + ($backlog->latest_exam_id == $exam->id ? 0 : 1),
                'status' => $isCleared ? 'cleared' : 'pending',
                'cleared_session' => $isCleared ? $examYear : null,
                'cleared_at' => $isCleared ? now() : null,
                'remarks' => $isCleared ? __('Cleared via :exam', ['exam' => $exam->name]) : __('Retake attempted - not cleared'),
            ]);

            $semService = app(SemesterAcademicService::class);
            $metrics = $semService->syncStudentExamMetrics($exam, (int) $backlog->my_class_id, (int) $backlog->student_id, $examYear);

            ExamRecord::updateOrCreate(
                [
                    'exam_id' => $exam->id,
                    'student_id' => $backlog->student_id,
                    'my_class_id' => $backlog->my_class_id,
                    'year' => $examYear,
                ],
                [
                    'section_id' => $sectionId,
                    'gpa' => $metrics['sgpa'],
                    'sgpa' => $metrics['sgpa'],
                    'cgpa' => $metrics['cgpa'],
                    'total_credits' => $metrics['total_credits'],
                    'earned_credits' => $metrics['earned_credits'],
                    'backlog_count' => $metrics['backlog_count'],
                    'grade' => $metrics['grade'],
                    'result_status' => $metrics['result_status'],
                ]
            );
        });

        return back()->with('flash_success', __('Retake result recorded and backlog status updated.'));
    }

    public function syncFromExams()
    {
        $exams = Exam::orderBy('id')->get();
        $semService = app(SemesterAcademicService::class);
        $synced = 0;

        foreach ($exams as $exam) {
            $pairs = Mark::where('exam_id', $exam->id)
                ->select('my_class_id', 'student_id')
                ->distinct()
                ->get();

            foreach ($pairs as $pair) {
                $metrics = $semService->syncStudentExamMetrics($exam, (int) $pair->my_class_id, (int) $pair->student_id, $exam->year);
                ExamRecord::where([
                    'exam_id' => $exam->id,
                    'my_class_id' => $pair->my_class_id,
                    'student_id' => $pair->student_id,
                ])->update([
                    'sgpa' => $metrics['sgpa'],
                    'cgpa' => $metrics['cgpa'],
                    'total_credits' => $metrics['total_credits'],
                    'earned_credits' => $metrics['earned_credits'],
                    'backlog_count' => $metrics['backlog_count'],
                ]);
                $synced++;
            }
        }

        return back()->with('flash_success', __('Synchronized backlog & SGPA/CGPA metrics across :count exam record(s).', ['count' => $synced]));
    }
}
