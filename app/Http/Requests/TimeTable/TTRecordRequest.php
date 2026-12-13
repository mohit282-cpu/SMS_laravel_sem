<?php

namespace App\Http\Requests\TimeTable;

use Illuminate\Foundation\Http\FormRequest;

class TTRecordRequest extends FormRequest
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
        $common = [
            'my_class_id' => 'required|exists:my_classes,id',
            'exam_id' => 'nullable|exists:exams,id',
            'routine_type' => 'nullable|in:regular,clz',
            'department_name' => 'nullable|string|max:150',
            'class_start_date' => 'nullable|string|max:50',
            'effective_date' => 'nullable|string|max:50',
        ];

        if ($this->method() === 'POST') {
            return array_merge($common, [
                'name' => 'required|string|min:3|unique:time_table_records',
            ]);
        }

        return array_merge($common, [
            'name' => 'required|string|min:3|unique:time_table_records,name,'.$this->ttr,
        ]);
    }

    public function attributes()
    {
        return  [
            'my_class_id' => 'Class',
        ];
    }

}
