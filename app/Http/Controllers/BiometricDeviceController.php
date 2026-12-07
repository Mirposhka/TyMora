<?php

namespace App\Http\Controllers;

use App\Helpers\FingerHelper;
use App\Http\Requests\FingerDevice\StoreRequest;
use App\Http\Requests\FingerDevice\UpdateRequest;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\FingerDevices;
use App\Models\Leave;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Rats\Zkteco\Lib\ZKTeco;

class BiometricDeviceController extends Controller
{
    public function index()
    {
        $devices = FingerDevices::latest()->get();

        return view('admin.fingerDevices.index', compact('devices'));
    }

    public function create()
    {
        return view('admin.fingerDevices.create');
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $helper = new FingerHelper();
        $device = $helper->init($request->input('ip'));

        try {
            if (!$device->connect()) {
                flash()->error('Connection Failed', 'Unable to connect to biometric device at ' . $request->input('ip') . '.');

                return redirect()->route('finger_device.index');
            }

            $serial = $helper->getSerial($device);
            $device->disconnect();
        } catch (\Throwable $e) {
            flash()->error('Connection Failed', 'Unable to communicate with biometric device.');

            return redirect()->route('finger_device.index');
        }

        if (!$serial) {
            flash()->error('Device Error', 'Connected to device, but could not read its serial number.');

            return redirect()->route('finger_device.index');
        }

        $existing = FingerDevices::withTrashed()->where('serialNumber', $serial)->first();
        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
                $existing->update($request->validated());
                flash()->success('Restored', 'Biometric device restored and updated.');
            } else {
                flash()->error('Duplicate Device', 'A device with serial number ' . $serial . ' is already registered.');
            }

            return redirect()->route('finger_device.index');
        }

        FingerDevices::create($request->validated() + ['serialNumber' => $serial]);
        flash()->success('Success', 'Biometric device added.');

        return redirect()->route('finger_device.index');
    }

    public function show(FingerDevices $fingerDevice)
    {
        return view('admin.fingerDevices.show', compact('fingerDevice'));
    }

    public function edit(FingerDevices $fingerDevice)
    {
        return view('admin.fingerDevices.edit', compact('fingerDevice'));
    }

    public function update(UpdateRequest $request, FingerDevices $fingerDevice): RedirectResponse
    {
        $fingerDevice->update($request->validated());
        flash()->success('Success', 'Biometric device updated.');

        return redirect()->route('finger_device.index');
    }

    public function destroy(FingerDevices $fingerDevice): RedirectResponse
    {
        try {
            $fingerDevice->delete();
        } catch (\Throwable $e) {
            flash()->error('Error', 'Failed to delete ' . $fingerDevice->name . '.');

            return back();
        }

        flash()->success('Success', 'Biometric device deleted.');

        return redirect()->route('finger_device.index');
    }

    public function addEmployee(FingerDevices $fingerDevice): RedirectResponse
    {
        $device = new ZKTeco($fingerDevice->ip, 4370);

        try {
            if (!$device->connect()) {
                flash()->error('Connection Failed', 'Could not connect to ' . $fingerDevice->name . '.');

                return back();
            }

            $deviceUsers = collect($device->getUser() ?: []);
            $existingUserIds = $deviceUsers->pluck('userid')->filter()->map(fn ($id) => (int) $id);
            $nextUid = ((int) $deviceUsers->pluck('uid')->max()) + 1;

            $employees = Employee::select('id', 'name')
                ->whereNotIn('id', $existingUserIds)
                ->orderBy('id')
                ->get();

            $added = 0;
            foreach ($employees as $employee) {
                $device->setUser($nextUid++, (string) $employee->id, $employee->name, '', '0', '0');
                $added++;
            }

            $device->disconnect();
        } catch (\Throwable $e) {
            flash()->error('Sync Failed', 'Error pushing employees to ' . $fingerDevice->name . '.');

            return back();
        }

        flash()->success('Synced', $added . ' employee(s) pushed to ' . $fingerDevice->name . '.');

        return back();
    }

    public function getAttendance(FingerDevices $fingerDevice): RedirectResponse
    {
        $device = new ZKTeco($fingerDevice->ip, 4370);

        try {
            if (!$device->connect()) {
                flash()->error('Connection Failed', 'Could not connect to ' . $fingerDevice->name . '.');

                return back();
            }

            $data = $device->getAttendance();
            $device->disconnect();
        } catch (\Throwable $e) {
            flash()->error('Sync Failed', 'Error reading attendance from ' . $fingerDevice->name . '.');

            return back();
        }

        if (!is_array($data) || empty($data)) {
            flash()->info('No New Logs', 'No attendance records returned from ' . $fingerDevice->name . '.');

            return back();
        }

        $employees = Employee::with('schedules')->get()->keyBy('id');
        $attCount = 0;
        $leaveCount = 0;

        foreach ($data as $value) {
            $empId = isset($value['id']) ? (int) $value['id'] : 0;
            $employee = $employees->get($empId);
            if (!$employee || empty($value['timestamp'])) {
                continue;
            }

            $ts = strtotime($value['timestamp']);
            if ($ts === false) {
                continue;
            }

            $logDate = date('Y-m-d', $ts);
            $logTime = date('H:i:s', $ts);
            $type = (int) ($value['type'] ?? 0);
            $schedule = $employee->schedules->first();

            if ($type === 0) {
                $created = DB::transaction(function () use ($value, $employee, $schedule, $logDate, $logTime, $fingerDevice) {
                    $exists = Attendance::where('attendance_date', $logDate)
                        ->where('emp_id', $employee->id)
                        ->where('type', 0)
                        ->exists();

                    if ($exists) {
                        return false;
                    }

                    $att = new Attendance();
                    $att->uid = (int) ($value['uid'] ?? 0);
                    $att->emp_id = $employee->id;
                    $att->state = (int) ($value['state'] ?? 0);
                    $att->attendance_time = $logTime;
                    $att->attendance_date = $logDate;
                    $att->type = 0;
                    $att->source = 'biometric';
                    $att->punch_ip = $fingerDevice->ip;

                    if ($schedule && $schedule->isLate($logDate, $logTime)) {
                        $att->status = 0;
                        AttendanceController::lateTimeDevice($value['timestamp'], $employee);
                    } else {
                        $att->status = 1;
                    }

                    $att->save();

                    return true;
                });

                if ($created) {
                    $attCount++;
                }
            } else {
                $created = DB::transaction(function () use ($value, $employee, $schedule, $logDate, $logTime, $type, $fingerDevice) {
                    $exists = Leave::where('leave_date', $logDate)
                        ->where('emp_id', $employee->id)
                        ->where('type', $type)
                        ->exists();

                    if ($exists) {
                        return false;
                    }

                    $leave = new Leave();
                    $leave->uid = (int) ($value['uid'] ?? 0);
                    $leave->emp_id = $employee->id;
                    $leave->state = (int) ($value['state'] ?? 0);
                    $leave->leave_time = $logTime;
                    $leave->leave_date = $logDate;
                    $leave->type = $type;
                    $leave->source = 'biometric';
                    $leave->punch_ip = $fingerDevice->ip;

                    if ($schedule && $logTime < date('H:i:s', strtotime($schedule->time_out))) {
                        $leave->status = 0;
                    } else {
                        $leave->status = 1;
                        if ($schedule) {
                            LeaveController::overTimeDevice($value['timestamp'], $employee);
                        }
                    }

                    $leave->save();

                    return true;
                });

                if ($created) {
                    $leaveCount++;
                }
            }
        }

        flash()->success('Synced', "Imported {$attCount} attendance and {$leaveCount} time-out record(s).");

        return back();
    }

    public function clearAttendance(FingerDevices $fingerDevice): RedirectResponse
    {
        $device = new ZKTeco($fingerDevice->ip, 4370);

        try {
            if (!$device->connect()) {
                flash()->error('Connection Failed', 'Could not connect to ' . $fingerDevice->name . '.');

                return back();
            }

            $device->clearAttendance();
            $device->disconnect();
        } catch (\Throwable $e) {
            flash()->error('Clear Failed', 'Could not clear attendance logs on ' . $fingerDevice->name . '.');

            return back();
        }

        flash()->success('Cleared', 'Attendance logs cleared from ' . $fingerDevice->name . '.');

        return back();
    }
}
