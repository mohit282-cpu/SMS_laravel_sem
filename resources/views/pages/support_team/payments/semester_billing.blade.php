@extends('layouts.master')
@section('page_title', __('Semester Fee Billing'))
@section('content')

    <div class="card sms-card mb-4">
        <div class="card-body p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
            <div>
                <h3 class="font-weight-bold mb-1 text-dark" style="font-size: 1.35rem;">
                    <i class="icon-cash3 mr-2" style="color: #1A3D63;"></i>{{ __('Semester Fee Billing & Backlog Invoicing') }}
                </h3>
                <p class="text-muted mb-0 font-size-sm">{{ __('Generate semester tuition, exam form, lab, or per-paper backlog fees for session :year', ['year' => $year]) }}</p>
            </div>
            <div class="d-flex mt-2 mt-md-0" style="gap: 0.5rem;">
                <a href="{{ route('payments.manage') }}" class="btn btn-outline-primary btn-sm font-weight-semibold">{{ __('Collect Fees') }}</a>
                <a href="{{ route('payments.index') }}" class="btn btn-light btn-sm border">{{ __('All Fee Structures') }}</a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-5 mb-4">
            <div class="card sms-card">
                <div class="card-header">
                    <h5 class="card-title font-weight-bold mb-0">{{ __('Generate Semester Invoices') }}</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('payments.generate_semester_invoices') }}">
                        @csrf
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Program (Optional if Semester selected)') }}</label>
                            <select name="program_id" class="form-control select-search">
                                <option value="">{{ __('Select Program...') }}</option>
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->id }}" {{ (string)$selected_program_id === (string)$prog->id ? 'selected' : '' }}>{{ $prog->code }} - {{ $prog->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Target Semester Cohort') }}</label>
                            <select name="my_class_id" class="form-control select-search">
                                <option value="">{{ __('All Semesters in Selected Program') }}</option>
                                @foreach($my_classes as $mc)
                                    <option value="{{ $mc->id }}" {{ (string)$selected_class_id === (string)$mc->id ? 'selected' : '' }}>
                                        {{ $mc->name }} @if($mc->program) ({{ $mc->program->code }}) @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Semester Label') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="semester_label" class="form-control" required placeholder="e.g. Semester I (2083)" value="{{ old('semester_label', 'Semester I (' . $year . ')') }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Fee Category') }} <span class="text-danger">*</span></label>
                                    <select name="fee_category" class="form-control" required>
                                        <option value="semester_tuition">{{ __('Semester Tuition Fee') }}</option>
                                        <option value="exam_form">{{ __('Exam Form Fee') }}</option>
                                        <option value="lab_fee">{{ __('Lab & Computing Fee') }}</option>
                                        <option value="backlog_fee">{{ __('Backlog / Re-exam Fee') }}</option>
                                        <option value="library_fee">{{ __('Library & Journal Fee') }}</option>
                                        <option value="admission_fee">{{ __('Semester Registration') }}</option>
                                        <option value="project_fee">{{ __('Project / Thesis Fee') }}</option>
                                        <option value="misc">{{ __('Other Fee') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Billing Calculation') }}</label>
                                    <select name="billing_mode" class="form-control" required>
                                        <option value="flat">{{ __('Flat Amount Per Student') }}</option>
                                        <option value="per_backlog">{{ __('Per Pending Backlog Paper') }} ({{ $pending_backlog_students }} {{ __('students') }})</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-semibold">{{ __('Amount (NPR)') }} <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="1" name="amount" class="form-control" required placeholder="e.g. 45000">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Due Date (BS YYYY-MM-DD)') }}</label>
                            <input type="text" name="due_date_bs" class="form-control nepali-datepicker" placeholder="e.g. 2083-02-15">
                        </div>

                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Remarks / Description') }}</label>
                            <input type="text" name="description" class="form-control" placeholder="{{ __('Optional invoice note...') }}">
                        </div>

                        <button type="submit" class="btn btn-primary btn-block font-weight-semibold">
                            <i class="icon-checkmark3 mr-1"></i>{{ __('Generate Semester Invoices') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7 mb-4">
            <div class="card sms-card">
                <div class="card-header">
                    <h5 class="card-title font-weight-bold mb-0">{{ __('Generated Semester Fee Batches') }} ({{ $year }})</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                            <tr>
                                <th>{{ __('Semester Label / Title') }}</th>
                                <th>{{ __('Program / Cohort') }}</th>
                                <th>{{ __('Amount') }}</th>
                                <th>{{ __('Due Date (BS)') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($semester_payments as $sp)
                                <tr>
                                    <td>
                                        <div class="font-weight-semibold">{{ $sp->title }}</div>
                                        <span class="sms-code-pill">{{ $sp->ref_no }}</span>
                                    </td>
                                    <td>
                                        @if($sp->program) <span class="badge badge-info mr-1">{{ $sp->program->code }}</span> @endif
                                        {{ optional($sp->my_class)->name ?? __('All Semesters') }}
                                    </td>
                                    <td class="sms-tabular font-weight-bold">NPR {{ number_format($sp->amount, 2) }}</td>
                                    <td class="sms-tabular">{{ $sp->due_date_bs ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">{{ __('No semester fee batches generated for this session yet.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
