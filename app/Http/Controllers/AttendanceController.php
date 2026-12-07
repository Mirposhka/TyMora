<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Latetime;
use App\Models\Leave;
use App\Models\Overtime;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'from' => $request->query('from', ''),
            'to' => $request->query('to', ''),
            'employee_id' => $request->query('employee_id', ''),
            'status' => $request->query('status', ''),
            'source' => $request->query('source', ''),
        ];

        $query = Attendance::with('employee.schedules')->where('type', 0);

        if ($filters['from'] && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['from'])) {
            $query->where('attendance_date', '>=', $filters['from']);
        }
        if ($filters['to'] && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['to'])) {
            $query->where('attendance_date', '<=', $filters['to']);
        }
        if ($filters['employee_id'] !== '' && ctype_digit((string) $filters['employee_id'])) {
            $query->where('emp_id', (int) $filters['employee_id']);
        }
        if ($filters['status'] === '0' || $filters['status'] === '1') {
            $query->where('status', (int) $filters['status']);
        }
        if (in_array($filters['source'], ['biometric', 'kiosk', 'remote', 'manual'], true)) {
            $query->where('source', $filters['source']);
        }

        $attendances = $query
            ->orderByDesc('attendance_date')
            ->orderByDesc('attendance_time')
            ->get();

        $empIds = $attendances->pluck('emp_id')->unique()->all();
        $dates = $attendances->pluck('attendance_date')->unique()->all();

        $leaves = collect();
        $latetimes = collect();
        $overtimes = collect();

        if ($empIds && $dates) {
            $minDate = min($dates);
            $maxDate = max($dates);

            $leaves = Leave::whereIn('emp_id', $empIds)
                ->whereBetween('leave_date', [$minDate, $maxDate])
                ->where('type', 1)
                ->get()
                ->keyBy(fn ($row) => $row->emp_id . '|' . $row->leave_date);

            $latetimes = Latetime::whereIn('emp_id', $empIds)
                ->whereBetween('latetime_date', [$minDate, $maxDate])
                ->get()
                ->keyBy(fn ($row) => $row->emp_id . '|' . $row->latetime_date);

            $overtimes = Overtime::whereIn('emp_id', $empIds)
                ->whereBetween('overtime_date', [$minDate, $maxDate])
                ->get()
                ->keyBy(fn ($row) => $row->emp_id . '|' . $row->overtime_date);
        }

        $employees = Employee::orderBy('name')->get(['id', 'name']);

        return view('admin.attendance', compact(
            'attendances',
            'leaves',
            'latetimes',
            'overtimes',
            'employees',
            'filters'
        ));
    }

    public static function recordPunch(Employee $employee, string $action, string $source, ?string $ip = null): array
    {
        $now = now();
        $today = $now->format('Y-m-d');
        $time = $now->format('H:i:s');
        $timestamp = $now->format('Y-m-d H:i:s');
        $schedule = $employee->schedules->first();

        if ($action === 'in') {
            return DB::transaction(function () use ($employee, $schedule, $today, $time, $timestamp, $now, $source, $ip) {
                $existing = Attendance::where('emp_id', $employee->id)
                    ->where('attendance_date', $today)
                    ->where('type', 0)
                    ->first();

                if ($existing) {
                    return ['error' => 'Already timed in today at ' . substr($existing->attendance_time, 0, 5) . '.'];
                }

                $isLate = $schedule && $schedule->isLate($today, $time);

                $att = new Attendance();
                $att->emp_id = $employee->id;
                $att->attendance_date = $today;
                $att->attendance_time = $time;
                $att->status = $isLate ? 0 : 1;
                $att->type = 0;
                $att->source = $source;
                $att->punch_ip = $ip;
                $att->save();

                if ($isLate) {
                    self::lateTimeDevice($timestamp, $employee);
                }

                $statusLabel = $isLate ? 'Late' : 'On Time';

                return [
                    'success' => "Time In recorded for {$employee->name} at {$now->format('h:i A')} ({$statusLabel}).",
                ];
            });
        }

        return DB::transaction(function () use ($employee, $schedule, $today, $time, $timestamp, $now, $source, $ip) {
            $hasIn = Attendance::where('emp_id', $employee->id)
                ->where('attendance_date', $today)
                ->where('type', 0)
                ->exists();

            if (!$hasIn) {
                return ['error' => 'No Time In found for today. Please Time In first.'];
            }

            $existingOut = Leave::where('emp_id', $employee->id)
                ->where('leave_date', $today)
                ->where('type', 1)
                ->first();

            if ($existingOut) {
                return ['error' => 'Already timed out today at ' . substr($existingOut->leave_time, 0, 5) . '.'];
            }

            $isEarly = $schedule && $time < date('H:i:s', strtotime($schedule->time_out));
            $isOvertime = $schedule && $time > date('H:i:s', strtotime($schedule->time_out));

            $leave = new Leave();
            $leave->emp_id = $employee->id;
            $leave->leave_date = $today;
            $leave->leave_time = $time;
            $leave->status = $isEarly ? 0 : 1;
            $leave->type = 1;
            $leave->source = $source;
            $leave->punch_ip = $ip;
            $leave->save();

            if ($isOvertime) {
                LeaveController::overTimeDevice($timestamp, $employee);
            }

            $label = $isEarly ? 'Early Out' : ($isOvertime ? 'Overtime' : 'On Time');

            return [
                'success' => "Time Out recorded for {$employee->name} at {$now->format('h:i A')} ({$label}).",
            ];
        });
    }

    public function punch(Request $request)
    {
        $data = $request->validate([
            'identifier' => 'required|string|max:255',
            'pin_code' => 'required|string|min:4|max:32',
            'action' => 'required|in:in,out',
        ]);

        $identifier = trim($data['identifier']);

        $employee = ctype_digit($identifier)
            ? Employee::with('schedules')->find((int) $identifier)
            : Employee::with('schedules')->whereRaw('LOWER(email) = ?', [strtolower($identifier)])->first();

        if (!$employee || empty($employee->pin_code) || !Hash::check($data['pin_code'], $employee->pin_code)) {
            return back()
                ->withInput(['identifier' => $identifier])
                ->with('punch_error', 'Invalid Employee ID/Email or PIN.');
        }

        $allowedIpsRaw = trim((string) env('KIOSK_ALLOWED_IPS', ''));
        $allowedIps = $allowedIpsRaw !== '' ? array_map('trim', explode(',', $allowedIpsRaw)) : [];
        $clientIp = $request->ip();
        $isOfficeKioskIp = empty($allowedIps) || in_array($clientIp, $allowedIps, true);

        if (!$isOfficeKioskIp && !$employee->allow_remote_punch) {
            return back()
                ->withInput(['identifier' => $identifier])
                ->with('punch_error', 'Remote punch is not enabled for your account. Please use the office biometric scanner.');
        }

        $source = $isOfficeKioskIp ? 'kiosk' : 'remote';
        $result = self::recordPunch($employee, $data['action'], $source, $clientIp);

        if (isset($result['error'])) {
            return back()->withInput(['identifier' => $identifier])->with('punch_error', $result['error']);
        }

        return back()->with('punch_success', $result['success']);
    }

    public function store(Request $request)
    {
        $request->merge([
            'attendance_time' => is_string($request->attendance_time) ? substr($request->attendance_time, 0, 5) : $request->attendance_time,
            'leave_time' => is_string($request->leave_time) && $request->leave_time !== '' ? substr($request->leave_time, 0, 5) : null,
        ]);

        $data = $request->validate([
            'emp_id' => 'required|exists:employees,id',
            'attendance_date' => 'required|date_format:Y-m-d',
            'attendance_time' => 'required|date_format:H:i',
            'leave_time' => 'nullable|date_format:H:i',
        ]);

        $exists = Attendance::where('emp_id', $data['emp_id'])
            ->where('attendance_date', $data['attendance_date'])
            ->where('type', 0)
            ->exists();

        if ($exists) {
            flash()->error('Duplicate Log', 'An attendance record already exists for that employee on that date.');

            return back()->withInput();
        }

        $employee = Employee::with('schedules')->findOrFail($data['emp_id']);
        $schedule = $employee->schedules->first();
        $attTime = $data['attendance_time'] . ':00';

        $clientIp = $request->ip();

        DB::transaction(function () use ($employee, $schedule, $data, $attTime, $clientIp) {
            $isLate = $schedule && $schedule->isLate($data['attendance_date'], $attTime);

            $att = new Attendance();
            $att->emp_id = $employee->id;
            $att->attendance_date = $data['attendance_date'];
            $att->attendance_time = $attTime;
            $att->status = $isLate ? 0 : 1;
            $att->type = 0;
            $att->source = 'manual';
            $att->punch_ip = $clientIp;
            $att->save();

            if ($isLate) {
                self::lateTimeDevice($data['attendance_date'] . ' ' . $attTime, $employee);
            }

            if (!empty($data['leave_time'])) {
                $leaveTime = $data['leave_time'] . ':00';
                $isEarly = $schedule && $leaveTime < date('H:i:s', strtotime($schedule->time_out));

                $leave = Leave::firstOrNew([
                    'emp_id' => $employee->id,
                    'leave_date' => $data['attendance_date'],
                    'type' => 1,
                ]);
                $leave->leave_time = $leaveTime;
                $leave->status = $isEarly ? 0 : 1;
                $leave->source = 'manual';
                $leave->punch_ip = $clientIp;
                $leave->save();

                if ($schedule && $leaveTime > date('H:i:s', strtotime($schedule->time_out))) {
                    LeaveController::overTimeDevice($data['attendance_date'] . ' ' . $leaveTime, $employee);
                }
            }
        });

        flash()->success('Saved', 'Attendance log recorded.');

        return redirect()->route('attendance');
    }

    public function update(Request $request, Attendance $attendance)
    {
        $request->merge([
            'attendance_time' => is_string($request->attendance_time) ? substr($request->attendance_time, 0, 5) : $request->attendance_time,
            'leave_time' => is_string($request->leave_time) && $request->leave_time !== '' ? substr($request->leave_time, 0, 5) : null,
        ]);

        $data = $request->validate([
            'attendance_time' => 'required|date_format:H:i',
            'leave_time' => 'nullable|date_format:H:i',
        ]);

        $employee = Employee::with('schedules')->findOrFail($attendance->emp_id);
        $schedule = $employee->schedules->first();
        $attTime = $data['attendance_time'] . ':00';

        DB::transaction(function () use ($attendance, $employee, $schedule, $data, $attTime) {
            $isLate = $schedule && $schedule->isLate($attendance->attendance_date, $attTime);

            $attendance->attendance_time = $attTime;
            $attendance->status = $isLate ? 0 : 1;
            $attendance->save();

            Latetime::where('emp_id', $employee->id)
                ->where('latetime_date', $attendance->attendance_date)
                ->delete();

            if ($isLate) {
                self::lateTimeDevice($attendance->attendance_date . ' ' . $attTime, $employee);
            }

            Overtime::where('emp_id', $employee->id)
                ->where('overtime_date', $attendance->attendance_date)
                ->delete();

            if (!empty($data['leave_time'])) {
                $leaveTime = $data['leave_time'] . ':00';
                $isEarly = $schedule && $leaveTime < date('H:i:s', strtotime($schedule->time_out));

                $leave = Leave::firstOrNew([
                    'emp_id' => $employee->id,
                    'leave_date' => $attendance->attendance_date,
                    'type' => 1,
                ]);
                $leave->leave_time = $leaveTime;
                $leave->status = $isEarly ? 0 : 1;
                $leave->save();

                if ($schedule && $leaveTime > date('H:i:s', strtotime($schedule->time_out))) {
                    LeaveController::overTimeDevice($attendance->attendance_date . ' ' . $leaveTime, $employee);
                }
            } else {
                Leave::where('emp_id', $employee->id)
                    ->where('leave_date', $attendance->attendance_date)
                    ->where('type', 1)
                    ->delete();
            }
        });

        flash()->success('Updated', 'Attendance log updated.');

        return back();
    }

    public function destroy(Attendance $attendance)
    {
        DB::transaction(function () use ($attendance) {
            Latetime::where('emp_id', $attendance->emp_id)
                ->where('latetime_date', $attendance->attendance_date)
                ->delete();

            Leave::where('emp_id', $attendance->emp_id)
                ->where('leave_date', $attendance->attendance_date)
                ->where('type', 1)
                ->delete();

            Overtime::where('emp_id', $attendance->emp_id)
                ->where('overtime_date', $attendance->attendance_date)
                ->delete();

            $attendance->delete();
        });

        flash()->success('Deleted', 'Attendance log removed.');

        return back();
    }

    public static function lateTimeDevice(string $attDateTime, Employee $employee): void
    {
        $schedule = $employee->schedules->first();
        if (!$schedule) {
            return;
        }

        $attendanceAt = Carbon::parse($attDateTime);
        $attDate = $attendanceAt->format('Y-m-d');
        $diff = $schedule->lateDuration($attDate, $attendanceAt->format('H:i:s'));

        if ($diff === null) {
            return;
        }

        Latetime::updateOrCreate(
            [
                'emp_id' => $employee->id,
                'latetime_date' => $attDate,
            ],
            [
                'duration' => $diff,
            ]
        );
    }
}
