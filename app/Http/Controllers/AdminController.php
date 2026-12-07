<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeRequest;
use App\Models\FingerDevices;
use App\Models\Latetime;
use App\Models\Leave;
use App\Models\Overtime;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    private function durationToMinutes(?string $duration): int
    {
        if (!$duration) {
            return 0;
        }
        $parts = explode(':', $duration);

        return count($parts) >= 2 ? ((int) $parts[0] * 60) + (int) $parts[1] : 0;
    }

    public function index(Request $request)
    {
        $now = now();
        $today = $now->format('Y-m-d');
        $yesterday = $now->copy()->subDay()->format('Y-m-d');
        $monthStart = $now->copy()->startOfMonth()->format('Y-m-d');
        $rangeDays = (int) $request->query('range', 7) === 30 ? 30 : 7;
        $rangeStart = $now->copy()->subDays($rangeDays - 1)->format('Y-m-d');

        $totalEmp = Employee::count();
        $ontimeEmp = Attendance::where('attendance_date', $today)->where('type', 0)->where('status', 1)->count();
        $latetimeEmp = Attendance::where('attendance_date', $today)->where('type', 0)->where('status', 0)->count();
        $presentToday = $ontimeEmp + $latetimeEmp;
        $totalSchedule = Schedule::count();
        $totalDevices = FingerDevices::count();

        $yesterdayPresent = Attendance::where('attendance_date', $yesterday)->where('type', 0)->count();
        $presentDelta = $presentToday - $yesterdayPresent;

        $percentageOntime = $presentToday > 0
            ? round(($ontimeEmp / $presentToday) * 100, 1)
            : 0;

        $presentRate = $totalEmp > 0
            ? round(($presentToday / $totalEmp) * 100, 1)
            : 0;

        $todayLateMinutes = Latetime::where('latetime_date', $today)
            ->pluck('duration')
            ->sum(fn ($d) => $this->durationToMinutes($d));

        $mtdOvertimeMinutes = Overtime::whereBetween('overtime_date', [$monthStart, $today])
            ->pluck('duration')
            ->sum(fn ($d) => $this->durationToMinutes($d));

        $todayLogs = Attendance::with('employee.schedules')
            ->where('attendance_date', $today)
            ->where('type', 0)
            ->orderByDesc('attendance_time')
            ->limit(15)
            ->get();

        $todayLeaves = Leave::where('leave_date', $today)
            ->where('type', 1)
            ->get()
            ->keyBy('emp_id');

        $todayLateMap = Latetime::where('latetime_date', $today)
            ->get()
            ->keyBy('emp_id');

        $absentQuery = Employee::with('schedules')
            ->whereDoesntHave('attendance', function ($q) use ($today) {
                $q->where('attendance_date', $today)->where('type', 0);
            })
            ->orderBy('name');

        $absentCount = (clone $absentQuery)->count();
        $absentEmployees = $absentQuery->limit(8)->get();

        $dailyRows = Attendance::select(
            'attendance_date',
            DB::raw('COUNT(*) as total'),
            DB::raw('SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as ontime'),
            DB::raw('SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as late')
        )
            ->where('type', 0)
            ->whereBetween('attendance_date', [$rangeStart, $today])
            ->groupBy('attendance_date')
            ->get()
            ->keyBy('attendance_date');

        $weeklyTrend = [];
        $denom = max($totalEmp, 1);
        $periodTotal = 0;
        $periodOntime = 0;
        $periodLate = 0;

        for ($i = $rangeDays - 1; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $dateStr = $day->format('Y-m-d');
            $row = $dailyRows->get($dateStr);
            $ontime = $row ? (int) $row->ontime : 0;
            $late = $row ? (int) $row->late : 0;
            $total = $row ? (int) $row->total : 0;
            $absent = max(0, $totalEmp - $total);

            $periodTotal += $total;
            $periodOntime += $ontime;
            $periodLate += $late;

            $weeklyTrend[] = [
                'date' => $dateStr,
                'label' => $rangeDays === 30 ? $day->format('M j') : $day->format('D, M j'),
                'short_label' => $rangeDays === 30 ? $day->format('j') : $day->format('D'),
                'is_today' => $i === 0,
                'ontime' => $ontime,
                'late' => $late,
                'absent' => $absent,
                'total' => $total,
                'rate' => $totalEmp > 0 ? round(($total / $totalEmp) * 100, 1) : 0,
                'ontime_pct' => min(100, round(($ontime / $denom) * 100, 1)),
                'late_pct' => min(100, round(($late / $denom) * 100, 1)),
                'drill_url' => route('attendance', ['from' => $dateStr, 'to' => $dateStr]),
            ];
        }

        $periodStats = [
            'avg_present' => round($periodTotal / $rangeDays, 1),
            'ontime_rate' => $periodTotal > 0 ? round(($periodOntime / $periodTotal) * 100, 1) : 0,
            'total_late' => $periodLate,
        ];

        $ontimeDelta = $presentToday > 0 && $periodTotal > 0
            ? round($percentageOntime - $periodStats['ontime_rate'], 1)
            : null;

        // Shift coverage for today (1 query)
        $presentIds = Attendance::where('attendance_date', $today)
            ->where('type', 0)
            ->pluck('emp_id')
            ->flip();

        $shiftCoverage = Schedule::with(['employees:id'])
            ->orderBy('slug')
            ->get()
            ->map(function ($schedule) use ($presentIds) {
                $assigned = $schedule->employees->count();
                $checkedIn = $schedule->employees->filter(fn ($e) => $presentIds->has($e->id))->count();

                return [
                    'slug' => $schedule->slug,
                    'hours' => substr($schedule->time_in, 0, 5) . ' - ' . substr($schedule->time_out, 0, 5),
                    'assigned' => $assigned,
                    'present' => $checkedIn,
                    'pct' => $assigned > 0 ? round(($checkedIn / $assigned) * 100) : 0,
                ];
            });

        // SVG donut breakdown segments (circumference = 2 * pi * 42 = 263.89)
        $circ = 263.89;
        $donutDenom = max($totalEmp, 1);
        $ontimeLen = round(($ontimeEmp / $donutDenom) * $circ, 2);
        $lateLen = round(($latetimeEmp / $donutDenom) * $circ, 2);

        $breakdown = [
            'circ' => $circ,
            'ontime_len' => $ontimeLen,
            'late_len' => $lateLen,
            'late_offset' => -$ontimeLen,
            'present_rate' => $presentRate,
        ];

        $pendingRequestsCount = EmployeeRequest::where('status', 'pending')->count();
        $data = [$totalEmp, $ontimeEmp, $latetimeEmp, $percentageOntime, $totalSchedule];

        return view('admin.index', compact(
            'data',
            'presentToday',
            'presentDelta',
            'presentRate',
            'ontimeDelta',
            'todayLateMinutes',
            'mtdOvertimeMinutes',
            'todayLogs',
            'todayLeaves',
            'todayLateMap',
            'absentEmployees',
            'absentCount',
            'weeklyTrend',
            'periodStats',
            'shiftCoverage',
            'breakdown',
            'rangeDays',
            'totalDevices',
            'pendingRequestsCount',
            'today'
        ));
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();
        if (!Hash::check($data['current_password'], $user->password)) {
            flash()->error('Invalid Password', 'Your current password does not match.');

            return back();
        }

        $user->password = Hash::make($data['password']);
        $user->save();

        flash()->success('Updated', 'Your admin password has been changed.');

        return back();
    }
}
