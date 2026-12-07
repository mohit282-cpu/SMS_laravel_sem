@extends('layouts.master')
@section('page_title', __('Semester Course & Elective Enrollments'))
@section('content')

    <div class="card sms-card mb-4">
        <div class="card-body p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
            <div>
                <h3 class="font-weight-bold mb-1 text-dark" style="font-size: 1.35rem;">
                    <i class="icon-list-numbered mr-2" style="color: #1A3D63;"></i>{{ __('Course & Elective Enrollments') }}
                </h3>
                <p class="text-muted mb-0 font-size-sm">{{ __('Assign elective, core, or retake courses to students per semester and session') }}</p>
            </div>
            <a href="{{ route('subjects.index') }}" class="btn btn-outline-primary btn-sm font-weight-semibold mt-2 mt-md-0">
                <i class="icon-books mr-1"></i>{{ __('Manage Courses') }}
            </a>
        </div>
    </div>

    <div class="card sms-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('enrollments.index') }}" class="row align-items-end">
                <div class="col-md-5">
                    <label class="font-weight-semibold">{{ __('Semester / Cohort') }}</label>
                    <select name="my_class_id" class="form-control select-search" required>
                        <option value="">{{ __('Select Semester...') }}</option>
                        @foreach($semesters as $sem)
                            <option value="{{ $sem->id }}" {{ (string)$selected_class_id === (string)$sem->id ? 'selected' : '' }}>
                                {{ $sem->name }} @if($sem->program) ({{ $sem->program->code }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="font-weight-semibold">{{ __('Academic Session') }}</label>
                    <input type="text" name="session" class="form-control" value="{{ $session }}">
                </div>
                <div class="col-md-3 mt-2 mt-md-0">
                    <button type="submit" class="btn btn-primary btn-block font-weight-semibold">{{ __('Load Semester Roster') }}</button>
                </div>
            </form>
        </div>
    </div>

    @if($selected_class_id)
        <div class="row">
            <div class="col-lg-5 mb-4">
                <div class="card sms-card h-100">
                    <div class="card-header">
                        <h5 class="card-title font-weight-bold mb-0">{{ __('Enroll Students in Course') }}</h5>
                    </div>
                    <div class="card-body">
                        @if($courses->isEmpty() || $students->isEmpty())
                            <x-empty-state
                                :title="__('Courses or students missing')"
                                :message="__('Ensure this semester has configured courses and enrolled students first.')"
                                icon="icon-books"
                            />
                        @else
                            <form method="POST" action="{{ route('enrollments.store') }}">
                                @csrf
                                <input type="hidden" name="my_class_id" value="{{ $selected_class_id }}">
                                <input type="hidden" name="session" value="{{ $session }}">

                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Course') }} <span class="text-danger">*</span></label>
                                    <select name="subject_id" class="form-control select-search" required>
                                        @foreach($courses as $c)
                                            <option value="{{ $c->id }}">
                                                {{ $c->course_code ? $c->course_code . ' — ' : '' }}{{ $c->name }} ({{ $c->is_elective ? __('Elective') : ucfirst($c->course_type ?? 'Core') }}, {{ number_format($c->credit_hour ?: 3, 1) }} Cr)
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Enrollment Type') }}</label>
                                    <select name="enrollment_type" class="form-control" required>
                                        <option value="elective">{{ __('Elective Course') }}</option>
                                        <option value="core">{{ __('Core / Compulsory Course') }}</option>
                                        <option value="retake">{{ __('Backlog / Retake Course') }}</option>
                                        <option value="audit">{{ __('Audit Course') }}</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="font-weight-semibold mb-0">{{ __('Select Students') }} <span class="text-danger">*</span></label>
                                        <button type="button" class="btn btn-link btn-xs p-0" onclick="document.querySelectorAll('.enroll-st-cb').forEach(c => c.checked = !c.checked);">{{ __('Toggle All') }}</button>
                                    </div>
                                    <div class="border rounded p-2" style="max-height: 260px; overflow-y: auto;">
                                        @foreach($students as $st)
                                            <div class="form-check mb-1">
                                                <label class="form-check-label font-size-sm">
                                                    <input type="checkbox" name="student_record_ids[]" value="{{ $st->id }}" class="form-check-input enroll-st-cb">
                                                    <span class="sms-code-pill mr-1">{{ $st->adm_no }}</span> {{ optional($st->user)->name }}
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary btn-block font-weight-semibold">{{ __('Save Course Enrollments') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-7 mb-4">
                <div class="card sms-card h-100">
                    <div class="card-header">
                        <h5 class="card-title font-weight-bold mb-0">{{ __('Registered Course Enrollments') }} ({{ $enrollments->count() }})</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                <tr>
                                    <th>{{ __('Student') }}</th>
                                    <th>{{ __('Course') }}</th>
                                    <th>{{ __('Type') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($enrollments as $en)
                                    <tr>
                                        <td class="font-weight-semibold">{{ optional($en->student)->name }}</td>
                                        <td>
                                            @if(optional($en->subject)->course_code)
                                                <span class="sms-code-pill mr-1">{{ $en->subject->course_code }}</span>
                                            @endif
                                            {{ optional($en->subject)->name }}
                                        </td>
                                        <td><span class="badge badge-info">{{ ucfirst($en->enrollment_type) }}</span></td>
                                        <td>
                                            <form method="POST" action="{{ route('enrollments.destroy', $en->id) }}" onsubmit="return confirm('{{ __('Remove enrollment?') }}');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-xs"><i class="icon-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            {{ __('No custom course enrollments yet. Core subjects automatically apply to all semester students.') }}
                                        </td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

@endsection
