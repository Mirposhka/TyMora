@extends('layouts.master')

@section('datatables', true)

@section('breadcrumb')
<div class="col-md-6">
    <h4 class="page-title">Employees</h4>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Employees</li>
    </ol>
</div>
@endsection

@section('button')
<a href="#addnew" data-toggle="modal" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> Add Employee
</a>
@endsection

@section('content')
@if ($employees->isNotEmpty())
<div class="tymora-summary-bar">
    <div class="tymora-summary-chip">
        <i class="fas fa-users text-muted"></i>
        <span>Total Staff</span>
        <strong>{{ $employees->count() }}</strong>
    </div>
    <div class="tymora-summary-chip">
        <i class="fas fa-laptop-house text-muted"></i>
        <span>Remote Enabled</span>
        <strong>{{ $employees->where('allow_remote_punch', true)->count() }}</strong>
    </div>
    <div class="tymora-summary-chip">
        <i class="fas fa-key text-muted"></i>
        <span>PIN Ready</span>
        <strong>{{ $employees->filter(fn ($e) => !empty($e->pin_code))->count() }}</strong>
    </div>
</div>
@endif

<div class="card">
    <div class="card-body">
        @if ($employees->isEmpty())
            <div class="tymora-empty">
                <i class="fas fa-users"></i>
                <h5>No employees yet</h5>
                <p>Add your first employee to assign a shift schedule and track attendance.</p>
                <a href="#addnew" data-toggle="modal" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus mr-1"></i> Add Employee
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table id="datatable-buttons" class="table table-hover tymora-table dt-responsive nowrap tymora-tabular" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Employee</th>
                            <th>Email</th>
                            <th>Schedule</th>
                            <th>Punch Access</th>
                            <th>Added</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            @php
                                $schedule = $employee->schedules->first();
                                $initials = collect(explode(' ', trim($employee->name)))->filter()->take(2)->map(fn ($p) => strtoupper(substr($p, 0, 1)))->implode('') ?: '?';
                            @endphp
                            <tr>
                                <td class="text-muted">#{{ $employee->id }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="tymora-avatar mr-2">{{ $initials }}</span>
                                        <div>
                                            <div class="font-weight-medium text-dark">{{ $employee->name }}</div>
                                            <small class="text-muted">{{ $employee->position }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-muted">{{ $employee->email ?? '—' }}</td>
                                <td>
                                    @if ($schedule)
                                        <span class="badge badge-soft-primary">{{ $schedule->slug }}</span>
                                    @else
                                        <span class="badge badge-soft-neutral">Unassigned</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($employee->allow_remote_punch)
                                        <span class="badge badge-soft-primary mr-1">Remote</span>
                                    @else
                                        <span class="badge badge-soft-neutral mr-1">On-Site</span>
                                    @endif
                                    @if (!empty($employee->pin_code))
                                        <span class="badge badge-soft-success">PIN</span>
                                    @else
                                        <span class="badge badge-soft-warning">No PIN</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ optional($employee->created_at)->format('Y-m-d') }}</td>
                                <td class="text-right">
                                    <a href="#edit{{ $employee->id }}" data-toggle="modal" class="btn btn-outline-secondary btn-sm" aria-label="Edit {{ $employee->name }}" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="#delete{{ $employee->id }}" data-toggle="modal" class="btn btn-outline-danger btn-sm ml-1" aria-label="Delete {{ $employee->name }}" title="Delete">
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

@foreach ($employees as $employee)
    @include('includes.edit_delete_employee')
@endforeach

@include('includes.add_employee')
@endsection
