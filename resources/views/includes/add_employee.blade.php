<div class="modal fade" id="addnew" tabindex="-1" role="dialog" aria-labelledby="addEmployeeTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addEmployeeTitle">Add Employee</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('employees.store') }}" data-loading-text="Saving...">
                @csrf
                <div class="modal-body text-left">
                    <div class="form-group">
                        <label for="add_emp_name">Full Name</label>
                        <input type="text" class="form-control" id="add_emp_name" name="name"
                               value="{{ old('name') }}" placeholder="e.g. Jane Doe" required>
                    </div>
                    <div class="form-group">
                        <label for="add_emp_position">Position</label>
                        <input type="text" class="form-control" id="add_emp_position" name="position"
                               value="{{ old('position') }}" placeholder="e.g. Operations Lead" required>
                    </div>
                    <div class="form-group">
                        <label for="add_emp_email">Email <small class="text-muted">(optional)</small></label>
                        <input type="email" class="form-control" id="add_emp_email" name="email"
                               value="{{ old('email') }}" placeholder="name@company.com">
                    </div>
                    <div class="form-group">
                        <label for="add_emp_pin">Kiosk PIN <small class="text-muted">(optional, min 4 chars)</small></label>
                        <input type="password" class="form-control" id="add_emp_pin" name="pin_code"
                               inputmode="numeric" minlength="4" maxlength="32" placeholder="Used for web Time In / Time Out">
                    </div>
                    <div class="form-group">
                        <label for="add_emp_schedule">Schedule</label>
                        <select class="form-control" id="add_emp_schedule" name="schedule" required>
                            <option value="">Select schedule...</option>
                            @foreach ($schedules as $schedule)
                                <option value="{{ $schedule->slug }}" {{ old('schedule') === $schedule->slug ? 'selected' : '' }}>
                                    {{ $schedule->slug }} ({{ substr($schedule->time_in, 0, 5) }} - {{ substr($schedule->time_out, 0, 5) }})
                                </option>
                            @endforeach
                        </select>
                        @if ($schedules->isEmpty())
                            <small class="form-text text-danger">
                                No schedules exist yet. <a href="{{ route('schedule.index') }}">Create a schedule first.</a>
                            </small>
                        @endif
                    </div>
                    <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="add_emp_remote" name="allow_remote_punch" value="1" {{ old('allow_remote_punch') ? 'checked' : '' }}>
                            <label class="custom-control-label" for="add_emp_remote">Allow Remote / WFH Punch from Employee Portal</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" @if ($schedules->isEmpty()) disabled @endif>
                        <i class="fas fa-check mr-1"></i> Save Employee
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
