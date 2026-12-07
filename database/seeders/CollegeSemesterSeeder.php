<?php

namespace Database\Seeders;

use App\Helpers\Qs;
use App\Models\ClassType;
use App\Models\Curriculum;
use App\Models\CurriculumSubject;
use App\Models\Department;
use App\Models\Exam;
use App\Models\ExamRecord;
use App\Models\Grade;
use App\Models\GradingScale;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\NepalEducationLevel;
use App\Models\Notice;
use App\Models\Program;
use App\Models\SchoolProfile;
use App\Models\Section;
use App\Models\Setting;
use App\Models\StudentCourseEnrollment;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Services\NepalGradingService;
use App\Services\SemesterAcademicService;
use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CollegeSemesterSeeder extends Seeder
{
    public function run(): void
    {
        $fst = ClassType::updateOrCreate(['code' => 'FST'], ['name' => 'Faculty of Science & Technology']);
        $fom = ClassType::updateOrCreate(['code' => 'FOM'], ['name' => 'Faculty of Management']);
        $fohss = ClassType::updateOrCreate(['code' => 'FOHSS'], ['name' => 'Faculty of Humanities & Social Sciences']);

        $deptCsit = Department::firstOrCreate(
            ['code' => 'CSIT'],
            ['name' => 'Department of Computer Science & IT', 'description' => 'Computing, Software Engineering, and Information Technology', 'is_active' => true]
        );
        $deptMgt = Department::firstOrCreate(
            ['code' => 'MGT'],
            ['name' => 'Department of Management Studies', 'description' => 'Business Administration, Finance, and Marketing', 'is_active' => true]
        );
        $deptGen = Department::firstOrCreate(
            ['code' => 'GEN'],
            ['name' => 'Department of General & Applied Sciences', 'description' => 'Mathematics, Languages, and Social Sciences', 'is_active' => true]
        );

        $programsSpec = [
            [
                'code' => 'BCA',
                'name' => 'Bachelor of Computer Application',
                'class_type_id' => $fohss->id,
                'department_id' => $deptCsit->id,
                'degree_level' => 'bachelor',
                'total_semesters' => 8,
                'total_credits' => 126.00,
                'university_affiliation' => 'Tribhuvan University (FOHSS)',
                'description' => 'Four-year eight-semester undergraduate IT & application development degree.',
            ],
            [
                'code' => 'BBA',
                'name' => 'Bachelor of Business Administration',
                'class_type_id' => $fom->id,
                'department_id' => $deptMgt->id,
                'degree_level' => 'bachelor',
                'total_semesters' => 8,
                'total_credits' => 120.00,
                'university_affiliation' => 'Tribhuvan University (FOM)',
                'description' => 'Four-year eight-semester management and corporate leadership degree.',
            ],
            [
                'code' => 'CSIT',
                'name' => 'B.Sc. Computer Science & Information Technology',
                'class_type_id' => $fst->id,
                'department_id' => $deptCsit->id,
                'degree_level' => 'bachelor',
                'total_semesters' => 8,
                'total_credits' => 126.00,
                'university_affiliation' => 'Tribhuvan University (IOST)',
                'description' => 'Four-year eight-semester computer science and research degree.',
            ],
        ];

        $programs = [];
        foreach ($programsSpec as $spec) {
            $prog = Program::updateOrCreate(['code' => $spec['code']], $spec + ['is_active' => true]);
            $programs[$spec['code']] = $prog;

            for ($sem = 1; $sem <= (int) $prog->total_semesters; $sem++) {
                $roman = Program::romanSemester($sem);
                $semName = "{$prog->code} Semester {$roman}";
                $mc = MyClass::firstOrCreate(
                    ['class_type_id' => $prog->class_type_id, 'name' => $semName],
                    [
                        'code' => MyClass::generateNextCode(),
                        'program_id' => $prog->id,
                        'semester_number' => $sem,
                        'academic_term_type' => 'semester',
                    ]
                );

                if (empty($mc->program_id)) {
                    $mc->update([
                        'program_id' => $prog->id,
                        'semester_number' => $sem,
                        'academic_term_type' => 'semester',
                    ]);
                }

                Section::firstOrCreate(
                    ['my_class_id' => $mc->id, 'name' => 'A'],
                    ['active' => 1, 'teacher_id' => null]
                );
            }
        }

        // Seed Sample Courses for BCA Sem I, BCA Sem II, BBA Sem I
        $bcaSem1 = MyClass::where('program_id', $programs['BCA']->id)->where('semester_number', 1)->first();
        $bcaSem2 = MyClass::where('program_id', $programs['BCA']->id)->where('semester_number', 2)->first();
        $bbaSem1 = MyClass::where('program_id', $programs['BBA']->id)->where('semester_number', 1)->first();

        $courses = [
            [$bcaSem1, 'CACS-101', 'Computer Fundamentals & Applications', 'CFA', $deptCsit->id, 'core', 4.0, true, 20, 8, 60, 24, 20, 8, 0, 0],
            [$bcaSem1, 'CACS-102', 'Society and Technology', 'SOCT', $deptGen->id, 'core', 3.0, false, 40, 16, 60, 24, 0, 0, 0, 0],
            [$bcaSem1, 'CACS-103', 'English I', 'ENG1', $deptGen->id, 'core', 3.0, false, 40, 16, 60, 24, 0, 0, 0, 0],
            [$bcaSem1, 'CACS-104', 'Mathematics I', 'MTH1', $deptGen->id, 'core', 3.0, false, 40, 16, 60, 24, 0, 0, 0, 0],
            [$bcaSem1, 'CACS-105', 'Digital Logic', 'DLOG', $deptCsit->id, 'core', 3.0, true, 20, 8, 60, 24, 20, 8, 0, 0],

            [$bcaSem2, 'CACS-151', 'C Programming', 'CPROG', $deptCsit->id, 'core', 4.0, true, 20, 8, 60, 24, 20, 8, 0, 0],
            [$bcaSem2, 'CACS-152', 'Financial Accounting', 'FACC', $deptMgt->id, 'core', 3.0, false, 40, 16, 60, 24, 0, 0, 0, 0],
            [$bcaSem2, 'CACS-153', 'English II', 'ENG2', $deptGen->id, 'core', 3.0, false, 40, 16, 60, 24, 0, 0, 0, 0],
            [$bcaSem2, 'CACS-154', 'Mathematics II', 'MTH2', $deptGen->id, 'core', 3.0, false, 40, 16, 60, 24, 0, 0, 0, 0],
            [$bcaSem2, 'CACS-155', 'Microprocessor & Computer Architecture', 'MCA', $deptCsit->id, 'core', 3.0, true, 20, 8, 60, 24, 20, 8, 0, 0],

            [$bbaSem1, 'MGT-201', 'Principles of Management', 'POM', $deptMgt->id, 'core', 3.0, false, 40, 16, 60, 24, 0, 0, 0, 0],
            [$bbaSem1, 'ECO-201', 'Microeconomics for Business', 'MICR', $deptMgt->id, 'core', 3.0, false, 40, 16, 60, 24, 0, 0, 0, 0],
            [$bbaSem1, 'ENG-201', 'Business English', 'BENG', $deptGen->id, 'core', 3.0, false, 40, 16, 60, 24, 0, 0, 0, 0],
            [$bbaSem1, 'IT-201', 'Business Computing & IT', 'BCIT', $deptCsit->id, 'elective', 3.0, true, 20, 8, 60, 24, 20, 8, 0, 0],
        ];

        foreach ($courses as [$semClass, $code, $name, $slug, $deptId, $type, $cr, $hasPrac, $tiMax, $tiPass, $tfMax, $tfPass, $piMax, $piPass, $pfMax, $pfPass]) {
            if (!$semClass) {
                continue;
            }
            $tMax = $tiMax + $tfMax;
            $tPass = $tiPass + $tfPass;
            $pMax = $piMax + $pfMax;
            $pPass = $piPass + $pfPass;

            Subject::firstOrCreate(
                ['my_class_id' => $semClass->id, 'name' => $name],
                [
                    'course_code' => $code,
                    'slug' => $slug,
                    'department_id' => $deptId,
                    'course_type' => $type,
                    'is_elective' => $type === 'elective',
                    'credit_hour' => $cr,
                    'has_theory' => true,
                    'has_practical' => $hasPrac,
                    'use_internal_final' => true,
                    'theory_internal_max' => $tiMax,
                    'theory_internal_pass' => $tiPass,
                    'theory_final_max' => $tfMax,
                    'theory_final_pass' => $tfPass,
                    'theory_max' => $tMax,
                    'theory_pass' => $tPass,
                    'practical_internal_max' => $piMax,
                    'practical_internal_pass' => $piPass,
                    'practical_final_max' => $pfMax,
                    'practical_final_pass' => $pfPass,
                    'practical_max' => $pMax,
                    'practical_pass' => $pPass,
                    'total_max' => $tMax + $pMax,
                    'total_pass' => $tPass + $pPass,
                ]
            );
        }
    }

    /**
     * Transform an entire database into a pure Semester-System College database:
     * removes school-only tiers/grades/settings, seeds university 4.0 GPA scale,
     * college profile, curricula, and sample semester students/exams/marks/backlogs.
     */
    public function seedFullCollegeDatabase(): void
    {
        $this->run();

        // 1. Remove unused school-only ClassTypes (Creche, Nursery, Primary, JSS, SSS)
        $schoolCodes = ['C', 'PN', 'N', 'P', 'J', 'S'];
        $schoolClassTypeIds = ClassType::whereIn('code', $schoolCodes)->pluck('id');
        foreach ($schoolClassTypeIds as $ctId) {
            if (!MyClass::where('class_type_id', $ctId)->exists() && !Grade::where('class_type_id', $ctId)->exists()) {
                ClassType::where('id', $ctId)->delete();
            }
        }

        // 2. Replace school grades with University 4.0 Semester GPA Grading Scale
        DB::table('grades')->whereNull('class_type_id')->delete();
        $semesterGrades = [
            ['name' => 'A+', 'mark_from' => 90, 'mark_to' => 100, 'grade_point' => 4.00, 'remark' => 'Outstanding', 'grade_nepali' => 'विशिष्ट'],
            ['name' => 'A',  'mark_from' => 80, 'mark_to' => 89,  'grade_point' => 3.60, 'remark' => 'Excellent', 'grade_nepali' => 'उत्कृष्ट'],
            ['name' => 'B+', 'mark_from' => 70, 'mark_to' => 79,  'grade_point' => 3.20, 'remark' => 'Very Good', 'grade_nepali' => 'धेरै राम्रो'],
            ['name' => 'B',  'mark_from' => 60, 'mark_to' => 69,  'grade_point' => 2.80, 'remark' => 'Good', 'grade_nepali' => 'राम्रो'],
            ['name' => 'C+', 'mark_from' => 50, 'mark_to' => 59,  'grade_point' => 2.40, 'remark' => 'Satisfactory', 'grade_nepali' => 'सन्तोषजनक'],
            ['name' => 'C',  'mark_from' => 40, 'mark_to' => 49,  'grade_point' => 2.00, 'remark' => 'Acceptable', 'grade_nepali' => 'स्वीकार्य'],
            ['name' => 'D',  'mark_from' => 35, 'mark_to' => 39,  'grade_point' => 1.60, 'remark' => 'Basic', 'grade_nepali' => 'आधारभूत'],
            ['name' => 'NG', 'mark_from' => 0,  'mark_to' => 34,  'grade_point' => 0.00, 'remark' => 'Non-Graded / Backlog', 'grade_nepali' => 'अवर्गीकृत'],
        ];
        foreach ($semesterGrades as $g) {
            DB::table('grades')->insert($g + ['class_type_id' => null, 'created_at' => now(), 'updated_at' => now()]);

            GradingScale::updateOrCreate(
                ['authority' => 'TU_SEM', 'grade_letter' => $g['name']],
                [
                    'name' => 'University Semester 4.0 GPA Scale',
                    'academic_year' => Qs::getCurrentSession() ?: '2083',
                    'education_level_code' => 'BACHELOR',
                    'min_percentage' => $g['mark_from'],
                    'max_percentage' => $g['mark_to'] == 89 ? 89.99 : ($g['mark_to'] == 100 ? 100.00 : $g['mark_to'] + 0.99),
                    'grade_point' => $g['grade_point'],
                    'remark' => $g['remark'],
                    'remark_ne' => $g['grade_nepali'],
                    'is_passing' => $g['name'] !== 'NG',
                    'is_active' => true,
                ]
            );
        }

        // 3. Convert Settings to pure College Semester System branding & fees
        Setting::whereIn('type', [
            'next_term_fees_c', 'next_term_fees_pn', 'next_term_fees_p',
            'next_term_fees_n', 'next_term_fees_j', 'next_term_fees_s',
        ])->delete();

        $collegeSettings = [
            'system_name' => 'Apex College of Management & Technology',
            'system_title' => 'Apex College',
            'system_email' => 'info@apexcollege.edu.np',
            'address' => 'Biratnagar-5, Koshi Province, Nepal',
            'phone' => '+977-21-520100',
            'hero_badge_text' => 'Admissions open for Semester Session 2083 B.S.',
            'hero_title' => 'Inspiring Academic Excellence, Research & Career Leadership.',
            'hero_subtitle' => 'Empowering undergraduate and graduate scholars across BCA, BBA, and B.Sc. CSIT semester programs with modern computing labs, applied research, and industry mentorship.',
            'programs_tag' => 'Semester Degree Programs',
            'programs_title' => 'University-Affiliated Semester Programs',
            'programs_subtitle' => 'Credit-based semester curricula with continuous internal assessment, practical laboratories, and industry capstone projects.',
            'program_1_title' => 'BCA (Computer Application)',
            'program_1_desc' => '8-semester undergraduate computing degree focused on software development, web systems, cloud architecture, and real-world industry projects.',
            'program_1_grade' => '8 Semesters • 126 Credits',
            'program_2_title' => 'BBA (Business Administration)',
            'program_2_desc' => '8-semester management degree building strong foundations in corporate finance, marketing analytics, entrepreneurship, and leadership.',
            'program_2_grade' => '8 Semesters • 120 Credits',
            'program_3_title' => 'B.Sc. CSIT (Computer Science)',
            'program_3_desc' => 'Research-driven IT and computer science degree covering algorithms, AI, networking, embedded labs, and capstone engineering.',
            'program_3_grade' => '8 Semesters • 126 Credits',
            'program_4_title' => 'Postgraduate & Executive',
            'program_4_desc' => '4-semester graduate programs equipping scholars for senior leadership, applied research, and technology management.',
            'program_4_grade' => '4 Semesters • 60 Credits',
            'principal_title' => 'Campus Chief & Academic Head',
            'director_title' => 'Dean of Semester Programs & Research',
            'next_term_fees_fst' => '48000',
            'next_term_fees_fom' => '42000',
            'next_term_fees_fohss' => '45000',
        ];
        foreach ($collegeSettings as $type => $desc) {
            Setting::updateOrCreate(['type' => $type], ['description' => $desc]);
        }

        // 4. Seed College Profile, Higher Education Levels & Semester Curriculum
        SchoolProfile::updateOrCreate(
            ['is_active' => true],
            [
                'name' => 'Apex College of Management & Technology',
                'name_ne' => 'एपेक्स कलेज अफ म्यानेजमेन्ट एण्ड टेक्नोलोजी',
                'emis_code' => 'UGC-NP-2083',
                'school_type' => 'institutional',
                'boarding_type' => 'day',
                'local_level_manual' => 'Biratnagar Metropolitan City',
                'ward_no' => 5,
                'established_bs' => '2052',
                'phone' => '+977-21-520100',
                'email' => 'info@apexcollege.edu.np',
                'calendar_preference' => 'both',
            ]
        );

        $bachelorLevel = NepalEducationLevel::updateOrCreate(
            ['code' => 'BACHELOR'],
            ['name' => 'Undergraduate (Bachelor Semester)', 'name_ne' => 'स्नातक तह (सेमेस्टर प्रणाली)', 'grade_range' => 'Sem I – Sem VIII', 'is_active' => true]
        );
        NepalEducationLevel::updateOrCreate(
            ['code' => 'MASTER'],
            ['name' => 'Postgraduate (Master Semester)', 'name_ne' => 'स्नातकोत्तर तह (सेमेस्टर प्रणाली)', 'grade_range' => 'Sem I – Sem IV', 'is_active' => true]
        );
        NepalEducationLevel::updateOrCreate(
            ['code' => 'DIPLOMA'],
            ['name' => 'Technical Diploma (Semester)', 'name_ne' => 'प्राविधिक डिप्लोमा', 'grade_range' => 'Sem I – Sem VI', 'is_active' => true]
        );

        $curriculum = Curriculum::firstOrCreate(
            ['name' => 'TU BCA Semester System Curriculum', 'version' => '2083'],
            [
                'education_level_id' => $bachelorLevel->id,
                'stream' => 'Bachelor of Computer Application (BCA)',
                'effective_from_bs' => '2080-01-01',
                'is_active' => true,
            ]
        );
        if ($curriculum->subjects()->count() === 0) {
            foreach (Subject::whereNotNull('course_code')->take(6)->get() as $sub) {
                CurriculumSubject::create([
                    'curriculum_id' => $curriculum->id,
                    'subject_id' => $sub->id,
                    'subject_code' => $sub->course_code,
                    'subject_name' => $sub->name,
                    'subject_type' => $sub->is_elective ? 'elective' : 'compulsory',
                    'theory_max' => (int) ($sub->theory_max ?: 80),
                    'theory_pass' => (int) ($sub->theory_pass ?: 32),
                    'practical_max' => (int) ($sub->practical_max ?: 20),
                    'practical_pass' => (int) ($sub->practical_pass ?: 8),
                    'credit_hour' => $sub->credit_hour ?: 3.0,
                ]);
            }
        }

        // 5. Seed Sample College Students, Exams, Marks & Backlogs (only when student_records is empty)
        if (StudentRecord::count() === 0) {
            $this->seedSampleCollegeCohort();
        }
    }

    protected function seedSampleCollegeCohort(): void
    {
        $session = Qs::getCurrentSession() ?: '2083';
        $bca = Program::where('code', 'BCA')->first();
        $bba = Program::where('code', 'BBA')->first();
        $bcaSem1 = $bca ? MyClass::where('program_id', $bca->id)->where('semester_number', 1)->first() : null;
        $bbaSem1 = $bba ? MyClass::where('program_id', $bba->id)->where('semester_number', 1)->first() : null;

        if (!$bcaSem1 || !$bbaSem1) {
            return;
        }

        $bcaSec = Section::where('my_class_id', $bcaSem1->id)->first();
        $bbaSec = Section::where('my_class_id', $bbaSem1->id)->first();
        if (!$bcaSec || !$bbaSec) {
            return;
        }

        $sampleStudents = [
            ['Aarav Sharma', 'aarav.bca@apexcollege.edu.np', '83BCA001', '6-2-0412-101-2083', '830101', $bca, $bcaSem1, $bcaSec, 'Male'],
            ['Prisha Adhikari', 'prisha.bca@apexcollege.edu.np', '83BCA002', '6-2-0412-102-2083', '830102', $bca, $bcaSem1, $bcaSec, 'Female'],
            ['Rohan Karki', 'rohan.bca@apexcollege.edu.np', '83BCA003', '6-2-0412-103-2083', '830103', $bca, $bcaSem1, $bcaSec, 'Male'],
            ['Ananya Thapa', 'ananya.bba@apexcollege.edu.np', '83BBA001', '7-2-0412-201-2083', '830201', $bba, $bbaSem1, $bbaSec, 'Female'],
        ];

        $createdRecords = [];
        foreach ($sampleStudents as $idx => [$name, $email, $admNo, $regNo, $symNo, $prog, $sem, $sec, $gender]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'username' => $admNo,
                    'user_type' => 'student',
                    'gender' => $gender,
                    'code' => strtoupper(Str::random(10)),
                    'password' => Hash::make('Student@12'),
                    'photo' => Qs::getDefaultUserImage(),
                ]
            );

            $createdRecords[$admNo] = StudentRecord::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'my_class_id' => $sem->id,
                    'program_id' => $prog->id,
                    'section_id' => $sec->id,
                    'adm_no' => $admNo,
                    'roll_no' => $idx + 1,
                    'university_reg_no' => $regNo,
                    'symbol_no' => $symNo,
                    'session' => $session,
                    'batch_year' => $session,
                    'current_semester' => 1,
                    'year_admitted' => $session,
                    'grad' => 0,
                ]
            );
        }

        // Enroll Ananya in the BBA Elective course
        $bbaElective = Subject::where('my_class_id', $bbaSem1->id)->where('is_elective', true)->first();
        if ($bbaElective && isset($createdRecords['83BBA001'])) {
            StudentCourseEnrollment::firstOrCreate(
                [
                    'student_id' => $createdRecords['83BBA001']->user_id,
                    'my_class_id' => $bbaSem1->id,
                    'subject_id' => $bbaElective->id,
                    'session' => $session,
                ],
                [
                    'student_record_id' => $createdRecords['83BBA001']->id,
                    'enrollment_type' => 'elective',
                    'status' => 'enrolled',
                ]
            );
        }

        // Create End-Semester Final Exam + Backlog Exam for BCA Semester I
        $bcaFinal = Exam::firstOrCreate(
            ['name' => 'BCA Semester I End-Semester Final', 'year' => $session, 'term' => 1],
            [
                'exam_type' => 'final',
                'program_id' => $bca->id,
                'my_class_id' => $bcaSem1->id,
                'semester_number' => 1,
                'status' => 'published',
                'description' => 'End-Semester University Examination for BCA Semester I',
            ]
        );

        Exam::firstOrCreate(
            ['name' => 'Semester Backlog / Make-Up Exam', 'year' => $session, 'term' => 2],
            [
                'exam_type' => 'back_exam',
                'program_id' => $bca->id,
                'status' => 'scheduled',
                'description' => 'Supplementary / Backlog Examination for Semester Courses',
            ]
        );

        $bcaCourses = Subject::where('my_class_id', $bcaSem1->id)->get();
        $grading = app(NepalGradingService::class);
        $semService = app(SemesterAcademicService::class);

        $scoreProfiles = [
            '83BCA001' => [88, 82, 79, 85, 84],
            '83BCA002' => [92, 86, 84, 90, 88],
            '83BCA003' => [72, 68, 65, 28, 70],
        ];

        foreach ($scoreProfiles as $admNo => $scores) {
            $sr = $createdRecords[$admNo] ?? null;
            if (!$sr) {
                continue;
            }
            foreach ($bcaCourses as $i => $sub) {
                $total = $scores[$i] ?? 75;
                $scheme = $sub->getEffectiveScheme();
                $pMark = $scheme['has_practical'] ? min($scheme['practical_max'], round($total * 0.20, 2)) : null;
                $tMark = round($total - ($pMark ?? 0), 2);

                $gr = $grading->getGradeAndGpa($total);
                if ($total < ($scheme['total_pass'] ?: 40)) {
                    $gr = ['grade' => 'NG', 'gpa' => 0.0, 'remark' => 'Non-Graded', 'is_passed' => false];
                }

                Mark::updateOrCreate(
                    [
                        'exam_id' => $bcaFinal->id,
                        'student_id' => $sr->user_id,
                        'subject_id' => $sub->id,
                        'year' => $session,
                    ],
                    [
                        'my_class_id' => $bcaSem1->id,
                        'section_id' => $bcaSec->id,
                        'theory_mark' => $tMark,
                        'practical_mark' => $pMark,
                        'total_mark' => $total,
                        'gpa_point' => $gr['gpa'],
                        'grade_name' => $gr['grade'],
                        'is_absent' => false,
                        'is_exempt' => false,
                        'is_passed' => $gr['is_passed'],
                        'remarks' => $gr['remark'],
                    ]
                );
            }

            $metrics = $semService->syncStudentExamMetrics($bcaFinal, $bcaSem1->id, $sr->user_id, $session);
            ExamRecord::updateOrCreate(
                [
                    'exam_id' => $bcaFinal->id,
                    'student_id' => $sr->user_id,
                    'my_class_id' => $bcaSem1->id,
                    'year' => $session,
                ],
                [
                    'section_id' => $bcaSec->id,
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
        }

        Notice::firstOrCreate(
            ['title' => 'Semester I End-Semester Exam Form & Backlog Registration'],
            [
                'content' => 'All BCA, BBA, and B.Sc. CSIT students are notified to verify their course enrollments and clear any pending semester fees before exam admit cards are issued.',
                'notice_date' => now()->toDateString(),
                'notice_date_bs' => '2083-08-22',
                'role_visibility' => 'all',
                'is_published' => true,
            ]
        );
    }
}
