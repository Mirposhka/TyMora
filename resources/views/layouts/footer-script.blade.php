<script src="{{ asset('assets/js/jquery.min.js') }}"></script>
<script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/js/metisMenu.min.js') }}"></script>

@yield('script')

<script src="{{ asset('assets/js/app.js') }}"></script>
<script src="{{ asset('js/sweetalert.min.js') }}"></script>

@hasSection('datatables')
<script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('plugins/datatables/dataTables.bootstrap4.min.js') }}"></script>
<script src="{{ asset('plugins/datatables/dataTables.buttons.min.js') }}"></script>
<script src="{{ asset('plugins/datatables/buttons.bootstrap4.min.js') }}"></script>
<script src="{{ asset('plugins/datatables/jszip.min.js') }}"></script>
<script src="{{ asset('plugins/datatables/pdfmake.min.js') }}"></script>
<script src="{{ asset('plugins/datatables/vfs_fonts.js') }}"></script>
<script src="{{ asset('plugins/datatables/buttons.html5.min.js') }}"></script>
<script src="{{ asset('plugins/datatables/buttons.print.min.js') }}"></script>
<script src="{{ asset('plugins/datatables/buttons.colVis.min.js') }}"></script>
<script src="{{ asset('plugins/datatables/dataTables.responsive.min.js') }}"></script>
<script src="{{ asset('plugins/datatables/responsive.bootstrap4.min.js') }}"></script>
<script src="{{ asset('assets/pages/datatables.init.js') }}"></script>
@endif

<script>
    document.addEventListener('submit', function (event) {
        var form = event.target;
        var loadingText = form.getAttribute('data-loading-text');
        if (!loadingText) return;
        var btn = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
        if (!btn || btn.disabled) return;
        setTimeout(function () {
            btn.disabled = true;
            if (btn.tagName === 'BUTTON') {
                btn.textContent = loadingText;
            } else {
                btn.value = loadingText;
            }
        }, 0);
    });

    (function () {
        function syncIcons() {
            var dark = document.documentElement.getAttribute('data-theme') === 'dark';
            document.querySelectorAll('[data-tymora-theme-icon]').forEach(function (icon) {
                icon.classList.toggle('fa-sun', dark);
                icon.classList.toggle('fa-moon', !dark);
            });
        }
        syncIcons();
        document.querySelectorAll('[data-tymora-theme-toggle]').forEach(function (el) {
            el.addEventListener('click', function (e) {
                e.preventDefault();
                var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                if (next === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                } else {
                    document.documentElement.removeAttribute('data-theme');
                }
                try { localStorage.setItem('tymora_theme', next); } catch (err) {}
                syncIcons();
            });
        });
    })();
</script>

@yield('script-bottom')


