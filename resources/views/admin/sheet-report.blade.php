@extends('layouts.master')

@section('breadcrumb')
<div class="col-md-6">
    <h4 class="page-title">Sheet Report</h4>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Sheet Report</li>
    </ol>
</div>
@endsection

@section('button')
<div class="d-flex flex-wrap align-items-center justify-content-md-end tymora-no-print">
    <form method="GET" action="{{ route('sheet-report') }}" class="form-inline mr-2 mb-1 mb-sm-0">
        <label for="report_month" class="sr-only">Select Month</label>
        <input type="month" id="report_month" name="month" value="{{ $month }}" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
        <button type="submit" class="btn btn-outline-secondary btn-sm">Load</button>
    </form>
    <a href="{{ route('sheet-report.export-xlsx', ['month' => $month]) }}" class="btn btn-outline-primary btn-sm mr-2">
        <i class="fas fa-file-excel mr-1"></i> Export Excel
    </a>
    <a href="{{ route('sheet-report.export', ['month' => $month]) }}" class="btn btn-outline-secondary btn-sm mr-2">
        <i class="fas fa-file-csv mr-1"></i> CSV
    </a>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
        <i class="fas fa-print mr-1"></i> Print
    </button>
</div>
@endsection

@section('content')
@if ($employees->isNotEmpty())
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
        <div>
            <h5 class="mb-0 font-weight-semibold">Monthly Payroll Summary &mdash; {{ $monthLabel }}</h5>
            <small class="text-muted">Totals calculated from recorded Time In, Time Out, Late, and Overtime logs.</small>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 tymora-tabular">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Position</th>
                        <th class="text-right">Days Present</th>
                        <th class="text-right">Late Days</th>
                        <th class="text-right">Late Time</th>
                        <th class="text-right">Overtime</th>
                        <th class="text-right">Hours Worked</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $totPresent = 0;
                        $totLateDays = 0;
                        $totLateMins = 0;
                        $totOtMins = 0;
                        $totWorkedMins = 0;
                    @endphp
                    @foreach ($employees as $employee)
                        @php
                            $s = $summaries[$employee->id];
                            $totPresent += $s['present'];
                            $totLateDays += $s['late_days'];
                            $totLateMins += $s['late_minutes'];
                            $totOtMins += $s['overtime_minutes'];
                            $totWorkedMins += $s['worked_minutes'];
                        @endphp
                        <tr>
                            <td class="font-weight-medium text-dark">{{ $employee->name }}</td>
                            <td class="text-muted">{{ $employee->position }}</td>
                            <td class="text-right">{{ $s['present'] }}</td>
                            <td class="text-right">
                                @if ($s['late_days'] > 0)
                                    <span class="badge badge-soft-warning">{{ $s['late_days'] }}</span>
                                @else
                                    <span class="text-muted">0</span>
                                @endif
                            </td>
                            <td class="text-right {{ $s['late_minutes'] > 0 ? 'text-warning font-weight-medium' : 'text-muted' }}">
                                {{ \App\Http\Controllers\CheckController::formatMinutes($s['late_minutes']) }}
                            </td>
                            <td class="text-right {{ $s['overtime_minutes'] > 0 ? 'text-success font-weight-medium' : 'text-muted' }}">
                                {{ \App\Http\Controllers\CheckController::formatMinutes($s['overtime_minutes']) }}
                            </td>
                            <td class="text-right font-weight-semibold">
                                {{ \App\Http\Controllers\CheckController::formatMinutes($s['worked_minutes']) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="font-weight-semibold" style="background: #f8fafc;">
                        <td colspan="2">Total ({{ $employees->count() }} {{ \Illuminate\Support\Str::plural('employee', $employees->count()) }})</td>
                        <td class="text-right">{{ $totPresent }}</td>
                        <td class="text-right">{{ $totLateDays }}</td>
                        <td class="text-right">{{ \App\Http\Controllers\CheckController::formatMinutes($totLateMins) }}</td>
                        <td class="text-right">{{ \App\Http\Controllers\CheckController::formatMinutes($totOtMins) }}</td>
                        <td class="text-right">{{ \App\Http\Controllers\CheckController::formatMinutes($totWorkedMins) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endif

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
        <div>
            <h5 class="mb-0 font-weight-semibold">Attendance Sheet Report &mdash; {{ $monthLabel }}</h5>
        </div>
        <div class="tymora-legend mt-2 mt-sm-0">
            <span class="mr-3 small"><i class="fas fa-check-circle text-success mr-1"></i> On Time</span>
            <span class="mr-3 small"><i class="fas fa-clock text-warning mr-1"></i> Late / Early Out</span>
            <span class="small"><i class="fas fa-minus text-muted mr-1"></i> Absent</span>
        </div>
    </div>
    <div class="card-body">
        @if ($employees->isEmpty())
            <div class="tymora-empty">
                <i class="fas fa-file-alt"></i>
                <h5>No attendance report data</h5>
                <p>Add employees and record attendance to view monthly reports.</p>
                <a href="{{ route('check') }}" class="btn btn-primary btn-sm">Open Attendance Sheet</a>
            </div>
        @else
            <div class="table-responsive tymora-sheet-wrap">
                <table class="table table-bordered table-sm tymora-sheet-table mb-0" id="printTable">
                    <thead>
                        <tr>
                            <th class="tymora-sticky-col">Employee</th>
                            @foreach ($dates as $date)
                                <th class="text-center {{ $date->isWeekend() ? 'tymora-weekend' : '' }} {{ $date->isToday() ? 'tymora-today' : '' }}">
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
                                        $attd = $attendances->get($key);
                                        $leave = $leaves->get($key);
                                    @endphp
                                    <td class="text-center align-middle {{ $date->isWeekend() ? 'tymora-weekend' : '' }} {{ $date->isToday() ? 'tymora-today' : '' }}">
                                        <div class="tymora-status-pair">
                                            @if ($attd)
                                                @if ($attd->status == 1)
                                                    <span class="text-success" title="In: On time ({{ $attd->attendance_time }})"><i class="fas fa-check-circle"></i></span>
                                                @else
                                                    <span class="text-warning" title="In: Late ({{ $attd->attendance_time }})"><i class="fas fa-clock"></i></span>
                                                @endif
                                            @else
                                                <span class="text-muted" title="In: Absent"><i class="fas fa-minus"></i></span>
                                            @endif

                                            @if ($leave)
                                                @if ($leave->status == 1)
                                                    <span class="text-success" title="Out: On time ({{ $leave->leave_time }})"><i class="fas fa-check-circle"></i></span>
                                                @else
                                                    <span class="text-warning" title="Out: Early out ({{ $leave->leave_time }})"><i class="fas fa-clock"></i></span>
                                                @endif
                                            @else
                                                <span class="text-muted" title="Out: No log"><i class="fas fa-minus"></i></span>
                                            @endif
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

