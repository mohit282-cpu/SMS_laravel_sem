@extends('layouts.master')
@section('page_title', __('Backlog & Re-exam Tracker'))
@section('content')

    <div class="card sms-card mb-4">
        <div class="card-body p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
            <div>
                <h3 class="font-weight-bold mb-1 text-dark" style="font-size: 1.35rem;">
                    <i class="icon-history mr-2" style="color: #1A3D63;"></i>{{ __('Backlogs, Re-exams & Retake Clearance') }}
                </h3>
                <p class="text-muted mb-0 font-size-sm">{{ __('Track failed/NG courses per student, register supplementary exams & clear backlogs into CGPA') }}</p>
            </div>
            <div class="d-flex flex-wrap mt-2 mt-md-0" style="gap: 0.5rem;">
                <form method="POST" action="{{ route('backlogs.sync') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary btn-sm font-weight-semibold">
                        <i class="icon-sync mr-1"></i>{{ __('Sync Backlogs from Exam Marks') }}
                    </button>
                </form>
                <a href="{{ route('exams.index') }}" class="btn btn-primary btn-sm font-weight-semibold">
                    <i class="icon-plus2 mr-1"></i>{{ __('Schedule Back Exam') }}
                </a>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number sms-tabular text-danger">{{ Qs::formatNumber($stats['pending']) }}</div>
                    <div class="stat-label">{{ __('Pending Backlogs') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-orange"><i class="icon-warning22"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number sms-tabular text-info">{{ Qs::formatNumber($stats['registered']) }}</div>
                    <div class="stat-label">{{ __('Registered for Retake') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-blue"><i class="icon-pencil7"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number sms-tabular text-success">{{ Qs::formatNumber($stats['cleared']) }}</div>
                    <div class="stat-label">{{ __('Cleared Backlogs') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-emerald"><i class="icon-checkmark-circle2"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sms-stat-card">
                <div>
                    <div class="stat-number sms-tabular">{{ Qs::formatNumber($stats['students']) }}</div>
                    <div class="stat-label">{{ __('Students With Backlogs') }}</div>
                </div>
                <div class="stat-icon-wrapper stat-icon-navy"><i class="icon-users"></i></div>
            </div>
        </div>
    </div>

    <div class="card sms-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('backlogs.index') }}" class="row align-items-end">
                <div class="col-md-4">
                    <label class="font-weight-semibold">{{ __('Program') }}</label>
                    <select name="program_id" class="form-control select-search">
                        <option value="">{{ __('All Programs') }}</option>
                        @foreach($programs as $prog)
                            <option value="{{ $prog->id }}" {{ (string)$filters['programId'] === (string)$prog->id ? 'selected' : '' }}>{{ $prog->code }} - {{ $prog->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="font-weight-semibold">{{ __('Semester') }}</label>
                    <select name="my_class_id" class="form-control select-search">
                        <option value="">{{ __('All Semesters') }}</option>
                        @foreach($semesters as $sem)
                            <option value="{{ $sem->id }}" {{ (string)$filters['classId'] === (string)$sem->id ? 'selected' : '' }}>{{ $sem->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="font-weight-semibold">{{ __('Status') }}</label>
                    <select name="status" class="form-control">
                        <option value="all">{{ __('All') }}</option>
                        <option value="pending" {{ $filters['status'] === 'pending' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                        <option value="registered" {{ $filters['status'] === 'registered' ? 'selected' : '' }}>{{ __('Registered') }}</option>
                        <option value="cleared" {{ $filters['status'] === 'cleared' ? 'selected' : '' }}>{{ __('Cleared') }}</option>
                    </select>
                </div>
                <div class="col-md-2 mt-2 mt-md-0">
                    <button type="submit" class="btn btn-primary btn-block font-weight-semibold">{{ __('Filter') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card sms-card">
        <div class="card-header">
            <h5 class="card-title font-weight-bold mb-0">{{ __('Backlog Records') }} ({{ $backlogs->count() }})</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover datatable-button-html5-columns">
                    <thead>
                    <tr>
                        <th>{{ __('Student') }}</th>
                        <th>{{ __('Semester') }}</th>
                        <th>{{ __('Course') }}</th>
                        <th>{{ __('Orig. Session') }}</th>
                        <th>{{ __('Attempts') }}</th>
                        <th>{{ __('Latest Score / Grade') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-right">{{ __('Actions') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($backlogs as $bl)
                        <tr>
                            <td>
                                <div class="font-weight-semibold">{{ optional($bl->student)->name }}</div>
                                <span class="sms-code-pill">{{ optional($bl->studentRecord)->adm_no }}</span>
                            </td>
                            <td>
                                <span class="sms-sem-badge">{{ optional($bl->semester)->name }}</span>
                            </td>
                            <td>
                                @if(optional($bl->subject)->course_code)
                                    <span class="sms-code-pill mr-1">{{ $bl->subject->course_code }}</span>
                                @endif
                                {{ optional($bl->subject)->name }}
                            </td>
                            <td class="sms-tabular">{{ $bl->original_session }}</td>
                            <td class="sms-tabular">{{ $bl->attempt_count }}</td>
                            <td class="sms-tabular">
                                {{ $bl->latest_marks !== null ? number_format($bl->latest_marks, 1) : '-' }}
                                <span class="badge {{ $bl->status === 'cleared' ? 'badge-success' : 'badge-danger' }} ml-1">{{ $bl->latest_grade ?: 'NG' }}</span>
                            </td>
                            <td>
                                @if($bl->status === 'cleared')
                                    <span class="badge badge-success">{{ __('Cleared') }} ({{ $bl->cleared_session }})</span>
                                @elseif($bl->status === 'registered')
                                    <span class="badge badge-info">{{ __('Registered') }}</span>
                                @else
                                    <span class="badge badge-danger">{{ __('Pending') }}</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="d-inline-flex" style="gap: 0.35rem;">
                                    <a href="{{ route('marks.transcript', Qs::hash($bl->student_id)) }}" class="btn btn-light btn-xs border" title="{{ __('View Transcript') }}">
                                        <i class="icon-file-text2"></i>
                                    </a>
                                    @if($bl->status !== 'cleared')
                                        <button type="button" class="btn btn-outline-primary btn-xs" data-toggle="modal" data-target="#registerModal{{ $bl->id }}">
                                            {{ __('Register Retake') }}
                                        </button>
                                        <button type="button" class="btn btn-primary btn-xs" data-toggle="modal" data-target="#resultModal{{ $bl->id }}">
                                            {{ __('Enter Retake Mark') }}
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        {{-- Register Modal --}}
                        <div class="modal fade" id="registerModal{{ $bl->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="POST" action="{{ route('backlogs.register_retake', $bl->id) }}" class="modal-content">
                                    @csrf
                                    <div class="modal-header">
                                        <h5 class="modal-title font-weight-bold">{{ __('Register Retake Exam') }}</h5>
                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                    </div>
                                    <div class="modal-body">
                                        <p class="font-size-sm text-muted">
                                            <strong>{{ optional($bl->student)->name }}</strong> &mdash; {{ optional($bl->subject)->name }}
                                        </p>
                                        <div class="form-group">
                                            <label class="font-weight-semibold">{{ __('Select Backlog / Final Exam') }}</label>
                                            <select name="exam_id" class="form-control" required>
                                                @foreach($back_exams as $ex)
                                                    <option value="{{ $ex->id }}">{{ $ex->name }} ({{ $ex->year }} &bull; {{ ucwords(str_replace('_', ' ', $ex->exam_type)) }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('Cancel') }}</button>
                                        <button type="submit" class="btn btn-primary">{{ __('Confirm Registration') }}</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        {{-- Enter Retake Result Modal --}}
                        <div class="modal fade" id="resultModal{{ $bl->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="POST" action="{{ route('backlogs.record_result', $bl->id) }}" class="modal-content">
                                    @csrf
                                    <div class="modal-header">
                                        <h5 class="modal-title font-weight-bold">{{ __('Record Retake Marks') }}</h5>
                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                    </div>
                                    <div class="modal-body">
                                        <p class="font-size-sm mb-3">
                                            <strong>{{ optional($bl->student)->name }}</strong><br>
                                            <span class="text-muted">{{ optional($bl->subject)->course_code }} {{ optional($bl->subject)->name }}</span>
                                        </p>
                                        <div class="form-group">
                                            <label class="font-weight-semibold">{{ __('Exam') }}</label>
                                            <select name="exam_id" class="form-control" required>
                                                @foreach($back_exams as $ex)
                                                    <option value="{{ $ex->id }}" {{ (int)$bl->latest_exam_id === (int)$ex->id ? 'selected' : '' }}>{{ $ex->name }} ({{ $ex->year }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        @php $sch = $bl->subject ? $bl->subject->getEffectiveScheme() : ['has_theory' => true, 'has_practical' => false, 'theory_max' => 100, 'practical_max' => 0]; @endphp
                                        <div class="row">
                                            @if($sch['has_theory'])
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="font-weight-semibold">{{ __('Theory Marks') }} (Max: {{ $sch['theory_max'] }})</label>
                                                        <input type="number" step="0.01" min="0" max="{{ $sch['theory_max'] }}" name="theory_mark" class="form-control">
                                                    </div>
                                                </div>
                                            @endif
                                            @if($sch['has_practical'])
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="font-weight-semibold">{{ __('Practical Marks') }} (Max: {{ $sch['practical_max'] }})</label>
                                                        <input type="number" step="0.01" min="0" max="{{ $sch['practical_max'] }}" name="practical_mark" class="form-control">
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('Cancel') }}</button>
                                        <button type="submit" class="btn btn-success">{{ __('Save & Update Backlog') }}</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

@endsection
