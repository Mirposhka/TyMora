<div class="modal fade" id="addnew" tabindex="-1" role="dialog" aria-labelledby="addScheduleTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addScheduleTitle">New Schedule</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('schedule.store') }}" data-loading-text="Saving...">
                @csrf
                <div class="modal-body text-left">
                    <div class="form-group">
                        <label for="add_schedule_slug">Shift Code</label>
                        <input type="text" class="form-control" id="add_schedule_slug" name="slug"
                               value="{{ old('slug') }}" placeholder="e.g. morning-shift" required>
                        <small class="form-text text-muted">Letters, numbers, hyphens, or underscores only.</small>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-sm-4 mb-0">
                            <label for="add_schedule_time_in">Time In</label>
                            <input type="time" class="form-control" id="add_schedule_time_in" name="time_in"
                                   value="{{ old('time_in', '08:00') }}" required>
                        </div>
                        <div class="form-group col-sm-4 mb-0">
                            <label for="add_schedule_time_out">Time Out</label>
                            <input type="time" class="form-control" id="add_schedule_time_out" name="time_out"
                                   value="{{ old('time_out', '17:00') }}" required>
                        </div>
                        <div class="form-group col-sm-4 mb-0">
                            <label for="add_schedule_grace">Grace (min)</label>
                            <input type="number" class="form-control" id="add_schedule_grace" name="grace_minutes"
                                   min="0" max="120" value="{{ old('grace_minutes', 0) }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check mr-1"></i> Save Schedule
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

