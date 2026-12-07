<?php

namespace App\Models;

use Eloquent;

class Program extends Eloquent
{
    protected $fillable = [
        'name',
        'code',
        'class_type_id',
        'department_id',
        'degree_level',
        'total_semesters',
        'total_credits',
        'university_affiliation',
        'description',
        'is_active',
    ];

    protected $casts = [
        'total_semesters' => 'integer',
        'total_credits' => 'float',
        'is_active' => 'boolean',
    ];

    public function classType()
    {
        return $this->belongsTo(ClassType::class, 'class_type_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function semesters()
    {
        return $this->hasMany(MyClass::class, 'program_id')->orderBy('semester_number')->orderBy('name');
    }

    public function studentRecords()
    {
        return $this->hasMany(StudentRecord::class, 'program_id');
    }

    public function exams()
    {
        return $this->hasMany(Exam::class, 'program_id');
    }

    public static function romanSemester(int $num): string
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        return $map[$num] ?? (string) $num;
    }
}
