<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add college semester-system tables and additive columns while preserving
     * full backward compatibility with existing records.
     */
    public function up(): void
    {
        if (!Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 150);
                $table->string('code', 30)->unique();
                $table->unsignedInteger('hod_id')->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('hod_id')->references('id')->on('users')->onDelete('set null');
            });
        }

        if (!Schema::hasTable('programs')) {
            Schema::create('programs', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 160);
                $table->string('code', 30)->unique();
                $table->unsignedInteger('class_type_id')->nullable();
                $table->unsignedInteger('department_id')->nullable();
                $table->string('degree_level', 40)->default('bachelor'); // bachelor, master, diploma, plus_two
                $table->unsignedTinyInteger('total_semesters')->default(8);
                $table->decimal('total_credits', 6, 2)->default(126.00);
                $table->string('university_affiliation', 160)->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('class_type_id')->references('id')->on('class_types')->onDelete('set null');
                $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');
            });
        }

        if (Schema::hasTable('my_classes')) {
            Schema::table('my_classes', function (Blueprint $table) {
                if (!Schema::hasColumn('my_classes', 'program_id')) {
                    $table->unsignedInteger('program_id')->nullable()->after('class_type_id');
                    $table->foreign('program_id')->references('id')->on('programs')->onDelete('set null');
                }
                if (!Schema::hasColumn('my_classes', 'semester_number')) {
                    $table->unsignedTinyInteger('semester_number')->nullable()->after('program_id');
                }
                if (!Schema::hasColumn('my_classes', 'academic_term_type')) {
                    $table->string('academic_term_type', 20)->default('semester')->after('semester_number');
                }
            });
        }

        if (Schema::hasTable('subjects')) {
            Schema::table('subjects', function (Blueprint $table) {
                if (!Schema::hasColumn('subjects', 'course_code')) {
                    $table->string('course_code', 30)->nullable()->after('name');
                }
                if (!Schema::hasColumn('subjects', 'department_id')) {
                    $table->unsignedInteger('department_id')->nullable()->after('teacher_id');
                    $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');
                }
                if (!Schema::hasColumn('subjects', 'course_type')) {
                    $table->string('course_type', 30)->default('core')->after('department_id'); // core, elective, lab, project, internship
                }
                if (!Schema::hasColumn('subjects', 'is_elective')) {
                    $table->boolean('is_elective')->default(false)->after('course_type');
                }
                if (!Schema::hasColumn('subjects', 'elective_group')) {
                    $table->string('elective_group', 60)->nullable()->after('is_elective');
                }
            });
        }

        if (Schema::hasTable('student_records')) {
            Schema::table('student_records', function (Blueprint $table) {
                if (!Schema::hasColumn('student_records', 'program_id')) {
                    $table->unsignedInteger('program_id')->nullable()->after('my_class_id');
                    $table->foreign('program_id')->references('id')->on('programs')->onDelete('set null');
                }
                if (!Schema::hasColumn('student_records', 'batch_year')) {
                    $table->string('batch_year', 20)->nullable()->after('session');
                }
                if (!Schema::hasColumn('student_records', 'current_semester')) {
                    $table->unsignedTinyInteger('current_semester')->nullable()->after('batch_year');
                }
                if (!Schema::hasColumn('student_records', 'university_reg_no')) {
                    $table->string('university_reg_no', 60)->nullable()->after('roll_no');
                }
                if (!Schema::hasColumn('student_records', 'symbol_no')) {
                    $table->string('symbol_no', 60)->nullable()->after('university_reg_no');
                }
            });
        }

        if (Schema::hasTable('exams')) {
            Schema::table('exams', function (Blueprint $table) {
                if (!Schema::hasColumn('exams', 'program_id')) {
                    $table->unsignedInteger('program_id')->nullable()->after('exam_type');
                    $table->foreign('program_id')->references('id')->on('programs')->onDelete('set null');
                }
                if (!Schema::hasColumn('exams', 'my_class_id')) {
                    $table->unsignedInteger('my_class_id')->nullable()->after('program_id');
                    $table->foreign('my_class_id')->references('id')->on('my_classes')->onDelete('set null');
                }
                if (!Schema::hasColumn('exams', 'semester_number')) {
                    $table->unsignedTinyInteger('semester_number')->nullable()->after('my_class_id');
                }
            });
        }

        if (Schema::hasTable('exam_records')) {
            Schema::table('exam_records', function (Blueprint $table) {
                if (!Schema::hasColumn('exam_records', 'sgpa')) {
                    $table->decimal('sgpa', 4, 2)->nullable()->after('gpa');
                }
                if (!Schema::hasColumn('exam_records', 'cgpa')) {
                    $table->decimal('cgpa', 4, 2)->nullable()->after('sgpa');
                }
                if (!Schema::hasColumn('exam_records', 'total_credits')) {
                    $table->decimal('total_credits', 6, 2)->nullable()->after('cgpa');
                }
                if (!Schema::hasColumn('exam_records', 'earned_credits')) {
                    $table->decimal('earned_credits', 6, 2)->nullable()->after('total_credits');
                }
                if (!Schema::hasColumn('exam_records', 'backlog_count')) {
                    $table->unsignedSmallInteger('backlog_count')->default(0)->after('earned_credits');
                }
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (!Schema::hasColumn('payments', 'program_id')) {
                    $table->unsignedInteger('program_id')->nullable()->after('my_class_id');
                    $table->foreign('program_id')->references('id')->on('programs')->onDelete('set null');
                }
                if (!Schema::hasColumn('payments', 'semester_number')) {
                    $table->unsignedTinyInteger('semester_number')->nullable()->after('program_id');
                }
                if (!Schema::hasColumn('payments', 'semester_label')) {
                    $table->string('semester_label', 60)->nullable()->after('semester_number');
                }
            });
        }

        if (!Schema::hasTable('student_course_enrollments')) {
            Schema::create('student_course_enrollments', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('student_record_id');
                $table->unsignedInteger('student_id');
                $table->unsignedInteger('my_class_id');
                $table->unsignedInteger('subject_id');
                $table->string('session', 40)->index();
                $table->string('enrollment_type', 20)->default('core'); // core, elective, retake, audit
                $table->string('status', 20)->default('enrolled'); // enrolled, dropped, completed
                $table->timestamps();

                $table->foreign('student_record_id')->references('id')->on('student_records')->onDelete('cascade');
                $table->foreign('student_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('my_class_id')->references('id')->on('my_classes')->onDelete('cascade');
                $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
                $table->unique(['student_id', 'my_class_id', 'subject_id', 'session'], 'unique_student_course_enrollment');
            });
        }

        if (!Schema::hasTable('student_backlogs')) {
            Schema::create('student_backlogs', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('student_id');
                $table->unsignedInteger('student_record_id');
                $table->unsignedInteger('program_id')->nullable();
                $table->unsignedInteger('my_class_id');
                $table->unsignedInteger('subject_id');
                $table->unsignedInteger('original_exam_id')->nullable();
                $table->string('original_session', 40);
                $table->unsignedSmallInteger('attempt_count')->default(1);
                $table->unsignedInteger('latest_exam_id')->nullable();
                $table->decimal('latest_marks', 6, 2)->nullable();
                $table->decimal('latest_gpa', 3, 2)->nullable();
                $table->string('latest_grade', 10)->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending, registered, cleared, failed_again
                $table->string('cleared_session', 40)->nullable();
                $table->timestamp('cleared_at')->nullable();
                $table->text('remarks')->nullable();
                $table->timestamps();

                $table->foreign('student_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('student_record_id')->references('id')->on('student_records')->onDelete('cascade');
                $table->foreign('program_id')->references('id')->on('programs')->onDelete('set null');
                $table->foreign('my_class_id')->references('id')->on('my_classes')->onDelete('cascade');
                $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
                $table->foreign('original_exam_id')->references('id')->on('exams')->onDelete('set null');
                $table->foreign('latest_exam_id')->references('id')->on('exams')->onDelete('set null');
                $table->unique(['student_id', 'my_class_id', 'subject_id', 'original_session'], 'unique_student_backlog');
            });
        }
    }

    /**
     * Reverse the migrations cleanly.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_backlogs');
        Schema::dropIfExists('student_course_enrollments');

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (Schema::hasColumn('payments', 'program_id')) {
                    $table->dropForeign(['program_id']);
                }
                $cols = array_values(array_filter([
                    'program_id',
                    'semester_number',
                    'semester_label',
                ], fn ($c) => Schema::hasColumn('payments', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('exam_records')) {
            Schema::table('exam_records', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    'sgpa',
                    'cgpa',
                    'total_credits',
                    'earned_credits',
                    'backlog_count',
                ], fn ($c) => Schema::hasColumn('exam_records', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('exams')) {
            Schema::table('exams', function (Blueprint $table) {
                if (Schema::hasColumn('exams', 'program_id')) {
                    $table->dropForeign(['program_id']);
                }
                if (Schema::hasColumn('exams', 'my_class_id')) {
                    $table->dropForeign(['my_class_id']);
                }
                $cols = array_values(array_filter([
                    'program_id',
                    'my_class_id',
                    'semester_number',
                ], fn ($c) => Schema::hasColumn('exams', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('student_records')) {
            Schema::table('student_records', function (Blueprint $table) {
                if (Schema::hasColumn('student_records', 'program_id')) {
                    $table->dropForeign(['program_id']);
                }
                $cols = array_values(array_filter([
                    'program_id',
                    'batch_year',
                    'current_semester',
                    'university_reg_no',
                    'symbol_no',
                ], fn ($c) => Schema::hasColumn('student_records', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('subjects')) {
            Schema::table('subjects', function (Blueprint $table) {
                if (Schema::hasColumn('subjects', 'department_id')) {
                    $table->dropForeign(['department_id']);
                }
                $cols = array_values(array_filter([
                    'course_code',
                    'department_id',
                    'course_type',
                    'is_elective',
                    'elective_group',
                ], fn ($c) => Schema::hasColumn('subjects', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('my_classes')) {
            Schema::table('my_classes', function (Blueprint $table) {
                if (Schema::hasColumn('my_classes', 'program_id')) {
                    $table->dropForeign(['program_id']);
                }
                $cols = array_values(array_filter([
                    'program_id',
                    'semester_number',
                    'academic_term_type',
                ], fn ($c) => Schema::hasColumn('my_classes', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        Schema::dropIfExists('programs');
        Schema::dropIfExists('departments');
    }
};
