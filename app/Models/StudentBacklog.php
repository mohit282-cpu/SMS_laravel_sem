<?php

namespace App\Models;

use App\User;
use Eloquent;

class StudentBacklog extends Eloquent
{
    protected $fillable = [
        'student_id',
        'student_record_id',
        'program_id',
        'my_class_id',
        'subject_id',
        'original_exam_id',
        'original_session',
        'attempt_count',
        'latest_exam_id',
        'latest_marks',
        'latest_gpa',
        'latest_grade',
        'status',
        'cleared_session',
        'cleared_at',
        'remarks',
    ];

    protected $casts = [
        'attempt_count' => 'integer',
        'latest_marks' => 'float',
        'latest_gpa' => 'float',
        'cleared_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function studentRecord()
    {
        return $this->belongsTo(StudentRecord::class, 'student_record_id');
    }

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function semester()
    {
        return $this->belongsTo(MyClass::class, 'my_class_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function originalExam()
    {
        return $this->belongsTo(Exam::class, 'original_exam_id');
    }

    public function latestExam()
    {
        return $this->belongsTo(Exam::class, 'latest_exam_id');
    }
}
