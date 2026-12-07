@extends('layouts.master')

@section('breadcrumb')
<div class="col-md-6">
    <h4 class="page-title">Add Biometric Device</h4>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('finger_device.index') }}">Biometric Devices</a></li>
        <li class="breadcrumb-item active">Add</li>
    </ol>
</div>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('finger_device.store') }}" data-loading-text="Connecting...">
            @csrf

            <div class="form-group">
                <label for="device_name">Device Name</label>
                <input class="form-control @error('name') is-invalid @enderror" type="text"
                       name="name" id="device_name" value="{{ old('name') }}" placeholder="e.g. Main Lobby Scanner" required>
                @error('name')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="device_ip">IPv4 Address</label>
                <input class="form-control @error('ip') is-invalid @enderror" type="text"
                       name="ip" id="device_ip" value="{{ old('ip') }}" placeholder="e.g. 192.168.1.201" required>
                @error('ip')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="mt-4">
                <button class="btn btn-primary" type="submit">
                    <i class="fas fa-check mr-1"></i> Connect &amp; Save
                </button>
                <a href="{{ route('finger_device.index') }}" class="btn btn-outline-secondary ml-2">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection


