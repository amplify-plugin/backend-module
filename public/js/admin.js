/**
 * This file hold all js that will load on admin panel
 */

const dataTablePaginator = setInterval(() => {
    const $select = $('select#dt-length-0');
    if ($select.length) {
        if (!$select.hasClass('form-control')) {
            $select.addClass('form-control');
        }
        clearInterval(dataTablePaginator);
    }
}, 50);

$(document).ready(() => {
    $(document).on('hide.bs.dropdown', 'li[filter-type="select2_ajax"]', function (e) {
        var clickTarget = e.clickEvent && e.clickEvent.target;
        if (clickTarget && $(clickTarget).closest('.dropdown-menu.ajax-select').length) {
            e.preventDefault();
        }
    });
})
