<?php

namespace App\Http\Requests\MyClass;

use Illuminate\Foundation\Http\FormRequest;

class ClassCreate extends FormRequest
{

    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'name' => 'required|string|min:3',
            'code' => 'nullable|string|max:20|unique:my_classes,code',
            'class_type_id' => 'required|exists:class_types,id',
            'program_id' => 'nullable|exists:programs,id',
            'semester_number' => 'nullable|integer|min:1|max:12',
            'academic_term_type' => 'nullable|in:semester,annual',
        ];
    }

    public function attributes()
    {
        return  [
            'code' => 'Class Code',
            'class_type_id' => 'Class Type',
        ];
    }

}
