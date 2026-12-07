<?php

namespace App\Services;

use App\Helpers\Qs;
use App\Models\Exam;
use App\Models\ExamRecord;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\StudentBacklog;
use App\Models\StudentCourseEnrollment;
use App\Models\StudentRecord;
use App\Models\Subject;
use Illuminate\Support\Collection;

class SemesterAcademicService
{
    public const COLLEGE_EXAM_TYPES = [
        'internal' => 'Internal Assessment / Mid-Term',
        'final' => 'End-Semester Final Exam',
        'practical' => 'Practical / Lab Viva',
        'pre_board' => 'Pre-Board / Model Exam',
        'back_exam' => 'Backlog / Make-up Exam',
    ];

    protected NepalGradingService $grading;

    public function __construct(?NepalGradingService $grading = null)
    {
        $this->grading = $grading ?: app(NepalGradingService::class);
    }

    /**
     * Synchronize student backlogs and compute SGPA/CGPA/credits for a student's exam record.
     */
    public function syncStudentExamMetrics(Exam $exam, int $classId, int $studentId, ?string $year = null): array
    {
        $examYear = $year ?: ($exam->year ?: Qs::getCurrentSession());
        $sr = StudentRecord::where('user_id', $studentId)->first();

        $marks = Mark::with('subject')
            ->where('exam_id', $exam->id)
            ->where('student_id', $studentId)
            ->where('year', $examYear)
            ->get();

        $isBackExam = in_array($exam->exam_type, ['back_exam', 'supplementary', 'make_up'], true);

        $subjectRecords = [];
        $totalCredits = 0.0;
        $earnedCredits = 0.0;
        $examBacklogCount = 0;

        foreach ($marks as $mk) {
            $credit = (float) ($mk->subject ? ($mk->subject->credit_hour ?: 3.0) : 3.0);
            $isExempt = (bool) $mk->is_exempt;
            $isAbsent = (bool) $mk->is_absent;
            $isPassed = (bool) $mk->is_passed && !$isAbsent && ($mk->grade_name !== 'NG');

            $subjectRecords[] = [
                'gpa' => (float) ($mk->gpa_point ?? 0.0),
                'credit_hour' => $credit,
                'is_absent' => $isAbsent,
                'is_exempt' => $isExempt,
                'is_passed' => $isPassed,
            ];

            if (!$isExempt) {
                $totalCredits += $credit;
                if ($isPassed) {
                    $earnedCredits += $credit;
                } else {
                    $examBacklogCount++;
                }
            }

            // Backlog synchronization
            if ($sr && $mk->subject_id) {
                $this->syncSubjectBacklog($sr, $exam, $mk, $examYear, $isBackExam, $isPassed);
            }
        }

        $overall = $this->grading->calculateOverallResult($subjectRecords);
        $sgpa = $overall['gpa'];
        $cgpaSummary = $this->calculateCumulativeCgpa($studentId);

        $pendingBacklogsTotal = StudentBacklog::where('student_id', $studentId)
            ->whereIn('status', ['pending', 'registered'])
            ->count();

        return [
            'gpa' => $sgpa,
            'sgpa' => $sgpa,
            'cgpa' => $cgpaSummary['cgpa'],
            'total_credits' => round($totalCredits, 2),
            'earned_credits' => round($earnedCredits, 2),
            'backlog_count' => $pendingBacklogsTotal > 0 ? $pendingBacklogsTotal : $examBacklogCount,
            'grade' => $overall['overall_grade'],
            'result_status' => $overall['result_status'],
        ];
    }

    /**
     * Create, update, or clear a StudentBacklog record for a specific mark entry.
     */
    protected function syncSubjectBacklog(
        StudentRecord $sr,
        Exam $exam,
        Mark $mk,
        string $examYear,
        bool $isBackExam,
        bool $isPassed
    ): void {
        if ($mk->is_exempt) {
            return;
        }

        if ($isBackExam) {
            $existing = StudentBacklog::where('student_id', $sr->user_id)
                ->where('subject_id', $mk->subject_id)
                ->whereIn('status', ['pending', 'registered', 'failed_again'])
                ->orderByDesc('id')
                ->first();

            if ($existing) {
                $updates = [
                    'latest_exam_id' => $exam->id,
                    'latest_marks' => $mk->total_mark,
                    'latest_gpa' => $mk->gpa_point,
                    'latest_grade' => $mk->grade_name,
                ];

                if ($isPassed) {
                    $updates['status'] = 'cleared';
                    $updates['cleared_session'] = $examYear;
                    $updates['cleared_at'] = now();
                    $updates['remarks'] = __('Cleared via :exam', ['exam' => $exam->name]);
                } else {
                    if ((int) $existing->latest_exam_id !== (int) $exam->id) {
                        $updates['attempt_count'] = ((int) $existing->attempt_count) + 1;
                    }
                    $updates['status'] = 'pending';
                    $updates['cleared_session'] = null;
                    $updates['cleared_at'] = null;
                }

                $existing->update($updates);
            }
            return;
        }

        // Regular semester exam
        $backlog = StudentBacklog::where('student_id', $sr->user_id)
            ->where('my_class_id', $mk->my_class_id)
            ->where('subject_id', $mk->subject_id)
            ->where('original_session', $examYear)
            ->first();

        if (!$isPassed) {
            $payload = [
                'student_record_id' => $sr->id,
                'program_id' => $sr->program_id ?: optional($mk->my_class)->program_id,
                'original_exam_id' => $exam->id,
                'latest_exam_id' => $exam->id,
                'latest_marks' => $mk->total_mark,
                'latest_gpa' => $mk->gpa_point,
                'latest_grade' => $mk->grade_name,
                'status' => 'pending',
                'cleared_session' => null,
                'cleared_at' => null,
            ];

            if ($backlog) {
                $backlog->update($payload);
            } else {
                StudentBacklog::create(array_merge($payload, [
                    'student_id' => $sr->user_id,
                    'my_class_id' => $mk->my_class_id,
                    'subject_id' => $mk->subject_id,
                    'original_session' => $examYear,
                    'attempt_count' => 1,
                ]));
            }
        } elseif ($backlog && in_array($backlog->status, ['pending', 'registered'], true)) {
            // Marks were corrected in the same exam to passing
            $backlog->update([
                'latest_exam_id' => $exam->id,
                'latest_marks' => $mk->total_mark,
                'latest_gpa' => $mk->gpa_point,
                'latest_grade' => $mk->grade_name,
                'status' => 'cleared',
                'cleared_session' => $examYear,
                'cleared_at' => now(),
                'remarks' => __('Resolved in regular exam evaluation'),
            ]);
        }
    }

    /**
     * Calculate cumulative CGPA across all semesters for a student, resolving best
     * grade per subject so cleared retakes replace earlier NG attempts.
     */
    public function calculateCumulativeCgpa(int $studentId): array
    {
        $marks = Mark::with(['subject', 'exam'])
            ->where('student_id', $studentId)
            ->orderBy('id')
            ->get();

        if ($marks->isEmpty()) {
            return [
                'cgpa' => 0.0,
                'overall_grade' => 'NG',
                'total_credits_attempted' => 0.0,
                'total_credits_earned' => 0.0,
                'courses_count' => 0,
            ];
        }

        // Group by subject_id and select the best/latest authoritative attempt
        $bestBySubject = [];
        foreach ($marks as $mk) {
            if ($mk->is_exempt) {
                continue;
            }
            $sid = (int) $mk->subject_id;
            $gpa = (float) ($mk->gpa_point ?? 0.0);
            $passed = (bool) $mk->is_passed && !$mk->is_absent && ($mk->grade_name !== 'NG');

            if (!isset($bestBySubject[$sid])) {
                $bestBySubject[$sid] = ['mark' => $mk, 'gpa' => $gpa, 'passed' => $passed];
            } else {
                $prev = $bestBySubject[$sid];
                // Prefer passed over failed, or higher GPA
                if (($passed && !$prev['passed']) || ($passed === $prev['passed'] && $gpa >= $prev['gpa'])) {
                    $bestBySubject[$sid] = ['mark' => $mk, 'gpa' => $gpa, 'passed' => $passed];
                }
            }
        }

        $totalWeighted = 0.0;
        $totalAttempted = 0.0;
        $totalEarned = 0.0;

        foreach ($bestBySubject as $entry) {
            /** @var Mark $mk */
            $mk = $entry['mark'];
            $credit = (float) ($mk->subject ? ($mk->subject->credit_hour ?: 3.0) : 3.0);
            $totalAttempted += $credit;
            $totalWeighted += ($entry['gpa'] * $credit);
            if ($entry['passed']) {
                $totalEarned += $credit;
            }
        }

        $cgpa = $totalAttempted > 0 ? round($totalWeighted / $totalAttempted, 2) : 0.0;

        return [
            'cgpa' => $cgpa,
            'overall_grade' => $this->grading->gpaToGrade($cgpa),
            'total_credits_attempted' => round($totalAttempted, 2),
            'total_credits_earned' => round($totalEarned, 2),
            'courses_count' => count($bestBySubject),
        ];
    }

    /**
     * Build complete multi-semester academic transcript for a student.
     */
    public function getStudentTranscriptData(int $studentId, bool $publishedOnly = false): array
    {
        $sr = StudentRecord::with(['user', 'my_class.program', 'program.department', 'section'])
            ->where('user_id', $studentId)
            ->first();

        $marksQuery = Mark::with(['subject', 'exam', 'my_class.program'])
            ->where('student_id', $studentId)
            ->orderBy('my_class_id')
            ->orderBy('exam_id')
            ->orderBy('subject_id');

        if ($publishedOnly) {
            $marksQuery->whereHas('exam', fn ($q) => $q->where('status', 'published'));
        }

        $allMarks = $marksQuery->get();

        // Separate regular semester marks vs back-exam marks
        $regularMarks = $allMarks->filter(fn (Mark $m) => !in_array(optional($m->exam)->exam_type, ['back_exam', 'supplementary', 'make_up'], true));
        $retakeMarks = $allMarks->filter(fn (Mark $m) => in_array(optional($m->exam)->exam_type, ['back_exam', 'supplementary', 'make_up'], true));

        $retakesBySubject = $retakeMarks->groupBy('subject_id');

        // Group regular marks by semester (my_class_id) + year
        $grouped = $regularMarks->groupBy(fn (Mark $m) => $m->my_class_id . '|' . $m->year);

        $semesters = collect();
        foreach ($grouped as $key => $semMarks) {
            /** @var Mark $first */
            $first = $semMarks->first();
            $semester = $first->my_class;

            // Choose the primary final/terminal exam in this semester group (or latest exam)
            $examsInGroup = $semMarks->pluck('exam')->filter()->unique('id');
            $primaryExam = $examsInGroup->firstWhere('exam_type', 'final')
                ?? $examsInGroup->sortByDesc('id')->first();

            // Deduplicate per subject using primaryExam if multiple exams exist in the same semester
            $courseRows = collect();
            foreach ($semMarks->groupBy('subject_id') as $subjectId => $subMarks) {
                $chosen = $primaryExam
                    ? ($subMarks->firstWhere('exam_id', $primaryExam->id) ?: $subMarks->sortByDesc('id')->first())
                    : $subMarks->sortByDesc('id')->first();

                // Check if cleared via retake
                $bestRetake = null;
                if ($retakesBySubject->has($subjectId)) {
                    $bestRetake = $retakesBySubject->get($subjectId)
                        ->sortByDesc(fn (Mark $rm) => [$rm->is_passed ? 1 : 0, (float) ($rm->gpa_point ?? 0)])
                        ->first();
                }

                $effectiveMark = $chosen;
                $clearedViaRetake = false;
                if ($bestRetake && (!$chosen->is_passed || $chosen->grade_name === 'NG' || (float) $bestRetake->gpa_point > (float) $chosen->gpa_point)) {
                    if ($bestRetake->is_passed && !$chosen->is_passed) {
                        $clearedViaRetake = true;
                    }
                    $effectiveMark = $bestRetake;
                }

                $subject = $effectiveMark->subject ?: $chosen->subject;
                $credit = (float) ($subject ? ($subject->credit_hour ?: 3.0) : 3.0);
                $fullMark = (float) ($subject ? ($subject->total_max ?: (($subject->theory_max ?? 0) + ($subject->practical_max ?? 0)) ?: 100) : 100);
                $isPassed = (bool) $effectiveMark->is_passed && !$effectiveMark->is_absent && ($effectiveMark->grade_name !== 'NG');

                $courseRows->push([
                    'subject' => $subject,
                    'course_code' => $subject->course_code ?? strtoupper(substr((string) ($subject->slug ?? $subject->name ?? 'CRS'), 0, 8)),
                    'course_title' => $subject->name ?? __('Course'),
                    'course_type' => $subject->course_type ?? 'core',
                    'credit_hour' => $credit,
                    'full_mark' => $fullMark,
                    'theory_internal' => $effectiveMark->theory_internal_mark,
                    'theory_final' => $effectiveMark->theory_final_mark,
                    'theory_mark' => $effectiveMark->theory_mark,
                    'practical_mark' => $effectiveMark->practical_mark,
                    'total_mark' => $effectiveMark->total_mark,
                    'gpa_point' => (float) ($effectiveMark->gpa_point ?? 0.0),
                    'grade_name' => $effectiveMark->grade_name ?: 'NG',
                    'is_absent' => (bool) $effectiveMark->is_absent,
                    'is_exempt' => (bool) $effectiveMark->is_exempt,
                    'is_passed' => $isPassed,
                    'cleared_via_retake' => $clearedViaRetake,
                    'exam_name' => optional($effectiveMark->exam)->name,
                ]);
            }

            $semSubjectRecords = $courseRows->map(fn ($r) => [
                'gpa' => $r['gpa_point'],
                'credit_hour' => $r['credit_hour'],
                'is_absent' => $r['is_absent'],
                'is_exempt' => $r['is_exempt'],
                'is_passed' => $r['is_passed'],
            ])->all();

            $semOverall = $this->grading->calculateOverallResult($semSubjectRecords);
            $semCreditsAttempted = $courseRows->where('is_exempt', false)->sum('credit_hour');
            $semCreditsEarned = $courseRows->where('is_exempt', false)->where('is_passed', true)->sum('credit_hour');
            $semFailedCount = $courseRows->where('is_exempt', false)->where('is_passed', false)->count();
            $semFullMarks = $courseRows->where('is_exempt', false)->sum('full_mark');
            $semObtainedMarks = $courseRows->where('is_exempt', false)->sum(fn ($r) => (float) ($r['total_mark'] ?? 0));
            $semPercentage = $semFullMarks > 0 ? round(($semObtainedMarks / $semFullMarks) * 100, 2) : 0.0;

            $semesters->push([
                'semester' => $semester,
                'semester_name' => $semester->name ?? __('Semester'),
                'semester_number' => $semester->semester_number ?? 99,
                'program_name' => optional(optional($semester)->program)->name,
                'session' => $first->year,
                'exam_name' => optional($primaryExam)->name,
                'courses' => $courseRows->values(),
                'sgpa' => $semOverall['gpa'],
                'grade' => $semOverall['overall_grade'],
                'full_marks' => round($semFullMarks, 2),
                'obtained_marks' => round($semObtainedMarks, 2),
                'percentage' => $semPercentage,
                'division' => $this->resolveCtevtDivision($semPercentage, $semFailedCount > 0),
                'result_status' => $semFailedCount > 0 ? 'BACKLOG (' . $semFailedCount . ')' : $semOverall['result_status'],
                'credits_attempted' => round($semCreditsAttempted, 2),
                'credits_earned' => round($semCreditsEarned, 2),
                'failed_count' => $semFailedCount,
            ]);
        }

        $semesters = $semesters->sortBy(fn ($s) => [$s['semester_number'], $s['session']])->values();

        $cgpaSummary = $this->calculateCumulativeCgpa($studentId);
        $backlogs = StudentBacklog::with(['subject', 'semester', 'originalExam', 'latestExam'])
            ->where('student_id', $studentId)
            ->orderByDesc('id')
            ->get();

        $pendingBacklogsCount = $backlogs->whereIn('status', ['pending', 'registered'])->count();
        $clearedBacklogsCount = $backlogs->where('status', 'cleared')->count();
        $grandFullMarks = $semesters->sum('full_marks');
        $grandObtainedMarks = $semesters->sum('obtained_marks');
        $overallPercentage = $grandFullMarks > 0 ? round(($grandObtainedMarks / $grandFullMarks) * 100, 2) : 0.0;

        return [
            'student_record' => $sr,
            'semesters' => $semesters,
            'cgpa' => $cgpaSummary['cgpa'],
            'overall_grade' => $cgpaSummary['overall_grade'],
            'overall_percentage' => $overallPercentage,
            'division' => $this->resolveCtevtDivision($overallPercentage, $pendingBacklogsCount > 0),
            'total_credits_attempted' => $cgpaSummary['total_credits_attempted'],
            'total_credits_earned' => $cgpaSummary['total_credits_earned'],
            'backlogs' => $backlogs,
            'pending_backlogs_count' => $pendingBacklogsCount,
            'cleared_backlogs_count' => $clearedBacklogsCount,
            'standing' => $this->resolveAcademicStanding($cgpaSummary['cgpa'], $pendingBacklogsCount),
        ];
    }

    public function resolveCtevtDivision(float $percentage, bool $hasBacklog = false): string
    {
        if ($hasBacklog) {
            return __('Withheld / Pending Back Paper');
        }
        if ($percentage >= 80.0) {
            return __('Distinction');
        }
        if ($percentage >= 65.0) {
            return __('First Division');
        }
        if ($percentage >= 50.0) {
            return __('Second Division');
        }
        if ($percentage >= 40.0) {
            return __('Pass Division');
        }
        return $percentage > 0 ? __('Fail / Back') : __('In Progress');
    }

    public function resolveAcademicStanding(float $cgpa, int $pendingBacklogs): string
    {
        if ($pendingBacklogs > 0) {
            return __('Promoted / Active with :count Pending Backlog(s)', ['count' => $pendingBacklogs]);
        }
        if ($cgpa >= 3.70) {
            return __('First Division with Distinction');
        }
        if ($cgpa >= 3.00) {
            return __('First Division');
        }
        if ($cgpa >= 2.00) {
            return __('Good Standing');
        }
        return $cgpa > 0 ? __('Academic Probation') : __('In Progress');
    }

    /**
     * Get courses a student is eligible for in a given semester/session.
     * Core/Lab/Project courses apply to all students unless explicitly dropped;
     * Elective courses apply to enrolled students (or all if no enrollment filters exist).
     */
    public function getSemesterCoursesForStudent(int $studentId, int $classId, ?string $session = null): Collection
    {
        $session = $session ?: Qs::getCurrentSession();
        $allCourses = Subject::where('my_class_id', $classId)->orderBy('course_code')->orderBy('name')->get();

        $enrollments = StudentCourseEnrollment::where('student_id', $studentId)
            ->where('my_class_id', $classId)
            ->where('session', $session)
            ->get()
            ->keyBy('subject_id');

        if ($enrollments->isEmpty()) {
            return $allCourses;
        }

        return $allCourses->filter(function (Subject $course) use ($enrollments) {
            $enrollment = $enrollments->get($course->id);
            if ($enrollment) {
                return $enrollment->status !== 'dropped';
            }
            return !$course->is_elective && $course->course_type !== 'elective';
        })->values();
    }
}
