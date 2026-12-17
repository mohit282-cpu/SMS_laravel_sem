@extends('layouts.master')
@section('page_title', __('My Timetable'))
@section('content')

<div class="card">
    <div class="card-header header-elements-inline">
        <h2 class="card-title font-weight-bold mb-0" style="font-size: 1.1rem;"><i class="icon-calendar mr-2" style="color: #1A3D63;"></i>{{ __('Class Timetable') }}</h2>
        {!! Qs::getPanelOptions() !!}
    </div>

    <div class="card-body">
        <div class="tt-empty-state">
            <div class="tt-empty-icon"><i class="icon-calendar2"></i></div>
            <h5>{{ __('No timetable published for your class yet') }}</h5>
            <p>{{ __('Please check back later or contact your class teacher / school administrator.') }}</p>
        </div>
    </div>
</div>

@endsection
