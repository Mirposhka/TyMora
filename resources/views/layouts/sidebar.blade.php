<div class="left side-menu tymora-no-print">
    <div class="tymora-sidebar-scroll" id="remove-scroll">
        <nav id="sidebar-menu" aria-label="Main navigation">
            <ul class="metismenu" id="side-menu">
                <li class="menu-title">Overview</li>
                <li>
                    <a href="{{ route('admin') }}" class="{{ request()->is('admin') || request()->is('admin/*') ? 'mm-active' : '' }}">
                        <i class="fas fa-th-large"></i> <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('employees.index') }}" class="{{ request()->is('employees') || request()->is('employees/*') ? 'mm-active' : '' }}">
                        <i class="fas fa-users"></i> <span>Employees</span>
                    </a>
                </li>

                <li class="menu-title">Timekeeping</li>
                <li>
                    <a href="{{ route('schedule.index') }}" class="{{ request()->is('schedule') || request()->is('schedule/*') ? 'mm-active' : '' }}">
                        <i class="fas fa-clock"></i> <span>Schedules</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('check') }}" class="{{ request()->is('check') || request()->is('check/*') ? 'mm-active' : '' }}">
                        <i class="fas fa-check-square"></i> <span>Attendance Sheet</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('sheet-report') }}" class="{{ request()->is('sheet-report') || request()->is('sheet-report/*') ? 'mm-active' : '' }}">
                        <i class="fas fa-file-alt"></i> <span>Sheet Report</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('attendance') }}" class="{{ request()->is('attendance') || request()->is('attendance/*') ? 'mm-active' : '' }}">
                        <i class="fas fa-calendar-check"></i> <span>Attendance Logs</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('requests.index') }}" class="{{ request()->is('requests') || request()->is('requests/*') ? 'mm-active' : '' }}">
                        <i class="fas fa-inbox"></i> <span>Requests</span>
                        @if (!empty($pendingRequestsCount))
                            <span class="badge badge-warning float-right">{{ $pendingRequestsCount }}</span>
                        @endif
                    </a>
                </li>

                <li class="menu-title">Hardware</li>
                <li>
                    <a href="{{ route('finger_device.index') }}" class="{{ request()->is('finger_device') || request()->is('finger_device/*') ? 'mm-active' : '' }}">
                        <i class="fas fa-fingerprint"></i> <span>Biometric Devices</span>
                    </a>
                </li>
            </ul>
        </nav>
        <div class="clearfix"></div>
    </div>
</div>

