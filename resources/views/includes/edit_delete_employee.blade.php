@php($currentScheduleSlug = optional($employee->schedules->first())->slug)

<div class="modal fade" id="edit{{ $employee->id }}" tabindex="-1" role="dialog" aria-labelledby="editEmployeeTitle{{ $employee->id }}" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editEmployeeTitle{{ $employee->id }}">Edit Employee</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('employees.update', $employee->id) }}" data-loading-text="Updating...">
                @csrf
                @method('PUT')
                <div class="modal-body text-left">
                    <div class="form-group">
                        <label for="edit_emp_name_{{ $employee->id }}">Full Name</label>
                        <input type="text" class="form-control" id="edit_emp_name_{{ $employee->id }}" name="name"
                               value="{{ $employee->name }}" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_emp_position_{{ $employee->id }}">Position</label>
                        <input type="text" class="form-control" id="edit_emp_position_{{ $employee->id }}" name="position"
                               value="{{ $employee->position }}" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_emp_email_{{ $employee->id }}">Email <small class="text-muted">(optional)</small></label>
                        <input type="email" class="form-control" id="edit_emp_email_{{ $employee->id }}" name="email"
                               value="{{ $employee->email }}">
                    </div>
                    <div class="form-group">
                        <label for="edit_emp_pin_{{ $employee->id }}">Kiosk PIN <small class="text-muted">(leave blank to keep current)</small></label>
                        <input type="password" class="form-control" id="edit_emp_pin_{{ $employee->id }}" name="pin_code"
                               inputmode="numeric" minlength="4" maxlength="32" placeholder="Enter new PIN to change">
                    </div>
                    <div class="form-group">
                        <label for="edit_emp_schedule_{{ $employee->id }}">Schedule</label>
                        <select class="form-control" id="edit_emp_schedule_{{ $employee->id }}" name="schedule" required>
                            <option value="">Select schedule...</option>
                            @foreach ($schedules as $schedule)
                                <option value="{{ $schedule->slug }}" {{ $currentScheduleSlug === $schedule->slug ? 'selected' : '' }}>
                                    {{ $schedule->slug }} ({{ substr($schedule->time_in, 0, 5) }} - {{ substr($schedule->time_out, 0, 5) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="edit_emp_remote_{{ $employee->id }}" name="allow_remote_punch" value="1" {{ $employee->allow_remote_punch ? 'checked' : '' }}>
                            <label class="custom-control-label" for="edit_emp_remote_{{ $employee->id }}">Allow Remote / WFH Punch from Employee Portal</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check mr-1"></i> Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="delete{{ $employee->id }}" tabindex="-1" role="dialog" aria-labelledby="deleteEmployeeTitle{{ $employee->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteEmployeeTitle{{ $employee->id }}">Delete Employee</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('employees.destroy', $employee->id) }}" data-loading-text="Deleting...">
                @csrf
                @method('DELETE')
                <div class="modal-body text-center py-4">
                    <p class="mb-2 text-muted">This removes the employee and all associated attendance records.</p>
                    <h5 class="font-weight-bold mb-0">{{ $employee->name }}</h5>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash-alt mr-1"></i> Delete
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

