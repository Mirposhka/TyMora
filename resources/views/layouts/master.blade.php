<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Tymora DTR')</title>
    <meta name="description" content="Tymora Daily Time Record and Attendance Management" />
    @include('layouts.head')
</head>
<body>
    <div id="wrapper">
        @include('layouts.header')
        @include('layouts.sidebar')
        <div class="content-page">
            <main class="content">
                <div class="container-fluid">
                    @include('layouts.settings')
                    @include('includes.messages')
                    @yield('content')
                </div>
            </main>
        </div>
        @include('layouts.footer')
        @include('layouts.footer-script')
    </div>

    <div class="modal fade tymora-no-print" id="adminPasswordModal" tabindex="-1" role="dialog" aria-labelledby="adminPasswordTitle" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="adminPasswordTitle">Change Admin Password</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <form method="POST" action="{{ route('admin.password') }}" data-loading-text="Updating...">
                    @csrf
                    <div class="modal-body text-left">
                        <div class="form-group">
                            <label for="admin_current_password">Current Password</label>
                            <input type="password" class="form-control" id="admin_current_password" name="current_password" autocomplete="current-password" required>
                        </div>
                        <div class="form-group">
                            <label for="admin_new_password">New Password <small class="text-muted">(min 8 characters)</small></label>
                            <input type="password" class="form-control" id="admin_new_password" name="password" minlength="8" autocomplete="new-password" required>
                        </div>
                        <div class="form-group mb-0">
                            <label for="admin_new_password_confirmation">Confirm New Password</label>
                            <input type="password" class="form-control" id="admin_new_password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('includes.flash')
</body>
</html>
