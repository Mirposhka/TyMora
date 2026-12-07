<?php

namespace App\Http\Controllers;

use App\Http\Requests\ScheduleEmp;
use App\Models\Schedule;

class ScheduleController extends Controller
{
    public function index()
    {
        return view('admin.schedule')->with('schedules', Schedule::withCount('employees')->orderBy('slug')->get());
    }

    public function store(ScheduleEmp $request)
    {
        $data = $request->validated();

        $schedule = new Schedule;
        $schedule->slug = $data['slug'];
        $schedule->time_in = $data['time_in'];
        $schedule->time_out = $data['time_out'];
        $schedule->grace_minutes = (int) ($data['grace_minutes'] ?? 0);
        $schedule->save();

        flash()->success('Success', 'Schedule created.');

        return redirect()->route('schedule.index');
    }

    public function update(ScheduleEmp $request, Schedule $schedule)
    {
        $data = $request->validated();

        $schedule->slug = $data['slug'];
        $schedule->time_in = $data['time_in'];
        $schedule->time_out = $data['time_out'];
        $schedule->grace_minutes = (int) ($data['grace_minutes'] ?? 0);
        $schedule->save();

        flash()->success('Success', 'Schedule updated.');

        return redirect()->route('schedule.index');
    }

    public function destroy(Schedule $schedule)
    {
        if ($schedule->employees()->exists()) {
            flash()->error('Cannot Delete', 'Reassign employees off this schedule before deleting it.');

            return redirect()->route('schedule.index');
        }

        $schedule->delete();
        flash()->success('Success', 'Schedule deleted.');

        return redirect()->route('schedule.index');
    }
}
