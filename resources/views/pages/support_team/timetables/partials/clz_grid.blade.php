@php
    $cols = $clz_grid['cols'] ?? collect();
    $slots = $clz_grid['slots'] ?? collect();
    $rowsByDay = $clz_grid['rowsByDay'] ?? [];
    $isPrint = $isPrint ?? false;
@endphp

@if(empty($rowsByDay) || $slots->isEmpty())
    <div class="alert alert-info text-center mb-0">
        {{ __('No CLZ routine entries scheduled yet. Add time slots and subjects to view the routine grid.') }}
    </div>
@else
    <div class="{{ $isPrint ? '' : 'table-responsive' }}">
        <table class="{{ $isPrint ? 'clz-print-table' : 'table table-bordered table-sm text-center mb-0' }}" style="width:100%; border-collapse:collapse; border: 1.5px solid #222;">
            <thead>
                <tr style="background: #f1f5f9;">
                    <th rowspan="2" class="align-middle text-center" style="border: 1px solid #333; min-width: 90px;">{{ __('Working Day') }}</th>
                    <th rowspan="2" class="align-middle text-center" style="border: 1px solid #333; min-width: 130px;">{{ __('Period') }}</th>
                    <th colspan="{{ max(1, $cols->count()) }}" class="text-center font-weight-bold" style="border: 1px solid #333;">
                        {{ strtoupper(optional($my_class)->name ?? '') }}
                    </th>
                </tr>
                <tr style="background: #f8fafc;">
                    @foreach($cols as $col)
                        <th class="text-center font-weight-bold" style="border: 1px solid #333;">{{ $col->name }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($rowsByDay as $dayBlock)
                    @php
                        $dayName = $dayBlock['day'];
                        $dayShort = strlen($dayName) > 5 ? substr($dayName, 0, 3) : $dayName;
                        $rows = $dayBlock['rows'];
                        $rowCount = count($rows);
                    @endphp
                    @foreach($rows as $rIdx => $row)
                        @php $slot = $row['slot']; @endphp
                        <tr>
                            @if($rIdx === 0)
                                <td rowspan="{{ $rowCount }}" class="align-middle text-center font-weight-bold" style="border: 1px solid #333; background: #fff;">
                                    {{ $dayShort }}
                                </td>
                            @endif
                            <td class="align-middle text-center text-nowrap" style="border: 1px solid #333; font-size: 0.85rem;">
                                {{ $slot->time_from }} - {{ $slot->time_to }}
                            </td>
                            @foreach($row['cells'] as $cell)
                                @php
                                    $entry = $cell['entry'];
                                    $bgStyle = '';
                                    if ($entry) {
                                        if ($entry->color) {
                                            $bgStyle = 'background-color: ' . e($entry->color) . ';';
                                        } elseif ($entry->entry_type === \App\Models\TimeTable::ENTRY_BREAK) {
                                            $bgStyle = 'background-color: #f8fafc;';
                                        } elseif ($entry->entry_type === \App\Models\TimeTable::ENTRY_LWC) {
                                            $bgStyle = 'background-color: #f1f5f9;';
                                        }
                                    }
                                @endphp
                                <td
                                    @if($cell['rowspan'] > 1) rowspan="{{ $cell['rowspan'] }}" @endif
                                    @if($cell['colspan'] > 1) colspan="{{ $cell['colspan'] }}" @endif
                                    class="align-middle text-center"
                                    style="border: 1px solid #333; padding: 6px 8px; {{ $bgStyle }}"
                                >
                                    @if($entry)
                                        <div style="font-weight: 600; font-size: 0.88rem;">
                                            {{ $entry->getDisplayTitle() }}
                                        </div>
                                        @if($entry->room)
                                            <div style="font-size: 0.75rem; color: #334155;">({{ $entry->room }})</div>
                                        @endif
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
@endif
