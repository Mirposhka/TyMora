@php
    $empInitials = collect(explode(' ', trim($employee->name)))
        ->filter()
        ->take(2)
        ->map(fn ($p) => strtoupper(substr($p, 0, 1)))
        ->implode('') ?: '?';
    $pendingCount = $requests->where('status', 'pending')->count();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My DTR &mdash; Tymora DTR</title>
    @include('layouts.head')
</head>
<body>
    <header class="tymora-portal-header tymora-no-print">
        <div class="container d-flex align-items-center justify-content-between" style="height: 60px;">
            <div class="d-flex align-items-center">
                <a href="{{ route('portal.index') }}" class="d-inline-flex align-items-center text-decoration-none mr-3">
                    <img src="{{ asset('assets/images/tymora-logo.svg') }}" alt="" width="28" height="28" class="tymora-logo-mark mr-2">
                    <span class="h6 mb-0 font-weight-bold text-dark">Tymora <span style="color: var(--tymora-accent);">DTR</span></span>
                </a>
                <span class="badge badge-soft-neutral d-none d-sm-inline-block">Employee Portal</span>
            </div>

            <div class="d-flex align-items-center" style="gap: 8px;">
                <a href="{{ route('welcome') }}" class="tymora-icon-btn d-none d-sm-inline-flex" aria-label="Time Clock" title="Employee Time Clock">
                    <i class="fas fa-clock"></i>
                </a>
                <button type="button" class="tymora-icon-btn" data-tymora-theme-toggle aria-label="Toggle dark mode" title="Toggle theme">
                    <i class="fas fa-moon" data-tymora-theme-icon></i>
                </button>
                <div class="dropdown">
                    <button type="button" class="tymora-user-trigger" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <span class="tymora-avatar">{{ $empInitials }}</span>
                        <span class="d-none d-sm-inline">{{ $employee->name }}</span>
                        <i class="fas fa-chevron-down tymora-user-caret d-none d-sm-inline"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right tymora-dropdown">
                        <div class="tymora-dropdown-header">
                            <div class="font-weight-semibold text-dark">{{ $employee->name }}</div>
                            <div class="small text-muted">ID #{{ $employee->id }} &middot; {{ $employee->position }}</div>
                        </div>
                        <div class="dropdown-divider my-1"></div>
                        <a class="dropdown-item" href="#" data-toggle="modal" data-target="#changePinModal">
                            <i class="fas fa-key mr-2 text-muted"></i> Change PIN
                        </a>
                        <div class="dropdown-divider my-1"></div>
                        <a class="dropdown-item text-danger" href="#"
                           onclick="event.preventDefault(); document.getElementById('portal-logout-form').submit();">
                            <i class="fas fa-sign-out-alt mr-2"></i> Sign Out
                        </a>
                        <form id="portal-logout-form" method="POST" action="{{ route('portal.logout') }}" style="display: none;">
                            @csrf
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="container py-4">
        @if (session('portal_success'))
            <div class="alert alert-success alert-dismissible fade show tymora-no-print" role="status">
                <i class="fas fa-check-circle mr-1"></i> {{ session('portal_success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif
        @if (session('portal_error'))
            <div class="alert alert-danger alert-dismissible fade show tymora-no-print" role="alert">
                <i class="fas fa-exclamation-circle mr-1"></i> {{ session('portal_error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show tymora-no-print" role="alert">
                {{ $errors->first() }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif

        {{-- Hero Profile & Live Today Card --}}
        <div class="card tymora-portal-hero">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-lg-7 mb-3 mb-lg-0">
                        <div class="d-flex align-items-center">
                            <span class="tymora-avatar mr-3" style="width: 46px; height: 46px; font-size: 16px;">{{ $empInitials }}</span>
                            <div>
                                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                                    <h4 class="mb-0 font-weight-bold">{{ $employee->name }}</h4>
                                    @if ($employee->allow_remote_punch)
                                        <span class="badge badge-soft-primary"><i class="fas fa-laptop-house mr-1"></i> Remote Punch Enabled</span>
                                    @else
                                        <span class="badge badge-soft-neutral"><i class="fas fa-fingerprint mr-1"></i> Office Biometrics Only</span>
                                    @endif
                                </div>
                                <div class="text-muted small mt-1 tymora-tabular">
                                    ID #{{ $employee->id }} &middot; {{ $employee->position }}
                                    @if ($schedule)
                                        &middot; Shift <strong>{{ $schedule->slug }}</strong> ({{ substr($schedule->time_in, 0, 5) }} &rarr; {{ substr($schedule->time_out, 0, 5) }}@if ((int) $schedule->grace_minutes > 0), {{ (int) $schedule->grace_minutes }}m grace @endif)
                                    @endif
                                </div>
                                <div class="small mt-2 tymora-tabular d-flex flex-wrap align-items-center" style="gap: 6px;">
                                    <span class="text-muted">Today:</span>
                                    @if ($todayIn)
                                        <span class="badge {{ (int) $todayIn->status === 1 ? 'badge-soft-success' : 'badge-soft-warning' }}">
                                            In {{ substr($todayIn->attendance_time, 0, 5) }}
                                        </span>
                                    @else
                                        <span class="badge badge-soft-neutral">Not timed in</span>
                                    @endif
                                    @if ($todayOut)
                                        <span class="badge badge-soft-primary">Out {{ substr($todayOut->leave_time, 0, 5) }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5 text-lg-right tymora-no-print">
                        <div class="tymora-portal-clock" id="portal-clock">--:--:--</div>
                        <div class="small text-muted mb-3">{{ \Carbon\Carbon::parse($today)->format('l, F j, Y') }}</div>
                        <div class="d-flex flex-wrap justify-content-lg-end" style="gap: 6px;">
                            @if ($employee->allow_remote_punch)
                                <form method="POST" action="{{ route('portal.punch') }}" class="d-inline-flex" style="gap: 6px;" data-loading-text="Recording...">
                                    @csrf
                                    <button type="submit" name="action" value="in" class="btn btn-primary btn-sm" @if ($todayIn) disabled @endif>
                                        <i class="fas fa-sign-in-alt mr-1"></i> Remote Time In
                                    </button>
                                    <button type="submit" name="action" value="out" class="btn btn-outline-primary btn-sm" @if (!$todayIn || $todayOut) disabled @endif>
                                        <i class="fas fa-sign-out-alt mr-1"></i> Remote Time Out
                                    </button>
                                </form>
                            @endif
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle="modal" data-target="#timeOffModal">
                                <i class="fas fa-calendar-plus mr-1"></i> Time Off
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle="modal" data-target="#correctionModal">
                                <i class="fas fa-edit mr-1"></i> Fix Punch
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Monthly KPIs --}}
        <div class="row">
            <div class="col-6 col-lg-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="tymora-stat-label">Days Present</span>
                            <span class="tymora-stat-icon"><i class="fas fa-calendar-check"></i></span>
                        </div>
                        <div class="tymora-stat-value">{{ $summary['present'] }}</div>
                        <div class="small text-muted mt-1">{{ $monthLabel }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="tymora-stat-label">Late Days</span>
                            <span class="tymora-stat-icon text-warning"><i class="fas fa-clock"></i></span>
                        </div>
                        <div class="tymora-stat-value">{{ $summary['late_days'] }}</div>
                        <div class="small text-muted mt-1 tymora-tabular">{{ \App\Http\Controllers\CheckController::formatMinutes($summary['late_minutes']) }} total late</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="tymora-stat-label">Overtime</span>
                            <span class="tymora-stat-icon text-success"><i class="fas fa-business-time"></i></span>
                        </div>
                        <div class="tymora-stat-value">{{ \App\Http\Controllers\CheckController::formatMinutes($summary['overtime_minutes']) }}</div>
                        <div class="small text-muted mt-1">Logged beyond shift</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="tymora-stat-label">Hours Worked</span>
                            <span class="tymora-stat-icon"><i class="fas fa-stopwatch"></i></span>
                        </div>
                        <div class="tymora-stat-value">{{ \App\Http\Controllers\CheckController::formatMinutes($summary['worked_minutes']) }}</div>
                        <div class="small text-muted mt-1">Paired In &rarr; Out logs</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Organized Tabbed Workspace: DTR History & My Requests --}}
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                <div class="nav tymora-segmented tymora-no-print" role="tablist">
                    <a class="nav-link active" id="tab-dtr-link" data-toggle="tab" href="#tab-dtr" role="tab" aria-controls="tab-dtr" aria-selected="true">
                        Daily Time Record
                    </a>
                    <a class="nav-link" id="tab-req-link" data-toggle="tab" href="#tab-requests" role="tab" aria-controls="tab-requests" aria-selected="false">
                        My Requests
                        @if ($pendingCount > 0)
                            <span class="badge badge-soft-warning ml-1">{{ $pendingCount }}</span>
                        @elseif ($requests->isNotEmpty())
                            <span class="badge badge-soft-neutral ml-1">{{ $requests->count() }}</span>
                        @endif
                    </a>
                </div>

                <div class="d-flex flex-wrap align-items-center mt-2 mt-md-0 tymora-no-print" style="gap: 8px;">
                    <form method="GET" action="{{ route('portal.index') }}" class="form-inline">
                        <label for="portal_month" class="sr-only">Month</label>
                        <input type="month" id="portal_month" name="month" value="{{ $month }}" class="form-control form-control-sm" onchange="this.form.submit()">
                    </form>
                    <a href="{{ route('portal.export', ['month' => $month]) }}" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-file-csv mr-1"></i> Export CSV
                    </a>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                        <i class="fas fa-print mr-1"></i> Print
                    </button>
                </div>
            </div>

            <div class="tab-content">
                {{-- Tab 1: Personal Daily DTR --}}
                <div class="tab-pane fade show active" id="tab-dtr" role="tabpanel" aria-labelledby="tab-dtr-link">
                    @if (empty($rows))
                        <div class="tymora-empty">
                            <i class="fas fa-calendar-times"></i>
                            <h5>No DTR entries for {{ $monthLabel }}</h5>
                            <p>Your recorded attendance logs for this month will appear here.</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover tymora-table tymora-tabular">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Time In</th>
                                        <th>Time Out</th>
                                        <th>Late</th>
                                        <th>Overtime</th>
                                        <th>Worked</th>
                                        <th>Source</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rows as $row)
                                        <tr>
                                            <td class="font-weight-medium text-dark">{{ $row['date'] }}</td>
                                            <td>{{ $row['time_in'] }}</td>
                                            <td>{{ $row['time_out'] ?? '—' }}</td>
                                            <td class="{{ $row['late'] ? 'text-warning font-weight-medium' : 'text-muted' }}">{{ $row['late'] ?? '—' }}</td>
                                            <td class="{{ $row['overtime'] ? 'text-success font-weight-medium' : 'text-muted' }}">{{ $row['overtime'] ?? '—' }}</td>
                                            <td class="font-weight-medium">{{ $row['worked'] ?? '—' }}</td>
                                            <td>
                                                <span class="badge {{ $row['source'] === 'remote' ? 'badge-soft-primary' : ($row['source'] === 'biometric' ? 'badge-soft-success' : 'badge-soft-neutral') }}">
                                                    {{ ucfirst($row['source']) }}
                                                </span>
                                            </td>
                                            <td>
                                                @if ($row['is_late'])
                                                    <span class="badge badge-soft-warning">Late</span>
                                                @else
                                                    <span class="badge badge-soft-success">On Time</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- Tab 2: My Requests --}}
                <div class="tab-pane fade tymora-no-print" id="tab-requests" role="tabpanel" aria-labelledby="tab-req-link">
                    @if ($requests->isEmpty())
                        <div class="tymora-empty">
                            <i class="fas fa-inbox"></i>
                            <h5>No requests submitted yet</h5>
                            <p>Need time off or forgot to tap in/out? Submit a request for admin review.</p>
                            <button type="button" class="btn btn-primary btn-sm mr-1" data-toggle="modal" data-target="#timeOffModal">
                                <i class="fas fa-calendar-plus mr-1"></i> Request Time Off
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle="modal" data-target="#correctionModal">
                                <i class="fas fa-edit mr-1"></i> Fix Missed Punch
                            </button>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover tymora-table tymora-tabular">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Date / Requested Times</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($requests as $req)
                                        <tr>
                                            <td>
                                                @if ($req->kind === 'correction')
                                                    <span class="badge badge-soft-primary">Correction</span>
                                                @else
                                                    <span class="badge badge-soft-neutral">{{ ucfirst($req->category ?: 'Time Off') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="font-weight-medium text-dark">
                                                    {{ $req->start_date }}@if ($req->end_date && $req->end_date !== $req->start_date) &rarr; {{ $req->end_date }}@endif
                                                </div>
                                                @if ($req->kind === 'correction')
                                                    <small class="text-muted">
                                                        @if ($req->requested_time_in) In: {{ substr($req->requested_time_in, 0, 5) }} @endif
                                                        @if ($req->requested_time_out) Out: {{ substr($req->requested_time_out, 0, 5) }} @endif
                                                    </small>
                                                @endif
                                            </td>
                                            <td>
                                                {{ $req->reason }}
                                                @if ($req->admin_note)
                                                    <small class="text-muted d-block mt-1">Admin note: {{ $req->admin_note }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($req->status === 'approved')
                                                    <span class="badge badge-soft-success">Approved</span>
                                                @elseif ($req->status === 'rejected')
                                                    <span class="badge badge-soft-danger">Rejected</span>
                                                @else
                                                    <span class="badge badge-soft-warning">Pending</span>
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
    </main>

    {{-- Time-Off Request Modal --}}
    <div class="modal fade tymora-no-print" id="timeOffModal" tabindex="-1" role="dialog" aria-labelledby="timeOffTitle" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="timeOffTitle">Request Time Off</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <form method="POST" action="{{ route('portal.requests.store') }}" data-loading-text="Submitting...">
                    @csrf
                    <input type="hidden" name="kind" value="time_off">
                    <div class="modal-body text-left">
                        <div class="form-group">
                            <label for="req_leave_category">Leave Type</label>
                            <select class="form-control" id="req_leave_category" name="category" required>
                                <option value="vacation">Vacation</option>
                                <option value="sick">Sick Leave</option>
                                <option value="personal">Personal / Emergency</option>
                            </select>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-sm-6">
                                <label for="req_start_date">Start Date</label>
                                <input type="date" class="form-control" id="req_start_date" name="start_date" value="{{ $today }}" required>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="req_end_date">End Date</label>
                                <input type="date" class="form-control" id="req_end_date" name="end_date" value="{{ $today }}" required>
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label for="req_leave_reason">Reason</label>
                            <textarea class="form-control" id="req_leave_reason" name="reason" rows="3" minlength="3" maxlength="500" required placeholder="Briefly explain your time-off request"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Missed-Punch Correction Modal --}}
    <div class="modal fade tymora-no-print" id="correctionModal" tabindex="-1" role="dialog" aria-labelledby="correctionTitle" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="correctionTitle">Fix Missed Punch</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <form method="POST" action="{{ route('portal.requests.store') }}" data-loading-text="Submitting...">
                    @csrf
                    <input type="hidden" name="kind" value="correction">
                    <div class="modal-body text-left">
                        <div class="form-group">
                            <label for="corr_date">Date</label>
                            <input type="date" class="form-control" id="corr_date" name="start_date" value="{{ $today }}" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-sm-6">
                                <label for="corr_in">Time In <small class="text-muted">(optional)</small></label>
                                <input type="time" class="form-control" id="corr_in" name="requested_time_in">
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="corr_out">Time Out <small class="text-muted">(optional)</small></label>
                                <input type="time" class="form-control" id="corr_out" name="requested_time_out">
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label for="corr_reason">Reason</label>
                            <textarea class="form-control" id="corr_reason" name="reason" rows="3" minlength="3" maxlength="500" required placeholder="e.g. Forgot to tap biometric scanner on exit"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Correction</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Change PIN Modal --}}
    <div class="modal fade tymora-no-print" id="changePinModal" tabindex="-1" role="dialog" aria-labelledby="changePinTitle" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="changePinTitle">Change Your PIN</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <form method="POST" action="{{ route('portal.pin') }}" data-loading-text="Updating...">
                    @csrf
                    <div class="modal-body text-left">
                        <div class="form-group">
                            <label for="current_pin">Current PIN</label>
                            <input type="password" class="form-control" id="current_pin" name="current_pin" inputmode="numeric" minlength="4" maxlength="32" required>
                        </div>
                        <div class="form-group">
                            <label for="new_pin">New PIN <small class="text-muted">(min 4 characters)</small></label>
                            <input type="password" class="form-control" id="new_pin" name="new_pin" inputmode="numeric" minlength="4" maxlength="32" required>
                        </div>
                        <div class="form-group mb-0">
                            <label for="new_pin_confirmation">Confirm New PIN</label>
                            <input type="password" class="form-control" id="new_pin_confirmation" name="new_pin_confirmation" inputmode="numeric" minlength="4" maxlength="32" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update PIN</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('layouts.footer-script')
    <script>
        (function () {
            var el = document.getElementById('portal-clock');
            if (!el) return;
            function tick() {
                var d = new Date();
                var h = d.getHours();
                var p = h >= 12 ? 'PM' : 'AM';
                h = h % 12 || 12;
                el.textContent =
                    String(h).padStart(2, '0') + ':' +
                    String(d.getMinutes()).padStart(2, '0') + ':' +
                    String(d.getSeconds()).padStart(2, '0') + ' ' + p;
            }
            tick();
            setInterval(tick, 1000);
        })();
    </script>
</body>
</html>
