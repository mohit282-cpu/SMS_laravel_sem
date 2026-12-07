@extends('layouts.master')
@section('page_title', __('Academic Departments & HODs'))
@section('content')

    <div class="card sms-card mb-4">
        <div class="card-body p-3 p-md-4 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
            <div>
                <h3 class="font-weight-bold mb-1 text-dark" style="font-size: 1.35rem;">
                    <i class="icon-office mr-2" style="color: #1A3D63;"></i>{{ __('Academic Departments & Faculty Heads') }}
                </h3>
                <p class="text-muted mb-0 font-size-sm">{{ __('Organize academic departments, assign Heads of Department (HOD) & group courses') }}</p>
            </div>
            <a href="{{ route('programs.index') }}" class="btn btn-outline-primary btn-sm font-weight-semibold mt-2 mt-md-0">
                <i class="icon-graduation2 mr-1"></i>{{ __('Manage Programs') }}
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card sms-card">
                <div class="card-header">
                    <h5 class="card-title font-weight-bold mb-0">{{ __('Departments List') }}</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                            <tr>
                                <th>{{ __('Code') }}</th>
                                <th>{{ __('Department Name') }}</th>
                                <th>{{ __('Head of Dept (HOD)') }}</th>
                                <th>{{ __('Programs') }}</th>
                                <th>{{ __('Courses') }}</th>
                                <th>{{ __('Action') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($departments as $dept)
                                <tr>
                                    <td><span class="sms-code-pill">{{ $dept->code }}</span></td>
                                    <td class="font-weight-semibold">{{ $dept->name }}</td>
                                    <td>{{ optional($dept->hod)->name ?? __('Not Assigned') }}</td>
                                    <td class="sms-tabular">{{ $dept->programs_count }}</td>
                                    <td class="sms-tabular">{{ $dept->subjects_count }}</td>
                                    <td>
                                        <div class="d-flex" style="gap: 0.35rem;">
                                            <a href="{{ route('departments.edit', $dept->id) }}" class="btn btn-light btn-xs border"><i class="icon-pencil"></i></a>
                                            @if(Qs::userIsSuperAdmin())
                                                <form method="POST" action="{{ route('departments.destroy', $dept->id) }}" onsubmit="return confirm('{{ __('Delete this department?') }}');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-xs"><i class="icon-trash"></i></button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">{{ __('No departments created yet.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sms-card">
                <div class="card-header">
                    <h5 class="card-title font-weight-bold mb-0">{{ __('Add Department') }}</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('departments.store') }}">
                        @csrf
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Department Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required placeholder="e.g. Computer Science & IT">
                        </div>
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Department Code') }} <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control text-uppercase" required placeholder="e.g. CSIT">
                        </div>
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Head of Department (HOD)') }}</label>
                            <select name="hod_id" class="form-control select-search">
                                <option value="">{{ __('Select Faculty Member...') }}</option>
                                @foreach($faculty_members as $fm)
                                    <option value="{{ $fm->id }}">{{ $fm->name }} ({{ ucwords(str_replace('_', ' ', $fm->user_type)) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Description') }}</label>
                            <textarea name="description" rows="2" class="form-control"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block font-weight-semibold">{{ __('Create Department') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection
