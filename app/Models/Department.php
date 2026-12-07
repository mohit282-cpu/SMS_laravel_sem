<?php

namespace App\Models;

use App\User;
use Eloquent;

class Department extends Eloquent
{
    protected $fillable = [
        'name',
        'code',
        'hod_id',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function hod()
    {
        return $this->belongsTo(User::class, 'hod_id');
    }

    public function programs()
    {
        return $this->hasMany(Program::class, 'department_id');
    }

    public function subjects()
    {
        return $this->hasMany(Subject::class, 'department_id');
    }
}
