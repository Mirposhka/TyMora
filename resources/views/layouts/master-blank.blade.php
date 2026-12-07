<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Tymora DTR')</title>
    <meta name="description" content="Tymora Daily Time Record and Attendance Management" />
    @include('layouts.head')
</head>
<body class="pb-0 tymora-auth-body">
    @yield('content')
    @include('layouts.footer-script')
    @include('includes.flash')
</body>
</html>
