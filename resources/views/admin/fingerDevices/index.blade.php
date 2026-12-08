@extends('layouts.master')

@section('breadcrumb')
<div class="col-md-6">
    <h4 class="page-title">Biometric Devices</h4>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Biometric Devices</li>
    </ol>
</div>
@endsection

@section('button')
<a class="btn btn-primary btn-sm" href="{{ route('finger_device.create') }}">
    <i class="fas fa-plus mr-1"></i> Add Device
</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        @if ($devices->isEmpty())
            <div class="tymora-empty">
                <i class="fas fa-fingerprint"></i>
                <h5>No biometric devices registered</h5>
                <p>Connect a ZKTeco device by IP address to push employees and import attendance logs.</p>
                <a class="btn btn-primary btn-sm" href="{{ route('finger_device.create') }}">
                    <i class="fas fa-plus mr-1"></i> Add Device
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table id="datatable-buttons" class="table table-hover tymora-table dt-responsive nowrap tymora-tabular" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Device</th>
                            <th>IP Address</th>
                            <th>Serial Number</th>
                            <th>Device Sync</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($devices as $finger_device)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="tymora-stat-icon mr-2" style="width: 32px; height: 32px; font-size: 14px;">
                                            <i class="fas fa-fingerprint"></i>
                                        </span>
                                        <div>
                                            <div class="font-weight-medium text-dark">{{ $finger_device->name }}</div>
                                            <small class="text-muted">ID #{{ $finger_device->id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td><code>{{ $finger_device->ip }}</code></td>
                                <td><code>{{ $finger_device->serialNumber }}</code></td>
                                <td>
                                    <form method="POST" action="{{ route('finger_device.add.employee', $finger_device->id) }}" class="d-inline" data-loading-text="Pushing...">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary mr-1" title="Push employees to device">
                                            <i class="fas fa-user-plus mr-1"></i> Push Staff
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('finger_device.get.attendance', $finger_device->id) }}" class="d-inline" data-loading-text="Syncing...">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success mr-1" title="Import attendance logs from device">
                                            <i class="fas fa-sync-alt mr-1"></i> Sync Logs
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('finger_device.clear.attendance', $finger_device->id) }}" class="d-inline"
                                          onsubmit="return confirm('Clear all attendance logs stored on {{ addslashes($finger_device->name) }}?');"
                                          data-loading-text="Clearing...">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary" title="Clear device attendance memory">
                                            <i class="fas fa-eraser mr-1"></i> Clear
                                        </button>
                                    </form>
                                </td>
                                <td class="text-right">
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('finger_device.show', $finger_device->id) }}" aria-label="View {{ $finger_device->name }}" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a class="btn btn-sm btn-outline-secondary ml-1" href="{{ route('finger_device.edit', $finger_device->id) }}" aria-label="Edit {{ $finger_device->name }}" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('finger_device.destroy', $finger_device->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete biometric device {{ addslashes($finger_device->name) }}?');"
                                          data-loading-text="Deleting...">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger ml-1" aria-label="Delete {{ $finger_device->name }}" title="Delete">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

@section('datatables', true)


