<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\ClassType;
use App\Models\Department;
use App\Models\MyClass;
use App\Models\Program;
use App\Models\Section;
use App\Models\StudentRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProgramController extends Controller
{
    public function __construct()
    {
        $this->middleware('teamSA');
        $this->middleware('super_admin', ['only' => ['destroy']]);
    }

    public function index()
    {
        $d['programs'] = Program::with(['department', 'classType'])
            ->withCount(['semesters', 'studentRecords'])
            ->orderBy('name')
            ->get();
        $d['departments'] = Department::where('is_active', true)->orderBy('name')->get();
        $d['class_types'] = ClassType::orderBy('name')->get();
        $d['total_programs'] = Program::count();
        $d['active_programs'] = Program::where('is_active', true)->count();
        $d['total_semesters'] = MyClass::whereNotNull('program_id')->count();
        $d['enrolled_students'] = StudentRecord::where('grad', 0)->whereNotNull('program_id')->count();

        return view('pages.support_team.programs.index', $d);
    }

    public function store(Request $req)
    {
        $validated = $req->validate([
            'name' => 'required|string|max:160',
            'code' => 'required|string|max:30|unique:programs,code',
            'class_type_id' => 'nullable|exists:class_types,id',
            'department_id' => 'nullable|exists:departments,id',
            'degree_level' => 'required|in:bachelor,master,diploma,plus_two',
            'total_semesters' => 'required|integer|min:1|max:12',
            'total_credits' => 'required|numeric|min:10|max:300',
            'university_affiliation' => 'nullable|string|max:160',
            'description' => 'nullable|string|max:1000',
            'auto_generate_semesters' => 'nullable|boolean',
        ]);

        $program = DB::transaction(function () use ($validated, $req) {
            $program = Program::create([
                'name' => trim($validated['name']),
                'code' => Str::upper(trim($validated['code'])),
                'class_type_id' => $validated['class_type_id'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'degree_level' => $validated['degree_level'],
                'total_semesters' => (int) $validated['total_semesters'],
                'total_credits' => (float) $validated['total_credits'],
                'university_affiliation' => $validated['university_affiliation'] ?? null,
                'description' => $validated['description'] ?? null,
                'is_active' => true,
            ]);

            if ($req->boolean('auto_generate_semesters')) {
                $this->provisionSemestersForProgram($program);
            }

            return $program;
        });

        return back()->with('flash_success', __('Program :code created successfully.', ['code' => $program->code]));
    }

    public function edit($id)
    {
        $d['program'] = Program::findOrFail($id);
        $d['departments'] = Department::where('is_active', true)->orderBy('name')->get();
        $d['class_types'] = ClassType::orderBy('name')->get();
        $d['semesters'] = MyClass::where('program_id', $id)->orderBy('semester_number')->get();

        return view('pages.support_team.programs.edit', $d);
    }

    public function update(Request $req, $id)
    {
        $program = Program::findOrFail($id);

        $validated = $req->validate([
            'name' => 'required|string|max:160',
            'code' => 'required|string|max:30|unique:programs,code,' . $program->id,
            'class_type_id' => 'nullable|exists:class_types,id',
            'department_id' => 'nullable|exists:departments,id',
            'degree_level' => 'required|in:bachelor,master,diploma,plus_two',
            'total_semesters' => 'required|integer|min:1|max:12',
            'total_credits' => 'required|numeric|min:10|max:300',
            'university_affiliation' => 'nullable|string|max:160',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ]);

        $program->update([
            'name' => trim($validated['name']),
            'code' => Str::upper(trim($validated['code'])),
            'class_type_id' => $validated['class_type_id'] ?? null,
            'department_id' => $validated['department_id'] ?? null,
            'degree_level' => $validated['degree_level'],
            'total_semesters' => (int) $validated['total_semesters'],
            'total_credits' => (float) $validated['total_credits'],
            'university_affiliation' => $validated['university_affiliation'] ?? null,
            'description' => $validated['description'] ?? null,
            'is_active' => $req->boolean('is_active', true),
        ]);

        return redirect()->route('programs.index')->with('flash_success', __('msg.update_ok'));
    }

    public function destroy($id)
    {
        $program = Program::findOrFail($id);
        if (MyClass::where('program_id', $id)->exists() || StudentRecord::where('program_id', $id)->exists()) {
            return back()->with('flash_danger', __('Cannot delete program that has linked semesters or enrolled students.'));
        }
        $program->delete();

        return back()->with('flash_success', __('msg.del_ok'));
    }

    public function generateSemesters($id)
    {
        $program = Program::findOrFail($id);
        $createdCount = DB::transaction(fn () => $this->provisionSemestersForProgram($program));

        if ($createdCount === 0) {
            return back()->with('flash_success', __('All :count semesters for :code are already configured.', [
                'count' => $program->total_semesters,
                'code' => $program->code,
            ]));
        }

        return back()->with('flash_success', __('Generated :count semester cohort(s) for :code.', [
            'count' => $createdCount,
            'code' => $program->code,
        ]));
    }

    protected function provisionSemestersForProgram(Program $program): int
    {
        $created = 0;
        $classTypeId = $program->class_type_id ?: optional(ClassType::orderBy('id')->first())->id;

        for ($sem = 1; $sem <= (int) $program->total_semesters; $sem++) {
            $exists = MyClass::where('program_id', $program->id)
                ->where('semester_number', $sem)
                ->exists();
            if ($exists) {
                continue;
            }

            $roman = Program::romanSemester($sem);
            $name = "{$program->code} Semester {$roman}";
            if (MyClass::where('name', $name)->where('class_type_id', $classTypeId)->exists()) {
                $name = "{$program->code} Sem {$sem}";
            }

            $mc = MyClass::create([
                'name' => $name,
                'code' => MyClass::generateNextCode(),
                'class_type_id' => $classTypeId,
                'program_id' => $program->id,
                'semester_number' => $sem,
                'academic_term_type' => 'semester',
            ]);

            Section::create([
                'name' => 'A',
                'my_class_id' => $mc->id,
                'active' => 1,
                'teacher_id' => null,
            ]);

            $created++;
        }

        return $created;
    }
}
