// Expose coreui as bootstrap fallback for any code or plugins expecting bootstrap
if (typeof window !== 'undefined' && window.coreui && !window.bootstrap) {
    window.bootstrap = window.coreui;
}

// Global bridge for Bootstrap modal data-attributes with CoreUI
$(document).on('click', '[data-bs-toggle="modal"]', function (e) {
    var target = $(this).attr('data-bs-target') || $(this).attr('href');
    if (target && window.coreui && window.coreui.Modal) {
        var modalEl = document.querySelector(target);
        if (modalEl) {
            e.preventDefault();
            var modal = coreui.Modal.getOrCreateInstance(modalEl);
            modal.show();
        }
    }
});

$(document).on('click', '[data-bs-dismiss="modal"]', function (e) {
    var modalEl = $(this).closest('.modal')[0];
    if (modalEl && window.coreui && window.coreui.Modal) {
        e.preventDefault();
        var modal = coreui.Modal.getInstance(modalEl) || coreui.Modal.getOrCreateInstance(modalEl);
        modal.hide();
    }
});

$(function () {
    const $header = $('header.header');
    if (!$header.length) return;

    $(document).on('scroll', function () {
        $header.toggleClass('shadow-sm', $(document).scrollTop() > 0);
    });

    // Keep active menu item and its parent group open and highlighted
    function syncActiveSidebar() {
        const $sb = $('#sidebar');
        if (!$sb.length) return;

        // Find active links in sidebar
        $sb.find('.nav-link.active').each(function () {
            const $link = $(this);
            // Open parent nav-group(s)
            $link.parents('.nav-group').each(function () {
                const $group = $(this);
                $group.addClass('show');
                $group.children('.nav-group-toggle')
                    .addClass('active')
                    .attr('aria-expanded', 'true');
            });
        });
    }

    syncActiveSidebar();
    setTimeout(syncActiveSidebar, 50);
    setTimeout(syncActiveSidebar, 200);

    $(window).on('load', function () {
        syncActiveSidebar();
        setTimeout(syncActiveSidebar, 50);
    });
});
