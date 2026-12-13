<?php

namespace App\Http\Requests\TimeTable;

use Illuminate\Foundation\Http\FormRequest;

class TTRequest extends FormRequest
{

    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     * @return array
     */
    public function rules()
    {
        return [
            'exam_date' => 'sometimes|required|string|min:8',
            'day' => 'sometimes|required|string|min:6',
            'days' => 'sometimes|array|min:1',
            'days.*' => 'string|min:6',
            'entry_type' => 'nullable|in:subject,break,lwc',
            'subject_id' => 'nullable|required_unless:entry_type,break,lwc|exists:subjects,id',
            'ttr_id' => 'required|exists:time_table_records,id',
            'ts_id' => 'required|exists:time_slots,id',
            'end_ts_id' => 'nullable|exists:time_slots,id',
            'section_id' => 'nullable|exists:sections,id',
            'custom_label' => 'nullable|string|max:150',
            'instructor_label' => 'nullable|string|max:100',
            'room' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:30',
        ];
    }

    public function attributes()
    {
        return  [
            'subject_id' => 'Subject',
            'ttr_id' => 'TimeTable Record',
            'ts_id' => 'Time Slot',
        ];
    }

}
