<?php
require_once __DIR__ . '/../auth/check_role.php';
require_role('admin');
$pageTitle = 'Academic Sessions';
require_once __DIR__ . '/header.php';
?>
<div class="container-fluid py-4">
    <h2>Academic Session Management</h2>
    <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#sessionModal" onclick="sessionFormReset()">Add Session</button>
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <label class="small text-muted me-1">Search</label>
                    <input type="text" id="sessionSearch" class="form-control form-control-sm d-inline-block" style="width:260px" placeholder="Search by session name" autocomplete="new-password">
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-management" id="sessionTable">
                    <thead><tr><th>Name</th><th>Start</th><th>End</th><th>Actions</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2" id="sessionPager">
                <div>
                    <label class="small text-muted me-1">Show</label>
                    <select id="sessionPageSize" class="form-select form-select-sm d-inline-block" style="width:auto">
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="75">75</option>
                        <option value="100">100</option>
                    </select>
                    <span class="small text-muted ms-1">rows</span>
                </div>
                <div class="small text-muted" id="sessionPageInfo"></div>
                <div>
                    <button type="button" class="btn btn-sm btn-outline-secondary me-1" id="sessionPrev">Previous</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="sessionNext">Next</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="sessionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="sessionModalTitle">Add Session</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" id="sessionId">
                <div class="mb-2"><label class="form-label">Name</label><input type="text" id="sessionName" class="form-control" maxlength="64" required><div class="field-error text-danger small" style="display:none"></div></div>
                <div class="mb-2"><label class="form-label">Start Date</label><input type="date" id="sessionStart" class="form-control" required></div>
                <div class="mb-2"><label class="form-label">End Date</label><input type="date" id="sessionEnd" class="form-control" required></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="sessionSaveBtn">Save</button>
            </div>
        </div>
    </div>
</div>

<script>
if (typeof base === 'undefined' || !base) base = '../';
var sessionPage = 1;
var sessionPageSize = 25;
var sessionTotal = 0;
var sessionSearchTerm = '';
var sessionSearchTimer = null;
function refreshSessionPager() {
    var $info = $('#sessionPageInfo');
    if (!sessionTotal) {
        $info.text('No sessions found (Rows: 0 / 0)');
        $('#sessionPrev').prop('disabled', true);
        $('#sessionNext').prop('disabled', true);
        return;
    }
    var start = (sessionPage - 1) * sessionPageSize + 1;
    var end = Math.min(sessionTotal, sessionPage * sessionPageSize);
    var totalPages = Math.max(1, Math.ceil(sessionTotal / sessionPageSize));
    var shown = end - start + 1;
    $info.text('Showing ' + start + '–' + end + ' of ' + sessionTotal + ' (Page ' + sessionPage + ' of ' + totalPages + ', Rows: ' + shown + ' / ' + sessionTotal + ')');
    $('#sessionPrev').prop('disabled', sessionPage <= 1);
    $('#sessionNext').prop('disabled', sessionPage >= totalPages);
}
function loadSessions() {
    $.get(base + 'actions/sessions.php', {
        paged: 1,
        page: sessionPage,
        page_size: sessionPageSize,
        q: sessionSearchTerm
    }).done(function(data) {
        var $tb = $('#sessionTable tbody').empty();
        if (!data || data.success === false) {
            var msg = (data && data.message) || 'Could not load sessions.';
            $tb.append($('<tr><td colspan="4" class="text-danger"></td></tr>').find('td').text(msg).end());
            sessionTotal = 0;
            refreshSessionPager();
            return;
        }
        var list = Array.isArray(data.items) ? data.items : [];
        sessionTotal = data.total || 0;
        if (list.length === 0) {
            $tb.append($('<tr><td colspan="4" class="text-muted">No sessions yet. Add a session or run the seed script (e.g. window_runseed.bat) to load sample data.</td></tr>'));
        } else {
            list.forEach(function(s) {
                $tb.append($('<tr>').append(
                    $('<td>').text(s.name),
                    $('<td>').text(s.start_date),
                    $('<td>').text(s.end_date),
                    $('<td>').html('<button class="btn btn-sm btn-warning me-1 edit-session" data-id="'+s.id+'">Edit</button><button class="btn btn-sm btn-danger delete-session" data-id="'+s.id+'">Delete</button>')
                ));
            });
        }
        refreshSessionPager();
    }).fail(function(xhr) {
        $('#sessionTable tbody').html('<tr><td colspan="4" class="text-danger">Failed to load sessions. Check console. Log in as admin if needed.</td></tr>');
        showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to load sessions.');
        sessionTotal = 0;
        refreshSessionPager();
    });
}
$('#sessionPageSize').on('change', function() {
    sessionPageSize = parseInt($(this).val(), 10) || 25;
    sessionPage = 1;
    loadSessions();
});
$('#sessionPrev').on('click', function() {
    if (sessionPage > 1) {
        sessionPage--;
        loadSessions();
    }
});
$('#sessionNext').on('click', function() {
    sessionPage++;
    loadSessions();
});
$('#sessionSearch').on('input', function() {
    var val = $(this).val() || '';
    sessionSearchTerm = val;
    if (sessionSearchTimer) clearTimeout(sessionSearchTimer);
    sessionSearchTimer = setTimeout(function() {
        sessionPage = 1;
        loadSessions();
    }, 300);
});
function sessionFormReset() {
    $('#sessionModalTitle').text('Add Session');
    $('#sessionId').val(''); $('#sessionName').val(''); $('#sessionStart').val(''); $('#sessionEnd').val('');
}
$('#sessionSaveBtn').on('click', function() {
    var id = $('#sessionId').val();
    var name = ($('#sessionName').val() || '').trim();
    Validation.clearFieldErrors('#sessionModal');
    if (!name || !$('#sessionStart').val() || !$('#sessionEnd').val()) { showToast('error', 'Please enter session name, start date and end date.'); return; }
    var err = Validation.validateMaxLength(name, Validation.LIMITS.sessionName, 'Session name');
    if (err) { Validation.showFieldError('#sessionName', err); showToast('error', err); return; }
    var data = { name: name, start_date: $('#sessionStart').val(), end_date: $('#sessionEnd').val() };
    var url = base + 'actions/sessions.php';
    if (id) { data.id = id; $.ajax({ url: url, method: 'PUT', contentType: 'application/json', data: JSON.stringify(data) }).done(function(r) { if (r.success) { $('#sessionModal').modal('hide'); loadSessions(); showToast('success', r.message || 'Saved.'); } else showToast('error', r.message); }).fail(function(x) { showToast('error', (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.'); }); }
    else { $.post(url, data).done(function(r) { if (r.success) { $('#sessionModal').modal('hide'); loadSessions(); showToast('success', r.message || 'Session created.'); } else showToast('error', r.message); }).fail(function(x) { showToast('error', (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.'); }); }
});
$(document).on('click', '.edit-session', function() {
    var id = $(this).data('id');
    $.get(base + 'actions/sessions.php', { id: id }).done(function(s) {
        if (!s || !s.id) return;
        $('#sessionModalTitle').text('Edit Session');
        $('#sessionId').val(s.id); $('#sessionName').val(s.name); $('#sessionStart').val(s.start_date); $('#sessionEnd').val(s.end_date);
        $('#sessionModal').modal('show');
    });
});
$(document).on('click', '.delete-session', function() {
    if (!confirm('Delete this session?')) return;
    $.ajax({ url: base + 'actions/sessions.php', method: 'DELETE', contentType: 'application/json', data: JSON.stringify({ id: $(this).data('id') }) }).done(function(r) { if (r.success) { if (sessionPage > 1 && (sessionPage - 1) * sessionPageSize >= (sessionTotal - 1)) { sessionPage--; } loadSessions(); showToast('success', r.message || 'Session deleted.'); } else showToast('error', r.message); }).fail(function(x) { showToast('error', (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.'); });
});
$(function() { loadSessions(); });
</script>
<?php require_once __DIR__ . '/footer.php'; ?>
