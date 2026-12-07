@extends('layouts.master')
@section('page_title', __('Edit Program') . ' - ' . $program->code)
@section('content')

    <div class="card sms-card">
        <div class="card-header header-elements-inline">
            <h5 class="card-title font-weight-bold mb-0">{{ __('Edit Program:') }} {{ $program->name }} ({{ $program->code }})</h5>
            <a href="{{ route('programs.index') }}" class="btn btn-light btn-sm border">{{ __('Back to Programs') }}</a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('programs.update', $program->id) }}">
                @csrf @method('PUT')
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Program Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required value="{{ old('name', $program->name) }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Program Code') }} <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control text-uppercase" required value="{{ old('code', $program->code) }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Degree Level') }}</label>
                            <select name="degree_level" class="form-control select" required>
                                @foreach(['bachelor' => 'Bachelor', 'master' => 'Master', 'diploma' => 'Diploma', 'plus_two' => '+2 / Higher Secondary'] as $k => $lbl)
                                    <option value="{{ $k }}" {{ $program->degree_level === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Department') }}</label>
                            <select name="department_id" class="form-control select-search">
                                <option value="">{{ __('None') }}</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ (int)$program->department_id === (int)$dept->id ? 'selected' : '' }}>{{ $dept->code }} - {{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Faculty / Grading Tier') }}</label>
                            <select name="class_type_id" class="form-control select-search">
                                <option value="">{{ __('None') }}</option>
                                @foreach($class_types as $ct)
                                    <option value="{{ $ct->id }}" {{ (int)$program->class_type_id === (int)$ct->id ? 'selected' : '' }}>{{ $ct->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Total Semesters') }}</label>
                            <input type="number" name="total_semesters" min="1" max="12" class="form-control" required value="{{ old('total_semesters', $program->total_semesters) }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Total Credits') }}</label>
                            <input type="number" step="0.5" name="total_credits" min="10" max="300" class="form-control" required value="{{ old('total_credits', $program->total_credits) }}">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Affiliated University') }}</label>
                            <input type="text" name="university_affiliation" class="form-control" value="{{ old('university_affiliation', $program->university_affiliation) }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Description') }}</label>
                            <input type="text" name="description" class="form-control" value="{{ old('description', $program->description) }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Status') }}</label>
                            <select name="is_active" class="form-control">
                                <option value="1" {{ $program->is_active ? 'selected' : '' }}>{{ __('Active') }}</option>
                                <option value="0" {{ !$program->is_active ? 'selected' : '' }}>{{ __('Inactive') }}</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="text-right">
                    <button type="submit" class="btn btn-primary">{{ __('Save Program Changes') }}</button>
                </div>
            </form>

            @if($semesters->isNotEmpty())
                <hr>
                <h6 class="font-weight-bold mb-2">{{ __('Configured Semesters') }}</h6>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    @foreach($semesters as $sem)
                        <a href="{{ route('students.list', $sem->id) }}" class="sms-sem-badge text-decoration-none">
                            {{ $sem->name }} ({{ __('Sem') }} {{ $sem->semester_number }})
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

@endsection
