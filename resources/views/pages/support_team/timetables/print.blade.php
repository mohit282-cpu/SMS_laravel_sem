<html>
<head>
    <title>TimeTable - {{ $ttr->name.' - '.$ttr->year }}</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap');

        * { box-sizing: border-box; }
        body {
            font-family: 'IBM Plex Sans', 'Noto Sans Devanagari', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            color: #0A1931;
            font-size: 13px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
            background: #FFFFFF;
        }

        .print-screen-actions {
            display: flex;
            justify-content: flex-end;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            border-bottom: 2px solid #1A3D63;
            background: #F6FAFD;
            margin-bottom: 1rem;
        }

        .print-screen-actions .btn {
            font-size: 0.85rem;
            padding: 0.45rem 1rem;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid transparent;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .print-screen-actions .btn-primary {
            background: #1A3D63;
            color: #fff;
            border-color: #1A3D63;
        }

        .print-screen-actions .btn-outline {
            background: #fff;
            color: #1A3D63;
            border-color: #1A3D63;
        }

        @media print {
            .print-screen-actions { display: none !important; }
            .no-print { display: none !important; }
            body {
                background: #FFFFFF !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: 12px;
            }
            html { margin: 0; padding: 0; }
            .container { max-width: 100% !important; width: 100% !important; padding: 0 !important; margin: 0 !important; }
            #print { width: 100% !important; }
            td, th {
                padding: 10px 6px;
                text-align: center;
                font-size: 12.5px;
                border-color: #000 !important;
            }
            @page {
                size: landscape;
                margin: 8mm;
            }
        }

        td { text-align: center; }
        .text-muted { color: #596575; }
        .font-weight-semibold { font-weight: 600; }
        .font-weight-bold { font-weight: 700; }
        .badge {
            display: inline-block;
            padding: 0.2em 0.55em;
            font-size: 0.74rem;
            font-weight: 600;
            border-radius: 6px;
        }
        .badge-primary { background: #EAF2F8; color: #356A91; }
        .badge-secondary { background: #EAF0F5; color: #4A5B6E; }
        .badge-info { background: #EAF2F8; color: #356A91; }
        .badge-warning { background: #F7F0E2; color: #94651A; }
        .badge-success { background: #E8F3EC; color: #26734D; }
        .badge-light { background: #F6FAFD; color: #26394F; border: 1px solid #D8E2EB; }
        .text-center { text-align: center; }
        .d-block { display: block; }
        .d-inline-block { display: inline-block; }
        .mb-2 { margin-bottom: 0.5rem; }
        .mb-3 { margin-bottom: 1rem; }
        .mt-4 { margin-top: 1.5rem; }
        .mt-6 { margin-top: 2.5rem; }
        .py-4 { padding-top: 1rem; padding-bottom: 1rem; }
        .text-uppercase { text-transform: uppercase; }
        .table { width: 100%; border-collapse: collapse; margin-bottom: 0; }
        .table th, .table td { border: 1px solid #D8E2EB; padding: 0.5rem 0.6rem; }
        .table-bordered { border: 1px solid #D8E2EB; }
        .table-bordered th, .table-bordered td { border: 1px solid #D8E2EB; }
        .table-responsive { width: 100%; overflow-x: auto; }
        .table-striped tbody tr:nth-child(even) { background: #F6FAFD; }
        .bg-primary { background: #1A3D63 !important; color: #fff !important; }
        .thead-light th { background: #F6FAFD; color: #26394F; font-weight: 600; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.02em; }
        .sr-only-focusable { position: absolute; width: 1px; height: 1px; padding: 0; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }

        .clz-print-table { width: 100%; border-collapse: collapse; border: 1.5px solid #222; }
        .clz-print-table th, .clz-print-table td { border: 1px solid #333; padding: 6px 8px; font-size: 0.82rem; text-align: center; vertical-align: middle; }
        .clz-print-table thead { background: #f1f5f9; }
    </style>
</head>
<body>
<div class="container">
    <div class="print-screen-actions no-print">
        <a href="{{ route('ttr.show', $ttr->id) }}" class="btn btn-outline"><i class="icon-arrow-left mr-2"></i>{{ __('Back to View') }}</a>
        <button class="btn btn-primary" onclick="window.print()"><i class="icon-printer mr-2"></i>{{ __('Print Timetable') }}</button>
    </div>

    <div id="print" xmlns:margin-top="http://www.w3.org/1999/xhtml">
        {{-- Logo N School Details--}}
        <table width="100%">
            <tr>
                <td>
                    <strong><span style="color: #1b0c80; font-size: 25px;">{{ strtoupper(Qs::getSetting('system_name') ?: config('app.name', 'School Management System Academy')) }}</span></strong><br/>
                    <strong><span style="color: #000; font-size: 15px;"><i>{{ ucwords($s['address'] ?? '') }}</i></span></strong><br/>
                    <strong><span style="color: #000; text-decoration: underline; font-size: 15px;"><i>{{ config('app.url') }}</i></span></strong>
                    <br /><br />
                    <strong><span style="color: #000; font-size: 15px;">
                        {{ $ttr->isClzRoutine() ? ($ttr->department_name ?: 'CLZ ROUTINE') . ' - ' : 'TIMETABLE FOR ' }}{{ strtoupper($my_class->name. ' ('.$ttr->year.')' ) }}
                    </span></strong>
                    @if($ttr->isClzRoutine() && ($ttr->class_start_date || $ttr->effective_date))
                        <div style="margin-top: 6px; font-size: 13px; display: flex; justify-content: space-between;">
                            <span>@if($ttr->class_start_date)Class start from {{ $ttr->class_start_date }}@endif</span>
                            <span>@if($ttr->effective_date)Schedule effective from {{ $ttr->effective_date }}@endif</span>
                        </div>
                    @endif
                </td>
            </tr>
        </table>

        {{--Background Logo--}}
        <div style="position: relative; text-align: center; ">
            <img src="{{ Qs::getSchoolLogo($s['logo'] ?? null) }}"
                 style="max-width: 500px; max-height:600px; margin-top: 60px; position:absolute ; opacity: 0.2; margin-left: auto;margin-right: auto; left: 0; right: 0;" />
        </div>

        {{-- Tabulation Begins --}}
        @if($ttr->isClzRoutine())
            @include('pages.support_team.timetables.partials.clz_grid', ['clz_grid' => $clz_grid ?? [], 'my_class' => $my_class, 'isPrint' => true])
        @else
        <table cellpadding="0" style="width:100%; border-collapse:collapse; border: 1px solid #000; margin: 10px auto;" border="0">
            <thead>
            <tr>
                <th rowspan="2">Time <i class="icon-arrow-right7 ml-2"></i> <br> Date<i class="icon-arrow-down7 ml-2"></i>
                </th>
                @foreach($time_slots as $tms)
                    <th rowspan="2">{{ $tms->time_from }} <br>
                        {{ $tms->time_to }}
                    </th>
                @endforeach
            </tr>
            </thead>

            <tbody>
            @foreach($days as $day)
                <tr>
                    @if($ttr->exam_id)
                        <td><strong>{{ date('l', strtotime($day)) }} <br> {{ date('d/m/Y', strtotime($day)) }} </strong></td>
                    @else
                        <td><strong>{{ $day }}</strong></td>
                    @endif
                    @foreach($d_time->where('day', $day) as $dt)
                        <td>{{ $dt['subject'] }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </div>
</div>

<script>
    // Auto-print when opened directly as a print preview tab; harmless if blocked.
    window.print();
</script>
</body>
</html>
