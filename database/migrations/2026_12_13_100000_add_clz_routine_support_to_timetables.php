<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('time_table_records')) {
            Schema::table('time_table_records', function (Blueprint $table) {
                if (!Schema::hasColumn('time_table_records', 'routine_type')) {
                    $table->string('routine_type', 20)->default('regular')->after('exam_id');
                }
                if (!Schema::hasColumn('time_table_records', 'department_name')) {
                    $table->string('department_name', 150)->nullable()->after('routine_type');
                }
                if (!Schema::hasColumn('time_table_records', 'class_start_date')) {
                    $table->string('class_start_date', 50)->nullable()->after('department_name');
                }
                if (!Schema::hasColumn('time_table_records', 'effective_date')) {
                    $table->string('effective_date', 50)->nullable()->after('class_start_date');
                }
            });
        }

        if (Schema::hasTable('time_tables')) {
            Schema::table('time_tables', function (Blueprint $table) {
                if (!Schema::hasColumn('time_tables', 'section_id')) {
                    $table->unsignedInteger('section_id')->nullable()->after('ttr_id');
                }
                if (!Schema::hasColumn('time_tables', 'end_ts_id')) {
                    $table->unsignedInteger('end_ts_id')->nullable()->after('ts_id');
                }
                if (!Schema::hasColumn('time_tables', 'entry_type')) {
                    $table->string('entry_type', 20)->default('subject')->after('subject_id');
                }
                if (!Schema::hasColumn('time_tables', 'custom_label')) {
                    $table->string('custom_label', 150)->nullable()->after('entry_type');
                }
                if (!Schema::hasColumn('time_tables', 'instructor_label')) {
                    $table->string('instructor_label', 100)->nullable()->after('custom_label');
                }
                if (!Schema::hasColumn('time_tables', 'room')) {
                    $table->string('room', 50)->nullable()->after('instructor_label');
                }
                if (!Schema::hasColumn('time_tables', 'color')) {
                    $table->string('color', 30)->nullable()->after('room');
                }
            });

            // Replace old unique index (ttr_id, ts_id, day) with section-aware index
            // so CLZ routines can schedule different subjects for Section A and Section B in the same slot.
            try {
                Schema::table('time_tables', function (Blueprint $table) {
                    $table->dropUnique('time_tables_ttr_id_ts_id_day_unique');
                });
            } catch (\Throwable $e) {
                // Index may already be dropped
            }

            try {
                Schema::table('time_tables', function (Blueprint $table) {
                    $table->unique(['ttr_id', 'ts_id', 'day', 'section_id'], 'tt_ttr_ts_day_section_unique');
                });
            } catch (\Throwable $e) {
                // Index may already exist
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('time_tables')) {
            try {
                Schema::table('time_tables', function (Blueprint $table) {
                    $table->dropUnique('tt_ttr_ts_day_section_unique');
                });
            } catch (\Throwable $e) {
            }

            Schema::table('time_tables', function (Blueprint $table) {
                $cols = ['section_id', 'end_ts_id', 'entry_type', 'custom_label', 'instructor_label', 'room', 'color'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('time_tables', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('time_table_records')) {
            Schema::table('time_table_records', function (Blueprint $table) {
                $cols = ['routine_type', 'department_name', 'class_start_date', 'effective_date'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('time_table_records', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
