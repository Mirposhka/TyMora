<?php

namespace Database\Seeders;

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\LeaveController;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\FingerDevices;
use App\Models\Leave;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run()
    {
        $shifts = [
            'morning' => ['08:00', '17:00'],
            'mid' => ['10:00', '19:00'],
            'night' => ['22:00', '06:00'],
        ];

        $schedules = [];
        foreach ($shifts as $slug => [$timeIn, $timeOut]) {
            $schedule = Schedule::firstOrNew(['slug' => $slug]);
            $schedule->time_in = $timeIn . ':00';
            $schedule->time_out = $timeOut . ':00';
            $schedule->save();
            $schedules[$slug] = $schedule;
        }

        $staff = [
            ['Maria Santos', 'HR Officer', 'maria.santos@tymora.test', 'morning'],
            ['Juan Dela Cruz', 'Software Engineer', 'juan.delacruz@tymora.test', 'mid'],
            ['Ana Reyes', 'Payroll Clerk', 'ana.reyes@tymora.test', 'morning'],
            ['Mark Villanueva', 'Network Administrator', 'mark.villanueva@tymora.test', 'night'],
            ['Liza Mendoza', 'Customer Support', 'liza.mendoza@tymora.test', 'mid'],
            ['Carlo Garcia', 'Warehouse Lead', 'carlo.garcia@tymora.test', 'morning'],
            ['Bea Ramos', 'QA Analyst', 'bea.ramos@tymora.test', 'mid'],
            ['Nico Aquino', 'Maintenance Technician', 'nico.aquino@tymora.test', 'night'],
            ['Grace Lim', 'Accounting Staff', 'grace.lim@tymora.test', 'morning'],
            ['Paul Torres', 'IT Support', 'paul.torres@tymora.test', 'mid'],
        ];

        $employees = [];
        foreach ($staff as [$name, $position, $email, $shift]) {
            $employee = Employee::firstOrNew(['email' => $email]);
            $employee->name = $name;
            $employee->position = $position;
            $employee->pin_code = Hash::make('1234');
            $employee->save();

            $employee->schedules()->sync([$schedules[$shift]->id]);
            $employee->load('schedules');
            $employees[] = $employee;
        }

        $today = now()->toDateString();
        $cursor = now()->subMonthNoOverflow()->startOfMonth();
        $end = now()->startOfDay();

        while ($cursor->lte($end)) {
            if ($cursor->isWeekday()) {
                $date = $cursor->format('Y-m-d');
                foreach ($employees as $index => $employee) {
                    $this->seedDay($employee, $date, $index, $date === $today);
                }
            }
            $cursor->addDay();
        }

        $devices = [
            ['name' => 'Main Lobby Scanner', 'ip' => '192.168.1.201', 'serialNumber' => 'ZK-DEMO-001'],
            ['name' => 'Warehouse Scanner', 'ip' => '192.168.1.202', 'serialNumber' => 'ZK-DEMO-002'],
        ];

        foreach ($devices as $device) {
            FingerDevices::updateOrCreate(['serialNumber' => $device['serialNumber']], $device);
        }
    }

    private function seedDay(Employee $employee, string $date, int $index, bool $isToday): void
    {
        $schedule = $employee->schedules->first();
        if (!$schedule) {
            return;
        }

        $seed = crc32($employee->id . '|' . $date);

        if ($isToday && $index >= 8) {
            return; // leave two employees free to test the public kiosk
        }

        if (!$isToday && ($seed % 100) >= 88) {
            return;
        }

        $scheduledIn = Carbon::parse($date . ' ' . $schedule->time_in);
        $scheduledOut = Carbon::parse($date . ' ' . $schedule->time_out);

        $late = $isToday
            ? in_array($index, [1, 5], true)
            : (($seed >> 8) % 100) < 20;

        $timeIn = $late
            ? $scheduledIn->copy()->addMinutes(5 + (($seed >> 12) % 40))
            : $scheduledIn->copy()->subMinutes(($seed >> 4) % 11);

        $timeOut = $scheduledOut->copy()->addMinutes((($seed >> 16) % 31) - 10);

        $attendance = Attendance::firstOrNew([
            'emp_id' => $employee->id,
            'attendance_date' => $date,
            'type' => 0,
        ]);
        $attendance->uid = $employee->id;
        $attendance->state = 1;
        $attendance->attendance_time = $timeIn->format('H:i:s');
        $attendance->status = $late ? 0 : 1;
        $attendance->save();

        if ($late) {
            AttendanceController::lateTimeDevice($date . ' ' . $timeIn->format('H:i:s'), $employee);
        }

        if ($isToday) {
            return; // today's Time Out stays open for kiosk testing
        }

        $leave = Leave::firstOrNew([
            'emp_id' => $employee->id,
            'leave_date' => $date,
            'type' => 1,
        ]);
        $leave->uid = $employee->id;
        $leave->state = 1;
        $leave->leave_time = $timeOut->format('H:i:s');
        $leave->status = $timeOut->gte($scheduledOut) ? 1 : 0;
        $leave->save();

        if ($timeOut->gt($scheduledOut)) {
            LeaveController::overTimeDevice($date . ' ' . $timeOut->format('H:i:s'), $employee);
        }
    }
}
