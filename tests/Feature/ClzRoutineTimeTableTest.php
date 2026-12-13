<?php

namespace Tests\Feature;

use App\Models\ClassType;
use App\Models\MyClass;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\TimeSlot;
use App\Models\TimeTable;
use App\Models\TimeTableRecord;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClzRoutineTimeTableTest extends TestCase
{
    use DatabaseTransactions;

    protected function createUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role) . ' CLZ User ' . uniqid(),
            'email' => $role . '_' . uniqid() . '@sms.test',
            'username' => $role . '_' . uniqid(),
            'user_type' => $role,
            'code' => strtoupper(substr(md5(uniqid('', true)), 0, 8)),
            'password' => Hash::make('Secret123!'),
            'photo' => 'global_assets/images/user.png',
        ]);
    }

    protected function createClassWithSections(): array
    {
        $classType = ClassType::first() ?: ClassType::create(['name' => 'Diploma', 'code' => 'DIP']);
        $myClass = MyClass::create([
            'name' => 'DIT - III/I ' . uniqid(),
            'class_type_id' => $classType->id,
        ]);
        $secA = Section::create([
            'name' => 'A',
            'my_class_id' => $myClass->id,
            'active' => 1,
        ]);
        $secB = Section::create([
            'name' => 'B',
            'my_class_id' => $myClass->id,
            'active' => 1,
        ]);

        return [$myClass, $secA, $secB];
    }

    protected function createSlotsForRecord(TimeTableRecord $ttr): array
    {
        $times = [
            ['07:00 AM', '07:40 AM', 7, '00', 'AM', 7, '40', 'AM'],
            ['07:40 AM', '08:20 AM', 7, '40', 'AM', 8, '20', 'AM'],
            ['08:20 AM', '09:00 AM', 8, '20', 'AM', 9, '00', 'AM'],
            ['09:00 AM', '09:40 AM', 9, '00', 'AM', 9, '40', 'AM'],
        ];

        $slots = [];
        foreach ($times as $t) {
            $slots[] = TimeSlot::create([
                'ttr_id' => $ttr->id,
                'hour_from' => $t[2],
                'min_from' => $t[3],
                'meridian_from' => $t[4],
                'hour_to' => $t[5],
                'min_to' => $t[6],
                'meridian_to' => $t[7],
                'time_from' => $t[0],
                'time_to' => $t[1],
                'timestamp_from' => (string) strtotime('1970-01-01 ' . $t[0]),
                'timestamp_to' => (string) strtotime('1970-01-01 ' . $t[1]),
                'full' => $t[0] . ' - ' . $t[1],
            ]);
        }

        return $slots;
    }

    public function test_admin_can_create_clz_routine_record_and_see_it_in_index()
    {
        $admin = $this->createUser('admin');
        [$myClass] = $this->createClassWithSections();

        $name = 'CLZ Routine ' . uniqid();
        $response = $this->actingAs($admin)->post(route('ttr.store'), [
            'name' => $name,
            'my_class_id' => $myClass->id,
            'routine_type' => 'clz',
            'department_name' => 'Department of Information Technology',
            'class_start_date' => '2083-08-14',
            'effective_date' => '2083-08-16',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('time_table_records', [
            'name' => $name,
            'my_class_id' => $myClass->id,
            'routine_type' => 'clz',
            'department_name' => 'Department of Information Technology',
        ]);

        $indexResponse = $this->actingAs($admin)->get(route('tt.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee($name);
        $indexResponse->assertSee('CLZ Routine');
    }

    public function test_unauthorized_users_cannot_create_or_modify_clz_routine()
    {
        $student = $this->createUser('student');
        $parent = $this->createUser('parent');
        $unassignedTeacher = $this->createUser('teacher');
        [$myClass] = $this->createClassWithSections();

        $ttr = TimeTableRecord::create([
            'name' => 'Protected CLZ ' . uniqid(),
            'my_class_id' => $myClass->id,
            'routine_type' => 'clz',
            'year' => '2026-2027',
        ]);
        $slots = $this->createSlotsForRecord($ttr);
        $subject = Subject::create([
            'name' => 'Computer Graphics',
            'slug' => 'CG-' . uniqid(),
            'my_class_id' => $myClass->id,
            'teacher_id' => null,
        ]);

        foreach ([$student, $parent, $unassignedTeacher] as $user) {
            $unauthName = 'Unauthorized CLZ ' . uniqid();
            $this->actingAs($user)->post(route('ttr.store'), [
                'name' => $unauthName,
                'my_class_id' => $myClass->id,
                'routine_type' => 'clz',
            ])->assertRedirect(route('login'));

            $this->assertDatabaseMissing('time_table_records', ['name' => $unauthName]);

            $this->actingAs($user)->put(route('ttr.update', $ttr->id), [
                'name' => 'Hacked Name',
                'my_class_id' => $myClass->id,
                'routine_type' => 'clz',
            ])->assertRedirect(route('login'));

            $this->assertDatabaseMissing('time_table_records', ['id' => $ttr->id, 'name' => 'Hacked Name']);
        }

        // Unassigned teacher cannot add entries to CLZ routine
        $this->actingAs($unassignedTeacher)->post(route('tt.store'), [
            'ttr_id' => $ttr->id,
            'ts_id' => $slots[0]->id,
            'day' => 'Monday',
            'subject_id' => $subject->id,
        ])->assertStatus(403);
    }

    public function test_clz_routine_supports_section_splits_multi_period_breaks_and_renders_grid()
    {
        $admin = $this->createUser('admin');
        [$myClass, $secA, $secB] = $this->createClassWithSections();

        $ttr = TimeTableRecord::create([
            'name' => 'DIT III/I CLZ ' . uniqid(),
            'my_class_id' => $myClass->id,
            'routine_type' => 'clz',
            'department_name' => 'Department of Information Technology',
            'class_start_date' => '2083-08-14',
            'effective_date' => '2083-08-16',
            'year' => '2026-2027',
        ]);
        $slots = $this->createSlotsForRecord($ttr);

        $cg = Subject::create([
            'name' => 'Computer Graphics',
            'slug' => 'CG-' . uniqid(),
            'my_class_id' => $myClass->id,
        ]);
        $cloudLab = Subject::create([
            'name' => 'Cloud Computing Lab',
            'slug' => 'CCL-' . uniqid(),
            'my_class_id' => $myClass->id,
        ]);
        $cgLab = Subject::create([
            'name' => 'Computer Graphics Lab',
            'slug' => 'CGL-' . uniqid(),
            'my_class_id' => $myClass->id,
        ]);

        // 1. Combined 2-period lecture (slots 0..1, all sections)
        $this->actingAs($admin)->post(route('tt.store'), [
            'ttr_id' => $ttr->id,
            'ts_id' => $slots[0]->id,
            'end_ts_id' => $slots[1]->id,
            'days' => ['Monday'],
            'entry_type' => 'subject',
            'subject_id' => $cg->id,
            'instructor_label' => 'YRC',
        ])->assertStatus(200);

        // 2. Parallel Section A & Section B labs in slot 2 on Monday
        $this->actingAs($admin)->post(route('tt.store'), [
            'ttr_id' => $ttr->id,
            'ts_id' => $slots[2]->id,
            'section_id' => $secA->id,
            'days' => ['Monday'],
            'entry_type' => 'subject',
            'subject_id' => $cloudLab->id,
            'instructor_label' => 'MT/MC',
        ])->assertStatus(200);

        $this->actingAs($admin)->post(route('tt.store'), [
            'ttr_id' => $ttr->id,
            'ts_id' => $slots[2]->id,
            'section_id' => $secB->id,
            'days' => ['Monday'],
            'entry_type' => 'subject',
            'subject_id' => $cgLab->id,
            'instructor_label' => 'YRC/SJ',
        ])->assertStatus(200);

        // 3. Combined Break in slot 3 on Monday
        $this->actingAs($admin)->post(route('tt.store'), [
            'ttr_id' => $ttr->id,
            'ts_id' => $slots[3]->id,
            'days' => ['Monday'],
            'entry_type' => 'break',
            'custom_label' => 'Break',
        ])->assertStatus(200);

        $showResponse = $this->actingAs($admin)->get(route('ttr.show', $ttr->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('CLZ Routine');
        $showResponse->assertSee('Department of Information Technology');
        $showResponse->assertSee('Computer Graphics - YRC');
        $showResponse->assertSee('Cloud Computing Lab - MT/MC');
        $showResponse->assertSee('Computer Graphics Lab - YRC/SJ');
        $showResponse->assertSee('Break');
        $showResponse->assertSee('rowspan="2"', false);
        $showResponse->assertSee('colspan="2"', false);

        $printResponse = $this->actingAs($admin)->get(route('ttr.print', $ttr->id));
        $printResponse->assertStatus(200);
        $printResponse->assertSee('Computer Graphics - YRC');

        // Student in this class can view the CLZ routine
        $student = $this->createUser('student');
        StudentRecord::create([
            'user_id' => $student->id,
            'my_class_id' => $myClass->id,
            'section_id' => $secA->id,
            'session' => '2026-2027',
        ]);
        $this->actingAs($student)->get(route('ttr.show', $ttr->id))->assertStatus(200);
    }

    public function test_clz_routine_prevents_conflicting_and_invalid_entries()
    {
        $admin = $this->createUser('admin');
        [$myClass, $secA, $secB] = $this->createClassWithSections();
        [$otherClass, $otherSec] = $this->createClassWithSections();

        $ttr = TimeTableRecord::create([
            'name' => 'Conflict CLZ ' . uniqid(),
            'my_class_id' => $myClass->id,
            'routine_type' => 'clz',
            'year' => '2026-2027',
        ]);
        $slots = $this->createSlotsForRecord($ttr);

        $subject = Subject::create([
            'name' => 'Operating System',
            'slug' => 'OS-' . uniqid(),
            'my_class_id' => $myClass->id,
        ]);
        $otherSubject = Subject::create([
            'name' => 'Other Class Subject',
            'slug' => 'OCS-' . uniqid(),
            'my_class_id' => $otherClass->id,
        ]);

        // Combined 2-period entry covering slots 0 and 1
        $this->actingAs($admin)->post(route('tt.store'), [
            'ttr_id' => $ttr->id,
            'ts_id' => $slots[0]->id,
            'end_ts_id' => $slots[1]->id,
            'days' => ['Tuesday'],
            'entry_type' => 'subject',
            'subject_id' => $subject->id,
        ])->assertStatus(200);

        // Conflict: Section A in slot 1 overlaps with combined 2-period entry
        $this->actingAs($admin)->post(route('tt.store'), [
            'ttr_id' => $ttr->id,
            'ts_id' => $slots[1]->id,
            'section_id' => $secA->id,
            'days' => ['Tuesday'],
            'entry_type' => 'subject',
            'subject_id' => $subject->id,
        ])->assertStatus(422);

        // Schedule Section A in slot 2
        $this->actingAs($admin)->post(route('tt.store'), [
            'ttr_id' => $ttr->id,
            'ts_id' => $slots[2]->id,
            'section_id' => $secA->id,
            'days' => ['Tuesday'],
            'entry_type' => 'subject',
            'subject_id' => $subject->id,
        ])->assertStatus(200);

        // Conflict: Combined entry in slot 2 conflicts with Section A already scheduled
        $this->actingAs($admin)->post(route('tt.store'), [
            'ttr_id' => $ttr->id,
            'ts_id' => $slots[2]->id,
            'days' => ['Tuesday'],
            'entry_type' => 'break',
        ])->assertStatus(422);

        // Invalid: end_ts_id earlier than ts_id
        $this->actingAs($admin)->post(route('tt.store'), [
            'ttr_id' => $ttr->id,
            'ts_id' => $slots[3]->id,
            'end_ts_id' => $slots[2]->id,
            'days' => ['Wednesday'],
            'entry_type' => 'subject',
            'subject_id' => $subject->id,
        ])->assertStatus(422);

        // Invalid: section from another class
        $this->actingAs($admin)->post(route('tt.store'), [
            'ttr_id' => $ttr->id,
            'ts_id' => $slots[3]->id,
            'section_id' => $otherSec->id,
            'days' => ['Wednesday'],
            'entry_type' => 'subject',
            'subject_id' => $subject->id,
        ])->assertStatus(422);

        // Invalid: subject from another class
        $this->actingAs($admin)->post(route('tt.store'), [
            'ttr_id' => $ttr->id,
            'ts_id' => $slots[3]->id,
            'days' => ['Wednesday'],
            'entry_type' => 'subject',
            'subject_id' => $otherSubject->id,
        ])->assertStatus(422);
    }
}
