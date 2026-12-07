<div class="modal fade" id="edit{{ $schedule->id }}" tabindex="-1" role="dialog" aria-labelledby="editScheduleTitle{{ $schedule->id }}" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editScheduleTitle{{ $schedule->id }}">Edit Schedule</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('schedule.update', $schedule->slug) }}" data-loading-text="Updating...">
                @csrf
                @method('PUT')
                <div class="modal-body text-left">
                    <div class="form-group">
                        <label for="edit_schedule_slug_{{ $schedule->id }}">Shift Code</label>
                        <input type="text" class="form-control" id="edit_schedule_slug_{{ $schedule->id }}" name="slug"
                               value="{{ $schedule->slug }}" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-sm-4 mb-0">
                            <label for="edit_schedule_in_{{ $schedule->id }}">Time In</label>
                            <input type="time" class="form-control" id="edit_schedule_in_{{ $schedule->id }}" name="time_in"
                                   value="{{ substr($schedule->time_in, 0, 5) }}" required>
                        </div>
                        <div class="form-group col-sm-4 mb-0">
                            <label for="edit_schedule_out_{{ $schedule->id }}">Time Out</label>
                            <input type="time" class="form-control" id="edit_schedule_out_{{ $schedule->id }}" name="time_out"
                                   value="{{ substr($schedule->time_out, 0, 5) }}" required>
                        </div>
                        <div class="form-group col-sm-4 mb-0">
                            <label for="edit_schedule_grace_{{ $schedule->id }}">Grace (min)</label>
                            <input type="number" class="form-control" id="edit_schedule_grace_{{ $schedule->id }}" name="grace_minutes"
                                   min="0" max="120" value="{{ (int) $schedule->grace_minutes }}">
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

<div class="modal fade" id="delete{{ $schedule->id }}" tabindex="-1" role="dialog" aria-labelledby="deleteScheduleTitle{{ $schedule->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteScheduleTitle{{ $schedule->id }}">Delete Schedule</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('schedule.destroy', $schedule->slug) }}" data-loading-text="Deleting...">
                @csrf
                @method('DELETE')
                <div class="modal-body text-center py-4">
                    @if ($schedule->employees_count > 0)
                        <p class="text-danger mb-2">
                            <strong>{{ $schedule->employees_count }}</strong> {{ \Illuminate\Support\Str::plural('employee', $schedule->employees_count) }} still assigned to this schedule.
                            Reassign them before deleting.
                        </p>
                    @else
                        <p class="mb-2 text-muted">Are you sure you want to delete this schedule?</p>
                    @endif
                    <h5 class="font-weight-bold mb-0">{{ $schedule->slug }}</h5>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" @if ($schedule->employees_count > 0) disabled @endif>
                        <i class="fas fa-trash-alt mr-1"></i> Delete
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
