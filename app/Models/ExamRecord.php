<?php

namespace App\Models;

use Eloquent;

class ExamRecord extends Eloquent
{
    protected $fillable = [
        'exam_id', 'my_class_id', 'student_id', 'section_id',
        'af', 'af_id', 'ps', 'ps_id', 't_comment', 'p_comment',
        'year', 'total', 'ave', 'class_ave', 'pos',
        'gpa', 'sgpa', 'cgpa', 'total_credits', 'earned_credits', 'backlog_count',
        'grade', 'result_status', 'attendance_days', 'working_days'
    ];

    protected $casts = [
        'gpa' => 'float',
        'sgpa' => 'float',
        'cgpa' => 'float',
        'total_credits' => 'float',
        'earned_credits' => 'float',
        'backlog_count' => 'integer',
    ];
}
