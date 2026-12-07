<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeRequest;
use App\Models\Latetime;
use App\Models\Leave;
use App\Models\Overtime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeRequestController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        $kind = $request->query('kind', '');

        $query = EmployeeRequest::with(['employee', 'reviewer'])->latest();

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        } else {
            $status = 'all';
        }

        if (in_array($kind, ['time_off', 'correction'], true)) {
            $query->where('kind', $kind);
        } else {
            $kind = '';
        }

        $requests = $query->get();

        $counts = [
            'pending' => EmployeeRequest::where('status', 'pending')->count(),
            'approved' => EmployeeRequest::where('status', 'approved')->count(),
            'rejected' => EmployeeRequest::where('status', 'rejected')->count(),
        ];

        return view('admin.requests', compact('requests', 'status', 'kind', 'counts'));
    }

    public function approve(Request $request, EmployeeRequest $employeeRequest)
    {
        if ($employeeRequest->status !== 'pending') {
            flash()->error('Already Reviewed', 'This request has already been ' . $employeeRequest->status . '.');

            return back();
        }

        $data = $request->validate([
            'admin_note' => 'nullable|string|max:255',
        ]);

        $clientIp = $request->ip();

        DB::transaction(function () use ($employeeRequest, $data, $request, $clientIp) {
            $employeeRequest->status = 'approved';
            $employeeRequest->reviewed_by = $request->user()->id;
            $employeeRequest->reviewed_at = now();
            $employeeRequest->admin_note = $data['admin_note'] ?? null;
            $employeeRequest->save();

            if ($employeeRequest->kind === 'correction') {
                $employee = Employee::with('schedules')->find($employeeRequest->emp_id);
                if (!$employee) {
                    return;
                }
                $schedule = $employee->schedules->first();
                $date = $employeeRequest->start_date;

                if ($employeeRequest->requested_time_in) {
                    $attTime = $employeeRequest->requested_time_in;
                    $isLate = $schedule && $schedule->isLate($date, $attTime);

                    $att = Attendance::firstOrNew([
                        'emp_id' => $employee->id,
                        'attendance_date' => $date,
                        'type' => 0,
                    ]);
                    $att->attendance_time = $attTime;
                    $att->status = $isLate ? 0 : 1;
                    $att->source = 'manual';
                    $att->punch_ip = $clientIp;
                    $att->save();

                    Latetime::where('emp_id', $employee->id)
                        ->where('latetime_date', $date)
                        ->delete();

                    if ($isLate) {
                        AttendanceController::lateTimeDevice($date . ' ' . $attTime, $employee);
                    }
                }

                if ($employeeRequest->requested_time_out) {
                    $leaveTime = $employeeRequest->requested_time_out;
                    $isEarly = $schedule && $leaveTime < date('H:i:s', strtotime($schedule->time_out));

                    $leave = Leave::firstOrNew([
                        'emp_id' => $employee->id,
                        'leave_date' => $date,
                        'type' => 1,
                    ]);
                    $leave->leave_time = $leaveTime;
                    $leave->status = $isEarly ? 0 : 1;
                    $leave->source = 'manual';
                    $leave->punch_ip = $clientIp;
                    $leave->save();

                    Overtime::where('emp_id', $employee->id)
                        ->where('overtime_date', $date)
                        ->delete();

                    if ($schedule && $leaveTime > date('H:i:s', strtotime($schedule->time_out))) {
                        LeaveController::overTimeDevice($date . ' ' . $leaveTime, $employee);
                    }
                }
            }
        });

        $msg = $employeeRequest->kind === 'correction'
            ? 'Correction approved and attendance record updated.'
            : 'Time-off request approved.';

        flash()->success('Approved', $msg);

        return back();
    }

    public function reject(Request $request, EmployeeRequest $employeeRequest)
    {
        if ($employeeRequest->status !== 'pending') {
            flash()->error('Already Reviewed', 'This request has already been ' . $employeeRequest->status . '.');

            return back();
        }

        $data = $request->validate([
            'admin_note' => 'nullable|string|max:255',
        ]);

        $employeeRequest->status = 'rejected';
        $employeeRequest->reviewed_by = $request->user()->id;
        $employeeRequest->reviewed_at = now();
        $employeeRequest->admin_note = $data['admin_note'] ?? null;
        $employeeRequest->save();

        flash()->success('Rejected', 'Request has been rejected.');

        return back();
    }
}
