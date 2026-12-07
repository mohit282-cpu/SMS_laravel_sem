@extends('layouts.master')
@section('page_title', __('Edit Department'))
@section('content')

    <div class="card sms-card">
        <div class="card-header header-elements-inline">
            <h5 class="card-title font-weight-bold mb-0">{{ __('Edit Department:') }} {{ $department->name }}</h5>
            <a href="{{ route('departments.index') }}" class="btn btn-light btn-sm border">{{ __('Back') }}</a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('departments.update', $department->id) }}">
                @csrf @method('PUT')
                <div class="row">
                    <div class="col-md-5">
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Department Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required value="{{ old('name', $department->name) }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Code') }} <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control text-uppercase" required value="{{ old('code', $department->code) }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="font-weight-semibold">{{ __('Head of Department') }}</label>
                            <select name="hod_id" class="form-control select-search">
                                <option value="">{{ __('Not Assigned') }}</option>
                                @foreach($faculty_members as $fm)
                                    <option value="{{ $fm->id }}" {{ (int)$department->hod_id === (int)$fm->id ? 'selected' : '' }}>{{ $fm->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="font-weight-semibold">{{ __('Description') }}</label>
                    <textarea name="description" rows="2" class="form-control">{{ old('description', $department->description) }}</textarea>
                </div>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">{{ __('Save Changes') }}</button>
                </div>
            </form>
        </div>
    </div>

@endsection
