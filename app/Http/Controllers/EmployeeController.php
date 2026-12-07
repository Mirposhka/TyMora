<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeRec;
use App\Models\Employee;
use App\Models\Schedule;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    public function index()
    {
        return view('admin.employee')->with([
            'employees' => Employee::with('schedules')->latest()->get(),
            'schedules' => Schedule::orderBy('slug')->get(),
        ]);
    }

    public function store(EmployeeRec $request)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request) {
            $employee = new Employee;
            $employee->name = $data['name'];
            $employee->position = $data['position'];
            $employee->email = $data['email'] ?? null;
            $employee->allow_remote_punch = $request->boolean('allow_remote_punch');

            if (!empty($data['pin_code'])) {
                $employee->pin_code = bcrypt($data['pin_code']);
            }

            $employee->save();

            $schedule = Schedule::whereSlug($data['schedule'])->firstOrFail();
            $employee->schedules()->sync([$schedule->id]);
        });

        flash()->success('Success', 'Employee record created.');

        return redirect()->route('employees.index');
    }

    public function update(EmployeeRec $request, Employee $employee)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $employee, $request) {
            $employee->name = $data['name'];
            $employee->position = $data['position'];
            $employee->email = $data['email'] ?? null;
            $employee->allow_remote_punch = $request->boolean('allow_remote_punch');

            if (!empty($data['pin_code'])) {
                $employee->pin_code = bcrypt($data['pin_code']);
            }

            $employee->save();

            $schedule = Schedule::whereSlug($data['schedule'])->firstOrFail();
            $employee->schedules()->sync([$schedule->id]);
        });

        flash()->success('Success', 'Employee record updated.');

        return redirect()->route('employees.index');
    }

    public function destroy(Employee $employee)
    {
        $employee->delete();
        flash()->success('Success', 'Employee record deleted.');

        return redirect()->route('employees.index');
    }
}
