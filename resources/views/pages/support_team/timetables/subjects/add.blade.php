<div class="tab-pane fade" id="add-sub">
    <div class="col-md-8">
        @if($time_slots->isEmpty())
            <div class="alert alert-warning border-0">
                No time slots have been configured for this timetable yet. Please add time slots in the <strong>Manage Time Slots</strong> tab first.
            </div>
        @endif
        <form data-reload="page" class="ajax-store" method="post" action="{{ route('tt.store') }}">
            @csrf <input name="ttr_id" value="{{ $ttr->id }}" type="hidden">

            <div class="tt-form-section"><i class="icon-calendar mr-2"></i>{{ $ttr->exam_id ? __('Exam Schedule') : __('Class Days') }}</div>

            @if($ttr->exam_id)
                {{--EXAM DATE--}}
                <div class="form-group row">
                    <label class="col-lg-3 col-form-label font-weight-semibold">Exam Date <span
                                class="text-danger">*</span></label>
                    <div class="col-lg-9">
                        <input autocomplete="off" name="exam_date" value="{{ old('exam_date') }}" required type="text" class="form-control date-pick" placeholder="Select Date...">
                    </div>
                </div>

            @else
                {{--DAYS (Multi-day selection for fast routine building)--}}
                <div class="form-group row">
                    <label class="col-lg-3 col-form-label font-weight-semibold">Day(s) <span class="text-danger">*</span></label>

                    <div class="col-lg-9">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                            <small class="text-muted">Check one or multiple days to assign this period at once.</small>
                        </div>
                        <div class="tt-day-chips">
                            @foreach(Qs::getDaysOfTheWeek() as $dw)
                                <label class="tt-day-chip">
                                    <input type="checkbox" name="days[]" value="{{ $dw }}" {{ in_array($dw, (array) old('days', [])) ? 'checked' : '' }}>
                                    <span class="tt-day-chip-label">{{ $dw }}</span>
                                </label>
                            @endforeach
                        </div>
                        <button type="button" id="tt-select-school-days" class="btn btn-sm btn-light border mt-2">Select Sun–Fri</button>
                    </div>
                </div>

            @endif

            @if($ttr->isClzRoutine())
                <div class="tt-form-section"><i class="icon-grid52 mr-2"></i>{{ __('CLZ Routine Options') }}</div>

                {{--SECTION--}}
                <div class="form-group row">
                    <label for="section_id" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Section') }}</label>
                    <div class="col-lg-9">
                        <select class="form-control select" name="section_id" id="section_id">
                            <option value="">{{ __('All Sections (Combined)') }}</option>
                            @foreach(($sections ?? []) as $sec)
                                <option {{ old('section_id') == $sec->id ? 'selected' : '' }} value="{{ $sec->id }}">{{ $sec->name }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">{{ __('Choose a specific section (e.g. A or B) for lab splits, or All Sections for combined lectures/breaks.') }}</small>
                    </div>
                </div>

                {{--ENTRY TYPE--}}
                <div class="form-group row">
                    <label for="entry_type" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Entry Type') }}</label>
                    <div class="col-lg-9">
                        <select class="form-control select clz-entry-type" name="entry_type" id="entry_type">
                            <option value="subject" {{ old('entry_type', 'subject') === 'subject' ? 'selected' : '' }}>{{ __('Subject / Lecture / Lab') }}</option>
                            <option value="break" {{ old('entry_type') === 'break' ? 'selected' : '' }}>{{ __('Break') }}</option>
                            <option value="lwc" {{ old('entry_type') === 'lwc' ? 'selected' : '' }}>{{ __('LWC / Activity') }}</option>
                        </select>
                    </div>
                </div>

                <div class="form-group row clz-custom-label-group" style="display: none;">
                    <label for="custom_label" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Label') }}</label>
                    <div class="col-lg-9">
                        <input type="text" class="form-control" name="custom_label" id="custom_label" value="{{ old('custom_label') }}" placeholder="{{ __('e.g. Break or LWC') }}">
                    </div>
                </div>
            @endif

            <div class="tt-form-section"><i class="icon-book mr-2"></i>{{ __('Subject & Timing') }}</div>

            {{--SUBJECT--}}
            <div class="form-group row clz-subject-group">
                <label for="subject_id" class="col-lg-3 col-form-label font-weight-semibold">Subject
                    <span class="text-danger">*</span></label>
                <div class="col-lg-9">
                    <select required data-placeholder="Select Subject"
                            class="form-control select-search" name="subject_id" id="subject_id">
                        <option value=""></option>
                        @foreach($subjects as $sub)
                            <option {{ old('subject_id') == $sub->id ? 'selected' : '' }} value="{{ $sub->id }}">{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{--TIME SLOT--}}
            <div class="form-group row">

                <label for="ts_id" class="col-lg-3 col-form-label font-weight-semibold">{{ $ttr->isClzRoutine() ? __('Start Time Slot') : __('Time Slot') }} <span
                            class="text-danger">*</span></label>

                <div class="col-lg-9">
                    <select data-placeholder="Select Time..." required class="select form-control" name="ts_id"
                            id="ts_id">

                        <option value=""></option>
                        @foreach($time_slots as $tms)
                            <option {{ old('ts_id') == $tms->id ? 'selected' : '' }} value="{{ $tms->id }}">{{ $tms->full }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if($ttr->isClzRoutine())
                {{--END TIME SLOT (Multi-Period)--}}
                <div class="form-group row">
                    <label for="end_ts_id" class="col-lg-3 col-form-label font-weight-semibold">{{ __('End Time Slot') }}</label>
                    <div class="col-lg-9">
                        <select class="select form-control" name="end_ts_id" id="end_ts_id">
                            <option value="">{{ __('Same as Start Slot (Single Period)') }}</option>
                            @foreach($time_slots as $tms)
                                <option {{ old('end_ts_id') == $tms->id ? 'selected' : '' }} value="{{ $tms->id }}">{{ $tms->full }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">{{ __('Select an end slot to merge multiple consecutive periods (e.g. 2-period theory or 3-period lab).') }}</small>
                    </div>
                </div>

                {{--INSTRUCTOR INITIALS & ROOM--}}
                <div class="form-group row">
                    <label for="instructor_label" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Instructor(s)') }}</label>
                    <div class="col-lg-5 mb-2 mb-lg-0">
                        <input type="text" class="form-control" name="instructor_label" id="instructor_label" value="{{ old('instructor_label') }}" placeholder="{{ __('e.g. YRC or MT/MC') }}">
                    </div>
                    <div class="col-lg-4">
                        <input type="text" class="form-control" name="room" id="room" value="{{ old('room') }}" placeholder="{{ __('Room / Lab (optional)') }}">
                    </div>
                </div>

                {{--CELL COLOR--}}
                <div class="form-group row">
                    <label for="color" class="col-lg-3 col-form-label font-weight-semibold">{{ __('Highlight Color') }}</label>
                    <div class="col-lg-9">
                        <select class="form-control select" name="color" id="color">
                            <option value="">{{ __('Default (White)') }}</option>
                            <option value="#FEF3C7">{{ __('Amber / Yellow') }}</option>
                            <option value="#D1FAE5">{{ __('Green') }}</option>
                            <option value="#FFEDD5">{{ __('Orange / Coral') }}</option>
                            <option value="#DBEAFE">{{ __('Blue') }}</option>
                            <option value="#CFFAFE">{{ __('Cyan / Teal') }}</option>
                            <option value="#E2E8F0">{{ __('Slate / Gray') }}</option>
                        </select>
                    </div>
                </div>
            @endif


            <div class="text-right pt-3 border-top mt-4">
                <button type="submit" class="btn btn-primary px-4 font-weight-semibold">Submit form <i class="icon-paperplane ml-2"></i></button>
            </div>
        </form>
    </div>

</div>
