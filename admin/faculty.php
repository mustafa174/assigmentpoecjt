<?php
require_once __DIR__ . '/../auth/check_role.php';
require_role('admin');
$pageTitle = 'Faculty';
require_once __DIR__ . '/header.php';
?>
<div class="container-fluid py-4">
    <h2>Faculty Management</h2>
    <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#facultyModal" onclick="facultyFormReset()">Add Faculty</button>
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <label class="small text-muted me-1">Search</label>
                    <input type="text" id="facultySearch" name="q" class="form-control form-control-sm d-inline-block" style="width:260px" placeholder="Search by name or email" autocomplete="off" readonly data-noautofill>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-management" id="facultyTable">
                    <thead><tr><th>Name</th><th>Email</th><th>Department</th><th>Actions</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2" id="facultyPager">
                <div>
                    <label class="small text-muted me-1">Show</label>
                    <select id="facultyPageSize" class="form-select form-select-sm d-inline-block" style="width:auto">
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="75">75</option>
                        <option value="100">100</option>
                    </select>
                    <span class="small text-muted ms-1">rows</span>
                </div>
                <div class="small text-muted" id="facultyPageInfo"></div>
                <div>
                    <button type="button" class="btn btn-sm btn-outline-secondary me-1" id="facultyPrev">Previous</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="facultyNext">Next</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="facultyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="facultyModalTitle">Add Faculty</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" id="facultyId">
                <div class="mb-2"><label class="form-label">Full Name</label><input type="text" id="facultyName" class="form-control" maxlength="128" required><div class="field-error text-danger small" style="display:none"></div></div>
                <div class="mb-2"><label class="form-label">Email</label><input type="email" id="facultyEmail" class="form-control" maxlength="128" required><div class="field-error text-danger small" style="display:none"></div></div>
                <div class="mb-2"><label class="form-label">Password <small class="text-muted">(leave blank to keep)</small></label><div class="input-group"><input type="password" id="facultyPassword" class="form-control"><button class="btn btn-outline-secondary pw-toggle-btn" type="button" aria-label="Show password" title="Show password"><i class="bi bi-eye"></i></button></div></div>
                <div class="mb-2"><label class="form-label">Department</label><select id="facultyDepartmentId" class="form-select"><option value="">-- None --</option></select></div>
                <div class="mb-2"><label class="form-label">Availability notes</label><textarea id="facultyAvailability" class="form-control" rows="2" maxlength="300"></textarea><div class="field-error text-danger small" style="display:none"></div></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="facultySaveBtn">Save</button>
            </div>
        </div>
    </div>
</div>

<script>
function loadDepts() { $.get(base + 'actions/departments.php').done(function(list) { var $s = $('#facultyDepartmentId'); $s.find('option:not(:first)').remove(); (list||[]).forEach(function(d){ $s.append($('<option>').val(d.id).text(d.name)); }); }); }
var facultyPage = 1;
var facultyPageSize = 25;
var facultyTotal = 0;
var facultySearchTerm = '';
var facultySearchTimer = null;
function refreshFacultyPager() {
    var $info = $('#facultyPageInfo');
    if (!facultyTotal) {
        $info.text('No faculty found (Rows: 0 / 0)');
        $('#facultyPrev').prop('disabled', true);
        $('#facultyNext').prop('disabled', true);
        return;
    }
    var start = (facultyPage - 1) * facultyPageSize + 1;
    var end = Math.min(facultyTotal, facultyPage * facultyPageSize);
    var totalPages = Math.max(1, Math.ceil(facultyTotal / facultyPageSize));
    var shown = end - start + 1;
    $info.text('Showing ' + start + '–' + end + ' of ' + facultyTotal + ' (Page ' + facultyPage + ' of ' + totalPages + ', Rows: ' + shown + ' / ' + facultyTotal + ')');
    $('#facultyPrev').prop('disabled', facultyPage <= 1);
    $('#facultyNext').prop('disabled', facultyPage >= totalPages);
}
function loadFaculty() {
    $.get(base + 'actions/faculty.php', {
        paged: 1,
        page: facultyPage,
        page_size: facultyPageSize,
        q: facultySearchTerm
    }).done(function(resp) {
        var $tb = $('#facultyTable tbody').empty();
        if (!resp || resp.success === false) {
            var msg = (resp && resp.message) || 'Could not load faculty.';
            $tb.append($('<tr><td colspan="4" class="text-danger"></td></tr>').find('td').text(msg).end());
            facultyTotal = 0;
            refreshFacultyPager();
            return;
        }
        var list = resp.items || [];
        facultyTotal = resp.total || 0;
        if (!list.length) {
            $tb.append($('<tr><td colspan="4" class="text-muted">No faculty found.</td></tr>'));
        } else {
            (list || []).forEach(function(f) {
                $tb.append($('<tr>').append(
                    $('<td>').text(f.full_name),
                    $('<td>').text(f.email),
                    $('<td>').text(f.department_name || '-'),
                    $('<td>').html('<button class="btn btn-sm btn-warning me-1 edit-faculty" data-id="'+f.id+'">Edit</button><button class="btn btn-sm btn-danger delete-faculty" data-id="'+f.id+'">Delete</button>')
                ));
            });
        }
        refreshFacultyPager();
    }).fail(function() {
        var $tb = $('#facultyTable tbody').empty();
        $tb.append($('<tr><td colspan="4" class="text-danger">Failed to load faculty.</td></tr>'));
        facultyTotal = 0;
        refreshFacultyPager();
    });
}
$('#facultyPageSize').on('change', function() {
    facultyPageSize = parseInt($(this).val(), 10) || 25;
    facultyPage = 1;
    loadFaculty();
});
$('#facultyPrev').on('click', function() {
    if (facultyPage > 1) {
        facultyPage--;
        loadFaculty();
    }
});
$('#facultyNext').on('click', function() {
    facultyPage++;
    loadFaculty();
});
$('#facultySearch').one('focus', function() { this.removeAttribute('readonly'); });
$('#facultySearch').on('input', function() {
    var val = $(this).val() || '';
    facultySearchTerm = val;
    if (facultySearchTimer) clearTimeout(facultySearchTimer);
    facultySearchTimer = setTimeout(function() {
        facultyPage = 1;
        loadFaculty();
    }, 300);
});
function facultyFormReset() {
    $('#facultyModalTitle').text('Add Faculty');
    $('#facultyId').val(''); $('#facultyName').val(''); $('#facultyEmail').val(''); $('#facultyPassword').val(''); $('#facultyAvailability').val(''); $('#facultyDepartmentId').val('');
}
$('#facultySaveBtn').on('click', function() {
    var id = $('#facultyId').val();
    var email = ($('#facultyEmail').val() || '').trim(), full_name = ($('#facultyName').val() || '').trim(), availability_notes = ($('#facultyAvailability').val() || '').trim();
    Validation.clearFieldErrors('#facultyModal');
    if (!email || !full_name) { showToast('error', 'Please enter email and full name.'); return; }
    var err = Validation.validateMaxLength(email, Validation.LIMITS.email, 'Email');
    if (err) { Validation.showFieldError('#facultyEmail', err); showToast('error', err); return; }
    err = Validation.validateMaxLength(full_name, Validation.LIMITS.fullName, 'Full name');
    if (err) { Validation.showFieldError('#facultyName', err); showToast('error', err); return; }
    err = Validation.validateMaxLength(availability_notes, Validation.LIMITS.notes, 'Availability notes');
    if (err) { Validation.showFieldError('#facultyAvailability', err); showToast('error', err); return; }
    var data = { email: email, full_name: full_name, department_id: $('#facultyDepartmentId').val() || null, availability_notes: availability_notes };
    if (!id) data.password = $('#facultyPassword').val() || 'faculty123';
    else if ($('#facultyPassword').val()) data.password = $('#facultyPassword').val();
    data.id = id;
    var url = base + 'actions/faculty.php';
    if (id) {
        $.ajax({ url: url, method: 'PUT', contentType: 'application/json', data: JSON.stringify(data) }).done(function(r) { if (r.success) { $('#facultyModal').modal('hide'); loadFaculty(); showToast('success', r.message || 'Saved.'); } else showToast('error', r.message); }).fail(function(x) { showToast('error', (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.'); });
    } else {
        if (!data.password) data.password = 'faculty123';
        $.post(url, data).done(function(r) { if (r.success) { $('#facultyModal').modal('hide'); loadFaculty(); showToast('success', r.message || 'Faculty added.'); } else showToast('error', r.message); }).fail(function(x) { showToast('error', (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.'); });
    }
});
$(document).on('click', '.edit-faculty', function() {
    var id = $(this).data('id');
    $.get(base + 'actions/faculty.php?id=' + id).done(function(f) {
        if (!f.id) return;
        $('#facultyModalTitle').text('Edit Faculty');
        $('#facultyId').val(f.id); $('#facultyName').val(f.full_name); $('#facultyEmail').val(f.email); $('#facultyDepartmentId').val(f.department_id || ''); $('#facultyAvailability').val(f.availability_notes || '');
        $('#facultyPassword').val('');
        $('#facultyModal').modal('show');
    });
});
$(document).on('click', '.delete-faculty', function() {
    if (!confirm('Deactivate this faculty?')) return;
    $.ajax({ url: base + 'actions/faculty.php', method: 'DELETE', contentType: 'application/json', data: JSON.stringify({ id: $(this).data('id') }) }).done(function(r) { if (r.success) { if (facultyPage > 1 && (facultyPage - 1) * facultyPageSize >= (facultyTotal - 1)) { facultyPage--; } loadFaculty(); showToast('success', r.message || 'Faculty removed.'); } else showToast('error', r.message); }).fail(function(x) { showToast('error', (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.'); });
});
$(function() { loadDepts(); loadFaculty(); });
</script>
<?php require_once __DIR__ . '/footer.php'; ?>
