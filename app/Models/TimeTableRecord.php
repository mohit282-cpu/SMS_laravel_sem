<?php

namespace App\Models;

use Eloquent;

class TimeTableRecord extends Eloquent
{
    public const ROUTINE_REGULAR = 'regular';
    public const ROUTINE_CLZ = 'clz';

    protected $fillable = [
        'name',
        'my_class_id',
        'exam_id',
        'routine_type',
        'department_name',
        'class_start_date',
        'effective_date',
        'year',
    ];

    public function isClzRoutine(): bool
    {
        return !$this->exam_id && $this->routine_type === self::ROUTINE_CLZ;
    }

    public function my_class()
    {
        return $this->belongsTo(MyClass::class);
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }
}
