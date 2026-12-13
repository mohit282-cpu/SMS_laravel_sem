<?php

namespace App\Models;

use Eloquent;

class TimeTable extends Eloquent
{
    public const ENTRY_SUBJECT = 'subject';
    public const ENTRY_BREAK = 'break';
    public const ENTRY_LWC = 'lwc';

    protected $fillable = [
        'ttr_id',
        'section_id',
        'ts_id',
        'end_ts_id',
        'exam_date',
        'day',
        'timestamp_from',
        'timestamp_to',
        'subject_id',
        'entry_type',
        'custom_label',
        'instructor_label',
        'room',
        'color',
    ];

    public function time_slot()
    {
        return $this->belongsTo(TimeSlot::class, 'ts_id');
    }

    public function end_time_slot()
    {
        return $this->belongsTo(TimeSlot::class, 'end_ts_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function tt_record()
    {
        return $this->belongsTo(TimeTableRecord::class, 'ttr_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function getDisplayTitle(): string
    {
        if ($this->entry_type === self::ENTRY_BREAK) {
            return $this->custom_label ?: 'Break';
        }

        if ($this->entry_type === self::ENTRY_LWC) {
            return $this->custom_label ?: 'LWC';
        }

        $title = $this->subject->name ?? ($this->custom_label ?: 'N/A');
        $instructor = $this->instructor_label ?: optional(optional($this->subject)->teacher)->name;

        return $instructor ? ($title . ' - ' . $instructor) : $title;
    }
}
