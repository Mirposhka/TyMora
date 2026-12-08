@extends('layouts.master')

@section('datatables', true)

@section('breadcrumb')
<div class="col-md-6">
    <h4 class="page-title">Attendance Logs</h4>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Attendance Logs</li>
    </ol>
</div>
@endsection

@section('button')
<a href="{{ route('check') }}" class="btn btn-outline-secondary btn-sm mr-1">
    <i class="fas fa-check-square mr-1"></i> Monthly Sheet
</a>
<a href="#addAttendanceModal" data-toggle="modal" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> Log Entry
</a>
@endsection

@section('content')
@php
    $hasFilters = ($filters['from'] ?? '') !== ''
        || ($filters['to'] ?? '') !== ''
        || ($filters['employee_id'] ?? '') !== ''
        || ($filters['status'] ?? '') !== ''
        || ($filters['source'] ?? '') !== '';
@endphp

<div class="card mb-3">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('attendance') }}" class="form-row align-items-end">
            <div class="col-sm-6 col-md-2 mb-2 mb-md-0">
                <label for="filter_from" class="small text-muted mb-1">From</label>
                <input type="date" id="filter_from" name="from" value="{{ $filters['from'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-sm-6 col-md-2 mb-2 mb-md-0">
                <label for="filter_to" class="small text-muted mb-1">To</label>
                <input type="date" id="filter_to" name="to" value="{{ $filters['to'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-sm-6 col-md-2 mb-2 mb-md-0">
                <label for="filter_employee" class="small text-muted mb-1">Employee</label>
                <select id="filter_employee" name="employee_id" class="form-control form-control-sm">
                    <option value="">All employees</option>
                    @foreach ($employees as $emp)
                        <option value="{{ $emp->id }}" {{ (string) $filters['employee_id'] === (string) $emp->id ? 'selected' : '' }}>
                            {{ $emp->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-2 mb-2 mb-md-0">
                <label for="filter_status" class="small text-muted mb-1">Status</label>
                <select id="filter_status" name="status" class="form-control form-control-sm">
                    <option value="">All statuses</option>
                    <option value="1" {{ $filters['status'] === '1' ? 'selected' : '' }}>On Time</option>
                    <option value="0" {{ $filters['status'] === '0' ? 'selected' : '' }}>Late</option>
                </select>
            </div>
            <div class="col-sm-6 col-md-2 mb-2 mb-md-0">
                <label for="filter_source" class="small text-muted mb-1">Source</label>
                <select id="filter_source" name="source" class="form-control form-control-sm">
                    <option value="">All sources</option>
                    <option value="biometric" {{ ($filters['source'] ?? '') === 'biometric' ? 'selected' : '' }}>Biometric</option>
                    <option value="kiosk" {{ ($filters['source'] ?? '') === 'kiosk' ? 'selected' : '' }}>Kiosk</option>
                    <option value="remote" {{ ($filters['source'] ?? '') === 'remote' ? 'selected' : '' }}>Remote</option>
                    <option value="manual" {{ ($filters['source'] ?? '') === 'manual' ? 'selected' : '' }}>Manual</option>
                </select>
            </div>
            <div class="col-md-2 text-md-right">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                @if ($hasFilters)
                    <a href="{{ route('attendance') }}" class="btn btn-outline-secondary btn-sm ml-1">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        @if ($attendances->isEmpty())
            <div class="tymora-empty">
                <i class="fas fa-calendar-check"></i>
                <h5>{{ $hasFilters ? 'No matching logs found' : 'No attendance logs yet' }}</h5>
                <p>{{ $hasFilters ? 'Try widening the date range or clearing your filters.' : 'Record a manual punch, use the monthly sheet, or sync a biometric device.' }}</p>
                @if ($hasFilters)
                    <a href="{{ route('attendance') }}" class="btn btn-outline-secondary btn-sm">Clear Filters</a>
                @else
                    <a href="#addAttendanceModal" data-toggle="modal" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus mr-1"></i> Log Entry
                    </a>
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table id="datatable-buttons" class="table table-hover tymora-table dt-responsive nowrap tymora-tabular" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Employee</th>
                            <th>Shift</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Late</th>
                            <th>Overtime</th>
                            <th>Source</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attendances as $attendance)
                            @php
                                $empName = optional($attendance->employee)->name ?? 'Deleted Employee';
                                $initials = collect(explode(' ', trim($empName)))->filter()->take(2)->map(fn ($p) => strtoupper(substr($p, 0, 1)))->implode('') ?: '?';
                                $schedule = optional($attendance->employee)->schedules ? $attendance->employee->schedules->first() : null;
                                $key = $attendance->emp_id . '|' . $attendance->attendance_date;
                                $leave = $leaves->get($key);
                                $late = $latetimes->get($key);
                                $ot = $overtimes->get($key);
                            @endphp
                            <tr>
                                <td class="font-weight-medium">{{ $attendance->attendance_date }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="tymora-avatar mr-2">{{ $initials }}</span>
                                        <div>
                                            <div class="font-weight-medium text-dark">{{ $empName }}</div>
                                            <small class="text-muted">ID #{{ $attendance->emp_id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-muted">
                                    {{ $schedule ? substr($schedule->time_in, 0, 5) . ' - ' . substr($schedule->time_out, 0, 5) : 'Unassigned' }}
                                </td>
                                <td>{{ substr($attendance->attendance_time, 0, 5) }}</td>
                                <td>
                                    @if ($leave)
                                        {{ substr($leave->leave_time, 0, 5) }}
                                        @if ((int) $leave->status === 0)
                                            <span class="badge badge-soft-neutral ml-1">Early</span>
                                        @endif
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($late)
                                        <span class="text-warning font-weight-medium">{{ substr($late->duration, 0, 5) }}</span>
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($ot)
                                        <span class="text-success font-weight-medium">{{ substr($ot->duration, 0, 5) }}</span>
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td>
                                    @php($src = $attendance->source ?: 'manual')
                                    <span class="badge {{ $src === 'remote' ? 'badge-soft-primary' : ($src === 'biometric' ? 'badge-soft-success' : 'badge-soft-neutral') }}"
                                          @if ($attendance->punch_ip) title="IP: {{ $attendance->punch_ip }}" @endif>
                                        {{ ucfirst($src) }}
                                    </span>
                                </td>
                                <td>
                                    @if ((int) $attendance->status === 1)
                                        <span class="badge badge-soft-success">On Time</span>
                                    @else
                                        <span class="badge badge-soft-warning">Late</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="#editAtt{{ $attendance->id }}" data-toggle="modal" class="btn btn-outline-secondary btn-sm" aria-label="Edit log" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="#deleteAtt{{ $attendance->id }}" data-toggle="modal" class="btn btn-outline-danger btn-sm" aria-label="Delete log" title="Delete">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

{{-- Manual Add Modal --}}
<div class="modal fade" id="addAttendanceModal" tabindex="-1" role="dialog" aria-labelledby="addAttendanceTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addAttendanceTitle">Record Attendance Log</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('attendance.store') }}" data-loading-text="Saving...">
                @csrf
                <div class="modal-body text-left">
                    <div class="form-group">
                        <label for="add_att_emp">Employee</label>
                        <select id="add_att_emp" name="emp_id" class="form-control" required>
                            <option value="">Select employee...</option>
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->id }}" {{ old('emp_id') == $emp->id ? 'selected' : '' }}>
                                    {{ $emp->name }} (#{{ $emp->id }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="add_att_date">Date</label>
                        <input type="date" id="add_att_date" name="attendance_date" class="form-control"
                               value="{{ old('attendance_date', now()->format('Y-m-d')) }}" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-sm-6 mb-0">
                            <label for="add_att_in">Time In</label>
                            <input type="time" id="add_att_in" name="attendance_time" class="form-control"
                                   value="{{ old('attendance_time', '08:00') }}" required>
                        </div>
                        <div class="form-group col-sm-6 mb-0">
                            <label for="add_att_out">Time Out <small class="text-muted">(optional)</small></label>
                            <input type="time" id="add_att_out" name="leave_time" class="form-control"
                                   value="{{ old('leave_time') }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" @if ($employees->isEmpty()) disabled @endif>
                        <i class="fas fa-check mr-1"></i> Save Log
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit & Delete Modals --}}
@foreach ($attendances as $attendance)
    @php($leave = $leaves->get($attendance->emp_id . '|' . $attendance->attendance_date))
    <div class="modal fade" id="editAtt{{ $attendance->id }}" tabindex="-1" role="dialog" aria-labelledby="editAttTitle{{ $attendance->id }}" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editAttTitle{{ $attendance->id }}">Edit Attendance Log</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" action="{{ route('attendance.update', $attendance->id) }}" data-loading-text="Updating...">
                    @csrf
                    @method('PUT')
                    <div class="modal-body text-left">
                        <p class="small text-muted mb-3">
                            <strong>{{ optional($attendance->employee)->name ?? 'Employee #' . $attendance->emp_id }}</strong>
                            &mdash; {{ $attendance->attendance_date }}
                        </p>
                        <div class="form-row">
                            <div class="form-group col-sm-6 mb-0">
                                <label for="edit_att_in_{{ $attendance->id }}">Time In</label>
                                <input type="time" id="edit_att_in_{{ $attendance->id }}" name="attendance_time" class="form-control"
                                       value="{{ substr($attendance->attendance_time, 0, 5) }}" required>
                            </div>
                            <div class="form-group col-sm-6 mb-0">
                                <label for="edit_att_out_{{ $attendance->id }}">Time Out <small class="text-muted">(blank to clear)</small></label>
                                <input type="time" id="edit_att_out_{{ $attendance->id }}" name="leave_time" class="form-control"
                                       value="{{ $leave ? substr($leave->leave_time, 0, 5) : '' }}">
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

    <div class="modal fade" id="deleteAtt{{ $attendance->id }}" tabindex="-1" role="dialog" aria-labelledby="deleteAttTitle{{ $attendance->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteAttTitle{{ $attendance->id }}">Delete Attendance Log</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" action="{{ route('attendance.destroy', $attendance->id) }}" data-loading-text="Deleting...">
                    @csrf
                    @method('DELETE')
                    <div class="modal-body text-center py-4">
                        <p class="text-muted mb-2">Remove this attendance entry and any paired same-day time-out, late, or overtime record?</p>
                        <h6 class="font-weight-bold mb-0">
                            {{ optional($attendance->employee)->name ?? 'Employee #' . $attendance->emp_id }}
                            ({{ $attendance->attendance_date }})
                        </h6>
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
@endforeach
@endsection


