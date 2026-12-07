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
                <table id="datatable-buttons" class="table table-hover table-bordered dt-responsive nowrap" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>IP Address</th>
                            <th>Serial Number</th>
                            <th>Device Sync</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($devices as $finger_device)
                            <tr>
                                <td>{{ $finger_device->id }}</td>
                                <td class="font-weight-medium text-dark">{{ $finger_device->name }}</td>
                                <td><code>{{ $finger_device->ip }}</code></td>
                                <td><code>{{ $finger_device->serialNumber }}</code></td>
                                <td>
                                    <form method="POST" action="{{ route('finger_device.add.employee', $finger_device->id) }}" class="d-inline" data-loading-text="Pushing...">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary" title="Push employees to device">
                                            <i class="fas fa-user-plus mr-1"></i> Push Staff
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('finger_device.get.attendance', $finger_device->id) }}" class="d-inline" data-loading-text="Syncing...">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Import attendance logs from device">
                                            <i class="fas fa-sync-alt mr-1"></i> Sync Logs
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('finger_device.clear.attendance', $finger_device->id) }}" class="d-inline"
                                          onsubmit="return confirm('Clear all attendance logs stored on {{ addslashes($finger_device->name) }}?');"
                                          data-loading-text="Clearing...">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="Clear device attendance memory">
                                            <i class="fas fa-eraser mr-1"></i> Clear
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('finger_device.show', $finger_device->id) }}" aria-label="View {{ $finger_device->name }}" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('finger_device.edit', $finger_device->id) }}" aria-label="Edit {{ $finger_device->name }}" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('finger_device.destroy', $finger_device->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete biometric device {{ addslashes($finger_device->name) }}?');"
                                          data-loading-text="Deleting...">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete {{ $finger_device->name }}" title="Delete">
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


