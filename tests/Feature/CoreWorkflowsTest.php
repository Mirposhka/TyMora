<?php

namespace Tests\Feature;

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\LeaveController;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeRequest;
use App\Models\Latetime;
use App\Models\Leave;
use App\Models\Overtime;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CoreWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@tymora.test',
            'password' => Hash::make('secret123'),
        ]);

        $role = Role::create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);

        $admin->roles()->attach($role->id);

        return $admin;
    }

    private function createSchedule(string $slug = 'day-shift', string $in = '08:00:00', string $out = '17:00:00'): Schedule
    {
        $schedule = new Schedule();
        $schedule->slug = $slug;
        $schedule->time_in = $in;
        $schedule->time_out = $out;
        $schedule->save();

        return $schedule;
    }

    public function test_public_pages_and_removed_dead_routes(): void
    {
        $this->get('/')->assertOk()->assertSee('Tymora DTR');
        $this->get('/login')->assertOk()->assertSee('Sign In');
        $this->get('/attended/1')->assertNotFound();
        $this->get('/latetime')->assertNotFound();
    }

    public function test_roleless_user_gets_403_instead_of_500(): void
    {
        $user = User::create([
            'name' => 'No Role',
            'email' => 'norole@tymora.test',
            'password' => Hash::make('secret123'),
        ]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_all_admin_pages_render_cleanly(): void
    {
        $admin = $this->createAdmin();

        foreach (['/admin', '/employees', '/schedule', '/attendance', '/check', '/sheet-report', '/finger_device', '/finger_device/create'] as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }
    }

    public function test_schedule_crud_time_normalization_overnight_and_delete_guard(): void
    {
        $admin = $this->createAdmin();

        // Create overnight shift
        $this->actingAs($admin)->post('/schedule', [
            'slug' => 'night-shift',
            'time_in' => '22:00',
            'time_out' => '06:00',
        ])->assertRedirect(route('schedule.index'));

        $schedule = Schedule::whereSlug('night-shift')->firstOrFail();

        // Update with HH:MM:SS (as HTML5 time input returns from DB)
        $this->actingAs($admin)->put(route('schedule.update', $schedule->slug), [
            'slug' => 'night-shift',
            'time_in' => '22:30:00',
            'time_out' => '06:30:00',
        ])->assertRedirect(route('schedule.index'));

        $this->assertSame('22:30', substr($schedule->fresh()->time_in, 0, 5));

        // Duplicate slug fails validation cleanly
        $this->actingAs($admin)->post('/schedule', [
            'slug' => 'night-shift',
            'time_in' => '08:00',
            'time_out' => '17:00',
        ])->assertSessionHasErrors('slug');

        // Assigned schedule cannot be deleted
        $emp = new Employee();
        $emp->name = 'Jane Doe';
        $emp->position = 'Engineer';
        $emp->save();
        $emp->schedules()->attach($schedule->id);

        $this->actingAs($admin)->delete(route('schedule.destroy', $schedule->slug))
            ->assertRedirect(route('schedule.index'));
        $this->assertDatabaseHas('schedules', ['id' => $schedule->id]);

        // Unassign then delete succeeds
        $emp->schedules()->detach();
        $this->actingAs($admin)->delete(route('schedule.destroy', $schedule->slug))
            ->assertRedirect(route('schedule.index'));
        $this->assertDatabaseMissing('schedules', ['id' => $schedule->id]);
    }

    public function test_employee_crud_allows_spaces_preserves_pin_and_targets_by_id(): void
    {
        $admin = $this->createAdmin();
        $shift = $this->createSchedule('regular', '09:00:00', '18:00:00');

        // Create two employees with identical names (with spaces!)
        $this->actingAs($admin)->post('/employees', [
            'name' => 'John Smith',
            'position' => 'Senior Developer',
            'email' => 'john1@tymora.test',
            'pin_code' => '1234',
            'schedule' => $shift->slug,
        ])->assertRedirect(route('employees.index'));

        $this->actingAs($admin)->post('/employees', [
            'name' => 'John Smith',
            'position' => 'QA Analyst',
            'email' => 'john2@tymora.test',
            'schedule' => $shift->slug,
        ])->assertRedirect(route('employees.index'));

        // Duplicate email fails validation cleanly
        $this->actingAs($admin)->post('/employees', [
            'name' => 'Other Person',
            'position' => 'Staff',
            'email' => 'john1@tymora.test',
            'schedule' => $shift->slug,
        ])->assertSessionHasErrors('email');

        [$first, $second] = Employee::orderBy('id')->get();
        $originalPinHash = $first->pin_code;

        // Updating second John Smith does not touch first John Smith
        $this->actingAs($admin)->put(route('employees.update', $second->id), [
            'name' => 'John Smith Jr',
            'position' => 'Lead QA',
            'email' => 'john2@tymora.test',
            'schedule' => $shift->slug,
        ])->assertRedirect(route('employees.index'));

        $this->assertSame('John Smith', $first->fresh()->name);
        $this->assertSame('John Smith Jr', $second->fresh()->name);

        // Updating first without pin_code preserves existing pin hash
        $this->actingAs($admin)->put(route('employees.update', $first->id), [
            'name' => 'John Smith',
            'position' => 'Staff Engineer',
            'email' => 'john1@tymora.test',
            'schedule' => $shift->slug,
        ])->assertRedirect(route('employees.index'));

        $this->assertSame($originalPinHash, $first->fresh()->pin_code);
    }

    public function test_check_sheet_reconciles_checks_unchecks_and_avoids_n_plus_one(): void
    {
        $admin = $this->createAdmin();
        $morning = $this->createSchedule('morning', '08:00:00', '16:00:00');
        $mid = $this->createSchedule('mid', '10:00:00', '19:00:00');

        $emp1 = new Employee();
        $emp1->name = 'Alice Cruz';
        $emp1->position = 'Ops';
        $emp1->save();
        $emp1->schedules()->attach($morning->id);

        $emp2 = new Employee();
        $emp2->name = 'Bob Reyes';
        $emp2->position = 'Ops';
        $emp2->save();
        $emp2->schedules()->attach($mid->id);

        // Submit attendance & leave for both employees
        $this->actingAs($admin)->post(route('check_store'), [
            'month' => '2026-12',
            'attd' => [
                '2026-12-01' => [$emp1->id => '1', $emp2->id => '1'],
            ],
            'leave' => [
                '2026-12-01' => [$emp1->id => '1'],
            ],
        ])->assertRedirect(route('check', ['month' => '2026-12']));

        $att1 = Attendance::where('emp_id', $emp1->id)->where('attendance_date', '2026-12-01')->firstOrFail();
        $att2 = Attendance::where('emp_id', $emp2->id)->where('attendance_date', '2026-12-01')->firstOrFail();

        $this->assertSame('08:00:00', $att1->attendance_time);
        $this->assertSame('10:00:00', $att2->attendance_time);
        $this->assertEquals(1, $att1->status);
        $this->assertEquals(1, $att2->status);
        $this->assertDatabaseHas('leaves', ['emp_id' => $emp1->id, 'leave_date' => '2026-12-01', 'status' => 1]);

        // Unchecking emp2 attendance & emp1 leave removes them
        $this->actingAs($admin)->post(route('check_store'), [
            'month' => '2026-12',
            'attd' => [
                '2026-12-01' => [$emp1->id => '1'],
            ],
            'leave' => [],
        ])->assertRedirect(route('check', ['month' => '2026-12']));

        $this->assertDatabaseHas('attendances', ['emp_id' => $emp1->id, 'attendance_date' => '2026-12-01']);
        $this->assertDatabaseMissing('attendances', ['emp_id' => $emp2->id, 'attendance_date' => '2026-12-01']);
        $this->assertDatabaseMissing('leaves', ['emp_id' => $emp1->id, 'leave_date' => '2026-12-01']);

        // Constant query count on /check (must stay well below 2 * N * 31)
        DB::enableQueryLog();
        $this->actingAs($admin)->get('/check?month=2026-12')->assertOk();
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(10, $queryCount, "Expected <= 10 queries on /check, got {$queryCount}");
    }

    public function test_same_day_late_and_overtime_math_and_unique_constraints(): void
    {
        $shift = $this->createSchedule('standard', '09:00:00', '17:00:00');
        $emp = new Employee();
        $emp->name = 'Carla Tan';
        $emp->position = 'Analyst';
        $emp->save();
        $emp->schedules()->attach($shift->id);
        $emp->load('schedules');

        // Historical date (not today!) should compute exact 00:45:00 late & 01:15:00 overtime, idempotently
        AttendanceController::lateTimeDevice('2025-03-10 09:45:00', $emp);
        AttendanceController::lateTimeDevice('2025-03-10 09:45:00', $emp);

        $this->assertSame(1, Latetime::where('emp_id', $emp->id)->count());
        $this->assertSame('00:45:00', Latetime::where('emp_id', $emp->id)->value('duration'));

        LeaveController::overTimeDevice('2025-03-10 18:15:00', $emp);
        LeaveController::overTimeDevice('2025-03-10 18:15:00', $emp);

        $this->assertSame(1, Overtime::where('emp_id', $emp->id)->count());
        $this->assertSame('01:15:00', Overtime::where('emp_id', $emp->id)->value('duration'));

        // DB unique constraint blocks duplicate daily attendance
        $a1 = new Attendance();
        $a1->emp_id = $emp->id;
        $a1->attendance_date = '2025-03-10';
        $a1->attendance_time = '09:00:00';
        $a1->type = 0;
        $a1->save();

        $this->expectException(QueryException::class);
        $a2 = new Attendance();
        $a2->emp_id = $emp->id;
        $a2->attendance_date = '2025-03-10';
        $a2->attendance_time = '09:05:00';
        $a2->type = 0;
        $a2->save();
    }

    public function test_web_kiosk_punch_in_and_out_enforces_pin_and_order(): void
    {
        $shift = $this->createSchedule('kiosk-shift', '08:00:00', '17:00:00');
        $emp = new Employee();
        $emp->name = 'Marco Silva';
        $emp->position = 'Technician';
        $emp->email = 'marco@tymora.test';
        $emp->pin_code = Hash::make('4321');
        $emp->save();
        $emp->schedules()->attach($shift->id);

        // Wrong PIN rejected
        $this->post(route('punch.store'), [
            'identifier' => 'marco@tymora.test',
            'pin_code' => '9999',
            'action' => 'in',
        ])->assertSessionHas('punch_error');

        // Time Out before Time In rejected
        $this->post(route('punch.store'), [
            'identifier' => (string) $emp->id,
            'pin_code' => '4321',
            'action' => 'out',
        ])->assertSessionHas('punch_error');

        // Time In succeeds via email
        $this->post(route('punch.store'), [
            'identifier' => 'MARCO@TYMORA.TEST',
            'pin_code' => '4321',
            'action' => 'in',
        ])->assertSessionHas('punch_success');

        $today = now()->format('Y-m-d');
        $this->assertDatabaseHas('attendances', ['emp_id' => $emp->id, 'attendance_date' => $today, 'type' => 0]);

        // Duplicate Time In blocked
        $this->post(route('punch.store'), [
            'identifier' => (string) $emp->id,
            'pin_code' => '4321',
            'action' => 'in',
        ])->assertSessionHas('punch_error');

        // Time Out succeeds via ID
        $this->post(route('punch.store'), [
            'identifier' => (string) $emp->id,
            'pin_code' => '4321',
            'action' => 'out',
        ])->assertSessionHas('punch_success');

        $this->assertDatabaseHas('leaves', ['emp_id' => $emp->id, 'leave_date' => $today, 'type' => 1]);

        // Duplicate Time Out blocked
        $this->post(route('punch.store'), [
            'identifier' => (string) $emp->id,
            'pin_code' => '4321',
            'action' => 'out',
        ])->assertSessionHas('punch_error');
    }

    public function test_payroll_summary_and_csv_export_with_formula_neutralization(): void
    {
        $admin = $this->createAdmin();
        $shift = $this->createSchedule('payroll-shift', '08:00:00', '17:00:00');

        $emp = new Employee();
        $emp->name = '=SUM(A1:A2)';
        $emp->position = 'Finance';
        $emp->save();
        $emp->schedules()->attach($shift->id);

        // Log 1 late day with 1h overtime (08:30 to 18:00 => 9h 30m worked, 0h 30m late, 1h 00m OT)
        $this->actingAs($admin)->post(route('attendance.store'), [
            'emp_id' => $emp->id,
            'attendance_date' => '2026-11-05',
            'attendance_time' => '08:30',
            'leave_time' => '18:00',
        ])->assertRedirect(route('attendance'));

        $this->actingAs($admin)->get('/sheet-report?month=2026-11')
            ->assertOk()
            ->assertSee('Monthly Payroll Summary')
            ->assertSee('9h 30m')
            ->assertSee('0h 30m')
            ->assertSee('1h 00m');

        $response = $this->actingAs($admin)->get('/sheet-report/export?month=2026-11');
        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=SUM(A1:A2)", $csv);
        $this->assertStringContainsString('9h 30m', $csv);
        $this->assertStringContainsString('0h 30m', $csv);
        $this->assertStringContainsString('1h 00m', $csv);

        // Multi-sheet .xlsx export validation
        $xlsxResponse = $this->actingAs($admin)->get('/sheet-report/export-xlsx?month=2026-11');
        $xlsxResponse->assertOk();
        $xlsxResponse->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $tmpVerify = storage_path('app/test_verify_' . uniqid() . '.xlsx');
        file_put_contents($tmpVerify, $xlsxResponse->getContent());

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmpVerify) === true);

        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $sheet1Xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $sheet2Xml = $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();
        @unlink($tmpVerify);

        $this->assertNotFalse(simplexml_load_string($workbookXml));
        $this->assertNotFalse(simplexml_load_string($sheet1Xml));
        $this->assertNotFalse(simplexml_load_string($sheet2Xml));

        $this->assertStringContainsString('Payroll Summary', $workbookXml);
        $this->assertStringContainsString('Daily Attendance', $workbookXml);
        $this->assertStringContainsString('&apos;=SUM(A1:A2)', $sheet1Xml);
        $this->assertStringContainsString('9h 30m', $sheet1Xml);
        $this->assertStringContainsString('08:30-18:00', $sheet2Xml);
    }

    public function test_attendance_logs_filtering_editing_and_cascade_delete(): void
    {
        $admin = $this->createAdmin();
        $shift = $this->createSchedule('office', '09:00:00', '17:00:00');

        $emp = new Employee();
        $emp->name = 'Lina Park';
        $emp->position = 'Designer';
        $emp->save();
        $emp->schedules()->attach($shift->id);

        // Create late punch with overtime
        $this->actingAs($admin)->post(route('attendance.store'), [
            'emp_id' => $emp->id,
            'attendance_date' => '2026-10-12',
            'attendance_time' => '09:20',
            'leave_time' => '18:00',
        ])->assertRedirect(route('attendance'));

        $att = Attendance::where('emp_id', $emp->id)->firstOrFail();
        $this->assertEquals(0, $att->status);
        $this->assertDatabaseHas('latetimes', ['emp_id' => $emp->id, 'duration' => '00:20:00']);
        $this->assertDatabaseHas('overtimes', ['emp_id' => $emp->id, 'duration' => '01:00:00']);

        // Filter by status=0 finds it; status=1 hides it
        $this->actingAs($admin)->get('/attendance?status=0&employee_id=' . $emp->id)
            ->assertOk()
            ->assertSee('Lina Park');
        $this->actingAs($admin)->get('/attendance?status=1&employee_id=' . $emp->id)
            ->assertOk()
            ->assertSee('No matching logs found');

        // Edit to on-time and clear leave_time -> removes latetime, leave, overtime
        $this->actingAs($admin)->put(route('attendance.update', $att->id), [
            'attendance_time' => '08:55',
            'leave_time' => '',
        ])->assertRedirect();

        $this->assertEquals(1, $att->fresh()->status);
        $this->assertDatabaseMissing('latetimes', ['emp_id' => $emp->id, 'latetime_date' => '2026-10-12']);
        $this->assertDatabaseMissing('leaves', ['emp_id' => $emp->id, 'leave_date' => '2026-10-12']);
        $this->assertDatabaseMissing('overtimes', ['emp_id' => $emp->id, 'overtime_date' => '2026-10-12']);

        // Delete removes attendance
        $this->actingAs($admin)->delete(route('attendance.destroy', $att->id))->assertRedirect();
        $this->assertDatabaseMissing('attendances', ['id' => $att->id]);
    }

    public function test_dashboard_shows_absent_employees_and_weekly_trend(): void
    {
        $admin = $this->createAdmin();
        $shift = $this->createSchedule('dash-shift', '08:00:00', '17:00:00');

        $empPresent = new Employee();
        $empPresent->name = 'Present Staff';
        $empPresent->position = 'Ops';
        $empPresent->save();
        $empPresent->schedules()->attach($shift->id);

        $empAbsent = new Employee();
        $empAbsent->name = 'Absent Staff';
        $empAbsent->position = 'Ops';
        $empAbsent->save();
        $empAbsent->schedules()->attach($shift->id);

        $att = new Attendance();
        $att->emp_id = $empPresent->id;
        $att->attendance_date = now()->format('Y-m-d');
        $att->attendance_time = '08:00:00';
        $att->status = 1;
        $att->type = 0;
        $att->save();

        $today = now()->format('Y-m-d');

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Analytics Dashboard')
            ->assertSee('Attendance Trend (Last 7 Days)')
            ->assertSee('Breakdown')
            ->assertSee('Shift Coverage')
            ->assertSee('MTD Overtime')
            ->assertSee('Not Checked In Today')
            ->assertSee('Absent Staff')
            ->assertSee('Present Staff')
            ->assertSee('dash-shift')
            ->assertSee('50%')
            ->assertSee('+1 vs yest')
            ->assertSee("from={$today}&amp;to={$today}", false);

        $this->actingAs($admin)->get('/admin?range=30')
            ->assertOk()
            ->assertSee('Attendance Trend (Last 30 Days)');
    }

    public function test_employee_portal_hybrid_remote_punch_source_filter_export_and_pin_change(): void
    {
        $admin = $this->createAdmin();
        $shift = $this->createSchedule('hybrid-shift', '08:00:00', '17:00:00');

        $emp = new Employee();
        $emp->name = 'Rina Cruz';
        $emp->position = 'Remote Support';
        $emp->email = 'rina@tymora.test';
        $emp->pin_code = Hash::make('2468');
        $emp->allow_remote_punch = false;
        $emp->save();
        $emp->schedules()->attach($shift->id);

        // Unauthenticated redirects to portal login
        $this->get(route('portal.index'))->assertRedirect(route('portal.login'));

        // Bad PIN rejected
        $this->post(route('portal.authenticate'), [
            'identifier' => 'rina@tymora.test',
            'pin_code' => '0000',
        ])->assertSessionHas('portal_error');

        // Valid login succeeds
        $this->post(route('portal.authenticate'), [
            'identifier' => 'rina@tymora.test',
            'pin_code' => '2468',
        ])->assertRedirect(route('portal.index'));

        $this->get(route('portal.index'))
            ->assertOk()
            ->assertSee('Rina Cruz')
            ->assertSee('Office Biometrics Only');

        // Remote punch blocked when allow_remote_punch = false
        $this->post(route('portal.punch'), ['action' => 'in'])
            ->assertSessionHas('portal_error');
        $this->assertDatabaseMissing('attendances', ['emp_id' => $emp->id]);

        // Admin enables remote punch for employee
        $this->actingAs($admin)->put(route('employees.update', $emp->id), [
            'name' => 'Rina Cruz',
            'position' => 'Remote Support',
            'email' => 'rina@tymora.test',
            'schedule' => $shift->slug,
            'allow_remote_punch' => '1',
        ])->assertRedirect(route('employees.index'));

        $this->assertTrue($emp->fresh()->allow_remote_punch);

        // Re-verify employee can now Remote Time In & Out (tagged source=remote)
        $this->post(route('portal.punch'), ['action' => 'in'])
            ->assertSessionHas('portal_success');

        $today = now()->format('Y-m-d');
        $this->assertDatabaseHas('attendances', [
            'emp_id' => $emp->id,
            'attendance_date' => $today,
            'source' => 'remote',
        ]);

        $this->post(route('portal.punch'), ['action' => 'out'])
            ->assertSessionHas('portal_success');

        $this->assertDatabaseHas('leaves', [
            'emp_id' => $emp->id,
            'leave_date' => $today,
            'source' => 'remote',
        ]);

        // Admin source filter separates remote vs biometric
        $this->actingAs($admin)->get('/attendance?source=remote')
            ->assertOk()
            ->assertSee('Rina Cruz');
        $this->actingAs($admin)->get('/attendance?source=biometric')
            ->assertOk()
            ->assertSee('No matching logs found');

        // Employee exports own personal CSV
        $csvRes = $this->get(route('portal.export', ['month' => now()->format('Y-m')]));
        $csvRes->assertOk();
        $this->assertStringContainsString('Rina Cruz', $csvRes->streamedContent());
        $this->assertStringContainsString('Remote', $csvRes->streamedContent());

        // Employee changes own PIN
        $this->post(route('portal.pin'), [
            'current_pin' => '2468',
            'new_pin' => '7788',
            'new_pin_confirmation' => '7788',
        ])->assertSessionHas('portal_success');

        $this->assertTrue(Hash::check('7788', $emp->fresh()->pin_code));

        // Logout clears portal session
        $this->post(route('portal.logout'))->assertRedirect(route('portal.login'));
        $this->get(route('portal.index'))->assertRedirect(route('portal.login'));
    }

    public function test_grace_period_admin_password_and_employee_requests_workflow(): void
    {
        $admin = $this->createAdmin();

        // Admin password change: wrong current password does not change hash
        $origHash = $admin->password;
        $this->actingAs($admin)->post(route('admin.password'), [
            'current_password' => 'wrongpass',
            'password' => 'newsecret99',
            'password_confirmation' => 'newsecret99',
        ])->assertRedirect();
        $this->assertSame($origHash, $admin->fresh()->password);

        // Correct current password updates hash
        $this->actingAs($admin)->post(route('admin.password'), [
            'current_password' => 'secret123',
            'password' => 'newsecret99',
            'password_confirmation' => 'newsecret99',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('newsecret99', $admin->fresh()->password));

        // Schedule with 10-minute grace period
        $this->actingAs($admin)->post('/schedule', [
            'slug' => 'grace-shift',
            'time_in' => '08:00',
            'time_out' => '17:00',
            'grace_minutes' => 10,
        ])->assertRedirect(route('schedule.index'));

        $shift = Schedule::whereSlug('grace-shift')->firstOrFail();
        $this->assertSame(10, $shift->grace_minutes);

        $emp = new Employee();
        $emp->name = 'Tessa Lim';
        $emp->position = 'Analyst';
        $emp->email = 'tessa@tymora.test';
        $emp->pin_code = Hash::make('5555');
        $emp->save();
        $emp->schedules()->attach($shift->id);

        // 08:09 within 10m grace -> On Time (status=1, no Latetime)
        $this->actingAs($admin)->post(route('attendance.store'), [
            'emp_id' => $emp->id,
            'attendance_date' => '2026-12-01',
            'attendance_time' => '08:09',
        ])->assertRedirect(route('attendance'));

        $this->assertDatabaseHas('attendances', ['emp_id' => $emp->id, 'attendance_date' => '2026-12-01', 'status' => 1]);
        $this->assertDatabaseMissing('latetimes', ['emp_id' => $emp->id, 'latetime_date' => '2026-12-01']);

        // Sign in employee to portal and submit Time-Off + Missed-Punch Correction
        $this->post(route('portal.authenticate'), [
            'identifier' => 'tessa@tymora.test',
            'pin_code' => '5555',
        ])->assertRedirect(route('portal.index'));

        $this->post(route('portal.requests.store'), [
            'kind' => 'time_off',
            'category' => 'vacation',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-21',
            'reason' => 'Family trip',
        ])->assertSessionHas('portal_success');

        $this->post(route('portal.requests.store'), [
            'kind' => 'correction',
            'start_date' => '2026-12-02',
            'requested_time_in' => '08:15',
            'requested_time_out' => '18:00',
            'reason' => 'Biometric scanner offline',
        ])->assertSessionHas('portal_success');

        $timeOffReq = EmployeeRequest::where('kind', 'time_off')->firstOrFail();
        $corrReq = EmployeeRequest::where('kind', 'correction')->firstOrFail();

        // Admin sees pending requests on /requests and dashboard
        $this->actingAs($admin)->get('/requests')->assertOk()->assertSee('Family trip')->assertSee('Biometric scanner offline');
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('2 Pending');

        // Approving correction auto-creates Attendance (08:15 > 08:10 grace => Late 00:15:00) & Leave (18:00 => OT 01:00:00)
        $this->actingAs($admin)->post(route('requests.approve', $corrReq->id))->assertRedirect();
        $this->assertSame('approved', $corrReq->fresh()->status);
        $this->assertDatabaseHas('attendances', ['emp_id' => $emp->id, 'attendance_date' => '2026-12-02', 'attendance_time' => '08:15:00', 'status' => 0]);
        $this->assertDatabaseHas('latetimes', ['emp_id' => $emp->id, 'latetime_date' => '2026-12-02', 'duration' => '00:15:00']);
        $this->assertDatabaseHas('leaves', ['emp_id' => $emp->id, 'leave_date' => '2026-12-02', 'leave_time' => '18:00:00', 'status' => 1]);
        $this->assertDatabaseHas('overtimes', ['emp_id' => $emp->id, 'overtime_date' => '2026-12-02', 'duration' => '01:00:00']);

        // Rejecting time-off saves status and admin note
        $this->actingAs($admin)->post(route('requests.reject', $timeOffReq->id), [
            'admin_note' => 'Peak holiday coverage required',
        ])->assertRedirect();

        $this->assertSame('rejected', $timeOffReq->fresh()->status);
        $this->assertSame('Peak holiday coverage required', $timeOffReq->fresh()->admin_note);
    }
}
