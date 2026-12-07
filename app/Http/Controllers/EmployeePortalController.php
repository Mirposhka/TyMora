<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeRequest;
use App\Models\Latetime;
use App\Models\Leave;
use App\Models\Overtime;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EmployeePortalController extends Controller
{
    private function currentEmployee(Request $request): ?Employee
    {
        $id = $request->session()->get('employee_portal_id');
        if (!$id) {
            return null;
        }

        $employee = Employee::with('schedules')->find($id);
        if (!$employee) {
            $request->session()->forget('employee_portal_id');

            return null;
        }

        return $employee;
    }

    private function resolveMonth(?string $month): Carbon
    {
        if ($month && preg_match('/^\d{4}-\d{2}$/', $month)) {
            try {
                return Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfDay();
            } catch (\Exception $e) {
                // Fall back to current month below.
            }
        }

        return now()->startOfMonth();
    }

    private function durationToMinutes(?string $duration): int
    {
        if (!$duration) {
            return 0;
        }
        $parts = explode(':', $duration);

        return count($parts) >= 2 ? ((int) $parts[0] * 60) + (int) $parts[1] : 0;
    }

    private function csvSafe(?string $value): string
    {
        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }

    private function buildMonthlyDtr(Employee $employee, Carbon $monthStart): array
    {
        $startStr = $monthStart->format('Y-m-d');
        $endStr = $monthStart->copy()->endOfMonth()->format('Y-m-d');
        $schedule = $employee->schedules->first();

        $attendances = Attendance::where('emp_id', $employee->id)
            ->where('type', 0)
            ->whereBetween('attendance_date', [$startStr, $endStr])
            ->orderByDesc('attendance_date')
            ->get()
            ->keyBy('attendance_date');

        $leaves = Leave::where('emp_id', $employee->id)
            ->where('type', 1)
            ->whereBetween('leave_date', [$startStr, $endStr])
            ->get()
            ->keyBy('leave_date');

        $latetimes = Latetime::where('emp_id', $employee->id)
            ->whereBetween('latetime_date', [$startStr, $endStr])
            ->get()
            ->keyBy('latetime_date');

        $overtimes = Overtime::where('emp_id', $employee->id)
            ->whereBetween('overtime_date', [$startStr, $endStr])
            ->get()
            ->keyBy('overtime_date');

        $rows = [];
        $present = 0;
        $lateDays = 0;
        $lateMins = 0;
        $otMins = 0;
        $workedMins = 0;

        foreach ($attendances as $dateStr => $attd) {
            $present++;
            $leave = $leaves->get($dateStr);
            $lateRow = $latetimes->get($dateStr);
            $otRow = $overtimes->get($dateStr);

            $dayLateMins = 0;
            if ((int) $attd->status === 0) {
                $lateDays++;
                if ($lateRow) {
                    $dayLateMins = $this->durationToMinutes($lateRow->duration);
                } elseif ($schedule) {
                    $inAt = Carbon::parse($dateStr . ' ' . $attd->attendance_time);
                    $schedIn = Carbon::parse($dateStr . ' ' . $schedule->time_in);
                    if ($inAt->gt($schedIn)) {
                        $dayLateMins = $schedIn->diffInMinutes($inAt);
                    }
                }
                $lateMins += $dayLateMins;
            }

            $dayWorkedMins = 0;
            if ($leave) {
                $inAt = Carbon::parse($dateStr . ' ' . $attd->attendance_time);
                $outAt = Carbon::parse($dateStr . ' ' . $leave->leave_time);
                if ($outAt->lt($inAt)) {
                    $outAt->addDay();
                }
                $dayWorkedMins = $inAt->diffInMinutes($outAt);
                $workedMins += $dayWorkedMins;
            }

            $dayOtMins = $otRow ? $this->durationToMinutes($otRow->duration) : 0;
            $otMins += $dayOtMins;

            $rows[] = [
                'date' => $dateStr,
                'time_in' => substr($attd->attendance_time, 0, 5),
                'time_out' => $leave ? substr($leave->leave_time, 0, 5) : null,
                'late' => $dayLateMins > 0 ? CheckController::formatMinutes($dayLateMins) : null,
                'overtime' => $dayOtMins > 0 ? CheckController::formatMinutes($dayOtMins) : null,
                'worked' => $dayWorkedMins > 0 ? CheckController::formatMinutes($dayWorkedMins) : null,
                'status' => (int) $attd->status === 1 ? 'On Time' : 'Late',
                'is_late' => (int) $attd->status === 0,
                'source' => $attd->source ?: 'manual',
            ];
        }

        return [
            'rows' => $rows,
            'summary' => [
                'present' => $present,
                'late_days' => $lateDays,
                'late_minutes' => $lateMins,
                'overtime_minutes' => $otMins,
                'worked_minutes' => $workedMins,
            ],
        ];
    }

    public function showLogin(Request $request)
    {
        if ($this->currentEmployee($request)) {
            return redirect()->route('portal.index');
        }

        return view('portal.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'identifier' => 'required|string|max:255',
            'pin_code' => 'required|string|min:4|max:32',
        ]);

        $identifier = trim($data['identifier']);

        $employee = ctype_digit($identifier)
            ? Employee::find((int) $identifier)
            : Employee::whereRaw('LOWER(email) = ?', [strtolower($identifier)])->first();

        if (!$employee || empty($employee->pin_code) || !Hash::check($data['pin_code'], $employee->pin_code)) {
            return back()
                ->withInput(['identifier' => $identifier])
                ->with('portal_error', 'Invalid Employee ID/Email or PIN.');
        }

        $request->session()->regenerate();
        $request->session()->put('employee_portal_id', $employee->id);

        return redirect()->route('portal.index');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('employee_portal_id');
        $request->session()->regenerateToken();

        return redirect()->route('portal.login')->with('portal_success', 'Signed out.');
    }

    public function index(Request $request)
    {
        $employee = $this->currentEmployee($request);
        if (!$employee) {
            return redirect()->route('portal.login');
        }

        $monthStart = $this->resolveMonth($request->query('month'));
        $today = now()->format('Y-m-d');

        $todayIn = Attendance::where('emp_id', $employee->id)
            ->where('attendance_date', $today)
            ->where('type', 0)
            ->first();

        $todayOut = Leave::where('emp_id', $employee->id)
            ->where('leave_date', $today)
            ->where('type', 1)
            ->first();

        $dtr = $this->buildMonthlyDtr($employee, $monthStart);
        $requests = EmployeeRequest::where('emp_id', $employee->id)
            ->latest()
            ->limit(15)
            ->get();

        return view('portal.index', [
            'employee' => $employee,
            'schedule' => $employee->schedules->first(),
            'month' => $monthStart->format('Y-m'),
            'monthLabel' => $monthStart->format('F Y'),
            'today' => $today,
            'todayIn' => $todayIn,
            'todayOut' => $todayOut,
            'rows' => $dtr['rows'],
            'summary' => $dtr['summary'],
            'requests' => $requests,
        ]);
    }

    public function storeRequest(Request $request)
    {
        $employee = $this->currentEmployee($request);
        if (!$employee) {
            return redirect()->route('portal.login');
        }

        $request->merge([
            'requested_time_in' => is_string($request->requested_time_in) && $request->requested_time_in !== ''
                ? substr($request->requested_time_in, 0, 5) : null,
            'requested_time_out' => is_string($request->requested_time_out) && $request->requested_time_out !== ''
                ? substr($request->requested_time_out, 0, 5) : null,
        ]);

        $data = $request->validate([
            'kind' => 'required|in:time_off,correction',
            'category' => 'nullable|string|max:30',
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'requested_time_in' => 'nullable|date_format:H:i',
            'requested_time_out' => 'nullable|date_format:H:i',
            'reason' => 'required|string|min:3|max:500',
        ]);

        if ($data['kind'] === 'correction' && empty($data['requested_time_in']) && empty($data['requested_time_out'])) {
            return back()->with('portal_error', 'Specify at least a requested Time In or Time Out for a punch correction.');
        }

        EmployeeRequest::create([
            'emp_id' => $employee->id,
            'kind' => $data['kind'],
            'category' => !empty($data['category']) ? $data['category'] : ($data['kind'] === 'time_off' ? 'vacation' : 'missed_punch'),
            'start_date' => $data['start_date'],
            'end_date' => $data['kind'] === 'time_off' ? (!empty($data['end_date']) ? $data['end_date'] : $data['start_date']) : $data['start_date'],
            'requested_time_in' => !empty($data['requested_time_in']) ? $data['requested_time_in'] . ':00' : null,
            'requested_time_out' => !empty($data['requested_time_out']) ? $data['requested_time_out'] . ':00' : null,
            'reason' => trim($data['reason']),
            'status' => 'pending',
        ]);

        $label = $data['kind'] === 'correction' ? 'Punch correction' : 'Time-off';

        return back()->with('portal_success', $label . ' request submitted for admin review.');
    }

    public function punch(Request $request)
    {
        $employee = $this->currentEmployee($request);
        if (!$employee) {
            return redirect()->route('portal.login');
        }

        if (!$employee->allow_remote_punch) {
            return back()->with('portal_error', 'Remote punch is disabled for your account. Please use the office biometric scanner.');
        }

        $data = $request->validate([
            'action' => 'required|in:in,out',
        ]);

        $result = AttendanceController::recordPunch($employee, $data['action'], 'remote', $request->ip());

        if (isset($result['error'])) {
            return back()->with('portal_error', $result['error']);
        }

        return back()->with('portal_success', $result['success']);
    }

    public function exportCsv(Request $request)
    {
        $employee = $this->currentEmployee($request);
        if (!$employee) {
            return redirect()->route('portal.login');
        }

        $monthStart = $this->resolveMonth($request->query('month'));
        $month = $monthStart->format('Y-m');
        $dtr = $this->buildMonthlyDtr($employee, $monthStart);
        $filename = 'my-dtr-' . $employee->id . '-' . $month . '.csv';

        return response()->streamDownload(function () use ($employee, $dtr) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Employee', $this->csvSafe($employee->name), 'ID', $employee->id]);
            fputcsv($handle, ['Date', 'Time In', 'Time Out', 'Late', 'Overtime', 'Worked Hours', 'Status', 'Source']);

            foreach ($dtr['rows'] as $row) {
                fputcsv($handle, [
                    $row['date'],
                    $row['time_in'],
                    $row['time_out'] ?? '',
                    $row['late'] ?? '0h 00m',
                    $row['overtime'] ?? '0h 00m',
                    $row['worked'] ?? '0h 00m',
                    $row['status'],
                    ucfirst($row['source']),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function updatePin(Request $request)
    {
        $employee = $this->currentEmployee($request);
        if (!$employee) {
            return redirect()->route('portal.login');
        }

        $data = $request->validate([
            'current_pin' => 'required|string|min:4|max:32',
            'new_pin' => 'required|string|min:4|max:32|confirmed',
        ]);

        if (!Hash::check($data['current_pin'], $employee->pin_code)) {
            return back()->with('portal_error', 'Current PIN is incorrect.');
        }

        $employee->pin_code = Hash::make($data['new_pin']);
        $employee->save();

        return back()->with('portal_success', 'Your PIN has been updated.');
    }
}
