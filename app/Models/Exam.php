<?php

namespace App\Models;

use Eloquent;

class Exam extends Eloquent
{
    protected $fillable = [
        'name',
        'term',
        'year',
        'exam_type',
        'program_id',
        'my_class_id',
        'semester_number',
        'start_date',
        'end_date',
        'start_date_bs',
        'end_date_bs',
        'status',
        'description',
        'published_by',
        'published_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'published_at' => 'datetime',
        'term' => 'integer',
        'semester_number' => 'integer',
    ];

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function publisher()
    {
        return $this->belongsTo(\App\User::class, 'published_by');
    }

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function semester()
    {
        return $this->belongsTo(MyClass::class, 'my_class_id');
    }
}
