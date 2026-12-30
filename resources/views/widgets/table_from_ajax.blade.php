@includeWhen(!empty($widget['wrapper']), backpack_view('widgets.inc.wrapper_start'))
<div class="{{ $widget['class'] ?? 'card' }}">
    @if (isset($widget['content']['header']))
        <div class="card-header">
            <div class="card-title mb-0">{!! $widget['content']['header'] !!}</div>
        </div>
    @endif
    <div class="card-body table-responsive">
        <table class="table table-bordered table-striped table-hover table_from_ajax_table mb-0">
            <thead class="table_from_ajax_head"></thead>
            <tbody class="table_from_ajax_body"></tbody>
            <tfoot class="table_from_ajax_foot"></tfoot>
        </table>
    </div>
</div>

@includeWhen(!empty($widget['wrapper']), backpack_view('widgets.inc.wrapper_end'))

@push('after_scripts')
    <script>
        jQuery(document).ready(function ($) {
            var url = '{{ $widget['url'] ?? '' }}';
            var $table = $('.table_from_ajax_table');
            var $preloader = null;
            if (url.length > 0) {
                $.ajax({
                    url: url,
                    type: 'GET',
                    dataType: 'json',
                    data: @json(request()->query()),
                    beforeSend: () => {
                        $preloader = $('<div class="table_from_ajax_preloader">')
                            .css({
                                'position': 'absolute',
                                'inset': '0',
                                'z-index': '10',
                                'display': 'flex',
                                'padding': '30px',
                                'align-items': 'center',
                                'justify-content': 'center',
                                'background': 'rgba(255, 255, 255, 0.75)',
                                'font-weight': 'bold',
                                'color': '#6c757d'
                            })
                            .text('Loading ...');
                        $table.closest('.card-body')
                            .css('position', 'relative')
                            .append($preloader);
                    },
                    success: function (response) {
                        $preloader.remove();
                        var $head = $table.find('.table_from_ajax_head');
                        var $body = $table.find('.table_from_ajax_body');
                        var $foot = $table.find('.table_from_ajax_foot');

                        if (response.header && response.header.length) {
                            var $tr = $('<tr>');
                            $.each(response.header, function (i, header) {
                                $tr.append($('<th>').text(header.title || header));
                            });
                            $head.append($tr);
                        }

                        if (response.data && response.data.length) {
                            $.each(response.data, function (i, row) {
                                var $tr = $('<tr>');
                                $.each(row, function (key, cell) {
                                    var $td = $('<td>');

                                    if (cell !== null && typeof cell === 'object') {
                                        $td.text(cell.value || '');
                                        if (cell.class) {
                                            $td.addClass(cell.class);
                                        }
                                        if (cell.style) {
                                            $td.attr('style', cell.style);
                                        }
                                    } else {
                                        $td.text(cell);
                                    }

                                    $tr.append($td);
                                });
                                $body.append($tr);
                            });
                        }

                        if (response.footer && response.footer.length) {
                            var $tr = $('<tr>');
                            $.each(response.footer, function (i, cell) {
                                var $td = $('<td>').text(cell.value || cell);
                                if (cell !== null && typeof cell === 'object' && cell.class) {
                                    $td.addClass(cell.class);
                                }
                                $tr.append($td);
                            });
                            $foot.append($tr);
                        }
                    },
                    error: function () {
                        $preloader.remove();
                        $('.table_from_ajax_body').append(
                            $('<tr>').append($('<td colspan="100%" class="text-danger">').text('Failed to load table data.'))
                        );
                    }
                });
            } else {
                alert("Widget Ajax Table URL is missing");
            }
        });
    </script>
@endpush
