(function ($) {
    'use strict';

    if (!$) return;

    // Salin tanggal awal ke tanggal akhir pada seluruh filter rentang tanggal.
    $(document).on('click', '.js-date-range-copy', function (event) {
        event.preventDefault();
        var $button = $(this);
        var sourceSelector = $button.attr('data-date-source');
        var targetSelector = $button.attr('data-date-target');
        if (!sourceSelector || !targetSelector) return;

        var dateValue = $(sourceSelector).val();
        if (!dateValue) return;

        $(targetSelector).val(dateValue).trigger('change');
    });
})(window.jQuery);
