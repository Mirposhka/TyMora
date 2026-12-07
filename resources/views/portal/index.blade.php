<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My DTR &mdash; Tymora DTR</title>
    @include('layouts.head')
</head>
<body>
    <header class="bg-white border-bottom tymora-no-print">
        <div class="container py-3 d-flex flex-wrap align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <a href="{{ route('portal.index') }}" class="h5 mb-0 font-weight-bold text-dark text-decoration-none mr-3">
                    Tymora <span style="color: var(--tymora-accent);">DTR</span>
                </a>
                <span class="badge badge-soft-neutral">Employee Portal</span>
            </div>
            <div class="d-flex align-items-center mt-2 mt-sm-0">
                <button type="button" class="btn btn-outline-secondary btn-sm mr-2" data-tymora-theme-toggle aria-label="Toggle dark mode" title="Toggle dark mode">
                    <i class="fas fa-moon" data-tymora-theme-icon></i>
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm mr-2" data-toggle="modal" data-target="#changePinModal">
                    <i class="fas fa-key mr-1"></i> Change PIN
                </button>
                <form method="POST" action="{{ route('portal.logout') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="fas fa-sign-out-alt mr-1"></i> Sign Out
                    </button>
                </form>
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

        {{-- Profile & Today's Status Card --}}
        <div class="card">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between">
                <div class="mb-3 mb-md-0">
                    <div class="d-flex align-items-center flex-wrap mb-1">
                        <h4 class="mb-0 font-weight-bold mr-2">{{ $employee->name }}</h4>
                        @if ($employee->allow_remote_punch)
                            <span class="badge badge-soft-primary"><i class="fas fa-laptop-house mr-1"></i> Remote Punch Enabled</span>
                        @else
                            <span class="badge badge-soft-neutral"><i class="fas fa-fingerprint mr-1"></i> Office Biometrics Only</span>
                        @endif
                    </div>
                    <div class="text-muted small tymora-tabular">
                        ID #{{ $employee->id }} &middot; {{ $employee->position }}
                        @if ($schedule)
                            &middot; Shift: <strong>{{ $schedule->slug }}</strong> ({{ substr($schedule->time_in, 0, 5) }} - {{ substr($schedule->time_out, 0, 5) }})
                        @endif
                    </div>
                    <div class="small mt-2 tymora-tabular">
                        <span class="text-muted mr-2">Today ({{ \Carbon\Carbon::parse($today)->format('M j, Y') }}):</span>
                        @if ($todayIn)
                            <span class="badge badge-soft-success mr-1">In: {{ substr($todayIn->attendance_time, 0, 5) }}</span>
                        @else
                            <span class="badge badge-soft-neutral mr-1">Not timed in</span>
                        @endif
                        @if ($todayOut)
                            <span class="badge badge-soft-primary">Out: {{ substr($todayOut->leave_time, 0, 5) }}</span>
                        @endif
                    </div>
                </div>

                @if ($employee->allow_remote_punch)
                    <form method="POST" action="{{ route('portal.punch') }}" class="d-flex align-items-center tymora-no-print" data-loading-text="Recording...">
                        @csrf
                        <button type="submit" name="action" value="in" class="btn btn-primary btn-sm mr-2" @if ($todayIn) disabled @endif>
                            <i class="fas fa-sign-in-alt mr-1"></i> Remote Time In
                        </button>
                        <button type="submit" name="action" value="out" class="btn btn-outline-primary btn-sm" @if (!$todayIn || $todayOut) disabled @endif>
                            <i class="fas fa-sign-out-alt mr-1"></i> Remote Time Out
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Monthly KPIs --}}
        <div class="row">
            <div class="col-6 col-md-3">
                <div class="card">
                    <div class="card-body py-3">
                        <div class="tymora-stat-label">Days Present</div>
                        <div class="tymora-stat-value mt-1">{{ $summary['present'] }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card">
                    <div class="card-body py-3">
                        <div class="tymora-stat-label">Late Days</div>
                        <div class="tymora-stat-value mt-1">{{ $summary['late_days'] }}</div>
                        <div class="small text-muted tymora-tabular">{{ \App\Http\Controllers\CheckController::formatMinutes($summary['late_minutes']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card">
                    <div class="card-body py-3">
                        <div class="tymora-stat-label">Overtime</div>
                        <div class="tymora-stat-value mt-1">{{ \App\Http\Controllers\CheckController::formatMinutes($summary['overtime_minutes']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card">
                    <div class="card-body py-3">
                        <div class="tymora-stat-label">Hours Worked</div>
                        <div class="tymora-stat-value mt-1">{{ \App\Http\Controllers\CheckController::formatMinutes($summary['worked_minutes']) }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Personal Daily DTR Table --}}
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                <div>
                    <h5 class="mb-0 font-weight-semibold">Daily Time Record &mdash; {{ $monthLabel }}</h5>
                </div>
                <div class="d-flex flex-wrap align-items-center mt-2 mt-sm-0 tymora-no-print">
                    <form method="GET" action="{{ route('portal.index') }}" class="form-inline mr-2">
                        <label for="portal_month" class="sr-only">Month</label>
                        <input type="month" id="portal_month" name="month" value="{{ $month }}" class="form-control form-control-sm mr-1" onchange="this.form.submit()">
                    </form>
                    <a href="{{ route('portal.export', ['month' => $month]) }}" class="btn btn-outline-primary btn-sm mr-2">
                        <i class="fas fa-file-csv mr-1"></i> Export CSV
                    </a>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                        <i class="fas fa-print mr-1"></i> Print
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                @if (empty($rows))
                    <div class="tymora-empty">
                        <i class="fas fa-calendar-times"></i>
                        <h5>No DTR entries for {{ $monthLabel }}</h5>
                        <p>Your recorded attendance logs for this month will appear here.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 tymora-tabular">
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
                                            <span class="badge {{ $row['source'] === 'remote' ? 'badge-soft-primary' : 'badge-soft-neutral' }}">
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
        </div>

        {{-- My Requests Card --}}
        <div class="card tymora-no-print">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                <div>
                    <h5 class="mb-0 font-weight-semibold">My Requests</h5>
                    <small class="text-muted">Submit time-off or missed-punch corrections for admin approval.</small>
                </div>
                <div class="mt-2 mt-sm-0">
                    <button type="button" class="btn btn-outline-primary btn-sm mr-1" data-toggle="modal" data-target="#timeOffModal">
                        <i class="fas fa-calendar-plus mr-1"></i> Request Time Off
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle="modal" data-target="#correctionModal">
                        <i class="fas fa-edit mr-1"></i> Fix Missed Punch
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                @if ($requests->isEmpty())
                    <div class="tymora-empty py-4">
                        <p class="mb-0">No requests submitted yet.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 tymora-tabular">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Date / Times</th>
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
                                            <div>{{ $req->start_date }}@if ($req->end_date && $req->end_date !== $req->start_date) &rarr; {{ $req->end_date }}@endif</div>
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
                                                <small class="text-muted d-block">Admin note: {{ $req->admin_note }}</small>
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
</body>
</html>
