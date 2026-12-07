@extends('layouts.master')
@section('page_title', __('Academic Programs & Degrees'))
@section('content')

    {{-- Executive Header --}}
    <div class="card sms-card mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                <div class="d-flex align-items-center">
                    <div class="d-inline-flex align-items-center justify-content-center mr-3" style="width: 48px; height: 48px; border-radius: 12px; background: #EAF0F5;">
                        <i class="icon-graduation2 icon-2x" style="color: #1A3D63;"></i>
                    </div>
                    <div>
                        <h3 class="font-weight-bold mb-1 text-dark" style="font-size: 1.35rem;">
                            {{ __('Academic Programs & Degrees') }}
                        </h3>
                        <p class="text-muted mb-0 font-size-sm">
                            {{ __('CTEVT Diploma & Degree Programs (DIT, DCOM, DCE, DEE), 6-semester credit structure & automated cohort provisioning') }}
                        </p>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center mt-3 mt-md-0" style="gap: 0.5rem;">
                    <a href="{{ route('departments.index') }}" class="btn btn-outline-primary btn-sm font-weight-semibold">
                        <i class="icon-office mr-1"></i>{{ __('Departments') }}
                    </a>
                    <a href="{{ route('classes.index') }}" class="btn btn-outline-secondary btn-sm font-weight-semibold">
                        <i class="icon-windows2 mr-1"></i>{{ __('All Semesters') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- 4 Metric KPI Stat Cards --}}
    <div class="row mb-4">
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number sms-tabular">{{ Qs::formatNumber($total_programs) }}</div>
                    <div class="stat-label">{{ __('Total Programs') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-navy">
                    <i class="icon-graduation2" aria-hidden="true"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number sms-tabular">{{ Qs::formatNumber($active_programs) }}</div>
                    <div class="stat-label">{{ __('Active Degrees') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-emerald">
                    <i class="icon-checkmark-circle2" aria-hidden="true"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number sms-tabular">{{ Qs::formatNumber($total_semesters) }}</div>
                    <div class="stat-label">{{ __('Program Semesters') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-blue">
                    <i class="icon-windows2" aria-hidden="true"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number sms-tabular">{{ Qs::formatNumber($enrolled_students) }}</div>
                    <div class="stat-label">{{ __('Program Students') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-orange">
                    <i class="icon-users4" aria-hidden="true"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="card sms-card">
        <div class="card-header header-elements-inline">
            <h5 class="card-title font-weight-bold mb-0">{{ __('Programs Directory & Setup') }}</h5>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body">
            <ul class="nav nav-tabs nav-tabs-highlight mb-4">
                <li class="nav-item"><a href="#all-programs" class="nav-link active" data-toggle="tab"><i class="icon-list mr-1"></i> {{ __('Programs List') }}</a></li>
                <li class="nav-item"><a href="#new-program" class="nav-link" data-toggle="tab"><i class="icon-plus2 mr-1"></i> {{ __('Add New Program') }}</a></li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="all-programs">
                    @if($programs->isEmpty())
                        <x-empty-state
                            :title="__('No academic programs configured yet')"
                            :message="__('Create a bachelor, master, or diploma program to automatically generate its semesters.')"
                            icon="icon-graduation2"
                        />
                    @else
                        <div class="row mb-4">
                            @foreach($programs as $prog)
                                <div class="col-md-6 col-xl-4 mb-3">
                                    <div class="sms-program-card h-100 d-flex flex-column justify-content-between">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <span class="sms-code-pill">{{ $prog->code }}</span>
                                                <span class="badge {{ $prog->is_active ? 'badge-success' : 'badge-secondary' }}">
                                                    {{ ucwords(str_replace('_', ' ', $prog->degree_level)) }}
                                                </span>
                                            </div>
                                            <h5 class="font-weight-bold text-dark mb-1">{{ $prog->name }}</h5>
                                            <div class="font-size-xs text-muted mb-2">
                                                {{ optional($prog->department)->name ?? __('General Faculty') }}
                                                @if($prog->university_affiliation)
                                                    &bull; {{ $prog->university_affiliation }}
                                                @endif
                                            </div>
                                            <div class="d-flex flex-wrap font-size-xs text-secondary mb-3" style="gap: 0.75rem;">
                                                <span class="sms-tabular"><strong>{{ $prog->semesters_count }}</strong> / {{ $prog->total_semesters }} {{ __('Semesters') }}</span>
                                                <span class="sms-tabular"><strong>{{ number_format($prog->total_credits, 1) }}</strong> {{ __('Credits') }}</span>
                                                <span class="sms-tabular"><strong>{{ $prog->student_records_count }}</strong> {{ __('Students') }}</span>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center pt-2 border-top" style="gap: 0.4rem;">
                                            <form method="POST" action="{{ route('programs.generate_semesters', $prog->id) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-outline-primary btn-xs font-weight-semibold">
                                                    <i class="icon-sync mr-1"></i>{{ __('Generate Semesters') }}
                                                </button>
                                            </form>
                                            <a href="{{ route('programs.edit', $prog->id) }}" class="btn btn-light btn-xs border">
                                                <i class="icon-pencil mr-1"></i>{{ __('Edit') }}
                                            </a>
                                            @if(Qs::userIsSuperAdmin())
                                                <form method="POST" action="{{ route('programs.destroy', $prog->id) }}" class="d-inline" onsubmit="return confirm('{{ __('Delete this program?') }}');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-xs"><i class="icon-trash"></i></button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="tab-pane fade" id="new-program">
                    <form method="POST" action="{{ route('programs.store') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Program Name') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" required placeholder="e.g. Diploma in Computer Engineering" value="{{ old('name') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Program Code') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="code" class="form-control text-uppercase" required placeholder="e.g. DCOM" value="{{ old('code') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Degree / Diploma Level') }} <span class="text-danger">*</span></label>
                                    <select name="degree_level" class="form-control select" required>
                                        <option value="diploma" selected>{{ __('CTEVT Diploma (3-Year / 6-Semester)') }}</option>
                                        <option value="bachelor">{{ __('Bachelor (Undergraduate)') }}</option>
                                        <option value="master">{{ __('Master (Postgraduate)') }}</option>
                                        <option value="plus_two">{{ __('Pre-Diploma / Technical (+2)') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Department') }}</label>
                                    <select name="department_id" class="form-control select-search">
                                        <option value="">{{ __('Select Department...') }}</option>
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->id }}">{{ $dept->code }} - {{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Faculty / Grading Tier') }}</label>
                                    <select name="class_type_id" class="form-control select-search">
                                        <option value="">{{ __('Default Faculty Tier') }}</option>
                                        @foreach($class_types as $ct)
                                            <option value="{{ $ct->id }}">{{ $ct->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Total Semesters') }} <span class="text-danger">*</span></label>
                                    <input type="number" name="total_semesters" min="1" max="12" value="{{ old('total_semesters', 6) }}" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Total Credits') }} <span class="text-danger">*</span></label>
                                    <input type="number" step="0.5" name="total_credits" min="10" max="300" value="{{ old('total_credits', 120) }}" class="form-control" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Affiliated Council / University') }}</label>
                                    <input type="text" name="university_affiliation" class="form-control" placeholder="e.g. CTEVT (Council for Technical Education and Vocational Training)" value="{{ old('university_affiliation', 'CTEVT') }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Program Overview') }}</label>
                                    <input type="text" name="description" class="form-control" placeholder="{{ __('Short curriculum description...') }}" value="{{ old('description') }}">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-check">
                                <label class="form-check-label font-weight-semibold">
                                    <input type="checkbox" name="auto_generate_semesters" value="1" class="form-check-input" checked>
                                    {{ __('Automatically provision all Semester cohorts (Semester I to N) with default Section A') }}
                                </label>
                            </div>
                        </div>

                        <div class="text-right">
                            <button type="submit" class="btn btn-primary font-weight-semibold">
                                <i class="icon-checkmark3 mr-1"></i>{{ __('Create Program') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection
