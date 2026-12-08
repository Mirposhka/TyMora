$(function () {
    if (!$.fn.DataTable) {
        return;
    }

    var commonOptions = {
        language: {
            search: '',
            searchPlaceholder: 'Search records...',
            info: 'Showing _START_–_END_ of _TOTAL_',
            paginate: {
                previous: 'Prev',
                next: 'Next'
            }
        }
    };

    if ($('#datatable').length) {
        $('#datatable').DataTable(commonOptions);
    }

    if ($('#datatable-buttons').length) {
        var table = $('#datatable-buttons').DataTable($.extend(true, {}, commonOptions, {
            lengthChange: false,
            buttons: [
                { extend: 'copy', className: 'btn btn-sm btn-outline-secondary' },
                { extend: 'excel', className: 'btn btn-sm btn-outline-secondary' },
                { extend: 'pdf', className: 'btn btn-sm btn-outline-secondary' },
                { extend: 'colvis', text: 'Columns', className: 'btn btn-sm btn-outline-secondary' }
            ]
        }));

        table.buttons().container()
            .appendTo('#datatable-buttons_wrapper .col-md-6:eq(0)');
    }
});

