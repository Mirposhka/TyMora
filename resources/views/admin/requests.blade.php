@extends('layouts.master')

@section('title', 'Employee Requests — Tymora DTR')

@section('breadcrumb')
<div class="col-md-6">
    <h4 class="page-title">Employee Requests</h4>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Requests</li>
    </ol>
</div>
@endsection

@section('button')
<div class="btn-group btn-group-sm" role="group" aria-label="Filter by request type">
    <a href="{{ route('requests.index', ['status' => $status]) }}" class="btn {{ $kind === '' ? 'btn-primary' : 'btn-outline-secondary' }}">All Types</a>
    <a href="{{ route('requests.index', ['status' => $status, 'kind' => 'time_off']) }}" class="btn {{ $kind === 'time_off' ? 'btn-primary' : 'btn-outline-secondary' }}">Time Off</a>
    <a href="{{ route('requests.index', ['status' => $status, 'kind' => 'correction']) }}" class="btn {{ $kind === 'correction' ? 'btn-primary' : 'btn-outline-secondary' }}">Corrections</a>
</div>
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
        <ul class="nav nav-pills card-header-pills">
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $status === 'pending' ? 'active' : '' }}" href="{{ route('requests.index', ['status' => 'pending', 'kind' => $kind]) }}">
                    Pending <span class="badge badge-light ml-1">{{ $counts['pending'] }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $status === 'approved' ? 'active' : '' }}" href="{{ route('requests.index', ['status' => 'approved', 'kind' => $kind]) }}">
                    Approved <span class="badge badge-light ml-1">{{ $counts['approved'] }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $status === 'rejected' ? 'active' : '' }}" href="{{ route('requests.index', ['status' => 'rejected', 'kind' => $kind]) }}">
                    Rejected <span class="badge badge-light ml-1">{{ $counts['rejected'] }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $status === 'all' ? 'active' : '' }}" href="{{ route('requests.index', ['status' => 'all', 'kind' => $kind]) }}">
                    All
                </a>
            </li>
        </ul>
    </div>
    <div class="card-body p-0">
        @if ($requests->isEmpty())
            <div class="tymora-empty">
                <i class="fas fa-inbox"></i>
                <h5>No {{ $status === 'all' ? '' : $status }} requests</h5>
                <p>Time-off and missed-punch correction requests submitted from the Employee Portal will appear here.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0 tymora-tabular">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Type</th>
                            <th>Date / Requested Time</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($requests as $req)
                            <tr>
                                <td>
                                    <div class="font-weight-medium text-dark">{{ optional($req->employee)->name ?? 'Deleted Employee' }}</div>
                                    <small class="text-muted">Submitted {{ optional($req->created_at)->format('M j, H:i') }}</small>
                                </td>
                                <td>
                                    @if ($req->kind === 'correction')
                                        <span class="badge badge-soft-primary">Correction</span>
                                    @else
                                        <span class="badge badge-soft-neutral">{{ ucfirst($req->category ?: 'Time Off') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($req->kind === 'correction')
                                        <div class="font-weight-medium">{{ $req->start_date }}</div>
                                        <small class="text-muted">
                                            @if ($req->requested_time_in) In: {{ substr($req->requested_time_in, 0, 5) }} @endif
                                            @if ($req->requested_time_out) Out: {{ substr($req->requested_time_out, 0, 5) }} @endif
                                        </small>
                                    @else
                                        <div>{{ $req->start_date }}@if ($req->end_date && $req->end_date !== $req->start_date) &rarr; {{ $req->end_date }}@endif</div>
                                    @endif
                                </td>
                                <td style="max-width: 280px;">
                                    <div>{{ $req->reason }}</div>
                                    @if ($req->admin_note)
                                        <small class="text-muted d-block mt-1">Note: {{ $req->admin_note }}</small>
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
                                <td>
                                    @if ($req->status === 'pending')
                                        <form method="POST" action="{{ route('requests.approve', $req->id) }}" class="d-inline" data-loading-text="Approving...">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary" title="{{ $req->kind === 'correction' ? 'Approve and update attendance log' : 'Approve request' }}">
                                                <i class="fas fa-check mr-1"></i> Approve
                                            </button>
                                        </form>
                                        <button type="button" class="btn btn-sm btn-outline-danger ml-1" data-toggle="modal" data-target="#rejectReq{{ $req->id }}">
                                            <i class="fas fa-times mr-1"></i> Reject
                                        </button>
                                    @else
                                        <small class="text-muted">
                                            {{ optional($req->reviewer)->name ?? 'Admin' }}
                                            @if ($req->reviewed_at) &middot; {{ $req->reviewed_at->format('M j') }} @endif
                                        </small>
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

@foreach ($requests as $req)
    @if ($req->status === 'pending')
        <div class="modal fade" id="rejectReq{{ $req->id }}" tabindex="-1" role="dialog" aria-labelledby="rejectReqTitle{{ $req->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="rejectReqTitle{{ $req->id }}">Reject Request</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <form method="POST" action="{{ route('requests.reject', $req->id) }}" data-loading-text="Rejecting...">
                        @csrf
                        <div class="modal-body text-left">
                            <p class="small text-muted mb-2">
                                Rejecting {{ $req->kind === 'correction' ? 'punch correction' : 'time-off request' }} for
                                <strong>{{ optional($req->employee)->name }}</strong> ({{ $req->start_date }}).
                            </p>
                            <div class="form-group mb-0">
                                <label for="reject_note_{{ $req->id }}">Reason / Note <small class="text-muted">(optional)</small></label>
                                <input type="text" class="form-control" id="reject_note_{{ $req->id }}" name="admin_note" maxlength="255" placeholder="Optional note shown to employee">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">Reject Request</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endforeach
@endsection
