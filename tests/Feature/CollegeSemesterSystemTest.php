<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\ClassType;
use App\Models\Department;
use App\Models\Exam;
use App\Models\ExamRecord;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Program;
use App\Models\Section;
use App\Models\StudentBacklog;
use App\Models\StudentCourseEnrollment;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\User;
use Database\Seeders\CollegeSemesterSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CollegeSemesterSystemTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected string $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('user_type', 'super_admin')->first()
            ?: User::create([
                'name' => 'College Super Admin',
                'email' => 'college_admin_' . uniqid() . '@sms.local',
                'username' => 'college_admin_' . uniqid(),
                'user_type' => 'super_admin',
                'code' => strtoupper(substr(md5(uniqid('', true)), 0, 8)),
                'password' => Hash::make('Secret123!'),
                'photo' => 'global_assets/images/user.png',
            ]);

        $this->session = Qs::getCurrentSession() ?: '2083';
    }

    protected function createStudentInSemester(MyClass $semester, Section $section, ?Program $program = null, string $suffix = ''): StudentRecord
    {
        $uid = uniqid();
        $user = User::create([
            'name' => 'College Student ' . ($suffix ?: $uid),
            'email' => 'cstudent_' . $uid . '@sms.local',
            'username' => 'CS' . substr(md5($uid), 0, 8),
            'user_type' => 'student',
            'code' => strtoupper(substr(md5($uid), 0, 8)),
            'password' => Hash::make('Student@12'),
            'photo' => 'global_assets/images/user.png',
        ]);

        return StudentRecord::create([
            'user_id' => $user->id,
            'my_class_id' => $semester->id,
            'program_id' => $program ? $program->id : $semester->program_id,
            'section_id' => $section->id,
            'adm_no' => '83' . ($semester->code ?: '100') . rand(10, 99) . substr($uid, -2),
            'session' => $this->session,
            'batch_year' => $this->session,
            'current_semester' => $semester->semester_number ?: 1,
            'year_admitted' => $this->session,
            'university_reg_no' => '6-2-0045-' . rand(100, 999) . '-2026',
            'symbol_no' => '8301' . rand(1000, 9999),
            'grad' => 0,
        ]);
    }

    public function test_department_program_and_semester_generation_workflow()
    {
        $ct = ClassType::first() ?: ClassType::create(['name' => 'Science & Technology', 'code' => 'FST']);

        $respDept = $this->actingAs($this->admin)->post(route('departments.store'), [
            'name' => 'Department of Software Engineering',
            'code' => 'SE_' . rand(10, 99),
            'hod_id' => $this->admin->id,
            'description' => 'Software & Computing',
        ]);
        $respDept->assertRedirect();
        $dept = Department::where('name', 'Department of Software Engineering')->firstOrFail();

        $progCode = 'BSE' . rand(10, 99);
        $respProg = $this->actingAs($this->admin)->post(route('programs.store'), [
            'name' => 'Bachelor of Software Engineering',
            'code' => $progCode,
            'class_type_id' => $ct->id,
            'department_id' => $dept->id,
            'degree_level' => 'bachelor',
            'total_semesters' => 4,
            'total_credits' => 64,
            'university_affiliation' => 'Pokhara University',
            'auto_generate_semesters' => 1,
        ]);
        $respProg->assertRedirect();

        $program = Program::where('code', $progCode)->firstOrFail();
        $semesters = MyClass::where('program_id', $program->id)->orderBy('semester_number')->get();
        $this->assertCount(4, $semesters);
        $this->assertEquals("{$progCode} Semester I", $semesters[0]->name);
        $this->assertEquals(1, $semesters[0]->semester_number);
        $this->assertEquals(4, $semesters[3]->semester_number);
        $this->assertTrue(Section::where('my_class_id', $semesters[0]->id)->where('name', 'A')->exists());
    }

    public function test_elective_enrollment_marks_sgpa_cgpa_and_backlog_clearance_flow()
    {
        $ct = ClassType::first() ?: ClassType::create(['name' => 'Science & Technology', 'code' => 'FST']);
        $dept = Department::create(['name' => 'CS Dept ' . uniqid(), 'code' => 'CSD' . rand(100, 999), 'is_active' => true]);
        $program = Program::create([
            'name' => 'Bachelor of IT Test',
            'code' => 'BIT' . rand(100, 999),
            'class_type_id' => $ct->id,
            'department_id' => $dept->id,
            'degree_level' => 'bachelor',
            'total_semesters' => 8,
            'total_credits' => 120,
            'is_active' => true,
        ]);

        $sem1 = MyClass::create([
            'name' => $program->code . ' Semester I',
            'code' => MyClass::generateNextCode(),
            'class_type_id' => $ct->id,
            'program_id' => $program->id,
            'semester_number' => 1,
            'academic_term_type' => 'semester',
        ]);
        $sem2 = MyClass::create([
            'name' => $program->code . ' Semester II',
            'code' => MyClass::generateNextCode(),
            'class_type_id' => $ct->id,
            'program_id' => $program->id,
            'semester_number' => 2,
            'academic_term_type' => 'semester',
        ]);
        $sec1 = Section::create(['name' => 'A', 'my_class_id' => $sem1->id, 'active' => 1]);
        $sec2 = Section::create(['name' => 'A', 'my_class_id' => $sem2->id, 'active' => 1]);

        $coreCourse = Subject::create([
            'name' => 'C Programming',
            'course_code' => 'CSC-101',
            'slug' => 'CPROG',
            'my_class_id' => $sem1->id,
            'department_id' => $dept->id,
            'course_type' => 'core',
            'is_elective' => false,
            'credit_hour' => 4.0,
            'has_theory' => true,
            'has_practical' => false,
            'use_internal_final' => false,
            'theory_max' => 100,
            'theory_pass' => 40,
            'total_max' => 100,
            'total_pass' => 40,
        ]);

        $electiveCourse = Subject::create([
            'name' => 'Digital Humanities Elective',
            'course_code' => 'ELE-102',
            'slug' => 'DHUM',
            'my_class_id' => $sem1->id,
            'department_id' => $dept->id,
            'course_type' => 'elective',
            'is_elective' => true,
            'elective_group' => 'Elective I',
            'credit_hour' => 3.0,
            'has_theory' => true,
            'has_practical' => false,
            'use_internal_final' => false,
            'theory_max' => 100,
            'theory_pass' => 40,
            'total_max' => 100,
            'total_pass' => 40,
        ]);

        $sr1 = $this->createStudentInSemester($sem1, $sec1, $program, 'Alice');
        $sr2 = $this->createStudentInSemester($sem1, $sec1, $program, 'Bob');

        // Enroll only Alice in the elective course
        $enrollResp = $this->actingAs($this->admin)->post(route('enrollments.store'), [
            'my_class_id' => $sem1->id,
            'subject_id' => $electiveCourse->id,
            'session' => $this->session,
            'enrollment_type' => 'elective',
            'student_record_ids' => [$sr1->id],
        ]);
        $enrollResp->assertRedirect();
        $this->assertTrue(StudentCourseEnrollment::where('student_id', $sr1->user_id)->where('subject_id', $electiveCourse->id)->exists());

        $finalExam = Exam::create([
            'name' => 'Sem I End-Semester Final ' . uniqid(),
            'term' => 1,
            'year' => $this->session,
            'exam_type' => 'final',
            'program_id' => $program->id,
            'my_class_id' => $sem1->id,
            'semester_number' => 1,
            'status' => 'published',
        ]);

        // Selecting elective marks should only create Mark for enrolled student Alice
        $this->actingAs($this->admin)->post(route('marks.selector'), [
            'exam_id' => $finalExam->id,
            'my_class_id' => $sem1->id,
            'section_id' => $sec1->id,
            'subject_id' => $electiveCourse->id,
        ])->assertRedirect();

        $this->assertTrue(Mark::where('exam_id', $finalExam->id)->where('student_id', $sr1->user_id)->where('subject_id', $electiveCourse->id)->exists());
        $this->assertFalse(Mark::where('exam_id', $finalExam->id)->where('student_id', $sr2->user_id)->where('subject_id', $electiveCourse->id)->exists());

        // Select core course for both students
        $this->actingAs($this->admin)->post(route('marks.selector'), [
            'exam_id' => $finalExam->id,
            'my_class_id' => $sem1->id,
            'section_id' => $sec1->id,
            'subject_id' => $coreCourse->id,
        ])->assertRedirect();

        $aliceCoreMark = Mark::where(['exam_id' => $finalExam->id, 'student_id' => $sr1->user_id, 'subject_id' => $coreCourse->id])->firstOrFail();
        $bobCoreMark = Mark::where(['exam_id' => $finalExam->id, 'student_id' => $sr2->user_id, 'subject_id' => $coreCourse->id])->firstOrFail();
        $aliceElecMark = Mark::where(['exam_id' => $finalExam->id, 'student_id' => $sr1->user_id, 'subject_id' => $electiveCourse->id])->firstOrFail();

        // Alice passes Elective (85 -> A, 3.6 GPA), fails Core (25 -> NG, 0.0 GPA -> triggers Backlog!)
        $this->actingAs($this->admin)->put(route('marks.update', [$finalExam->id, $sem1->id, $sec1->id, $electiveCourse->id]), [
            'theory_' . $aliceElecMark->id => 85,
        ])->assertOk();

        $this->actingAs($this->admin)->put(route('marks.update', [$finalExam->id, $sem1->id, $sec1->id, $coreCourse->id]), [
            'theory_' . $aliceCoreMark->id => 25,
            'theory_' . $bobCoreMark->id => 92,
        ])->assertOk();

        $aliceBacklog = StudentBacklog::where('student_id', $sr1->user_id)->where('subject_id', $coreCourse->id)->first();
        $this->assertNotNull($aliceBacklog, 'Failed core course must create a pending backlog');
        $this->assertEquals('pending', $aliceBacklog->status);

        $aliceExRec = ExamRecord::where('exam_id', $finalExam->id)->where('student_id', $sr1->user_id)->firstOrFail();
        // SGPA = (3.6*3 + 0*4) / 7 = 10.8 / 7 = 1.54
        $this->assertEquals(1.54, (float) $aliceExRec->sgpa);
        $this->assertEquals(3.0, (float) $aliceExRec->earned_credits);
        $this->assertEquals(1, (int) $aliceExRec->backlog_count);

        // Create Backlog Exam & clear Alice's backlog
        $backExam = Exam::create([
            'name' => 'Backlog Make-Up Exam ' . uniqid(),
            'term' => 2,
            'year' => $this->session,
            'exam_type' => 'back_exam',
            'program_id' => $program->id,
            'status' => 'published',
        ]);

        $this->actingAs($this->admin)->post(route('backlogs.register_retake', $aliceBacklog->id), [
            'exam_id' => $backExam->id,
        ])->assertRedirect();

        $aliceBacklog->refresh();
        $this->assertEquals('registered', $aliceBacklog->status);

        $this->actingAs($this->admin)->post(route('backlogs.record_result', $aliceBacklog->id), [
            'exam_id' => $backExam->id,
            'theory_mark' => 80, // A (3.6 GPA)
        ])->assertRedirect();

        $aliceBacklog->refresh();
        $this->assertEquals('cleared', $aliceBacklog->status);

        // Verify Semester Fee Billing (flat tuition + per-backlog for Bob=0 skipped)
        $billResp = $this->actingAs($this->admin)->post(route('payments.generate_semester_invoices'), [
            'program_id' => $program->id,
            'my_class_id' => $sem1->id,
            'semester_label' => 'Semester I 2083',
            'fee_category' => 'semester_tuition',
            'billing_mode' => 'flat',
            'amount' => 45000,
        ]);
        $billResp->assertRedirect();
        $this->assertTrue(PaymentRecord::where('student_id', $sr1->user_id)->where('balance', 45000)->exists());

        // Promote Alice & Bob from Semester I -> Semester II within the SAME session (Odd -> Even)
        $promoResp = $this->actingAs($this->admin)->post(route('students.promote', [$sem1->id, $sec1->id, $sem2->id, $sec2->id]), [
            'session_mode' => 'same_session',
            'p-' . $sr1->id => 'PB',
            'p-' . $sr2->id => 'P',
        ]);
        $promoResp->assertRedirect();

        $sr1->refresh();
        $this->assertEquals($sem2->id, $sr1->my_class_id);
        $this->assertEquals(2, $sr1->current_semester);
        $this->assertEquals($this->session, $sr1->session);

        // Verify Cumulative Transcript (Alice's CGPA is now 3.60 after clearing retake!)
        $transcriptResp = $this->actingAs($sr1->user)->get(route('marks.transcript', Qs::hash($sr1->user_id)));
        $transcriptResp->assertStatus(200);
        $transcriptResp->assertSee('3.60');
        $transcriptResp->assertSee('Retake Cleared');

        // Student cannot access another student's transcript
        $forbiddenResp = $this->actingAs($sr2->user)->get(route('marks.transcript', Qs::hash($sr1->user_id)));
        $this->assertTrue(in_array($forbiddenResp->status(), [302, 403]));
    }

    public function test_college_semester_seeder_populates_programs_semesters_and_courses()
    {
        $this->seed(CollegeSemesterSeeder::class);

        $dcom = Program::where('code', 'DCOM')->first();
        $this->assertNotNull($dcom);
        $this->assertEquals(6, MyClass::where('program_id', $dcom->id)->count());
        $this->assertTrue(Subject::where('course_code', 'EG1101CT')->exists());
        $this->assertTrue(Department::where('code', 'COMP')->exists());
    }

    public function test_new_college_pages_render_for_super_admin()
    {
        $this->actingAs($this->admin)->get(route('programs.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('departments.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('enrollments.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('backlogs.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('payments.semester_billing'))->assertStatus(200);
    }
}
