@extends('layouts.master')
@section('page_title', 'Student Marksheet')
@section('content')

    <div class="card">
        <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-center">
            <h2 class="card-title font-weight-bold mb-2 mb-md-0">{{ __('Semester Marksheet') }}: {{ $sr->user->name.' ('.$my_class->name.' '.optional($my_class->section->first())->name.')' }}</h2>
            <a href="{{ route('marks.transcript', Qs::hash($student_id)) }}" class="btn btn-primary btn-sm font-weight-semibold">
                <i class="icon-graduation2 mr-1"></i>{{ __('View Full Cumulative Transcript (CGPA)') }}
            </a>
        </div>
    </div>

    @foreach($exams as $ex)
        @foreach($exam_records->where('exam_id', $ex->id) as $exr)

                <div class="card">
                    <div class="card-header header-elements-inline">
                        <h3 class="card-title font-weight-bold m-0">{{ $ex->name.' - '.$ex->year }}</h3>
                        {!! Qs::getPanelOptions() !!}
                    </div>

                    <div class="card-body collapse">

                        {{--Sheet Table--}}
                        @include('pages.support_team.marks.show.sheet')

                        {{--Print & Download PDF Buttons--}}
                        <div class="text-center mt-3">
                            <a target="_blank" href="{{ route('marks.print', [Qs::hash($student_id), $ex->id, $year]) }}" class="btn btn-secondary btn-lg mr-2"><i class="icon-printer mr-2"></i>{{ __('Print Marksheet') }}</a>
                            <a href="{{ route('marks.pdf', [Qs::hash($student_id), $ex->id, $year]) }}" class="btn btn-danger btn-lg"><i class="icon-file-pdf mr-2"></i>{{ __('Download PDF') }}</a>
                        </div>

                    </div>

                </div>

            {{--    EXAM COMMENTS   --}}
            @include('pages.support_team.marks.show.comments')

            {{-- SKILL RATING --}}
            @include('pages.support_team.marks.show.skills')

        @endforeach
    @endforeach

@endsection
