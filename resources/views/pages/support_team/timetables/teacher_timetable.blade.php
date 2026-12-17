@extends('layouts.master')
@section('page_title', __('My Teaching Timetable'))
@section('content')

<div class="card">
    <div class="card-header header-elements-inline">
        <div class="d-flex align-items-center justify-content-between">
            <h2 class="card-title font-weight-bold mb-0" style="font-size: 1.1rem;">
                <i class="icon-calendar mr-2" style="color: #1A3D63;"></i>{{ __('My Weekly Teaching Schedule') }}
            </h2>
            {!! Qs::getPanelOptions() !!}
        </div>
        @if($tts->isNotEmpty())
            <div class="mt-2 pt-2 border-top d-flex flex-wrap align-items-center gap-2">
                <span class="badge badge-primary tt-subject-pill"><i class="icon-windows2 mr-1"></i>{{ $tts->pluck('tt_record.my_class.name')->unique()->count() }} {{ __('Class(es)') }}</span>
                <span class="badge badge-info tt-subject-pill"><i class="icon-calendar mr-1"></i>{{ $tts->pluck('day')->unique()->count() }} {{ __('Day(s)') }}</span>
                <span class="badge badge-success tt-subject-pill"><i class="icon-calendar52 mr-1"></i>{{ $tts->pluck('ts_id')->unique()->count() }} {{ __('Period(s)') }}</span>
            </div>
        @endif
    </div>

    <div class="card-body">
        @if($tts->isEmpty())
            <div class="tt-empty-state">
                <div class="tt-empty-icon"><i class="icon-calendar"></i></div>
                <h5>{{ __('No teaching classes scheduled yet') }}</h5>
                <p>{{ __('Your assigned subjects have not been added to the timetable. Contact your school administrator or class teacher to publish your schedule.') }}</p>
            </div>
        @else
            @php
                $days = collect(Qs::getDaysOfTheWeek())->filter(function ($d) use ($tts) {
                    return $tts->where('day', $d)->isNotEmpty();
                })->values();

                $startTimes = $tts->map(function ($t) {
                    return (int) ($t->timestamp_from ?: strtotime('1970-01-01 ' . optional($t->time_slot)->time_from));
                })->unique()->sort()->values();

                $entryByDayStart = [];
                $endByDayStart = [];
                foreach ($tts as $t) {
                    $start = (int) ($t->timestamp_from ?: strtotime('1970-01-01 ' . optional($t->time_slot)->time_from));
                    $end = (int) ($t->timestamp_to ?: strtotime('1970-01-01 ' . optional($t->end_time_slot ?: $t->time_slot)->time_to));
                    $entryByDayStart[$t->day][$start] = $t;
                    $endByDayStart[$t->day][$start] = $end;
                }
            @endphp

            <div class="table-responsive">
                <table class="tt-weekly-grid">
                    <thead>
                        <tr>
                            <th class="tt-day-col">{{ __('Period') }}</th>
                            @foreach($days as $day)
                                <th>{{ $day }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($startTimes as $start)
                            @php
                                $rowLabel = null;
                            @endphp
                            <tr>
                                <td class="tt-day-col align-middle">
                                    @php
                                        $firstEntryForStart = null;
                                        foreach ($days as $d) {
                                            if (isset($entryByDayStart[$d][$start])) {
                                                $firstEntryForStart = $entryByDayStart[$d][$start];
                                                break;
                                            }
                                        }
                                        $slotLabel = '-';
                                        if ($firstEntryForStart) {
                                            $ts = $firstEntryForStart->time_slot;
                                            $endTs = $firstEntryForStart->end_time_slot;
                                            $from = $ts ? $ts->time_from : '-';
                                            $to = $endTs ? $endTs->time_to : ($ts ? $ts->time_to : '-');
                                            $slotLabel = $from . ' - ' . $to;
                                            $rowLabel = $slotLabel;
                                        }
                                    @endphp
                                    <span class="tt-time-chip">{{ $slotLabel }}</span>
                                </td>
                                @foreach($days as $day)
                                    @php
                                        $cellEntry = null;
                                        $rowspan = 1;
                                        $skip = false;
                                        if (isset($entryByDayStart[$day][$start])) {
                                            $cellEntry = $entryByDayStart[$day][$start];
                                            $entryEnd = $endByDayStart[$day][$start];
                                            $covered = $startTimes->filter(function ($s) use ($start, $entryEnd) {
                                                return (int) $s >= (int) $start && (int) $s < (int) $entryEnd;
                                            })->count();
                                            $rowspan = max(1, (int) $covered);
                                        } else {
                                            // Hide cells consumed by a rowspan from a previous row
                                            $prevStart = $startTimes->where(function ($s) use ($day, $start) {
                                                return (int) $s < (int) $start;
                                            })->last();
                                            if ($prevStart !== null && isset($entryByDayStart[$day][(int) $prevStart])) {
                                                $prevEntry = $entryByDayStart[$day][(int) $prevStart];
                                                $prevEnd = $endByDayStart[$day][(int) $prevStart];
                                                if ((int) $start < (int) $prevEnd) {
                                                    $skip = true;
                                                }
                                            }
                                        }
                                    @endphp
                                    @if($skip)
                                        @continue
                                    @endif
                                    <td
                                        @if($rowspan > 1) rowspan="{{ $rowspan }}" @endif
                                        class="align-middle text-center"
                                    >
                                        @if($cellEntry)
                                            <div class="tt-cell-entry" @if($cellEntry->color) style="background-color: {{ e($cellEntry->color) }}; border-color: {{ e($cellEntry->color) }};" @endif>
                                                <div class="tt-cell-title">{{ $cellEntry->getDisplayTitle() }}</div>
                                                @if($cellEntry->room)
                                                    <div class="tt-cell-meta"><i class="icon-location3 mr-1"></i>{{ e($cellEntry->room) }}</div>
                                                @endif
                                                @if($cellEntry->section)
                                                    <span class="tt-section-pill mt-1"><i class="icon-windows2 mr-1"></i>{{ e($cellEntry->section->name) }}</span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="tt-cell-empty">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                @php $_firstRecord = optional($tts->first()->tt_record); @endphp
                @if($_firstRecord && $_firstRecord->id)
                    <a target="_blank" href="{{ route('ttr.print', $_firstRecord->id) }}" class="btn btn-sm btn-light border"><i class="icon-printer mr-2"></i>{{ __('Print Timetable') }}</a>
                @endif
            </div>
        @endif
    </div>
</div>

@endsection
