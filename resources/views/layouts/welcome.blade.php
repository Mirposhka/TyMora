<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tymora DTR</title>
    <meta name="description" content="Tymora Daily Time Record" />
    @include('layouts.head')
    <link href="{{ asset('assets/css/attendanceFront.css') }}" rel="stylesheet" type="text/css" />
</head>
<body class="pb-0">
    @yield('content')
    @include('layouts.footer-script')
    @include('includes.flash')
    <script src="{{ asset('assets/js/attendanceFront.js') }}"></script>
</body>
</html>

