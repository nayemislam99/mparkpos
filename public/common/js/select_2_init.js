/**
 * Micro POS Global Select2 Engine
 * Automatically binds all selects with Bootstrap 5 theme, modal parent support, and dark mode.
 */
(function($) {
    'use strict';

    function initSelect2(scope) {
        var $scope = scope ? $(scope) : $(document);

        // Find candidate selects:
        // Exclude pagination size dropdowns (.per-page / [name="per_page"] / .dt-length-select / .dataTables_length select / .no-select2)
        var $selects = $scope.find('select.select2, select[data-control="select2"], select.form-select')
            .not('.no-select2')
            .not('[name="per_page"]')
            .not('.dt-length-select')
            .not('.dataTables_length select')
            .not('.select2-hidden-accessible');

        $selects.each(function() {
            var $el = $(this);

            // Handle modals: Set dropdownParent so Select2 dropdown renders inside modal and is interactive
            var $modal = $el.closest('.modal');
            var dropdownParent = $modal.length > 0 ? $modal : null;

            var placeholder = $el.data('placeholder') || $el.find('option[value=""]').first().text() || null;
            var allowClear = $el.data('allow-clear') !== undefined ? Boolean($el.data('allow-clear')) : (placeholder && placeholder !== '' ? true : false);

            var config = {
                theme: 'bootstrap-5',
                width: $el.data('width') || '100%',
                dropdownParent: dropdownParent,
                placeholder: placeholder,
                allowClear: allowClear
            };

            // Custom search threshold if defined
            if ($el.data('minimum-results-for-search') !== undefined) {
                config.minimumResultsForSearch = parseInt($el.data('minimum-results-for-search'), 10);
            }

            try {
                $el.select2(config);
            } catch (err) {
                console.warn('Select2 initialization notice:', err);
            }
        });
    }

    $(document).ready(function() {
        initSelect2();

        // Auto initialize on CoreUI and Bootstrap modal open
        $(document).on('shown.bs.modal shown.coreui.modal', function(e) {
            initSelect2(e.target);
        });

        // Fix focus inside modals for Select2 search input
        $(document).on('select2:open', function() {
            var searchFields = document.querySelectorAll('.select2-container--open .select2-search__field');
            if (searchFields.length > 0) {
                searchFields[searchFields.length - 1].focus();
            }
        });

        // Re-initialize on DataTables redraw or dynamic events
        $(document).on('draw.dt ajaxComplete', function() {
            initSelect2();
        });
    });

    window.initSelect2 = initSelect2;

})(jQuery);
