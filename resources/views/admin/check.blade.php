@extends('layouts.master')

@section('breadcrumb')
<div class="col-md-6">
    <h4 class="page-title">Attendance Sheet</h4>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Attendance Sheet</li>
    </ol>
</div>
@endsection

@section('button')
<form method="GET" action="{{ route('check') }}" class="form-inline justify-content-md-end">
    <label for="sheet_month" class="sr-only">Select Month</label>
    <input type="month" id="sheet_month" name="month" value="{{ $month }}" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
    <button type="submit" class="btn btn-outline-secondary btn-sm">Load</button>
</form>
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
        <div>
            <h5 class="mb-0 font-weight-semibold">{{ $monthLabel }}</h5>
            <small class="text-muted">Check or uncheck daily Time In (In) and Time Out (Out), then save changes.</small>
        </div>
        <div class="tymora-legend mt-2 mt-sm-0">
            <span class="badge badge-soft-primary mr-2">In = Attendance</span>
            <span class="badge badge-soft-neutral">Out = Time Out / Leave</span>
        </div>
    </div>
    <div class="card-body">
        @if ($employees->isEmpty())
            <div class="tymora-empty">
                <i class="fas fa-users"></i>
                <h5>No employees yet</h5>
                <p>Add employees first before marking daily attendance.</p>
                <a href="{{ route('employees.index') }}" class="btn btn-primary btn-sm">Go to Employees</a>
            </div>
        @else
            <form action="{{ route('check_store') }}" method="POST" data-loading-text="Saving...">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">

                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                    <span class="text-muted small">{{ $employees->count() }} {{ \Illuminate\Support\Str::plural('employee', $employees->count()) }}</span>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-save mr-1"></i> Save Attendance
                    </button>
                </div>

                <div class="table-responsive tymora-sheet-wrap">
                    <table class="table table-bordered table-sm tymora-sheet-table mb-0">
                        <thead>
                            <tr>
                                <th class="tymora-sticky-col">Employee</th>
                                @foreach ($dates as $date)
                                    @php
                                        $isWeekend = $date->isWeekend();
                                        $isToday = $date->isToday();
                                    @endphp
                                    <th class="text-center {{ $isWeekend ? 'tymora-weekend' : '' }} {{ $isToday ? 'tymora-today' : '' }}">
                                        <div class="font-weight-bold">{{ $date->format('d') }}</div>
                                        <small class="text-muted">{{ $date->format('D') }}</small>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($employees as $employee)
                                <tr>
                                    <td class="tymora-sticky-col">
                                        <div class="font-weight-medium text-dark">{{ $employee->name }}</div>
                                        <small class="text-muted">{{ $employee->position }}</small>
                                    </td>
                                    @foreach ($dates as $date)
                                        @php
                                            $dateStr = $date->format('Y-m-d');
                                            $key = $employee->id . '|' . $dateStr;
                                            $hasAttd = $attendances->has($key);
                                            $hasLeave = $leaves->has($key);
                                        @endphp
                                        <td class="text-center align-middle {{ $date->isWeekend() ? 'tymora-weekend' : '' }} {{ $date->isToday() ? 'tymora-today' : '' }}">
                                            <div class="tymora-check-pair">
                                                <label class="tymora-check-label" title="{{ $employee->name }} - {{ $dateStr }} (In)">
                                                    <input type="checkbox"
                                                           name="attd[{{ $dateStr }}][{{ $employee->id }}]"
                                                           value="1"
                                                           aria-label="Attendance for {{ $employee->name }} on {{ $dateStr }}"
                                                           {{ $hasAttd ? 'checked' : '' }}>
                                                    <span>In</span>
                                                </label>
                                                <label class="tymora-check-label" title="{{ $employee->name }} - {{ $dateStr }} (Out)">
                                                    <input type="checkbox"
                                                           name="leave[{{ $dateStr }}][{{ $employee->id }}]"
                                                           value="1"
                                                           aria-label="Time out for {{ $employee->name }} on {{ $dateStr }}"
                                                           {{ $hasLeave ? 'checked' : '' }}>
                                                    <span>Out</span>
                                                </label>
                                            </div>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection





