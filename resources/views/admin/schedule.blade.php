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
@if ($schedules->isNotEmpty())
<div class="tymora-summary-bar">
    <div class="tymora-summary-chip">
        <i class="fas fa-layer-group text-muted"></i>
        <span>Active Shifts</span>
        <strong>{{ $schedules->count() }}</strong>
    </div>
    <div class="tymora-summary-chip">
        <i class="fas fa-users text-muted"></i>
        <span>Assigned Staff</span>
        <strong>{{ $schedules->sum('employees_count') }}</strong>
    </div>
    <div class="tymora-summary-chip">
        <i class="fas fa-hourglass-half text-muted"></i>
        <span>Avg Grace Buffer</span>
        <strong>{{ round($schedules->avg('grace_minutes')) }}m</strong>
    </div>
</div>
@endif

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
                <table id="datatable-buttons" class="table table-hover tymora-table dt-responsive nowrap tymora-tabular" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Shift</th>
                            <th>Shift Hours</th>
                            <th>Duration</th>
                            <th>Grace</th>
                            <th>Assigned Staff</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($schedules as $schedule)
                            @php
                                $inCarbon = \Carbon\Carbon::parse('2026-01-01 ' . $schedule->time_in);
                                $outCarbon = \Carbon\Carbon::parse('2026-01-01 ' . $schedule->time_out);
                                $isOvernight = $outCarbon->lt($inCarbon);
                                if ($isOvernight) {
                                    $outCarbon->addDay();
                                }
                                $mins = $inCarbon->diffInMinutes($outCarbon);
                                $displayTitle = ucwords(str_replace(['-', '_'], ' ', $schedule->slug));
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="tymora-stat-icon mr-2" style="width: 32px; height: 32px; font-size: 13px;">
                                            <i class="fas {{ $isOvernight ? 'fa-moon' : 'fa-sun' }}"></i>
                                        </span>
                                        <div>
                                            <div class="font-weight-medium text-dark">
                                                {{ $displayTitle }}
                                                @if ($isOvernight)
                                                    <span class="badge badge-soft-neutral ml-1">Overnight</span>
                                                @endif
                                            </div>
                                            <small class="text-muted"><code>{{ $schedule->slug }}</code></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="font-weight-medium">{{ substr($schedule->time_in, 0, 5) }}</span>
                                    <span class="text-muted mx-1">&rarr;</span>
                                    <span class="font-weight-medium">{{ substr($schedule->time_out, 0, 5) }}</span>
                                </td>
                                <td class="text-muted">{{ \App\Http\Controllers\CheckController::formatMinutes($mins) }}</td>
                                <td>
                                    @if ((int) $schedule->grace_minutes > 0)
                                        <span class="badge badge-soft-primary">{{ (int) $schedule->grace_minutes }}m</span>
                                    @else
                                        <span class="text-muted">0m</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-soft-neutral">{{ $schedule->employees_count }} staff</span>
                                </td>
                                <td class="text-right">
                                    <a href="#edit{{ $schedule->id }}" data-toggle="modal" class="btn btn-outline-secondary btn-sm" aria-label="Edit {{ $schedule->slug }}" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="#delete{{ $schedule->id }}" data-toggle="modal" class="btn btn-outline-danger btn-sm ml-1" aria-label="Delete {{ $schedule->slug }}" title="Delete">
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

