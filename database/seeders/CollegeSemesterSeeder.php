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
use App\Models\StudentBacklog;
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
        $eng = ClassType::updateOrCreate(['code' => 'ENG'], ['name' => 'School of Engineering & Technology (CTEVT)']);
        $it = ClassType::updateOrCreate(['code' => 'IT'], ['name' => 'School of Computing & IT (CTEVT)']);
        $sci = ClassType::updateOrCreate(['code' => 'SCI'], ['name' => 'Applied Sciences & General Studies (CTEVT)']);

        $deptComp = Department::firstOrCreate(
            ['code' => 'COMP'],
            ['name' => 'Department of Computer & IT Engineering', 'description' => 'CTEVT Diploma in Computer Engineering & Information Technology', 'is_active' => true]
        );
        $deptCivil = Department::firstOrCreate(
            ['code' => 'CIVIL'],
            ['name' => 'Department of Civil Engineering', 'description' => 'CTEVT Diploma in Civil Engineering, Surveying & Structures', 'is_active' => true]
        );
        $deptElec = Department::firstOrCreate(
            ['code' => 'ELEC'],
            ['name' => 'Department of Electrical Engineering', 'description' => 'CTEVT Diploma in Electrical & Electronics Engineering', 'is_active' => true]
        );
        $deptSci = Department::firstOrCreate(
            ['code' => 'SCI'],
            ['name' => 'Department of Applied Sciences & Humanities', 'description' => 'Engineering Mathematics, Physics, Chemistry & Applied Languages', 'is_active' => true]
        );

        $programsSpec = [
            [
                'code' => 'DCOM',
                'name' => 'Diploma in Computer Engineering',
                'class_type_id' => $it->id,
                'department_id' => $deptComp->id,
                'degree_level' => 'diploma',
                'total_semesters' => 6,
                'total_credits' => 120.00,
                'university_affiliation' => 'CTEVT (Council for Technical Education and Vocational Training)',
                'description' => '3-Year (6-Semester) CTEVT Diploma in Computer Engineering covering programming, digital logic, networking, and hardware.',
            ],
            [
                'code' => 'DIT',
                'name' => 'Diploma in Information Technology',
                'class_type_id' => $it->id,
                'department_id' => $deptComp->id,
                'degree_level' => 'diploma',
                'total_semesters' => 6,
                'total_credits' => 120.00,
                'university_affiliation' => 'CTEVT (Council for Technical Education and Vocational Training)',
                'description' => '3-Year (6-Semester) CTEVT Diploma in Information Technology covering software, web systems, DBMS, and cloud.',
            ],
            [
                'code' => 'DCE',
                'name' => 'Diploma in Civil Engineering',
                'class_type_id' => $eng->id,
                'department_id' => $deptCivil->id,
                'degree_level' => 'diploma',
                'total_semesters' => 6,
                'total_credits' => 120.00,
                'university_affiliation' => 'CTEVT (Council for Technical Education and Vocational Training)',
                'description' => '3-Year (6-Semester) CTEVT Diploma in Civil Engineering covering surveying, AutoCAD, hydraulics, and structural works.',
            ],
            [
                'code' => 'DEE',
                'name' => 'Diploma in Electrical Engineering',
                'class_type_id' => $eng->id,
                'department_id' => $deptElec->id,
                'degree_level' => 'diploma',
                'total_semesters' => 6,
                'total_credits' => 120.00,
                'university_affiliation' => 'CTEVT (Council for Technical Education and Vocational Training)',
                'description' => '3-Year (6-Semester) CTEVT Diploma in Electrical Engineering covering circuits, machines, and power systems.',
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

        // Seed Authentic CTEVT 6-Semester Diploma Courses (20/80 Theory + 30/20 Practical Internal/Final)
        $dcomSem1 = MyClass::where('program_id', $programs['DCOM']->id)->where('semester_number', 1)->first();
        $dcomSem2 = MyClass::where('program_id', $programs['DCOM']->id)->where('semester_number', 2)->first();
        $ditSem1 = MyClass::where('program_id', $programs['DIT']->id)->where('semester_number', 1)->first();
        $dceSem1 = MyClass::where('program_id', $programs['DCE']->id)->where('semester_number', 1)->first();

        $courses = [
            // DCOM Semester I (Year I Part I)
            [$dcomSem1, 'EG1101SH', 'Applied Nepali', 'NEPL', $deptSci->id, 'core', 3.0, false, 20, 8, 80, 32, 0, 0, 0, 0],
            [$dcomSem1, 'EG1102SH', 'Applied English', 'ENGL', $deptSci->id, 'core', 3.0, false, 20, 8, 80, 32, 0, 0, 0, 0],
            [$dcomSem1, 'EG1103SH', 'Engineering Mathematics I', 'MATH1', $deptSci->id, 'core', 4.0, false, 20, 8, 80, 32, 0, 0, 0, 0],
            [$dcomSem1, 'EG1104SH', 'Engineering Physics I', 'PHYS1', $deptSci->id, 'core', 4.0, true, 20, 8, 80, 32, 30, 15, 20, 10],
            [$dcomSem1, 'EG1101CT', 'Computer Fundamentals & Applications', 'CFA', $deptComp->id, 'core', 4.0, true, 20, 8, 80, 32, 30, 15, 20, 10],

            // DCOM Semester II (Year I Part II)
            [$dcomSem2, 'EG1201SH', 'Engineering Mathematics II', 'MATH2', $deptSci->id, 'core', 4.0, false, 20, 8, 80, 32, 0, 0, 0, 0],
            [$dcomSem2, 'EG1202SH', 'Engineering Physics II', 'PHYS2', $deptSci->id, 'core', 4.0, true, 20, 8, 80, 32, 30, 15, 20, 10],
            [$dcomSem2, 'EG1201CT', 'C Programming', 'CPROG', $deptComp->id, 'core', 4.0, true, 20, 8, 80, 32, 30, 15, 20, 10],
            [$dcomSem2, 'EG1202CT', 'Digital Logic', 'DLOG', $deptComp->id, 'core', 4.0, true, 20, 8, 80, 32, 30, 15, 20, 10],
            [$dcomSem2, 'EG1203CT', 'Web Technology I', 'WEBT1', $deptComp->id, 'elective', 3.0, true, 20, 8, 80, 32, 30, 15, 20, 10],

            // DIT Semester I
            [$ditSem1, 'EG1103SH', 'Engineering Mathematics I', 'MATH1', $deptSci->id, 'core', 4.0, false, 20, 8, 80, 32, 0, 0, 0, 0],
            [$ditSem1, 'EG1101IT', 'Computer Fundamentals & IT', 'CFIT', $deptComp->id, 'core', 4.0, true, 20, 8, 80, 32, 30, 15, 20, 10],
            [$ditSem1, 'EG1102IT', 'Structured Programming in C', 'SPC', $deptComp->id, 'core', 4.0, true, 20, 8, 80, 32, 30, 15, 20, 10],
            [$ditSem1, 'EG1103IT', 'Web Development Basics', 'WDB', $deptComp->id, 'elective', 3.0, true, 20, 8, 80, 32, 30, 15, 20, 10],

            // DCE Semester I
            [$dceSem1, 'EG1103SH', 'Engineering Mathematics I', 'MATH1', $deptSci->id, 'core', 4.0, false, 20, 8, 80, 32, 0, 0, 0, 0],
            [$dceSem1, 'EG1101CE', 'Engineering Drawing I', 'EDRAW1', $deptCivil->id, 'lab', 3.0, true, 0, 0, 0, 0, 60, 30, 40, 20],
            [$dceSem1, 'EG1102CE', 'Engineering Materials', 'EMAT', $deptCivil->id, 'core', 3.0, true, 20, 8, 80, 32, 30, 15, 20, 10],
        ];

        foreach ($courses as [$semClass, $code, $name, $slug, $deptId, $type, $cr, $hasPrac, $tiMax, $tiPass, $tfMax, $tfPass, $piMax, $piPass, $pfMax, $pfPass]) {
            if (!$semClass) {
                continue;
            }
            $hasTheory = ($tiMax + $tfMax) > 0;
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
                    'has_theory' => $hasTheory,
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
     * Reset & convert the active database into a pure CTEVT Diploma Semester-System College database.
     */
    public function seedFullCollegeDatabase(): void
    {
        // Clean out prior non-CTEVT sample academic rows cleanly (preserving admin/staff users)
        DB::transaction(function () {
            $studentUserIds = StudentRecord::pluck('user_id')->all();
            StudentBacklog::query()->delete();
            StudentCourseEnrollment::query()->delete();
            Mark::query()->delete();
            ExamRecord::query()->delete();
            Exam::query()->delete();
            Subject::query()->delete();
            StudentRecord::query()->delete();
            if (!empty($studentUserIds)) {
                User::whereIn('id', $studentUserIds)->where('user_type', 'student')->delete();
            }
            Section::query()->delete();
            MyClass::query()->delete();
            Program::query()->delete();
            Department::query()->delete();
            CurriculumSubject::query()->delete();
            Curriculum::query()->delete();
            NepalEducationLevel::query()->delete();
            GradingScale::query()->delete();
            ClassType::query()->delete();
        });

        $this->run();

        // Seed CTEVT / Semester Grading Scale
        DB::table('grades')->whereNull('class_type_id')->delete();
        $semesterGrades = [
            ['name' => 'A+', 'mark_from' => 90, 'mark_to' => 100, 'grade_point' => 4.00, 'remark' => 'Distinction (Outstanding)', 'grade_nepali' => 'विशिष्ट'],
            ['name' => 'A',  'mark_from' => 80, 'mark_to' => 89,  'grade_point' => 3.60, 'remark' => 'Distinction (Excellent)', 'grade_nepali' => 'उत्कृष्ट'],
            ['name' => 'B+', 'mark_from' => 70, 'mark_to' => 79,  'grade_point' => 3.20, 'remark' => 'First Division (Very Good)', 'grade_nepali' => 'धेरै राम्रो'],
            ['name' => 'B',  'mark_from' => 60, 'mark_to' => 69,  'grade_point' => 2.80, 'remark' => 'Second Division (Good)', 'grade_nepali' => 'राम्रो'],
            ['name' => 'C+', 'mark_from' => 50, 'mark_to' => 59,  'grade_point' => 2.40, 'remark' => 'Second Division (Satisfactory)', 'grade_nepali' => 'सन्तोषजनक'],
            ['name' => 'C',  'mark_from' => 40, 'mark_to' => 49,  'grade_point' => 2.00, 'remark' => 'Pass Division (Acceptable)', 'grade_nepali' => 'उत्तीर्ण'],
            ['name' => 'NG', 'mark_from' => 0,  'mark_to' => 39,  'grade_point' => 0.00, 'remark' => 'Back Paper / Non-Graded', 'grade_nepali' => 'अनुत्तीर्ण'],
        ];
        foreach ($semesterGrades as $g) {
            DB::table('grades')->insert($g + ['class_type_id' => null, 'created_at' => now(), 'updated_at' => now()]);

            GradingScale::updateOrCreate(
                ['authority' => 'CTEVT_SEM', 'grade_letter' => $g['name']],
                [
                    'name' => 'CTEVT Diploma Semester Scale',
                    'academic_year' => Qs::getCurrentSession() ?: '2083',
                    'education_level_code' => 'CTEVT_DIPLOMA',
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

        // Convert Settings to CTEVT Diploma Institute Branding & Fees
        Setting::where('type', 'like', 'next_term_fees_%')->delete();

        $collegeSettings = [
            'system_name' => 'Apex Polytechnic & Technical Institute',
            'system_title' => 'Apex CTEVT',
            'system_email' => 'info@apexpolytechnic.edu.np',
            'address' => 'Biratnagar-5, Koshi Province, Nepal',
            'phone' => '+977-21-520100',
            'hero_badge_text' => 'CTEVT Diploma Admissions Open — Session 2083 B.S.',
            'hero_title' => 'Advancing Technical Education, Practical Engineering & Innovation.',
            'hero_subtitle' => 'CTEVT-affiliated 3-year (6-semester) Diploma programs in Computer Engineering, Information Technology, Civil Engineering, and Electrical Engineering with modern workshops and practical labs.',
            'programs_tag' => 'CTEVT Diploma Programs',
            'programs_title' => 'CTEVT 6-Semester Technical Diploma Programs',
            'programs_subtitle' => '3-year (6-semester) CTEVT curricula combining continuous internal assessment, intensive workshops, practical labs, and industrial training.',
            'program_1_title' => 'Diploma in Information Technology (DIT)',
            'program_1_desc' => '6-semester CTEVT technical diploma covering programming, web systems, database management, networking, and IT project work.',
            'program_1_grade' => '6 Semesters • CTEVT Diploma',
            'program_2_title' => 'Diploma in Computer Engineering (DCOM)',
            'program_2_desc' => '6-semester engineering diploma in digital electronics, microprocessors, software engineering, and hardware maintenance.',
            'program_2_grade' => '6 Semesters • CTEVT Diploma',
            'program_3_title' => 'Diploma in Civil Engineering (DCE)',
            'program_3_desc' => '6-semester practical engineering diploma in surveying, structural drafting, construction materials, hydraulics, and estimation.',
            'program_3_grade' => '6 Semesters • CTEVT Diploma',
            'program_4_title' => 'Diploma in Electrical Engineering (DEE)',
            'program_4_desc' => '6-semester technical diploma in power systems, electrical machines, industrial automation, and laboratory workshops.',
            'program_4_grade' => '6 Semesters • CTEVT Diploma',
            'principal_title' => 'Campus Chief / Principal (CTEVT)',
            'director_title' => 'Academic Coordinator (Diploma Semester)',
            'next_term_fees_eng' => '36000',
            'next_term_fees_it' => '38000',
            'next_term_fees_sci' => '34000',
        ];
        foreach ($collegeSettings as $type => $desc) {
            Setting::updateOrCreate(['type' => $type], ['description' => $desc]);
        }

        SchoolProfile::updateOrCreate(
            ['is_active' => true],
            [
                'name' => 'Apex Polytechnic & Technical Institute',
                'name_ne' => 'एपेक्स पोलिटेक्निक एण्ड टेक्निकल इन्स्टिच्युट',
                'emis_code' => 'CTEVT-KOSHI-2083',
                'school_type' => 'technical',
                'boarding_type' => 'day',
                'local_level_manual' => 'Biratnagar Metropolitan City',
                'ward_no' => 5,
                'established_bs' => '2058',
                'phone' => '+977-21-520100',
                'email' => 'info@apexpolytechnic.edu.np',
                'calendar_preference' => 'both',
            ]
        );

        $diplomaLevel = NepalEducationLevel::updateOrCreate(
            ['code' => 'CTEVT_DIPLOMA'],
            ['name' => 'CTEVT Diploma (3-Year / 6-Semester)', 'name_ne' => 'सीटीईभीटी डिप्लोमा (३ वर्षे / ६ सेमेस्टर)', 'grade_range' => 'Sem I – Sem VI', 'is_active' => true]
        );
        NepalEducationLevel::updateOrCreate(
            ['code' => 'PRE_DIPLOMA'],
            ['name' => 'CTEVT Pre-Diploma (TSLC)', 'name_ne' => 'प्रि-डिप्लोमा तह', 'grade_range' => '18 Months', 'is_active' => true]
        );

        $curriculum = Curriculum::firstOrCreate(
            ['name' => 'CTEVT Diploma in Computer Engineering (DCOM)', 'version' => '2083'],
            [
                'education_level_id' => $diplomaLevel->id,
                'stream' => 'Diploma in Computer Engineering (6 Semesters)',
                'effective_from_bs' => '2080-01-01',
                'is_active' => true,
            ]
        );
        foreach (Subject::whereNotNull('course_code')->take(8)->get() as $sub) {
            CurriculumSubject::create([
                'curriculum_id' => $curriculum->id,
                'subject_id' => $sub->id,
                'subject_code' => $sub->course_code,
                'subject_name' => $sub->name,
                'subject_type' => $sub->is_elective ? 'elective' : ($sub->course_type === 'lab' ? 'practical' : 'compulsory'),
                'theory_max' => (int) ($sub->theory_max ?: 100),
                'theory_pass' => (int) ($sub->theory_pass ?: 40),
                'practical_max' => (int) ($sub->practical_max ?: 0),
                'practical_pass' => (int) ($sub->practical_pass ?: 0),
                'credit_hour' => $sub->credit_hour ?: 3.0,
            ]);
        }

        $this->seedSampleCtevtCohort();
    }

    protected function seedSampleCtevtCohort(): void
    {
        $session = Qs::getCurrentSession() ?: '2083';
        $dcom = Program::where('code', 'DCOM')->first();
        $dit = Program::where('code', 'DIT')->first();
        $dcomSem1 = $dcom ? MyClass::where('program_id', $dcom->id)->where('semester_number', 1)->first() : null;
        $ditSem1 = $dit ? MyClass::where('program_id', $dit->id)->where('semester_number', 1)->first() : null;

        if (!$dcomSem1 || !$ditSem1) {
            return;
        }

        $dcomSec = Section::where('my_class_id', $dcomSem1->id)->first();
        $ditSec = Section::where('my_class_id', $ditSem1->id)->first();
        if (!$dcomSec || !$ditSec) {
            return;
        }

        $sampleStudents = [
            ['Aarav Pokharel', 'aarav.dcom@apexpolytechnic.edu.np', '83DCOM001', 'CTEVT-83-11201', '83010101', $dcom, $dcomSem1, $dcomSec, 'Male'],
            ['Prisha Dahal', 'prisha.dcom@apexpolytechnic.edu.np', '83DCOM002', 'CTEVT-83-11202', '83010102', $dcom, $dcomSem1, $dcomSec, 'Female'],
            ['Rohan Magar', 'rohan.dcom@apexpolytechnic.edu.np', '83DCOM003', 'CTEVT-83-11203', '83010103', $dcom, $dcomSem1, $dcomSec, 'Male'],
            ['Srijana Rai', 'srijana.dit@apexpolytechnic.edu.np', '83DIT001', 'CTEVT-83-22101', '83020101', $dit, $ditSem1, $ditSec, 'Female'],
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

        // Enroll Srijana in DIT Elective
        $ditElective = Subject::where('my_class_id', $ditSem1->id)->where('is_elective', true)->first();
        if ($ditElective && isset($createdRecords['83DIT001'])) {
            StudentCourseEnrollment::firstOrCreate(
                [
                    'student_id' => $createdRecords['83DIT001']->user_id,
                    'my_class_id' => $ditSem1->id,
                    'subject_id' => $ditElective->id,
                    'session' => $session,
                ],
                [
                    'student_record_id' => $createdRecords['83DIT001']->id,
                    'enrollment_type' => 'elective',
                    'status' => 'enrolled',
                ]
            );
        }

        // CTEVT Regular Board Exam + Chance / Back Paper Exam
        $ctevtFinal = Exam::firstOrCreate(
            ['name' => 'CTEVT Year I Part I (Sem I) Regular Board Exam', 'year' => $session, 'term' => 1],
            [
                'exam_type' => 'final',
                'program_id' => $dcom->id,
                'my_class_id' => $dcomSem1->id,
                'semester_number' => 1,
                'status' => 'published',
                'description' => 'CTEVT End-Semester Regular Examination (Internal + Final Board)',
            ]
        );

        Exam::firstOrCreate(
            ['name' => 'CTEVT Semester Back Paper / Chance Exam', 'year' => $session, 'term' => 2],
            [
                'exam_type' => 'back_exam',
                'program_id' => $dcom->id,
                'status' => 'scheduled',
                'description' => 'CTEVT Supplementary / Chance Exam for Back Papers',
            ]
        );

        $dcomCourses = Subject::where('my_class_id', $dcomSem1->id)->orderBy('id')->get();
        $grading = app(NepalGradingService::class);
        $semService = app(SemesterAcademicService::class);

        // Marks as [theory_internal (max 20), theory_final (max 80), prac_internal (max 30), prac_final (max 20)]
        $scoreProfiles = [
            '83DCOM001' => [
                [17, 68, null, null],
                [16, 64, null, null],
                [18, 70, null, null],
                [17, 66, 26, 17],
                [18, 72, 27, 18],
            ],
            '83DCOM002' => [
                [18, 74, null, null],
                [18, 71, null, null],
                [19, 76, null, null],
                [18, 70, 28, 18],
                [19, 75, 29, 19],
            ],
            '83DCOM003' => [
                [15, 55, null, null],
                [14, 52, null, null],
                [12, 24, null, null], // Failed Engineering Mathematics I Final (24 < 32) -> triggers CTEVT Back Paper!
                [16, 58, 24, 15],
                [17, 60, 25, 16],
            ],
        ];

        foreach ($scoreProfiles as $admNo => $courseScores) {
            $sr = $createdRecords[$admNo] ?? null;
            if (!$sr) {
                continue;
            }
            foreach ($dcomCourses as $i => $sub) {
                [$ti, $tf, $pi, $pf] = $courseScores[$i] ?? [16, 60, 24, 16];
                $scheme = $sub->getEffectiveScheme();

                $tMark = $scheme['has_theory'] ? round($ti + $tf, 2) : null;
                $pMark = $scheme['has_practical'] ? round(($pi ?? 0) + ($pf ?? 0), 2) : null;
                $total = round(($tMark ?? 0) + ($pMark ?? 0), 2);
                $pct = $scheme['total_max'] > 0 ? ($total / $scheme['total_max']) * 100 : 0;

                $gr = $grading->getGradeAndGpa($pct);
                $failedTheory = $scheme['has_theory'] && (($ti < $scheme['theory_internal_pass']) || ($tf < $scheme['theory_final_pass']) || ($tMark < $scheme['theory_pass']));
                $failedPrac = $scheme['has_practical'] && ((($pi ?? 0) < $scheme['practical_internal_pass']) || (($pf ?? 0) < $scheme['practical_final_pass']) || ($pMark < $scheme['practical_pass']));

                if ($failedTheory || $failedPrac || $total < $scheme['total_pass']) {
                    $gr = ['grade' => 'NG', 'gpa' => 0.0, 'remark' => 'Back Paper', 'is_passed' => false];
                }

                Mark::updateOrCreate(
                    [
                        'exam_id' => $ctevtFinal->id,
                        'student_id' => $sr->user_id,
                        'subject_id' => $sub->id,
                        'year' => $session,
                    ],
                    [
                        'my_class_id' => $dcomSem1->id,
                        'section_id' => $dcomSec->id,
                        'theory_internal_mark' => $scheme['has_theory'] ? $ti : null,
                        'theory_final_mark' => $scheme['has_theory'] ? $tf : null,
                        'theory_mark' => $tMark,
                        'practical_internal_mark' => $scheme['has_practical'] ? $pi : null,
                        'practical_final_mark' => $scheme['has_practical'] ? $pf : null,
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

            $metrics = $semService->syncStudentExamMetrics($ctevtFinal, $dcomSem1->id, $sr->user_id, $session);
            ExamRecord::updateOrCreate(
                [
                    'exam_id' => $ctevtFinal->id,
                    'student_id' => $sr->user_id,
                    'my_class_id' => $dcomSem1->id,
                    'year' => $session,
                ],
                [
                    'section_id' => $dcomSec->id,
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
            ['title' => 'CTEVT Diploma Semester I Regular & Back Paper Exam Form Notice'],
            [
                'content' => 'All CTEVT Diploma (DCOM, DIT, DCE, DEE) students are informed to verify their internal assessment marks, registration numbers, and back paper forms before the CTEVT board exam deadline.',
                'notice_date' => now()->toDateString(),
                'notice_date_bs' => '2083-08-22',
                'role_visibility' => 'all',
                'is_published' => true,
            ]
        );
    }
}
