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
                <table id="datatable-buttons" class="table table-hover table-bordered dt-responsive nowrap" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Position</th>
                            <th>Email</th>
                            <th>Schedule</th>
                            <th>Punch Access</th>
                            <th>Added</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            @php($schedule = $employee->schedules->first())
                            <tr>
                                <td>{{ $employee->id }}</td>
                                <td class="font-weight-medium text-dark">{{ $employee->name }}</td>
                                <td>{{ $employee->position }}</td>
                                <td>{{ $employee->email ?? '—' }}</td>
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
                                <td>
                                    <a href="#edit{{ $employee->id }}" data-toggle="modal" class="btn btn-outline-secondary btn-sm" aria-label="Edit {{ $employee->name }}" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="#delete{{ $employee->id }}" data-toggle="modal" class="btn btn-outline-danger btn-sm" aria-label="Delete {{ $employee->name }}" title="Delete">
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
