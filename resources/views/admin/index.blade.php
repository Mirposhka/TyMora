@extends('layouts.master')

@section('title', 'Dashboard — Tymora DTR')

@section('breadcrumb')
<div class="col-md-6">
    <h4 class="page-title">Analytics Dashboard</h4>
    <ol class="breadcrumb">
        <li class="breadcrumb-item active">{{ \Carbon\Carbon::parse($today)->format('l, F j, Y') }}</li>
    </ol>
</div>
@endsection

@section('button')
@if (!empty($pendingRequestsCount))
<a href="{{ route('requests.index') }}" class="btn btn-outline-warning btn-sm mr-1">
    <i class="fas fa-inbox mr-1"></i> {{ $pendingRequestsCount }} Pending
</a>
@endif
<a href="{{ route('sheet-report.export-xlsx', ['month' => substr($today, 0, 7)]) }}" class="btn btn-outline-secondary btn-sm mr-1">
    <i class="fas fa-file-excel mr-1"></i> Export Month
</a>
<a href="{{ route('welcome') }}" class="btn btn-outline-secondary btn-sm mr-1">
    <i class="fas fa-clock mr-1"></i> Kiosk
</a>
<a href="{{ route('check') }}" class="btn btn-primary btn-sm">
    <i class="fas fa-check-square mr-1"></i> Mark Attendance
</a>
@endsection

@section('content')
{{-- KPI Strip --}}
<div class="row">
    <div class="col-xl-3 col-sm-6">
        <a href="{{ route('employees.index') }}" class="card tymora-stat-card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="tymora-stat-label">Present Today</span>
                    <span class="tymora-stat-icon"><i class="fas fa-users"></i></span>
                </div>
                <div class="d-flex align-items-baseline justify-content-between">
                    <div class="tymora-stat-value">{{ $presentToday }}<span class="tymora-stat-sub"> / {{ $data[0] }}</span></div>
                    <span class="badge {{ $presentDelta > 0 ? 'badge-soft-success' : ($presentDelta < 0 ? 'badge-soft-danger' : 'badge-soft-neutral') }}">
                        {{ $presentDelta > 0 ? '+' . $presentDelta : $presentDelta }} vs yest
                    </span>
                </div>
                <div class="small text-muted mt-1">{{ $presentRate }}% of active workforce</div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="{{ route('attendance', ['from' => $today, 'to' => $today, 'status' => 1]) }}" class="card tymora-stat-card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="tymora-stat-label">On-Time Rate</span>
                    <span class="tymora-stat-icon text-success"><i class="fas fa-check-circle"></i></span>
                </div>
                <div class="d-flex align-items-baseline justify-content-between">
                    <div class="tymora-stat-value">{{ $data[3] }}%</div>
                    @if ($ontimeDelta !== null)
                        <span class="badge {{ $ontimeDelta >= 0 ? 'badge-soft-success' : 'badge-soft-warning' }}">
                            {{ $ontimeDelta >= 0 ? '+' . $ontimeDelta : $ontimeDelta }}% vs {{ $rangeDays }}d
                        </span>
                    @else
                        <span class="badge badge-soft-neutral">No baseline</span>
                    @endif
                </div>
                <div class="small text-muted mt-1">{{ $data[1] }} on-time check-in{{ $data[1] === 1 ? '' : 's' }} today</div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="{{ route('attendance', ['from' => $today, 'to' => $today, 'status' => 0]) }}" class="card tymora-stat-card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="tymora-stat-label">Late Today</span>
                    <span class="tymora-stat-icon text-warning"><i class="fas fa-clock"></i></span>
                </div>
                <div class="d-flex align-items-baseline justify-content-between">
                    <div class="tymora-stat-value">{{ $data[2] }}</div>
                    <span class="badge {{ $todayLateMinutes > 0 ? 'badge-soft-warning' : 'badge-soft-success' }}">
                        {{ \App\Http\Controllers\CheckController::formatMinutes($todayLateMinutes) }} late
                    </span>
                </div>
                <div class="small text-muted mt-1">{{ $periodStats['total_late'] }} late log{{ $periodStats['total_late'] === 1 ? '' : 's' }} in last {{ $rangeDays }}d</div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="{{ route('sheet-report', ['month' => substr($today, 0, 7)]) }}" class="card tymora-stat-card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="tymora-stat-label">MTD Overtime</span>
                    <span class="tymora-stat-icon"><i class="fas fa-business-time"></i></span>
                </div>
                <div class="d-flex align-items-baseline justify-content-between">
                    <div class="tymora-stat-value">{{ \App\Http\Controllers\CheckController::formatMinutes($mtdOvertimeMinutes) }}</div>
                    <span class="badge badge-soft-primary">{{ \Carbon\Carbon::parse($today)->format('M Y') }}</span>
                </div>
                <div class="small text-muted mt-1">{{ $data[4] }} shifts &middot; {{ $totalDevices }} device{{ $totalDevices === 1 ? '' : 's' }}</div>
            </div>
        </a>
    </div>
</div>

{{-- Primary Analytics Row --}}
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                <div>
                    <h5 class="mb-0 font-weight-semibold">Attendance Trend (Last {{ $rangeDays }} Days)</h5>
                    <small class="text-muted" id="tymora-chart-readout">Hover any day to inspect &middot; Click to view logs</small>
                </div>
                <div class="d-flex align-items-center mt-2 mt-sm-0">
                    <div class="small text-muted mr-3 d-none d-md-inline">
                        <span class="mr-2"><span class="tymora-dot tymora-dot-ontime"></span> On Time</span>
                        <span><span class="tymora-dot tymora-dot-late"></span> Late</span>
                    </div>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Trend range">
                        <a href="{{ route('admin', ['range' => 7]) }}" class="btn {{ $rangeDays === 7 ? 'btn-primary' : 'btn-outline-secondary' }}">7D</a>
                        <a href="{{ route('admin', ['range' => 30]) }}" class="btn {{ $rangeDays === 30 ? 'btn-primary' : 'btn-outline-secondary' }}">30D</a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="tymora-metric-strip mb-3">
                    <div class="tymora-metric-strip-item">
                        <span class="small text-muted">Avg Present / Day</span>
                        <strong class="tymora-tabular">{{ $periodStats['avg_present'] }}</strong>
                    </div>
                    <div class="tymora-metric-strip-item">
                        <span class="small text-muted">Period On-Time Rate</span>
                        <strong class="tymora-tabular">{{ $periodStats['ontime_rate'] }}%</strong>
                    </div>
                    <div class="tymora-metric-strip-item">
                        <span class="small text-muted">Period Late Logs</span>
                        <strong class="tymora-tabular">{{ $periodStats['total_late'] }}</strong>
                    </div>
                </div>

                <div class="tymora-chart-frame">
                    <div class="tymora-chart-grid" aria-hidden="true">
                        <span>100%</span>
                        <span>50%</span>
                        <span>0%</span>
                    </div>
                    <div class="tymora-chart {{ $rangeDays === 30 ? 'tymora-chart-dense' : '' }}" role="list" aria-label="Daily attendance bars">
                        @foreach ($weeklyTrend as $day)
                            <a href="{{ $day['drill_url'] }}"
                               class="tymora-chart-col {{ $day['is_today'] ? 'is-today' : '' }}"
                               role="listitem"
                               data-readout="{{ $day['label'] }}: {{ $day['ontime'] }} on time, {{ $day['late'] }} late, {{ $day['absent'] }} absent ({{ $day['rate'] }}%)"
                               title="{{ $day['label'] }} — {{ $day['ontime'] }} on time, {{ $day['late'] }} late, {{ $day['absent'] }} absent ({{ $day['rate'] }}%). Click to view logs."
                               aria-label="{{ $day['label'] }}: {{ $day['total'] }} of {{ $data[0] }} present">
                                <span class="tymora-chart-count tymora-tabular">{{ $rangeDays === 7 ? $day['total'] : '' }}</span>
                                <span class="tymora-chart-bar-wrap">
                                    @if ($day['late_pct'] > 0)
                                        <span class="tymora-chart-seg tymora-bar-late" style="height: {{ $day['late_pct'] }}%;"></span>
                                    @endif
                                    @if ($day['ontime_pct'] > 0)
                                        <span class="tymora-chart-seg tymora-bar-ontime" style="height: {{ $day['ontime_pct'] }}%;"></span>
                                    @endif
                                </span>
                                <span class="tymora-chart-label">{{ $day['short_label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 font-weight-semibold">Today&rsquo;s Breakdown</h5>
            </div>
            <div class="card-body">
                <div class="tymora-donut-wrap mb-3">
                    <svg viewBox="0 0 100 100" class="tymora-donut-svg" role="img" aria-label="{{ $breakdown['present_rate'] }}% present today">
                        <circle cx="50" cy="50" r="42" fill="none" stroke="var(--tymora-track)" stroke-width="10" />
                        @if ($breakdown['ontime_len'] > 0)
                            <circle cx="50" cy="50" r="42" fill="none" stroke="#0f766e" stroke-width="10"
                                    stroke-dasharray="{{ $breakdown['ontime_len'] }} {{ $breakdown['circ'] }}"
                                    transform="rotate(-90 50 50)" />
                        @endif
                        @if ($breakdown['late_len'] > 0)
                            <circle cx="50" cy="50" r="42" fill="none" stroke="#d97706" stroke-width="10"
                                    stroke-dasharray="{{ $breakdown['late_len'] }} {{ $breakdown['circ'] }}"
                                    stroke-dashoffset="{{ $breakdown['late_offset'] }}"
                                    transform="rotate(-90 50 50)" />
                        @endif
                    </svg>
                    <div class="tymora-donut-center tymora-tabular">
                        <strong>{{ $breakdown['present_rate'] }}%</strong>
                        <span>Present</span>
                    </div>
                </div>

                <div class="tymora-breakdown-list tymora-tabular">
                    <a href="{{ route('attendance', ['from' => $today, 'to' => $today, 'status' => 1]) }}" class="tymora-breakdown-row">
                        <span><span class="tymora-dot tymora-dot-ontime"></span> On Time</span>
                        <strong>{{ $data[1] }}</strong>
                    </a>
                    <a href="{{ route('attendance', ['from' => $today, 'to' => $today, 'status' => 0]) }}" class="tymora-breakdown-row">
                        <span><span class="tymora-dot tymora-dot-late"></span> Late</span>
                        <strong>{{ $data[2] }}</strong>
                    </a>
                    <a href="{{ route('check') }}" class="tymora-breakdown-row">
                        <span><span class="tymora-dot tymora-dot-absent"></span> Not Checked In</span>
                        <strong>{{ $absentCount }}</strong>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Operational Intelligence Row --}}
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <h5 class="mb-0 font-weight-semibold mr-3">Today&rsquo;s Check-In Feed</h5>
                    @if ($todayLogs->isNotEmpty())
                        <div class="btn-group btn-group-sm" role="group" aria-label="Filter today feed" id="tymora-feed-filters">
                            <button type="button" class="btn btn-primary" data-feed-filter="all">All ({{ $todayLogs->count() }})</button>
                            <button type="button" class="btn btn-outline-secondary" data-feed-filter="1">On Time</button>
                            <button type="button" class="btn btn-outline-secondary" data-feed-filter="0">Late</button>
                        </div>
                    @endif
                </div>
                <a href="{{ route('attendance', ['from' => $today, 'to' => $today]) }}" class="btn btn-outline-secondary btn-sm mt-2 mt-sm-0">View All</a>
            </div>
            <div class="card-body p-0">
                @if ($todayLogs->isEmpty())
                    <div class="tymora-empty">
                        <i class="fas fa-calendar-day"></i>
                        <h5>No logs recorded today</h5>
                        <p>Record attendance on the sheet, use the employee kiosk, or sync a biometric device.</p>
                        <a href="{{ route('check') }}" class="btn btn-primary btn-sm">Open Attendance Sheet</a>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 tymora-tabular" id="tymora-today-feed">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Shift</th>
                                    <th>Time In</th>
                                    <th>Time Out</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($todayLogs as $log)
                                    @php
                                        $empName = optional($log->employee)->name ?? '—';
                                        $initials = collect(explode(' ', trim($empName)))->filter()->take(2)->map(fn ($p) => strtoupper(substr($p, 0, 1)))->implode('');
                                        $shift = optional($log->employee)->schedules ? $log->employee->schedules->first() : null;
                                        $leave = $todayLeaves->get($log->emp_id);
                                        $late = $todayLateMap->get($log->emp_id);
                                    @endphp
                                    <tr data-status="{{ (int) $log->status }}">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <span class="tymora-avatar mr-2">{{ $initials ?: '?' }}</span>
                                                <div>
                                                    <div class="font-weight-medium text-dark">{{ $empName }}</div>
                                                    <small class="text-muted">{{ optional($log->employee)->position ?? '' }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-muted">
                                            {{ $shift ? substr($shift->time_in, 0, 5) . ' - ' . substr($shift->time_out, 0, 5) : 'Unassigned' }}
                                        </td>
                                        <td>
                                            <span class="font-weight-medium">{{ substr($log->attendance_time, 0, 5) }}</span>
                                            @if ($late)
                                                <small class="text-warning d-block">+{{ substr($late->duration, 0, 5) }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($leave)
                                                {{ substr($leave->leave_time, 0, 5) }}
                                            @else
                                                <span class="text-muted">&mdash;</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ((int) $log->status === 1)
                                                <span class="badge badge-soft-success">On Time</span>
                                            @else
                                                <span class="badge badge-soft-warning">Late</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0 font-weight-semibold">Not Checked In Today</h5>
                <span class="badge {{ $absentCount > 0 ? 'badge-soft-warning' : 'badge-soft-success' }}">{{ $absentCount }}</span>
            </div>
            <div class="card-body py-2">
                @if ($data[0] === 0)
                    <p class="text-muted small my-3 text-center">No employees added yet.</p>
                @elseif ($absentCount === 0)
                    <div class="text-center py-3">
                        <i class="fas fa-check-circle text-success mb-1" style="font-size: 22px;"></i>
                        <div class="small font-weight-medium text-dark">All employees checked in today</div>
                    </div>
                @else
                    @foreach ($absentEmployees as $emp)
                        @php
                            $shift = $emp->schedules->first();
                            $initials = collect(explode(' ', trim($emp->name)))->filter()->take(2)->map(fn ($p) => strtoupper(substr($p, 0, 1)))->implode('');
                        @endphp
                        <div class="d-flex align-items-center justify-content-between py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                            <div class="d-flex align-items-center">
                                <span class="tymora-avatar tymora-avatar-muted mr-2">{{ $initials ?: '?' }}</span>
                                <div>
                                    <div class="font-weight-medium text-dark">{{ $emp->name }}</div>
                                    <small class="text-muted">{{ $emp->position }}</small>
                                </div>
                            </div>
                            <span class="small text-muted tymora-tabular">
                                {{ $shift ? substr($shift->time_in, 0, 5) : 'No shift' }}
                            </span>
                        </div>
                    @endforeach
                    @if ($absentCount > $absentEmployees->count())
                        <div class="pt-2 text-center">
                            <a href="{{ route('check') }}" class="small font-weight-medium">
                                +{{ $absentCount - $absentEmployees->count() }} more on Attendance Sheet
                            </a>
                        </div>
                    @endif
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0 font-weight-semibold">Shift Coverage</h5>
                <a href="{{ route('schedule.index') }}" class="small font-weight-medium">Manage</a>
            </div>
            <div class="card-body py-3">
                @if ($shiftCoverage->isEmpty())
                    <p class="text-muted small mb-0 text-center">No schedules configured yet.</p>
                @else
                    @foreach ($shiftCoverage as $cov)
                        <div class="{{ !$loop->last ? 'mb-3' : '' }}">
                            <div class="d-flex justify-content-between small mb-1 tymora-tabular">
                                <span>
                                    <strong class="text-dark">{{ $cov['slug'] }}</strong>
                                    <span class="text-muted ml-1">({{ $cov['hours'] }})</span>
                                </span>
                                <span class="text-muted">{{ $cov['present'] }}/{{ $cov['assigned'] }}</span>
                            </div>
                            <div class="tymora-progress">
                                <div class="tymora-progress-bar" style="width: {{ $cov['pct'] }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('script-bottom')
<script>
    (function () {
        var readout = document.getElementById('tymora-chart-readout');
        if (readout) {
            var defaultText = readout.textContent;
            document.querySelectorAll('.tymora-chart-col').forEach(function (col) {
                var show = function () { readout.textContent = col.getAttribute('data-readout') || defaultText; };
                var reset = function () { readout.textContent = defaultText; };
                col.addEventListener('mouseenter', show);
                col.addEventListener('focus', show);
                col.addEventListener('mouseleave', reset);
                col.addEventListener('blur', reset);
            });
        }

        var filterWrap = document.getElementById('tymora-feed-filters');
        var feedTable = document.getElementById('tymora-today-feed');
        if (filterWrap && feedTable) {
            filterWrap.querySelectorAll('[data-feed-filter]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var filter = btn.getAttribute('data-feed-filter');
                    filterWrap.querySelectorAll('[data-feed-filter]').forEach(function (b) {
                        b.classList.toggle('btn-primary', b === btn);
                        b.classList.toggle('btn-outline-secondary', b !== btn);
                    });
                    feedTable.querySelectorAll('tbody tr').forEach(function (row) {
                        var status = row.getAttribute('data-status');
                        row.style.display = (filter === 'all' || status === filter) ? '' : 'none';
                    });
                });
            });
        }
    })();
</script>
@endsection


