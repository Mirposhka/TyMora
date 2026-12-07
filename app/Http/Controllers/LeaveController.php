<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Overtime;
use Carbon\Carbon;

class LeaveController extends Controller
{
    public static function overTimeDevice(string $attDateTime, Employee $employee): void
    {
        $schedule = $employee->schedules->first();
        if (!$schedule) {
            return;
        }

        $leaveAt = Carbon::parse($attDateTime);
        $leaveDate = $leaveAt->format('Y-m-d');
        $scheduledOut = Carbon::parse($leaveDate . ' ' . $schedule->time_out);

        if ($leaveAt->lte($scheduledOut)) {
            return;
        }

        $diff = $scheduledOut->diff($leaveAt)->format('%H:%I:%S');

        Overtime::updateOrCreate(
            [
                'emp_id' => $employee->id,
                'overtime_date' => $leaveDate,
            ],
            [
                'duration' => $diff,
            ]
        );
    }
}
