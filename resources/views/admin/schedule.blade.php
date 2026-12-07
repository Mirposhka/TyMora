@extends('layouts.master')

@section('datatables', true)

@section('breadcrumb')
<div class="col-md-6">
    <h4 class="page-title">Schedules</h4>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Schedules</li>
    </ol>
</div>
@endsection

@section('button')
<a href="#addnew" data-toggle="modal" class="btn btn-primary btn-sm">
    <i class="fas fa-plus mr-1"></i> New Schedule
</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        @if ($schedules->isEmpty())
            <div class="tymora-empty">
                <i class="fas fa-clock"></i>
                <h5>No schedules configured</h5>
                <p>Define shift start and end times before assigning employees.</p>
                <a href="#addnew" data-toggle="modal" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus mr-1"></i> New Schedule
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table id="datatable-buttons" class="table table-hover table-bordered dt-responsive nowrap" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Shift</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Grace</th>
                            <th>Assigned Staff</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($schedules as $schedule)
                            <tr>
                                <td>{{ $schedule->id }}</td>
                                <td class="font-weight-medium text-dark">{{ $schedule->slug }}</td>
                                <td>{{ substr($schedule->time_in, 0, 5) }}</td>
                                <td>{{ substr($schedule->time_out, 0, 5) }}</td>
                                <td class="text-muted">{{ (int) $schedule->grace_minutes }}m</td>
                                <td>
                                    <span class="badge badge-soft-neutral">{{ $schedule->employees_count }}</span>
                                </td>
                                <td>
                                    <a href="#edit{{ $schedule->id }}" data-toggle="modal" class="btn btn-outline-secondary btn-sm" aria-label="Edit {{ $schedule->slug }}" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="#delete{{ $schedule->id }}" data-toggle="modal" class="btn btn-outline-danger btn-sm" aria-label="Delete {{ $schedule->slug }}" title="Delete">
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

@foreach ($schedules as $schedule)
    @include('includes.edit_delete_schedule')
@endforeach

@include('includes.add_schedule')
@endsection

