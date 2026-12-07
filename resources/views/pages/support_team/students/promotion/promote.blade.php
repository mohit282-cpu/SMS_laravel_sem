<form method="post" action="{{ route('students.promote', [$fc, $fs, $tc, $ts]) }}">
    @csrf
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center p-3 mb-3 rounded" style="background: #F6FAFD; border: 1px solid #D8E2EB;">
        <div>
            <strong class="text-dark">{{ __('Semester Session Transition') }}</strong>
            <div class="font-size-xs text-muted">{{ __('Choose Same Session for Odd -> Even semester transitions within the same year, or Next Session for annual progression.') }}</div>
        </div>
        <div class="mt-2 mt-md-0" style="min-width: 260px;">
            <select name="session_mode" class="form-control form-control-sm">
                <option value="next_session">{{ __('Advance to Next Session') }} ({{ $new_year }})</option>
                <option value="same_session">{{ __('Keep Current Session') }} ({{ $old_year }} &bull; {{ __('Same Year Next Sem') }})</option>
            </select>
        </div>
    </div>

    <div class="table-responsive">
    <table class="table table-striped">
        <thead>
        <tr>
            <th>#</th>
            <th>{{ __('Photo') }}</th>
            <th>{{ __('Name') }}</th>
            <th>{{ __('Current Session') }}</th>
            <th>{{ __('Latest SGPA') }}</th>
            <th>{{ __('Pending Backlogs') }}</th>
            <th>{{ __('Action') }}</th>
        </tr>
        </thead>
        <tbody>
        @foreach($students->sortBy('user.name') as $sr)
            @php
                $bkCount = $pending_backlogs_by_student[$sr->user_id] ?? 0;
                $exRec = $latest_exam_records[$sr->user_id] ?? null;
            @endphp
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td><img class="rounded-circle" style="height: 30px; width: 30px;" src="{{ $sr->user->photo }}" alt="img"></td>
                <td>
                    <div class="font-weight-semibold">{{ $sr->user->name }}</div>
                    <span class="sms-code-pill">{{ $sr->adm_no }}</span>
                </td>
                <td>{{ $sr->session }}</td>
                <td class="sms-tabular font-weight-bold">{{ $exRec && ($exRec->sgpa ?? $exRec->gpa) !== null ? number_format($exRec->sgpa ?? $exRec->gpa, 2) : '-' }}</td>
                <td>
                    @if($bkCount > 0)
                        <span class="badge badge-danger">{{ $bkCount }} {{ __('Backlog(s)') }}</span>
                    @else
                        <span class="badge badge-success">{{ __('Clear') }}</span>
                    @endif
                </td>
                <td>
                    <select class="form-control select" name="p-{{$sr->id}}" id="p-{{$sr->id}}">
                        <option value="P" {{ $bkCount == 0 ? 'selected' : '' }}>{{ __('Promote') }}</option>
                        <option value="PB" {{ $bkCount > 0 ? 'selected' : '' }}>{{ __('Promote with Backlog') }}</option>
                        <option value="D">{{ __("Don't Promote (Detain)") }}</option>
                        <option value="G">{{ __('Graduated') }}</option>
                    </select>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    <div class="text-center mt-3">
        <button class="btn btn-success"><i class="icon-stairs-up mr-2"></i> {{ __('Promote Students') }}</button>
    </div>
</form>