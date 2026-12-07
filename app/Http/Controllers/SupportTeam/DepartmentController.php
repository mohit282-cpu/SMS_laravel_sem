<?php

namespace App\Http\Controllers\SupportTeam;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Program;
use App\Models\Subject;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DepartmentController extends Controller
{
    public function __construct()
    {
        $this->middleware('teamSA');
        $this->middleware('super_admin', ['only' => ['destroy']]);
    }

    public function index()
    {
        $d['departments'] = Department::with('hod')
            ->withCount(['programs', 'subjects'])
            ->orderBy('name')
            ->get();
        $d['faculty_members'] = User::whereIn('user_type', ['teacher', 'admin', 'super_admin'])
            ->orderBy('name')
            ->get(['id', 'name', 'user_type']);

        return view('pages.support_team.departments.index', $d);
    }

    public function store(Request $req)
    {
        $validated = $req->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:30|unique:departments,code',
            'hod_id' => 'nullable|exists:users,id',
            'description' => 'nullable|string|max:1000',
        ]);

        Department::create([
            'name' => trim($validated['name']),
            'code' => Str::upper(trim($validated['code'])),
            'hod_id' => $validated['hod_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('flash_success', __('Department created successfully.'));
    }

    public function edit($id)
    {
        $d['department'] = Department::findOrFail($id);
        $d['faculty_members'] = User::whereIn('user_type', ['teacher', 'admin', 'super_admin'])
            ->orderBy('name')
            ->get(['id', 'name', 'user_type']);

        return view('pages.support_team.departments.edit', $d);
    }

    public function update(Request $req, $id)
    {
        $department = Department::findOrFail($id);

        $validated = $req->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:30|unique:departments,code,' . $department->id,
            'hod_id' => 'nullable|exists:users,id',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ]);

        $department->update([
            'name' => trim($validated['name']),
            'code' => Str::upper(trim($validated['code'])),
            'hod_id' => $validated['hod_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'is_active' => $req->boolean('is_active', true),
        ]);

        return redirect()->route('departments.index')->with('flash_success', __('msg.update_ok'));
    }

    public function destroy($id)
    {
        if (Program::where('department_id', $id)->exists() || Subject::where('department_id', $id)->exists()) {
            return back()->with('flash_danger', __('Cannot delete department linked to existing programs or courses.'));
        }

        Department::findOrFail($id)->delete();

        return back()->with('flash_success', __('msg.del_ok'));
    }
}
