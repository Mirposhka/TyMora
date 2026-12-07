@extends('layouts.master')

@section('breadcrumb')
<div class="col-md-6">
    <h4 class="page-title">{{ $fingerDevice->name }}</h4>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('finger_device.index') }}">Biometric Devices</a></li>
        <li class="breadcrumb-item active">Details</li>
    </ol>
</div>
@endsection

@section('button')
<a class="btn btn-outline-secondary btn-sm mr-1" href="{{ route('finger_device.index') }}">
    <i class="fas fa-arrow-left mr-1"></i> Back
</a>
<a class="btn btn-primary btn-sm" href="{{ route('finger_device.edit', $fingerDevice->id) }}">
    <i class="fas fa-edit mr-1"></i> Edit
</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <table class="table table-bordered mb-0">
            <tbody>
                <tr>
                    <th style="width: 220px;">ID</th>
                    <td>{{ $fingerDevice->id }}</td>
                </tr>
                <tr>
                    <th>Name</th>
                    <td>{{ $fingerDevice->name }}</td>
                </tr>
                <tr>
                    <th>IP Address</th>
                    <td><code>{{ $fingerDevice->ip }}</code></td>
                </tr>
                <tr>
                    <th>Serial Number</th>
                    <td><code>{{ $fingerDevice->serialNumber }}</code></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection


