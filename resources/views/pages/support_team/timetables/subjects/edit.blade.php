<div class="tab-pane fade" id="edit-subs">
    {{--If TimeTables Exist--}}
    @if($tts->count())
        @foreach($tts->chunk(2) as $chunk)
            <div class="row">
                @foreach($chunk as $tt)
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header header-elements-inline">
                                <h3 class="card-title font-weight-bold" style="font-size: 0.95rem;">
                                    {{ ($tt->exam_date ? 'Exam ('.date('D\, d/m/Y', strtotime($tt->exam_date)).')' : $tt->day) }}
                                    ({{ optional($tt->time_slot)->full ?? 'N/A' }}@if($tt->end_time_slot && $tt->end_ts_id != $tt->ts_id) &rarr; {{ $tt->end_time_slot->time_to }}@endif)
                                    @if($ttr->isClzRoutine())
                                        [{{ $tt->section ? $tt->section->name : __('All') }}]
                                    @endif
                                    - {{ $tt->getDisplayTitle() }}
                                </h3>
                                <div class="header-elements">
                                    <div class="list-icons">
                                        @if(Qs::userIsSuperAdmin())
                                            <a onclick="confirmDelete(this.id)" href="#" id="{{ $tt->id }}" title="DELETE"
                                               class="list-icons-item text-danger"><i class="icon-trash"></i></a>
                                            <form method="post" id="item-delete-{{ $tt->id }}"
                                                  action="{{ route('tt.delete', $tt->id) }}"
                                                  class="hidden">@csrf @method('delete')
                                            </form>
                                        @endif
                                        <a class="list-icons-item" data-action="collapse"></a>
                                    </div>
                                </div>
                            </div>

                            <div class="card-body">
                                <div class="col-md-12">
                                    <form method="post" action="{{ route('tt.update', $tt->id) }}">
                                        @csrf @method('PUT')

                                        <input name="ttr_id" value="{{ $ttr->id }}" type="hidden">

                                        <div class="tt-form-section"><i class="icon-calendar mr-2"></i>{{ $ttr->exam_id ? __('Exam Date') : __('Day') }}</div>

                                        @if($ttr->exam_id)
                                            {{--EXAM DATE--}}
                                            <div class="form-group row">
                                                <label for="edit-exam-date-{{ $tt->id }}" class="col-lg-3 col-form-label font-weight-semibold">Exam
                                                    Date <span class="text-danger">*</span></label>
                                                <div class="col-lg-9">
                                                    <input id="edit-exam-date-{{ $tt->id }}" autocomplete="off" name="exam_date"
                                                           value="{{ $tt->exam_date }}" required
                                                           type="text" class="form-control date-pick"
                                                           placeholder="Select Date...">
                                                </div>
                                            </div>

                                        @else
                                            {{--DAY--}}
                                            <div class="form-group row">
                                                <label for="edit-day-{{ $tt->id }}"
                                                       class="col-lg-3 col-form-label font-weight-semibold">Day
                                                    <span class="text-danger">*</span></label>
                                                <div class="col-lg-9">
                                                    <select id="edit-day-{{ $tt->id }}" name="day" required
                                                            class="form-control select"
                                                            data-placeholder="Select Day...">
                                                        @foreach(Qs::getDaysOfTheWeek() as $dw)
                                                            <option {{ $tt->day == $dw ? 'selected' : '' }} value="{{ $dw }}">{{ $dw }}</option>
                                                        @endforeach

                                                    </select>
                                                </div>
                                            </div>

                                        @endif
                                        @if($ttr->isClzRoutine())
                                            <div class="tt-form-section"><i class="icon-grid52 mr-2"></i>{{ __('CLZ Routine Options') }}</div>
                                            <div class="form-group row">
                                                <label for="edit-section-{{ $tt->id }}" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Section') }}</label>
                                                <div class="col-lg-9">
                                                    <select id="edit-section-{{ $tt->id }}" name="section_id" class="form-control select">
                                                        <option value="">{{ __('All Sections (Combined)') }}</option>
                                                        @foreach(($sections ?? []) as $sec)
                                                            <option {{ $tt->section_id == $sec->id ? 'selected' : '' }} value="{{ $sec->id }}">{{ $sec->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <label for="edit-entry-type-{{ $tt->id }}" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Entry Type') }}</label>
                                                <div class="col-lg-9">
                                                    <select id="edit-entry-type-{{ $tt->id }}" name="entry_type" class="form-control select clz-entry-type">
                                                        <option value="subject" {{ ($tt->entry_type ?? 'subject') === 'subject' ? 'selected' : '' }}>{{ __('Subject / Lecture / Lab') }}</option>
                                                        <option value="break" {{ ($tt->entry_type ?? 'subject') === 'break' ? 'selected' : '' }}>{{ __('Break') }}</option>
                                                        <option value="lwc" {{ ($tt->entry_type ?? 'subject') === 'lwc' ? 'selected' : '' }}>{{ __('LWC / Activity') }}</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="form-group row clz-custom-label-group" style="{{ ($tt->entry_type ?? 'subject') === 'subject' ? 'display:none;' : '' }}">
                                                <label for="edit-label-{{ $tt->id }}" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Label') }}</label>
                                                <div class="col-lg-9">
                                                    <input id="edit-label-{{ $tt->id }}" type="text" class="form-control" name="custom_label" value="{{ $tt->custom_label }}">
                                                </div>
                                            </div>
                                        @endif

                                        <div class="tt-form-section"><i class="icon-book mr-2"></i>{{ __('Subject & Timing') }}</div>

                                        {{--SUBJECT--}}
                                        <div class="form-group row clz-subject-group">
                                            <label for="edit-subject-{{ $tt->id }}"
                                                   class="col-lg-3 col-form-label font-weight-semibold">Subject
                                                <span class="text-danger">*</span></label>
                                            <div class="col-lg-9">
                                                <select {{ ($tt->entry_type ?? 'subject') === 'subject' ? 'required' : '' }} data-placeholder="Select Subject"
                                                        class="form-control select-search"
                                                        name="subject_id" id="edit-subject-{{ $tt->id }}">
                                                    <option value=""></option>
                                                    @foreach($subjects as $sub)
                                                        <option {{ $tt->subject_id == $sub->id ? 'selected' : '' }} value="{{ $sub->id }}">{{ $sub->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        {{--TIME SLOT--}}
                                        <div class="form-group row">
                                            <label for="edit-ts-{{ $tt->id }}" class="col-lg-3 col-form-label font-weight-semibold">{{ $ttr->isClzRoutine() ? __('Start Slot') : __('Time Slot') }} <span
                                                        class="text-danger">*</span></label>

                                            <div class="col-lg-9">
                                                <select data-placeholder="Select Time..." required class="select form-control" name="ts_id" id="edit-ts-{{ $tt->id }}">

                                                    <option value=""></option>
                                                    @foreach($time_slots as $tms)
                                                        <option {{ $tt->ts_id == $tms->id ? 'selected' : '' }} value="{{ $tms->id }}">{{ $tms->full }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        @if($ttr->isClzRoutine())
                                            <div class="form-group row">
                                                <label for="edit-end-ts-{{ $tt->id }}" class="col-lg-3 col-form-label font-weight-semibold">{{ __('End Slot') }}</label>
                                                <div class="col-lg-9">
                                                    <select name="end_ts_id" id="edit-end-ts-{{ $tt->id }}" class="form-control select">
                                                        <option value="">{{ __('Same as Start Slot') }}</option>
                                                        @foreach($time_slots as $tms)
                                                            <option {{ $tt->end_ts_id == $tms->id ? 'selected' : '' }} value="{{ $tms->id }}">{{ $tms->full }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <label for="edit-inst-{{ $tt->id }}" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Instructor') }}</label>
                                                <div class="col-lg-5 mb-2 mb-lg-0">
                                                    <input id="edit-inst-{{ $tt->id }}" type="text" class="form-control" name="instructor_label" value="{{ $tt->instructor_label }}" placeholder="{{ __('Initials') }}">
                                                </div>
                                                <div class="col-lg-4">
                                                    <input type="text" class="form-control" name="room" value="{{ $tt->room }}" placeholder="{{ __('Room') }}">
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <label for="edit-color-{{ $tt->id }}" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Color') }}</label>
                                                <div class="col-lg-9">
                                                    <select name="color" id="edit-color-{{ $tt->id }}" class="form-control select">
                                                        <option value="">{{ __('Default (White)') }}</option>
                                                        <option value="#FEF3C7" {{ $tt->color === '#FEF3C7' ? 'selected' : '' }}>{{ __('Amber / Yellow') }}</option>
                                                        <option value="#D1FAE5" {{ $tt->color === '#D1FAE5' ? 'selected' : '' }}>{{ __('Green') }}</option>
                                                        <option value="#FFEDD5" {{ $tt->color === '#FFEDD5' ? 'selected' : '' }}>{{ __('Orange / Coral') }}</option>
                                                        <option value="#DBEAFE" {{ $tt->color === '#DBEAFE' ? 'selected' : '' }}>{{ __('Blue') }}</option>
                                                        <option value="#CFFAFE" {{ $tt->color === '#CFFAFE' ? 'selected' : '' }}>{{ __('Cyan / Teal') }}</option>
                                                        <option value="#E2E8F0" {{ $tt->color === '#E2E8F0' ? 'selected' : '' }}>{{ __('Slate / Gray') }}</option>
                                                    </select>
                                                </div>
                                            </div>
                                        @endif

                                        {{--SUBMIT--}}
                                        <div class="text-right">
                                            <button type="submit" class="btn btn-primary">Submit Form <i class="icon-paperplane ml-2"></i>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    @else
        <div class="alert alert-info text-center">There are NO Records to Display. Add Subjects To The TimeTable Record
            & Refresh the page
        </div>
    @endif
</div>
