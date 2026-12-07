<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Academic Transcript - {{ optional($student_record->user)->name }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #0A1931; margin: 20px; }
        .header { border-bottom: 2px solid #1A3D63; padding-bottom: 10px; margin-bottom: 14px; }
        .header h2 { margin: 0; font-size: 17px; color: #1A3D63; }
        .header p { margin: 2px 0; color: #526579; font-size: 10px; }
        .meta-table, .sem-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta-table td { padding: 5px 8px; border: 1px solid #D8E2EB; background: #F6FAFD; }
        .sem-header { background: #EAF0F5; padding: 6px 10px; border: 1px solid #D8E2EB; font-weight: bold; font-size: 11px; margin-top: 10px; }
        .sem-table th, .sem-table td { border: 1px solid #D8E2EB; padding: 5px 6px; text-align: left; }
        .sem-table th { background: #F1F5F9; font-size: 10px; text-transform: uppercase; }
        .text-center { text-align: center !important; }
        .summary-box { border: 1px solid #1A3D63; background: #F6FAFD; padding: 8px 12px; margin-bottom: 14px; }
        .signatures { width: 100%; margin-top: 36px; text-align: center; }
        .signatures td { width: 33%; padding-top: 24px; }
        .sig-line { border-top: 1px solid #526579; margin: 0 20px; padding-top: 4px; font-size: 10px; color: #526579; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $s['system_name'] ?? Qs::getSystemName() }}</h2>
        <p>{{ $s['address'] ?? '' }} {{ !empty($s['phone']) ? ' | ' . $s['phone'] : '' }}</p>
        <p style="font-weight:bold; color:#0A1931; margin-top:4px;">CONSOLIDATED SEMESTER ACADEMIC TRANSCRIPT</p>
    </div>

    <table class="meta-table">
        <tr>
            <td><strong>Student Name:</strong> {{ optional($student_record->user)->name }}</td>
            <td><strong>College ID:</strong> {{ $student_record->adm_no }}</td>
        </tr>
        <tr>
            <td><strong>Program:</strong> {{ optional($student_record->program)->name ?? optional($student_record->my_class)->name }}</td>
            <td><strong>Batch / CTEVT Reg No:</strong> {{ $student_record->batch_year ?: '-' }} / {{ $student_record->university_reg_no ?: '-' }}</td>
        </tr>
    </table>

    <div class="summary-box">
        <strong>CGPA:</strong> {{ number_format($cgpa, 2) }} / 4.00 ({{ $overall_grade }}) &nbsp;|&nbsp;
        <strong>Aggregate %:</strong> {{ number_format($overall_percentage ?? 0, 2) }}% &nbsp;|&nbsp;
        <strong>Division:</strong> {{ $division ?? $standing }} &nbsp;|&nbsp;
        <strong>Credits:</strong> {{ number_format($total_credits_earned, 1) }}/{{ number_format($total_credits_attempted, 1) }} &nbsp;|&nbsp;
        <strong>Pending Back Papers:</strong> {{ $pending_backlogs_count }}
    </div>

    @foreach($semesters as $sem)
        <div class="sem-header">
            {{ $sem['semester_name'] }} (Session: {{ $sem['session'] }}) &mdash;
            SGPA: {{ number_format($sem['sgpa'], 2) }} | {{ number_format($sem['percentage'] ?? 0, 2) }}% | {{ $sem['division'] ?? $sem['grade'] }} | Credits: {{ number_format($sem['credits_earned'], 1) }}/{{ number_format($sem['credits_attempted'], 1) }}
        </div>
        <table class="sem-table">
            <thead>
            <tr>
                <th>Code</th>
                <th>Course Title</th>
                <th class="text-center">Cr</th>
                <th class="text-center">Theory</th>
                <th class="text-center">Prac</th>
                <th class="text-center">Total</th>
                <th class="text-center">GP</th>
                <th class="text-center">Grade</th>
                <th class="text-center">Result</th>
            </tr>
            </thead>
            <tbody>
            @foreach($sem['courses'] as $c)
                <tr>
                    <td>{{ $c['course_code'] }}</td>
                    <td>{{ $c['course_title'] }}{{ $c['cleared_via_retake'] ? ' (Retake)' : '' }}</td>
                    <td class="text-center">{{ number_format($c['credit_hour'], 1) }}</td>
                    <td class="text-center">{{ $c['theory_mark'] !== null ? number_format($c['theory_mark'], 1) : '-' }}</td>
                    <td class="text-center">{{ $c['practical_mark'] !== null ? number_format($c['practical_mark'], 1) : '-' }}</td>
                    <td class="text-center">{{ $c['total_mark'] !== null ? number_format($c['total_mark'], 1) : '-' }}</td>
                    <td class="text-center">{{ number_format($c['gpa_point'], 2) }}</td>
                    <td class="text-center">{{ $c['grade_name'] }}</td>
                    <td class="text-center">{{ $c['is_passed'] ? 'PASS' : ($c['is_absent'] ? 'ABS' : 'BACKLOG') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endforeach

    <table class="signatures">
        <tr>
            <td><div class="sig-line">Prepared By (Exam Section)</div></td>
            <td><div class="sig-line">Controller of Examinations</div></td>
            <td><div class="sig-line">Campus Chief / Principal</div></td>
        </tr>
    </table>
</body>
</html>
