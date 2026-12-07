<?php

namespace App\Models;

use App\User;
use Eloquent;

class StudentCourseEnrollment extends Eloquent
{
    protected $fillable = [
        'student_record_id',
        'student_id',
        'my_class_id',
        'subject_id',
        'session',
        'enrollment_type',
        'status',
    ];

    public function studentRecord()
    {
        return $this->belongsTo(StudentRecord::class, 'student_record_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function semester()
    {
        return $this->belongsTo(MyClass::class, 'my_class_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }
}
