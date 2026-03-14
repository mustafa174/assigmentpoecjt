<?php
require_once __DIR__ . '/../auth/check_role.php';
require_role('admin');
$pageTitle = 'Students';
require_once __DIR__ . '/header.php';
?>
<div class="container-fluid py-4">
    <h2>Student Management</h2>
    <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#studentModal" onclick="studentFormReset()">Add Student</button>
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <label class="small text-muted me-1">Search</label>
                    <input type="text" id="studentSearch" name="q" class="form-control form-control-sm d-inline-block" style="width:260px" placeholder="Search by name or email" autocomplete="off" readonly data-noautofill>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-management" id="studentTable">
                    <thead><tr><th>Name</th><th>Email</th><th>Dept</th><th>Semester</th><th>Section</th><th>Actions</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2" id="studentPager">
                <div>
                    <label class="small text-muted me-1">Show</label>
                    <select id="studentPageSize" class="form-select form-select-sm d-inline-block" style="width:auto">
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="75">75</option>
                        <option value="100">100</option>
                    </select>
                    <span class="small text-muted ms-1">rows</span>
                </div>
                <div class="small text-muted" id="studentPageInfo"></div>
                <div>
                    <button type="button" class="btn btn-sm btn-outline-secondary me-1" id="studentPrev">Previous</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="studentNext">Next</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="studentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="studentModalTitle">Add Student</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" id="studentId">
                <div class="mb-2"><label class="form-label">Full Name</label><input type="text" id="studentName" class="form-control" maxlength="128" required><div class="field-error text-danger small" style="display:none"></div></div>
                <div class="mb-2"><label class="form-label">Email</label><input type="email" id="studentEmail" class="form-control" maxlength="128" required><div class="field-error text-danger small" style="display:none"></div></div>
                <div class="mb-2"><label class="form-label">Password <small>(leave blank to keep)</small></label><div class="input-group"><input type="password" id="studentPassword" class="form-control"><button class="btn btn-outline-secondary pw-toggle-btn" type="button" aria-label="Show password" title="Show password"><i class="bi bi-eye"></i></button></div></div>
                <div class="mb-2"><label class="form-label">Department</label><select id="studentDepartmentId" class="form-select"><option value="">-- None --</option></select></div>
                <div class="row">
                    <div class="col mb-2"><label class="form-label">Semester</label><input type="number" id="studentSemester" class="form-control" value="1" min="1"></div>
                    <div class="col mb-2"><label class="form-label">Section</label><input type="text" id="studentSection" class="form-control" value="A" maxlength="32"><div class="field-error text-danger small" style="display:none"></div></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="studentSaveBtn">Save</button>
            </div>
        </div>
    </div>
</div>

<script>
function loadDepts() { $.get(base + 'actions/departments.php').done(function(list) { var $s = $('#studentDepartmentId'); $s.find('option:not(:first)').remove(); (list||[]).forEach(function(d){ $s.append($('<option>').val(d.id).text(d.name)); }); }); }
var studentPage = 1;
var studentPageSize = 25;
var studentTotal = 0;
var studentSearchTerm = '';
var studentSearchTimer = null;
function refreshStudentPager() {
    var $info = $('#studentPageInfo');
    if (!studentTotal) {
        $info.text('No students found (Rows: 0 / 0)');
        $('#studentPrev').prop('disabled', true);
        $('#studentNext').prop('disabled', true);
        return;
    }
    var start = (studentPage - 1) * studentPageSize + 1;
    var end = Math.min(studentTotal, studentPage * studentPageSize);
    var totalPages = Math.max(1, Math.ceil(studentTotal / studentPageSize));
    var shown = end - start + 1;
    $info.text('Showing ' + start + '–' + end + ' of ' + studentTotal + ' (Page ' + studentPage + ' of ' + totalPages + ', Rows: ' + shown + ' / ' + studentTotal + ')');
    $('#studentPrev').prop('disabled', studentPage <= 1);
    $('#studentNext').prop('disabled', studentPage >= totalPages);
}
function loadStudents() {
    $.get(base + 'actions/students.php', {
        paged: 1,
        page: studentPage,
        page_size: studentPageSize,
        q: studentSearchTerm
    }).done(function(resp) {
        var $tb = $('#studentTable tbody').empty();
        if (!resp || resp.success === false) {
            var msg = (resp && resp.message) || 'Could not load students.';
            $tb.append($('<tr><td colspan="6" class="text-danger"></td></tr>').find('td').text(msg).end());
            studentTotal = 0;
            refreshStudentPager();
            return;
        }
        var list = resp.items || [];
        studentTotal = resp.total || 0;
        if (!list.length) {
            $tb.append($('<tr><td colspan="6" class="text-muted">No students found.</td></tr>'));
        } else {
            list.forEach(function(s) {
                $tb.append($('<tr>').append(
                    $('<td>').text(s.full_name),
                    $('<td>').text(s.email),
                    $('<td>').text(s.department_name || '-'),
                    $('<td>').text(s.semester),
                    $('<td>').text(s.section),
                    $('<td>').html('<button class="btn btn-sm btn-warning me-1 edit-student" data-id="'+s.id+'">Edit</button><button class="btn btn-sm btn-danger delete-student" data-id="'+s.id+'">Delete</button>')
                ));
            });
        }
        refreshStudentPager();
    }).fail(function() {
        var $tb = $('#studentTable tbody').empty();
        $tb.append($('<tr><td colspan="6" class="text-danger">Failed to load students.</td></tr>'));
        studentTotal = 0;
        refreshStudentPager();
    });
}
$('#studentPageSize').on('change', function() {
    studentPageSize = parseInt($(this).val(), 10) || 25;
    studentPage = 1;
    loadStudents();
});
$('#studentPrev').on('click', function() {
    if (studentPage > 1) {
        studentPage--;
        loadStudents();
    }
});
$('#studentNext').on('click', function() {
    studentPage++;
    loadStudents();
});
$('#studentSearch').one('focus', function() { this.removeAttribute('readonly'); });
$('#studentSearch').on('input', function() {
    var val = $(this).val() || '';
    studentSearchTerm = val;
    if (studentSearchTimer) clearTimeout(studentSearchTimer);
    studentSearchTimer = setTimeout(function() {
        studentPage = 1;
        loadStudents();
    }, 300);
});
function studentFormReset() {
    $('#studentModalTitle').text('Add Student');
    $('#studentId').val(''); $('#studentName').val(''); $('#studentEmail').val(''); $('#studentPassword').val('');
    $('#studentDepartmentId').val(''); $('#studentSemester').val(1); $('#studentSection').val('A');
}
$('#studentSaveBtn').on('click', function() {
    var id = $('#studentId').val();
    var email = ($('#studentEmail').val() || '').trim(), full_name = ($('#studentName').val() || '').trim(), section = ($('#studentSection').val() || '').trim();
    Validation.clearFieldErrors('#studentModal');
    if (!email || !full_name) { showToast('error', 'Please enter email and full name.'); return; }
    var err = Validation.validateMaxLength(email, Validation.LIMITS.email, 'Email');
    if (err) { Validation.showFieldError('#studentEmail', err); showToast('error', err); return; }
    err = Validation.validateMaxLength(full_name, Validation.LIMITS.fullName, 'Full name');
    if (err) { Validation.showFieldError('#studentName', err); showToast('error', err); return; }
    err = Validation.validateMaxLength(section, Validation.LIMITS.section, 'Section');
    if (err) { Validation.showFieldError('#studentSection', err); showToast('error', err); return; }
    var data = { email: email, full_name: full_name, department_id: $('#studentDepartmentId').val() || null, semester: $('#studentSemester').val(), section: section || 'A' };
    if (!id) data.password = $('#studentPassword').val() || 'student123';
    else if ($('#studentPassword').val()) data.password = $('#studentPassword').val();
    data.id = id;
    var url = base + 'actions/students.php';
    if (id) {
        $.ajax({ url: url, method: 'PUT', contentType: 'application/json', data: JSON.stringify(data) }).done(function(r) { if (r.success) { $('#studentModal').modal('hide'); loadStudents(); showToast('success', r.message || 'Saved.'); } else showToast('error', r.message); }).fail(function(x) { showToast('error', (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.'); });
    } else {
        if (!data.password) data.password = 'student123';
        $.post(url, data).done(function(r) { if (r.success) { $('#studentModal').modal('hide'); loadStudents(); showToast('success', r.message || 'Student added.'); } else showToast('error', r.message); }).fail(function(x) { showToast('error', (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.'); });
    }
});
$(document).on('click', '.edit-student', function() {
    var id = $(this).data('id');
    $.get(base + 'actions/students.php?id=' + id).done(function(s) {
        if (!s.id) return;
        $('#studentModalTitle').text('Edit Student');
        $('#studentId').val(s.id); $('#studentName').val(s.full_name); $('#studentEmail').val(s.email); $('#studentDepartmentId').val(s.department_id || ''); $('#studentSemester').val(s.semester); $('#studentSection').val(s.section);
        $('#studentPassword').val('');
        $('#studentModal').modal('show');
    });
});
$(document).on('click', '.delete-student', function() {
    if (!confirm('Deactivate this student?')) return;
    $.ajax({ url: base + 'actions/students.php', method: 'DELETE', contentType: 'application/json', data: JSON.stringify({ id: $(this).data('id') }) }).done(function(r) { if (r.success) { if (studentPage > 1 && (studentPage - 1) * studentPageSize >= (studentTotal - 1)) { studentPage--; } loadStudents(); showToast('success', r.message || 'Student removed.'); } else showToast('error', r.message); }).fail(function(x) { showToast('error', (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.'); });
});
$(function() { loadDepts(); loadStudents(); });
</script>
<?php require_once __DIR__ . '/footer.php'; ?>
