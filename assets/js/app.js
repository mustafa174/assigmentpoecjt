/**
 * Timetable Management System - Global JS
 * All API errors should return { success: false, message: "..." } - show as toast
 */
function showToast(type, message) {
    type = type || 'info';
    var bg = type === 'success' ? 'bg-success' : type === 'error' ? 'bg-danger' : type === 'warning' ? 'bg-warning' : 'bg-secondary';
    var icon = type === 'success' ? '✓' : type === 'error' ? '!' : type === 'warning' ? '⚠' : 'ℹ';
    var $container = $('#toastContainer');
    if (!$container.length) $container = $('<div class="toast-container position-fixed top-0 end-0 p-3" id="toastContainer" style="z-index: 9999;"></div>').appendTo('body');
    var $toast = $('<div class="toast align-items-center text-white border-0 ' + bg + '" role="alert"><div class="d-flex"><div class="toast-body">' + icon + ' ' + escapeHtml(message) + '</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div></div>');
    $container.append($toast);
    var toast = new bootstrap.Toast($toast[0], { delay: 4500 });
    $toast.on('hidden.bs.toast', function() { $toast.remove(); });
    toast.show();
}
function escapeHtml(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }

$(document).ready(function() {
    $.ajaxSetup({
        dataType: 'json',
        error: function(xhr, status, err) {
            console.error('AJAX Error:', status, err);
            // Don't show toast here - let each request's .fail() show it to avoid duplicate toasts
        }
    });
});

$(document).on('click', '.pw-toggle-btn', function() {
    var $btn = $(this), $input = $btn.closest('.input-group').find('input');
    if (!$input.length) return;
    if ($input.attr('type') === 'password') {
        $input.attr('type', 'text');
        $btn.attr('aria-label', 'Hide password').attr('title', 'Hide password').find('i').removeClass('bi-eye').addClass('bi-eye-slash');
    } else {
        $input.attr('type', 'password');
        $btn.attr('aria-label', 'Show password').attr('title', 'Show password').find('i').removeClass('bi-eye-slash').addClass('bi-eye');
    }
});
