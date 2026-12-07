@if (session()->has('flash_message'))
<script>
    if (typeof swal === 'function') {
        swal({
            title: @json(session('flash_message.title')),
            text: @json(session('flash_message.message')),
            icon: @json(session('flash_message.level')),
            button: true,
            timer: 3000
        });
    }
</script>
@endif

@if (session()->has('flash_message_overlay'))
<script>
    if (typeof swal === 'function') {
        swal({
            title: @json(session('flash_message_overlay.title')),
            text: @json(session('flash_message_overlay.message')),
            icon: @json(session('flash_message_overlay.level')),
            button: 'Okay'
        });
    }
</script>
@endif
