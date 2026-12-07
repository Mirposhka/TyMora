@extends('layouts.master')

@section('breadcrumb')
<div class="col-md-6">
    <h4 class="page-title">Edit Biometric Device</h4>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('finger_device.index') }}">Biometric Devices</a></li>
        <li class="breadcrumb-item active">Edit</li>
    </ol>
</div>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('finger_device.update', $fingerDevice->id) }}" data-loading-text="Updating...">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="device_name">Device Name</label>
                <input class="form-control @error('name') is-invalid @enderror" type="text"
                       name="name" id="device_name" value="{{ old('name', $fingerDevice->name) }}" required>
                @error('name')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="device_ip">IPv4 Address</label>
                <input class="form-control @error('ip') is-invalid @enderror" type="text"
                       name="ip" id="device_ip" value="{{ old('ip', $fingerDevice->ip) }}" required>
                @error('ip')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="serialNumber">Serial Number</label>
                <input class="form-control @error('serialNumber') is-invalid @enderror" type="text"
                       name="serialNumber" id="serialNumber" value="{{ old('serialNumber', $fingerDevice->serialNumber) }}" required>
                @error('serialNumber')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="mt-4">
                <button class="btn btn-primary" type="submit">
                    <i class="fas fa-check mr-1"></i> Update Device
                </button>
                <a href="{{ route('finger_device.index') }}" class="btn btn-outline-secondary ml-2">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection


