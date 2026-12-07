@extends('layouts.master')
@section('page_title', __('Academic Transcript (CGPA)') . ' - ' . optional($student_record->user)->name)
@section('content')

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3 no-print">
        <div>
            <h3 class="font-weight-bold mb-1 text-dark">{{ __('Official Semester & Cumulative Academic Transcript') }}</h3>
            <p class="text-muted mb-0 font-size-sm">{{ __('Credit-hour weighted SGPA across semesters & Cumulative CGPA with retake clearance') }}</p>
        </div>
        <div class="d-flex mt-2 mt-md-0" style="gap: 0.5rem;">
            <button type="button" onclick="window.print()" class="btn btn-light border btn-sm font-weight-semibold">
                <i class="icon-printer mr-1"></i>{{ __('Print Transcript') }}
            </button>
            <a href="{{ route('marks.transcript.pdf', Qs::hash($student_id)) }}" class="btn btn-primary btn-sm font-weight-semibold">
                <i class="icon-download mr-1"></i>{{ __('Download PDF') }}
            </a>
        </div>
    </div>

    <div class="sms-transcript-sheet">
        {{-- Institutional Masthead --}}
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center pb-3 mb-4 border-bottom">
            <div class="d-flex align-items-center">
                <img src="{{ Qs::getSchoolLogo() }}" alt="Logo" width="56" height="56" class="mr-3 rounded" style="object-fit: contain;">
                <div>
                    <h4 class="font-weight-bold text-dark mb-0">{{ $s['system_name'] ?? Qs::getSystemName() }}</h4>
                    <div class="font-size-xs text-muted">{{ $s['address'] ?? '' }} {{ !empty($s['phone']) ? '• ' . $s['phone'] : '' }}</div>
                    <div class="font-size-xs font-weight-bold text-uppercase mt-1" style="color: #1A3D63; letter-spacing: 0.05em;">
                        {{ __('Consolidated Semester Grade Sheet & Cumulative Transcript') }}
                    </div>
                </div>
            </div>
            <div class="mt-3 mt-md-0 text-md-right">
                <div class="sms-gpa-pill mb-1">
                    <span>CGPA:</span>
                    <span>{{ number_format($cgpa, 2) }} / 4.00</span>
                    <span>({{ $overall_grade }})</span>
                    @if(isset($overall_percentage) && $overall_percentage > 0)
                        <span>&bull; {{ number_format($overall_percentage, 2) }}%</span>
                    @endif
                </div>
                <div class="font-size-xs font-weight-semibold text-dark">{{ $division ?? $standing }}</div>
                <div class="font-size-xs text-muted">{{ $standing }}</div>
            </div>
        </div>

        {{-- Student Academic Identity Block --}}
        <div class="row mb-4 p-3 rounded" style="background-color: #F6FAFD; border: 1px solid #D8E2EB;">
            <div class="col-md-3 mb-2 mb-md-0">
                <div class="font-size-xs text-muted">{{ __('Student Name') }}</div>
                <div class="font-weight-bold text-dark">{{ optional($student_record->user)->name }}</div>
            </div>
            <div class="col-md-3 mb-2 mb-md-0">
                <div class="font-size-xs text-muted">{{ __('College ID / Roll No') }}</div>
                <div class="sms-tabular font-weight-semibold">{{ $student_record->adm_no }}</div>
            </div>
            <div class="col-md-3 mb-2 mb-md-0">
                <div class="font-size-xs text-muted">{{ __('Program & Batch') }}</div>
                <div class="font-weight-semibold">
                    {{ optional($student_record->program)->code ? $student_record->program->code . ' - ' : '' }}{{ optional($student_record->program)->name ?? optional($student_record->my_class)->name }}
                    @if($student_record->batch_year) ({{ __('Batch') }} {{ $student_record->batch_year }}) @endif
                </div>
            </div>
            <div class="col-md-3">
                <div class="font-size-xs text-muted">{{ __('CTEVT Reg / Exam Symbol No.') }}</div>
                <div class="sms-tabular font-weight-semibold">
                    {{ $student_record->university_reg_no ?: '-' }} / {{ $student_record->symbol_no ?: '-' }}
                </div>
            </div>
        </div>

        {{-- Cumulative Summary Strip --}}
        <div class="row mb-4">
            <div class="col-sm-3 col-6 mb-2">
                <div class="border rounded p-2 text-center">
                    <div class="font-size-xs text-muted">{{ __('Credits Attempted') }}</div>
                    <div class="h5 font-weight-bold mb-0 sms-tabular">{{ number_format($total_credits_attempted, 1) }}</div>
                </div>
            </div>
            <div class="col-sm-3 col-6 mb-2">
                <div class="border rounded p-2 text-center">
                    <div class="font-size-xs text-muted">{{ __('Credits Earned') }}</div>
                    <div class="h5 font-weight-bold mb-0 sms-tabular text-success">{{ number_format($total_credits_earned, 1) }}</div>
                </div>
            </div>
            <div class="col-sm-3 col-6">
                <div class="border rounded p-2 text-center">
                    <div class="font-size-xs text-muted">{{ __('Pending Backlogs') }}</div>
                    <div class="h5 font-weight-bold mb-0 sms-tabular {{ $pending_backlogs_count > 0 ? 'text-danger' : 'text-success' }}">{{ $pending_backlogs_count }}</div>
                </div>
            </div>
            <div class="col-sm-3 col-6">
                <div class="border rounded p-2 text-center">
                    <div class="font-size-xs text-muted">{{ __('Retakes Cleared') }}</div>
                    <div class="h5 font-weight-bold mb-0 sms-tabular">{{ $cleared_backlogs_count }}</div>
                </div>
            </div>
        </div>

        @if($semesters->isEmpty())
            <x-empty-state
                :title="__('No semester results recorded yet')"
                :message="__('Marks and grades will appear here once semester examinations are evaluated.')"
                icon="icon-graduation2"
            />
        @else
            @foreach($semesters as $sem)
                <div class="mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 pb-1 border-bottom">
                        <div>
                            <span class="sms-sem-badge mr-2">{{ $sem['semester_name'] }}</span>
                            <span class="font-size-xs text-muted">{{ __('Session') }}: {{ $sem['session'] }} @if($sem['exam_name']) &bull; {{ $sem['exam_name'] }} @endif</span>
                        </div>
                        <div class="font-size-sm sms-tabular">
                            <strong>SGPA:</strong> <span class="font-weight-bold text-primary">{{ number_format($sem['sgpa'], 2) }}</span>
                            @if(isset($sem['percentage']))
                                <span class="mx-2">|</span>
                                <strong>{{ __('Percentage') }}:</strong> {{ number_format($sem['percentage'], 2) }}%
                            @endif
                            <span class="mx-2">|</span>
                            <strong>{{ __('Division / Result') }}:</strong> {{ $sem['division'] ?? $sem['grade'] }}
                            <span class="mx-2">|</span>
                            <strong>{{ __('Credits') }}:</strong> {{ number_format($sem['credits_earned'], 1) }}/{{ number_format($sem['credits_attempted'], 1) }}
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0">
                            <thead>
                            <tr>
                                <th>{{ __('Code') }}</th>
                                <th>{{ __('Course Title') }}</th>
                                <th class="text-center">{{ __('Credit') }}</th>
                                <th class="text-center">{{ __('Theory') }}</th>
                                <th class="text-center">{{ __('Practical') }}</th>
                                <th class="text-center">{{ __('Total') }}</th>
                                <th class="text-center">{{ __('GP') }}</th>
                                <th class="text-center">{{ __('Grade') }}</th>
                                <th class="text-center">{{ __('Status') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($sem['courses'] as $c)
                                <tr>
                                    <td><span class="sms-code-pill">{{ $c['course_code'] }}</span></td>
                                    <td class="font-weight-semibold">
                                        {{ $c['course_title'] }}
                                        @if($c['cleared_via_retake'])
                                            <span class="badge badge-info ml-1">{{ __('Retake Cleared') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ number_format($c['credit_hour'], 1) }}</td>
                                    <td class="text-center">{{ $c['theory_mark'] !== null ? number_format($c['theory_mark'], 1) : '-' }}</td>
                                    <td class="text-center">{{ $c['practical_mark'] !== null ? number_format($c['practical_mark'], 1) : '-' }}</td>
                                    <td class="text-center font-weight-bold">{{ $c['total_mark'] !== null ? number_format($c['total_mark'], 1) : '-' }}</td>
                                    <td class="text-center font-weight-bold">{{ number_format($c['gpa_point'], 2) }}</td>
                                    <td class="text-center">
                                        <span class="badge {{ $c['is_passed'] ? 'badge-success' : 'badge-danger' }}">{{ $c['grade_name'] }}</span>
                                    </td>
                                    <td class="text-center font-size-xs">
                                        @if($c['is_exempt']) {{ __('Exempt') }}
                                        @elseif($c['is_absent']) <span class="text-danger font-weight-bold">{{ __('Absent') }}</span>
                                        @elseif($c['is_passed']) <span class="text-success font-weight-semibold">{{ __('Passed') }}</span>
                                        @else <span class="text-danger font-weight-bold">{{ __('Backlog') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        @endif

        {{-- Signatory Footer --}}
        <div class="row mt-5 pt-4 border-top text-center font-size-xs text-muted">
            <div class="col-4">
                <div class="border-top pt-2 mx-3">{{ __('Prepared By (Exam Section)') }}</div>
            </div>
            <div class="col-4">
                <div class="border-top pt-2 mx-3">{{ __('Controller of Examinations') }}</div>
            </div>
            <div class="col-4">
                <div class="border-top pt-2 mx-3">{{ __('Campus Chief / Principal') }}</div>
            </div>
        </div>
    </div>

@endsection
