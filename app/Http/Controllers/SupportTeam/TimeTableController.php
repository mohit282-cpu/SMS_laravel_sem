<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Requests\TimeTable\TSRequest;
use App\Http\Requests\TimeTable\TTRecordRequest;
use App\Http\Requests\TimeTable\TTRequest;
use App\Models\Setting;
use App\Repositories\ExamRepo;
use App\Repositories\MyClassRepo;
use App\Repositories\TimeTableRepo;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TimeTableController extends Controller
{
    protected $tt, $my_class, $exam, $year;

    public function __construct(TimeTableRepo $tt, MyClassRepo $mc, ExamRepo $exam)
    {
        $this->tt = $tt;
        $this->my_class = $mc;
        $this->exam = $exam;

        $this->middleware('super_admin', ['only' => ['delete', 'delete_record']]);
        $this->middleware(function ($request, $next) {
            $this->year = $this->getYear();
            return $next($request);
        });
    }

    public function getYear()
    {
        if (!$this->year) {
            $this->year = Qs::getCurrentSession();
        }
        return $this->year;
    }

    public function __get($name)
    {
        if ($name === 'year') {
            return $this->getYear();
        }
        return null;
    }

    public function my_timetable()
    {
        $user = auth()->user();

        if (Qs::userIsStudent()) {
            $sr = \App\Models\StudentRecord::where('user_id', $user->id)->first();
            if (!$sr) {
                return back()->with('flash_danger', __('Student record not found.'));
            }
            $ttr = \App\Models\TimeTableRecord::where('my_class_id', $sr->my_class_id)->whereNull('exam_id')->first()
                ?? \App\Models\TimeTableRecord::where('my_class_id', $sr->my_class_id)->first();

            if (!$ttr) {
                return view('pages.support_team.timetables.my_timetable', ['empty' => true]);
            }
            return redirect()->route('ttr.show', $ttr->id);
        }

        if (Qs::userIsTeacher()) {
            $subjectIds = \App\Models\Subject::where('teacher_id', $user->id)->pluck('id');
            $tts = \App\Models\TimeTable::whereIn('subject_id', $subjectIds)
                ->with(['subject', 'time_slot', 'end_time_slot', 'section', 'tt_record.my_class'])
                ->get();

            return view('pages.support_team.timetables.teacher_timetable', compact('tts', 'user'));
        }

        if (Qs::userIsParent()) {
            $children = \App\Models\StudentRecord::where('my_parent_id', $user->id)->with(['user', 'my_class'])->get();
            return view('pages.support_team.timetables.parent_children_timetable', compact('children'));
        }

        return redirect()->route('tt.index');
    }

    public function student_timetable($student_id)
    {
        $student_id = Qs::decodeHash($student_id) ?: $student_id;
        $user = auth()->user();

        if (Qs::userIsStudent() && $user->id != $student_id) {
            abort(403);
        }

        if (Qs::userIsParent() && !Qs::userIsMyChild($student_id, $user->id)) {
            abort(403);
        }

        $sr = \App\Models\StudentRecord::where('user_id', $student_id)->first();
        if (!$sr) {
            return back()->with('flash_danger', __('Student record not found.'));
        }

        $ttr = \App\Models\TimeTableRecord::where('my_class_id', $sr->my_class_id)->whereNull('exam_id')->first()
            ?? \App\Models\TimeTableRecord::where('my_class_id', $sr->my_class_id)->first();

        if (!$ttr) {
            return view('pages.support_team.timetables.my_timetable', ['empty' => true]);
        }

        return redirect()->route('ttr.show', $ttr->id);
    }

    public function index()
    {
        if (Qs::userIsStudent() || Qs::userIsParent()) {
            return redirect()->route('tt.my_timetable');
        }

        if (Qs::userIsTeacher()) {
            $user = auth()->user();
            $assignedClassIds = \App\Models\Section::where('teacher_id', $user->id)->pluck('my_class_id')
                ->merge(\App\Models\Subject::where('teacher_id', $user->id)->pluck('my_class_id'))
                ->unique();

            $d['my_classes'] = $this->my_class->all()->whereIn('id', $assignedClassIds);
            $d['exams'] = $this->exam->getExam(['year' => $this->getYear()])->filter(function($ex) {
                return $ex->isPublished();
            });

            $d['tt_records'] = $this->tt->getAllRecords()->filter(function($rec) use ($assignedClassIds) {
                if (!$assignedClassIds->contains($rec->my_class_id)) {
                    return false;
                }
                if ($rec->exam_id) {
                    $ex = $this->exam->find($rec->exam_id);
                    return $ex && $ex->isPublished();
                }
                return true;
            });

            return view('pages.support_team.timetables.index', $d);
        }

        if (!Qs::userIsTeamSA()) {
            abort(403);
        }

        $d['exams'] = $this->exam->getExam(['year' => $this->getYear()]);
        $d['my_classes'] = $this->my_class->all();
        $d['tt_records'] = $this->tt->getAllRecords();

        return view('pages.support_team.timetables.index', $d);
    }

    public function manage($ttr_id)
    {
        $d['ttr_id'] = $ttr_id;
        $d['ttr'] = $ttr = $this->tt->findRecord($ttr_id);
        if (!$ttr) {
            return Qs::goWithDanger('tt.index');
        }

        if (!$this->canManageTimeTableRecord($ttr)) {
            abort(403, __('Only assigned class teachers can manage class timetable.'));
        }

        $d['time_slots'] = $this->tt->getTimeSlotByTTR($ttr_id);
        $d['ts_existing'] = $this->tt->getExistingTS($ttr_id);
        $d['subjects'] = $this->my_class->getSubject(['my_class_id' => $ttr->my_class_id])->get();
        $d['my_class'] = $this->my_class->find($ttr->my_class_id);
        $d['sections'] = \App\Models\Section::where('my_class_id', $ttr->my_class_id)->orderBy('name')->get();

        if($ttr->exam_id){
            $d['exam_id'] = $ttr->exam_id;
            $d['exam'] = $this->exam->find($ttr->exam_id);
        }

        $d['tts'] = $this->tt->getTimeTable(['ttr_id' => $ttr_id]);
        if ($ttr->isClzRoutine()) {
            $d['clz_grid'] = $this->buildClzGrid($ttr, $d['time_slots'], $d['tts'], $d['sections']);
        }

        return view('pages.support_team.timetables.manage', $d);
    }

    public function store(TTRequest $req)
    {
        $ttr = $this->tt->findRecord($req->ttr_id);
        if (!$ttr) {
            return response()->json(['msg' => __('Record not found.'), 'ok' => false], 404);
        }

        if (!$this->canManageTimeTableRecord($ttr)) {
            return response()->json(['msg' => __('Only assigned class teachers can manage class timetable.'), 'ok' => false], 403);
        }

        $prepared = $this->prepareTimeTableEntry($req, $ttr);
        if (!$prepared['ok']) {
            return response()->json(['msg' => $prepared['msg'], 'ok' => false], $prepared['status']);
        }

        $day_col = $req->exam_date ? 'exam_date' : 'day';
        $targets = $req->exam_date
            ? [$req->exam_date]
            : ($req->filled('days') && is_array($req->days) ? array_values(array_unique($req->days)) : [$req->day]);

        $targets = array_filter($targets);
        if (empty($targets)) {
            return response()->json(['msg' => __('Please select at least one day or exam date.'), 'ok' => false], 422);
        }

        $created = 0;
        $conflicts = [];
        $hasClassConflict = false;

        foreach ($targets as $d_date) {
            $conflict = $this->findEntryConflict(
                $ttr,
                $day_col,
                $d_date,
                $prepared['slotStart'],
                $prepared['slotEnd'],
                $prepared['sectionId'],
                $prepared['subject']
            );

            if ($conflict) {
                if ($conflict['type'] === 'class') {
                    $hasClassConflict = true;
                }
                $conflicts[] = $d_date . ' (' . $conflict['reason'] . ')';
                continue;
            }

            $entryData = $prepared['data'];
            $entryData[$day_col] = $d_date;

            $this->tt->create($entryData);
            $created++;
        }

        if ($created === 0) {
            $msg = (count($targets) === 1 && $hasClassConflict)
                ? __('This class already has a subject scheduled for this time slot.')
                : __('Could not schedule subject: ') . implode(', ', $conflicts);

            return response()->json([
                'msg' => $msg,
                'ok' => false,
            ], 422);
        }

        return Qs::jsonStoreOk();
    }

    public function update(TTRequest $req, $tt_id)
    {
        $ttr = $this->tt->findRecord($req->ttr_id);
        if (!$ttr) {
            return back()->with('flash_danger', __('Record not found.'));
        }

        if (!$this->canManageTimeTableRecord($ttr)) {
            return back()->with('flash_danger', __('Only assigned class teachers can manage class timetable.'));
        }

        $prepared = $this->prepareTimeTableEntry($req, $ttr);
        if (!$prepared['ok']) {
            return back()->with('flash_danger', $prepared['msg']);
        }

        $d_date = $req->exam_date ?? $req->day;
        $day_col = $req->exam_date ? 'exam_date' : 'day';

        $conflict = $this->findEntryConflict(
            $ttr,
            $day_col,
            $d_date,
            $prepared['slotStart'],
            $prepared['slotEnd'],
            $prepared['sectionId'],
            $prepared['subject'],
            (int) $tt_id
        );

        if ($conflict) {
            $msg = $conflict['type'] === 'teacher'
                ? __('Teacher scheduling conflict: The assigned teacher is already scheduled in another class during this time period.')
                : __('This class already has a subject scheduled for this time slot.');
            return back()->with('flash_danger', $msg);
        }

        $entryData = $prepared['data'];
        $entryData[$day_col] = $d_date;

        $this->tt->update($tt_id, $entryData);

        return back()->with('flash_success', __('msg.update_ok'));
    }

    public function delete($tt_id)
    {
        if (!\App\Models\TimeTable::find($tt_id)) {
            return back()->with('flash_danger', __('Record not found.'));
        }
        $this->tt->delete($tt_id);
        return back()->with('flash_success', __('msg.delete_ok'));
    }

    /*********** TIME SLOTS *************/

    public function store_time_slot(TSRequest $req)
    {
        $data = $req->all();
        $data['time_from'] = $tf = $req->hour_from.':'.$req->min_from.' '.$req->meridian_from;
        $data['time_to'] = $tt = $req->hour_to.':'.$req->min_to.' '.$req->meridian_to;
        $tsFrom = strtotime('1970-01-01 ' . $tf);
        $tsTo = strtotime('1970-01-01 ' . $tt);

        if ($tsFrom === false || $tsTo === false || $tsFrom >= $tsTo) {
            return response()->json(['msg' => __('msg.invalid_time_slot'), 'ok' => FALSE], 422);
        }

        $data['timestamp_from'] = (string) $tsFrom;
        $data['timestamp_to'] = (string) $tsTo;
        $data['full'] = $tf.' - '.$tt;

        $this->tt->createTimeSlot($data);
        return Qs::jsonStoreOk();
    }

    public function use_time_slot(Request $req, $ttr_id)
    {
        $this->validate($req, ['ttr_id' => 'required'], [], ['ttr_id' => 'TimeTable Record']);
        if ((int) $req->ttr_id === (int) $ttr_id) {
            return back()->with('flash_danger', __('Cannot copy time slots from the same timetable record.'));
        }

        $sourceSlots = $this->tt->getTimeSlotByTTR($req->ttr_id)->toArray();
        if (empty($sourceSlots)) {
            return back()->with('flash_danger', __('Selected timetable record has no time slots to copy.'));
        }

        $this->tt->deleteTimeSlots(['ttr_id' => $ttr_id]);

        foreach($sourceSlots as $ts){
            $ts['ttr_id'] = $ttr_id;
            $this->tt->createTimeSlot($ts);
        }

        return redirect()->route('ttr.manage', $ttr_id)->with('flash_success', __('msg.update_ok'));

    }

    public function edit_time_slot($ts_id)
    {
        $d['tms'] = $this->tt->findTimeSlot($ts_id);
        if (!$d['tms']) {
            abort(404, __('Time slot not found.'));
        }
        return view('pages.support_team.timetables.time_slots.edit', $d);
    }

    public function update_time_slot(TSRequest $req, $ts_id)
    {
        if (!$this->tt->findTimeSlot($ts_id)) {
            return back()->with('flash_danger', __('Time slot not found.'));
        }
        $data = $req->all();
        $data['time_from'] = $tf = $req->hour_from.':'.$req->min_from.' '.$req->meridian_from;
        $data['time_to'] = $tt = $req->hour_to.':'.$req->min_to.' '.$req->meridian_to;
        $tsFrom = strtotime('1970-01-01 ' . $tf);
        $tsTo = strtotime('1970-01-01 ' . $tt);

        if ($tsFrom === false || $tsTo === false || $tsFrom >= $tsTo) {
            return back()->with('flash_danger', __('msg.invalid_time_slot'));
        }

        $data['timestamp_from'] = (string) $tsFrom;
        $data['timestamp_to'] = (string) $tsTo;
        $data['full'] = $tf.' - '.$tt;

        $this->tt->updateTimeSlot($ts_id, $data);
        return redirect()->route('ttr.manage', $req->ttr_id)->with('flash_success', __('msg.update_ok'));
    }

    public function delete_time_slot($ts_id)
    {
        if (!$this->tt->findTimeSlot($ts_id)) {
            return back()->with('flash_danger', __('Time slot not found.'));
        }
        $this->tt->deleteTimeSlot($ts_id);
        return back()->with('flash_success', __('msg.delete_ok'));
    }


    /*********** RECORDS *************/

    protected function authorizeViewRecord($ttr_id)
    {
        $ttr = $this->tt->findRecord($ttr_id);
        if (!$ttr) {
            abort(404, __('Timetable record not found.'));
        }

        if (Qs::userIsTeamSA()) {
            return $ttr;
        }

        // Non-administrators must not view unpublished examination timetables
        if ($ttr->exam_id) {
            $exam = $this->exam->find($ttr->exam_id);
            if (!$exam || !$exam->isPublished()) {
                abort(403, __('Unpublished examination timetables are not accessible.'));
            }
        }

        $user = auth()->user();

        if (Qs::userIsStudent()) {
            $sr = \App\Models\StudentRecord::where('user_id', $user->id)->first();
            if (!$sr || $sr->my_class_id != $ttr->my_class_id) {
                abort(403, __('You are not authorized to view timetables of other classes.'));
            }
            return $ttr;
        }

        if (Qs::userIsParent()) {
            $hasChildInClass = \App\Models\StudentRecord::where('my_parent_id', $user->id)
                ->where('my_class_id', $ttr->my_class_id)
                ->exists();
            if (!$hasChildInClass) {
                abort(403, __('You are not authorized to view this timetable.'));
            }
            return $ttr;
        }

        if (Qs::userIsTeacher()) {
            $teachesClass = \App\Models\Section::where('my_class_id', $ttr->my_class_id)->where('teacher_id', $user->id)->exists()
                || \App\Models\Subject::where('my_class_id', $ttr->my_class_id)->where('teacher_id', $user->id)->exists()
                || \App\Models\TimeTable::where('ttr_id', $ttr->id)->whereHas('subject', function($q) use ($user) {
                    $q->where('teacher_id', $user->id);
                })->exists();

            if (!$teachesClass) {
                abort(403, __('You are not assigned to this class or timetable.'));
            }
            return $ttr;
        }

        abort(403);
    }

    public function edit_record($ttr_id)
    {
        $d['ttr'] = $ttr = $this->tt->findRecord($ttr_id);
        if (!$ttr) {
            abort(404, __('Timetable record not found.'));
        }
        $d['exams'] = $this->exam->getExam(['year' => $ttr->year]);
        $d['my_classes'] = $this->my_class->all();

        return view('pages.support_team.timetables.edit', $d);
    }

    public function show_record($ttr_id)
    {
        $ttr = $this->authorizeViewRecord($ttr_id);
        $d = $this->prepareShowPrintData($ttr);

        return view('pages.support_team.timetables.show', $d);
    }

    public function print_record($ttr_id)
    {
        $ttr = $this->authorizeViewRecord($ttr_id);
        $d = $this->prepareShowPrintData($ttr);
        $d['s'] = Setting::all()->flatMap(function($s){
            return [$s->type => $s->description];
        });

        return view('pages.support_team.timetables.print', $d);
    }

    public function store_record(TTRecordRequest $req)
    {
        $year = $this->getYear();
        if (!$year) {
            return response()->json(['msg' => __('No active academic session found. Please configure an academic year first.')], 422);
        }

        $data = $this->normalizeRecordData($req);
        $data['year'] = $year;
        $this->tt->createRecord($data);

        return Qs::jsonStoreOk();
    }

    public function update_record(TTRecordRequest $req, $id)
    {
        $data = $this->normalizeRecordData($req);
        $this->tt->updateRecord($id, $data);

        return Qs::jsonUpdateOk();
    }

    public function delete_record($ttr_id)
    {
        $this->tt->deleteRecord($ttr_id);
        return back()->with('flash_success', __('msg.delete_ok'));
    }

    protected function normalizeRecordData(Request $req): array
    {
        $data = $req->only([
            'name',
            'my_class_id',
            'exam_id',
            'routine_type',
            'department_name',
            'class_start_date',
            'effective_date',
        ]);

        if ($req->filled('exam_id')) {
            $data['routine_type'] = \App\Models\TimeTableRecord::ROUTINE_REGULAR;
            $data['department_name'] = null;
            $data['class_start_date'] = null;
            $data['effective_date'] = null;
        } else {
            $data['exam_id'] = null;
            $data['routine_type'] = $req->input('routine_type') === \App\Models\TimeTableRecord::ROUTINE_CLZ
                ? \App\Models\TimeTableRecord::ROUTINE_CLZ
                : \App\Models\TimeTableRecord::ROUTINE_REGULAR;

            if ($data['routine_type'] === \App\Models\TimeTableRecord::ROUTINE_CLZ && empty($data['department_name'])) {
                $myClass = \App\Models\MyClass::with('program.department')->find($req->my_class_id);
                if ($myClass && $myClass->program && $myClass->program->department) {
                    $data['department_name'] = $myClass->program->department->name;
                }
            }
        }

        return $data;
    }

    protected function prepareTimeTableEntry(Request $req, \App\Models\TimeTableRecord $ttr): array
    {
        $tms = \App\Models\TimeSlot::find($req->ts_id);
        if (!$tms) {
            return ['ok' => false, 'msg' => __('Time slot not found.'), 'status' => 404];
        }

        if ((int) $tms->ttr_id !== (int) $ttr->id) {
            return ['ok' => false, 'msg' => __('Selected time slot does not belong to this timetable record.'), 'status' => 422];
        }

        $entryType = $req->input('entry_type', \App\Models\TimeTable::ENTRY_SUBJECT);
        if (!$ttr->isClzRoutine() && $entryType !== \App\Models\TimeTable::ENTRY_SUBJECT) {
            return ['ok' => false, 'msg' => __('Break and LWC entries are only supported for CLZ routines.'), 'status' => 422];
        }

        $endTms = null;
        if ($ttr->isClzRoutine() && $req->filled('end_ts_id') && (int) $req->end_ts_id !== (int) $tms->id) {
            $endTms = \App\Models\TimeSlot::find($req->end_ts_id);
            if (!$endTms || (int) $endTms->ttr_id !== (int) $ttr->id) {
                return ['ok' => false, 'msg' => __('Selected end time slot does not belong to this timetable record.'), 'status' => 422];
            }
            $startFrom = strtotime('1970-01-01 ' . $tms->time_from);
            $endFrom = strtotime('1970-01-01 ' . $endTms->time_from);
            $endTo = strtotime('1970-01-01 ' . $endTms->time_to);
            if ($startFrom === false || $endFrom === false || $endTo === false || $endFrom < $startFrom || $endTo <= $startFrom) {
                return ['ok' => false, 'msg' => __('End time slot cannot be earlier than start time slot.'), 'status' => 422];
            }
        }

        $sectionId = null;
        if ($ttr->isClzRoutine() && $req->filled('section_id')) {
            $sectionExists = \App\Models\Section::where('id', $req->section_id)
                ->where('my_class_id', $ttr->my_class_id)
                ->exists();
            if (!$sectionExists) {
                return ['ok' => false, 'msg' => __('Selected section does not belong to this class.'), 'status' => 422];
            }
            $sectionId = (int) $req->section_id;
        }

        $subject = null;
        $customLabel = $req->input('custom_label');
        if ($entryType === \App\Models\TimeTable::ENTRY_SUBJECT) {
            $subject = \App\Models\Subject::find($req->subject_id);
            if (!$subject || (int) $subject->my_class_id !== (int) $ttr->my_class_id) {
                return ['ok' => false, 'msg' => __('Selected subject does not belong to this class.'), 'status' => 422];
            }
        } else {
            $customLabel = $customLabel ?: ($entryType === \App\Models\TimeTable::ENTRY_BREAK ? 'Break' : 'LWC');
        }

        $slotStart = strtotime('1970-01-01 ' . $tms->time_from);
        $slotEnd = $endTms
            ? strtotime('1970-01-01 ' . $endTms->time_to)
            : strtotime('1970-01-01 ' . $tms->time_to);

        $data = [
            'ttr_id' => $ttr->id,
            'ts_id' => $tms->id,
            'end_ts_id' => $endTms ? $endTms->id : null,
            'section_id' => $sectionId,
            'subject_id' => $subject ? $subject->id : null,
            'entry_type' => $entryType,
            'custom_label' => $customLabel,
            'instructor_label' => $ttr->isClzRoutine() ? $req->input('instructor_label') : null,
            'room' => $ttr->isClzRoutine() ? $req->input('room') : null,
            'color' => $ttr->isClzRoutine() ? $req->input('color') : null,
            'timestamp_from' => (string) ($slotStart ?: time()),
            'timestamp_to' => (string) ($slotEnd ?: time()),
        ];

        return [
            'ok' => true,
            'data' => $data,
            'slotStart' => (int) ($slotStart ?: 0),
            'slotEnd' => (int) ($slotEnd ?: 0),
            'sectionId' => $sectionId,
            'subject' => $subject,
        ];
    }

    protected function findEntryConflict(
        \App\Models\TimeTableRecord $ttr,
        string $dayCol,
        string $dayVal,
        int $slotStart,
        int $slotEnd,
        ?int $sectionId,
        ?\App\Models\Subject $subject,
        ?int $excludeTtId = null
    ): ?array {
        // Conflict check 1: Class / section time-range overlap
        $existingEntries = \App\Models\TimeTable::with('time_slot')
            ->where('ttr_id', $ttr->id)
            ->where($dayCol, $dayVal)
            ->when($excludeTtId, function ($q) use ($excludeTtId) {
                $q->where('id', '!=', $excludeTtId);
            })
            ->get();

        foreach ($existingEntries as $existing) {
            $eStart = (int) $existing->timestamp_from ?: ($existing->time_slot ? strtotime('1970-01-01 ' . $existing->time_slot->time_from) : 0);
            $eEnd = (int) $existing->timestamp_to ?: ($existing->time_slot ? strtotime('1970-01-01 ' . $existing->time_slot->time_to) : 0);

            $overlapsTime = ($eStart < $slotEnd && $eEnd > $slotStart) || ((int) $existing->ts_id === (int) request('ts_id') && $eStart === 0);
            if (!$overlapsTime) {
                continue;
            }

            $sameOrCombinedSection = ($sectionId === null)
                || ($existing->section_id === null)
                || ((int) $existing->section_id === (int) $sectionId);

            if ($sameOrCombinedSection) {
                return ['type' => 'class', 'reason' => __('slot already filled')];
            }
        }

        // Conflict check 2: Teacher scheduling conflict across all classes in same academic year
        if ($subject && $subject->teacher_id) {
            $teacherId = $subject->teacher_id;
            $teacherEntries = \App\Models\TimeTable::with('time_slot')
                ->where($dayCol, $dayVal)
                ->when($excludeTtId, function ($q) use ($excludeTtId) {
                    $q->where('id', '!=', $excludeTtId);
                })
                ->whereHas('tt_record', function ($q) use ($ttr) {
                    $q->where('year', $ttr->year);
                })
                ->whereHas('subject', function ($q) use ($teacherId) {
                    $q->where('teacher_id', $teacherId);
                })
                ->get();

            foreach ($teacherEntries as $entry) {
                $eStart = (int) $entry->timestamp_from ?: ($entry->time_slot ? strtotime('1970-01-01 ' . $entry->time_slot->time_from) : 0);
                $eEnd = (int) $entry->timestamp_to ?: ($entry->time_slot ? strtotime('1970-01-01 ' . $entry->time_slot->time_to) : 0);

                if ($eStart && $eEnd && $eStart < $slotEnd && $eEnd > $slotStart) {
                    return ['type' => 'teacher', 'reason' => __('teacher busy')];
                }
            }
        }

        return null;
    }

    protected function prepareShowPrintData(\App\Models\TimeTableRecord $ttr): array
    {
        $d_time = [];
        $d['ttr'] = $ttr;
        $d['ttr_id'] = $ttr->id;
        $d['my_class'] = $this->my_class->find($ttr->my_class_id);
        $d['time_slots'] = $tms = $this->tt->getTimeSlotByTTR($ttr->id);
        $d['tts'] = $tts = $this->tt->getTimeTable(['ttr_id' => $ttr->id]);

        if ($ttr->exam_id) {
            $d['exam_id'] = $ttr->exam_id;
            $d['exam'] = $this->exam->find($ttr->exam_id);
            $d['days'] = $days = $tts->unique('exam_date')->pluck('exam_date');
            $d_date = 'exam_date';
        } else {
            $d['days'] = $days = $tts->unique('day')->pluck('day');
            $d_date = 'day';
        }

        foreach ($days as $day) {
            foreach ($tms as $tm) {
                $entry = $tts->where('ts_id', $tm->id)->where($d_date, $day)->first();
                $d_time[] = [
                    'day' => $day,
                    'time' => $tm->full,
                    'subject' => $entry ? $entry->getDisplayTitle() : null,
                ];
            }
        }

        $d['d_time'] = collect($d_time);

        if ($ttr->isClzRoutine()) {
            $d['sections'] = \App\Models\Section::where('my_class_id', $ttr->my_class_id)->orderBy('name')->get();
            $d['clz_grid'] = $this->buildClzGrid($ttr, $tms, $tts, $d['sections']);
        }

        return $d;
    }

    protected function buildClzGrid(\App\Models\TimeTableRecord $ttr, $timeSlots, $tts, $sections): array
    {
        $orderedSlots = $timeSlots->sortBy('timestamp_from')->values();
        $slotIndexMap = [];
        foreach ($orderedSlots as $idx => $slot) {
            $slotIndexMap[$slot->id] = $idx;
        }

        $days = collect(Qs::getDaysOfTheWeek())->filter(function ($d) use ($tts) {
            return $tts->where('day', $d)->isNotEmpty();
        })->values();

        $cols = $sections->isNotEmpty()
            ? $sections->values()
            : collect([(object) ['id' => null, 'name' => __('All')]]);

        $grid = [];
        foreach ($days as $day) {
            $dayEntries = $tts->where('day', $day);
            $skip = [];
            $rows = [];

            foreach ($orderedSlots as $rIdx => $slot) {
                $cells = [];
                foreach ($cols as $cIdx => $col) {
                    if (!empty($skip[$rIdx][$cIdx])) {
                        continue;
                    }

                    $entry = null;
                    if ($sections->isNotEmpty()) {
                        if ($cIdx === 0) {
                            $entry = $dayEntries->first(function ($e) use ($slot) {
                                return (int) $e->ts_id === (int) $slot->id && $e->section_id === null;
                            });
                        }
                        if (!$entry) {
                            $entry = $dayEntries->first(function ($e) use ($slot, $col) {
                                return (int) $e->ts_id === (int) $slot->id && (int) $e->section_id === (int) $col->id;
                            });
                        }
                    } else {
                        $entry = $dayEntries->first(function ($e) use ($slot) {
                            return (int) $e->ts_id === (int) $slot->id;
                        });
                    }

                    if ($entry) {
                        $rowspan = 1;
                        if ($entry->end_ts_id && isset($slotIndexMap[$entry->end_ts_id])) {
                            $endIdx = $slotIndexMap[$entry->end_ts_id];
                            if ($endIdx >= $rIdx) {
                                $rowspan = $endIdx - $rIdx + 1;
                            }
                        }

                        $colspan = ($sections->isNotEmpty() && $entry->section_id === null) ? $cols->count() : 1;

                        for ($r = $rIdx; $r < $rIdx + $rowspan; $r++) {
                            for ($c = $cIdx; $c < $cIdx + $colspan; $c++) {
                                if ($r === $rIdx && $c === $cIdx) {
                                    continue;
                                }
                                $skip[$r][$c] = true;
                            }
                        }

                        $cells[] = [
                            'entry' => $entry,
                            'rowspan' => $rowspan,
                            'colspan' => $colspan,
                        ];
                    } else {
                        $cells[] = [
                            'entry' => null,
                            'rowspan' => 1,
                            'colspan' => 1,
                        ];
                    }
                }

                $rows[] = [
                    'slot' => $slot,
                    'cells' => $cells,
                ];
            }

            $grid[] = [
                'day' => $day,
                'rows' => $rows,
            ];
        }

        return [
            'days' => $days,
            'cols' => $cols,
            'slots' => $orderedSlots,
            'rowsByDay' => $grid,
        ];
    }

    /**
     * Check if authenticated user is authorized to manage the given timetable record.
     */
    protected function canManageTimeTableRecord($ttr): bool
    {
        if (Qs::userIsTeamSA()) {
            return true;
        }

        if (Qs::userIsTeacher() && $ttr) {
            return \App\Models\Section::where('my_class_id', $ttr->my_class_id)
                ->where('teacher_id', auth()->id())
                ->exists();
        }

        return false;
    }
}
