<?php
require_once __DIR__ . '/../auth/check_role.php';
require_role('admin');
$pageTitle = 'Courses';
require_once __DIR__ . '/header.php';
?>
<div class="container-fluid py-4">
    <h2>Course Management</h2>
    <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#courseModal" onclick="courseFormReset()">Add Course</button>
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <label class="small text-muted me-1">Search</label>
                    <input type="text" id="courseSearch" class="form-control form-control-sm d-inline-block" style="width:260px" placeholder="Search by code or name" autocomplete="new-password">
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-management" id="coursesTable">
                    <thead><tr><th>Code</th><th>Name</th><th>Credit Hrs</th><th>Semester</th><th>Dept</th><th>Sessions/Week</th><th>Actions</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2" id="coursePager">
                <div>
                    <label class="small text-muted me-1">Show</label>
                    <select id="coursePageSize" class="form-select form-select-sm d-inline-block" style="width:auto">
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="75">75</option>
                        <option value="100">100</option>
                    </select>
                    <span class="small text-muted ms-1">rows</span>
                </div>
                <div class="small text-muted" id="coursePageInfo"></div>
                <div>
                    <button type="button" class="btn btn-sm btn-outline-secondary me-1" id="coursePrev">Previous</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="courseNext">Next</button>
                </div>
            </div>
            <p class="small text-muted mt-2">Assign faculty to courses (for timetable generation): click "Assign Faculty" on a course, then add/remove instructors.</p>
            <div id="courseFacultySection" class="mt-2 d-none">
                <h6>Faculty for: <span id="cfCourseName"></span></h6>
                <select id="cfFaculty" class="form-select w-auto d-inline-block"><option value="">-- Add faculty --</option></select>
                <button type="button" class="btn btn-sm btn-outline-primary ms-1" id="cfAdd">Add</button>
                <ul id="cfList" class="list-group mt-2"></ul>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="courseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="courseModalTitle">Add Course</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" id="courseId">
                <div class="mb-2"><label class="form-label">Code</label><input type="text" id="courseCode" class="form-control" maxlength="32" required><div class="field-error text-danger small" style="display:none"></div></div>
                <div class="mb-2"><label class="form-label">Name</label><input type="text" id="courseName" class="form-control" maxlength="128" required><div class="field-error text-danger small" style="display:none"></div></div>
                <div class="mb-2"><label class="form-label">Credit Hours</label><input type="number" id="courseCreditHours" class="form-control" value="3" min="1"></div>
                <div class="mb-2"><label class="form-label">Semester</label><input type="number" id="courseSemester" class="form-control" value="1" min="1"></div>
                <div class="mb-2"><label class="form-label">Department</label><select id="courseDepartmentId" class="form-select"><option value="">-- None --</option></select></div>
                <div class="mb-2"><label class="form-label">Sessions per week</label><input type="number" id="courseSessionsPerWeek" class="form-control" value="3" min="1"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="courseSaveBtn">Save</button>
            </div>
        </div>
    </div>
</div>

<script>
if (typeof base === 'undefined' || !base) base = '../';
function loadDepartments() {
    $.get(base + 'actions/departments.php').done(function(data) {
        var list = Array.isArray(data) ? data : [];
        var $sel = $('#courseDepartmentId');
        $sel.find('option:not(:first)').remove();
        list.forEach(function(d) {
            $sel.append($('<option>').val(d.id).text(d.name || d.code || ''));
        });
        if (!Array.isArray(data) && data && data.success === false) {
            showToast('error', data.message || 'Could not load departments.');
        }
    }).fail(function(xhr) {
        showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to load departments.');
        console.error('Departments request failed', xhr.status, xhr.responseText);
    });
}
var coursePage = 1;
var coursePageSize = 25;
var courseTotal = 0;
var courseSearchTerm = '';
var courseSearchTimer = null;
function refreshCoursePager() {
    var $info = $('#coursePageInfo');
    if (!courseTotal) {
        $info.text('No courses found (Rows: 0 / 0)');
        $('#coursePrev').prop('disabled', true);
        $('#courseNext').prop('disabled', true);
        return;
    }
    var start = (coursePage - 1) * coursePageSize + 1;
    var end = Math.min(courseTotal, coursePage * coursePageSize);
    var totalPages = Math.max(1, Math.ceil(courseTotal / coursePageSize));
    var shown = end - start + 1;
    $info.text('Showing ' + start + '–' + end + ' of ' + courseTotal + ' (Page ' + coursePage + ' of ' + totalPages + ', Rows: ' + shown + ' / ' + courseTotal + ')');
    $('#coursePrev').prop('disabled', coursePage <= 1);
    $('#courseNext').prop('disabled', coursePage >= totalPages);
}
function loadCourses() {
    $.get(base + 'actions/courses.php', {
        paged: 1,
        page: coursePage,
        page_size: coursePageSize,
        q: courseSearchTerm
    }).done(function(data) {
        var $tb = $('#coursesTable tbody').empty();
        if (!data || data.success === false) {
            var msg = (data && data.message) || 'Could not load courses.';
            $tb.append($('<tr><td colspan="7" class="text-danger"></td></tr>').find('td').text(msg).end());
            courseTotal = 0;
            refreshCoursePager();
            return;
        }
        var list = Array.isArray(data.items) ? data.items : [];
        courseTotal = data.total || 0;
        if (list.length === 0) {
            $tb.append($('<tr><td colspan="7" class="text-muted">No courses yet. Add a course or run the seed script (e.g. window_runseed.bat) to load sample data.</td></tr>'));
        } else {
            list.forEach(function(c) {
                $tb.append($('<tr>').append(
                    $('<td>').text(c.code),
                    $('<td>').text(c.name),
                    $('<td>').text(c.credit_hours),
                    $('<td>').text(c.semester),
                    $('<td>').text(c.department_name || '-'),
                    $('<td>').text(c.sessions_per_week),
                    $('<td>').html('<button class="btn btn-sm btn-info me-1 assign-faculty" data-id="'+c.id+'">Assign Faculty</button><button class="btn btn-sm btn-warning me-1 edit-course" data-id="'+c.id+'">Edit</button><button class="btn btn-sm btn-danger delete-course" data-id="'+c.id+'">Delete</button>')
                ));
            });
        }
        refreshCoursePager();
    }).fail(function(xhr) {
        $('#coursesTable tbody').html('<tr><td colspan="7" class="text-danger">Failed to load courses. Check console. Log in as admin if needed.</td></tr>');
        courseTotal = 0;
        refreshCoursePager();
    });
}
$('#coursePageSize').on('change', function() {
    coursePageSize = parseInt($(this).val(), 10) || 25;
    coursePage = 1;
    loadCourses();
});
$('#coursePrev').on('click', function() {
    if (coursePage > 1) {
        coursePage--;
        loadCourses();
    }
});
$('#courseNext').on('click', function() {
    coursePage++;
    loadCourses();
});
$('#courseSearch').on('input', function() {
    var val = $(this).val() || '';
    courseSearchTerm = val;
    if (courseSearchTimer) clearTimeout(courseSearchTimer);
    courseSearchTimer = setTimeout(function() {
        coursePage = 1;
        loadCourses();
    }, 300);
});
function courseFormReset() {
    $('#courseModalTitle').text('Add Course');
    $('#courseId').val('');
    $('#courseCode, #courseName, #courseCreditHours, #courseSemester, #courseSessionsPerWeek').val('');
    $('#courseCreditHours').val(3); $('#courseSemester').val(1); $('#courseSessionsPerWeek').val(3);
    $('#courseDepartmentId').val('');
}
$('#courseSaveBtn').on('click', function() {
    var id = $('#courseId').val();
    var code = ($('#courseCode').val() || '').trim(), name = ($('#courseName').val() || '').trim();
    Validation.clearFieldErrors('#courseModal');
    if (!code || !name) { showToast('error', 'Please enter course code and name.'); return; }
    var err = Validation.validateMaxLength(code, Validation.LIMITS.courseCode, 'Course code');
    if (err) { Validation.showFieldError('#courseCode', err); showToast('error', err); return; }
    err = Validation.validateMaxLength(name, Validation.LIMITS.courseName, 'Course name');
    if (err) { Validation.showFieldError('#courseName', err); showToast('error', err); return; }
    var data = {
        code: code,
        name: name,
        credit_hours: $('#courseCreditHours').val(),
        semester: $('#courseSemester').val(),
        department_id: $('#courseDepartmentId').val() || null,
        sessions_per_week: $('#courseSessionsPerWeek').val()
    };
    var url = base + 'actions/courses.php';
    if (id) { data.id = id; $.ajax({ url: url, method: 'PUT', contentType: 'application/json', data: JSON.stringify(data) }).done(function(r) { if (r.success) { $('#courseModal').modal('hide'); loadCourses(); showToast('success', r.message || 'Saved.'); } else showToast('error', r.message || 'Error'); }).fail(function(x) { showToast('error', (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.'); }); }
    else { $.post(url, data).done(function(r) { if (r.success) { $('#courseModal').modal('hide'); loadCourses(); showToast('success', r.message || 'Course created.'); } else showToast('error', r.message || 'Error'); }).fail(function(x) { showToast('error', (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.'); }); }
});
$(document).on('click', '.edit-course', function() {
    var id = $(this).data('id');
    $.get(base + 'actions/courses.php?id=' + id).done(function(c) {
        if (!c.id) return;
        $('#courseModalTitle').text('Edit Course');
        $('#courseId').val(c.id); $('#courseCode').val(c.code); $('#courseName').val(c.name);
        $('#courseCreditHours').val(c.credit_hours); $('#courseSemester').val(c.semester);
        $('#courseSessionsPerWeek').val(c.sessions_per_week); $('#courseDepartmentId').val(c.department_id || '');
        $('#courseModal').modal('show');
    });
});
$(document).on('click', '.delete-course', function() {
    if (!confirm('Delete this course?')) return;
    $.ajax({ url: base + 'actions/courses.php', method: 'DELETE', contentType: 'application/json', data: JSON.stringify({ id: $(this).data('id') }) }).done(function(r) { if (r.success) { if (coursePage > 1 && (coursePage - 1) * coursePageSize >= (courseTotal - 1)) { coursePage--; } loadCourses(); showToast('success', r.message || 'Deleted.'); } else showToast('error', r.message || 'Could not delete.'); }).fail(function(x) { showToast('error', (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.'); });
});
var currentCourseId = 0;
$(document).on('click', '.assign-faculty', function() {
    currentCourseId = $(this).data('id');
    var name = $(this).closest('tr').find('td:eq(1)').text();
    $('#cfCourseName').text(name);
    $('#courseFacultySection').removeClass('d-none');
    refreshCourseFacultyUI();
});
function refreshCourseFacultyUI() {
    if (!currentCourseId) return;
    $.when(
        $.get(base + 'actions/course_faculty.php?course_id=' + currentCourseId),
        $.get(base + 'actions/faculty.php')
    ).done(function(cfResp, facultyResp) {
        var assigned = Array.isArray(cfResp[0]) ? cfResp[0] : [];
        var allFaculty = Array.isArray(facultyResp[0]) ? facultyResp[0] : [];
        var assignedIds = {};
        assigned.forEach(function(f) { assignedIds[Number(f.id)] = true; });
        var $ul = $('#cfList').empty();
        assigned.forEach(function(f) {
            var $btn = $('<button type="button" class="btn btn-sm btn-outline-danger">Remove</button>');
            $btn.data('fid', f.id);
            $btn.on('click', function() {
                var fid = $(this).data('fid');
                $.ajax({
                    url: base + 'actions/course_faculty.php',
                    method: 'DELETE',
                    contentType: 'application/json',
                    data: JSON.stringify({ course_id: currentCourseId, faculty_id: fid })
                }).done(function(r) {
                    if (r.success) { refreshCourseFacultyUI(); showToast('success', r.message || 'Removed.'); }
                    else { showToast('error', r.message || 'Error'); }
                }).fail(function(x) {
                    showToast('error', (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.');
                });
            });
            var $li = $('<li class="list-group-item d-flex justify-content-between align-items-center">');
            $li.append($('<span>').text(f.full_name));
            $li.append($btn);
            $ul.append($li);
        });
        var $s = $('#cfFaculty').find('option:first').nextAll().remove().end();
        allFaculty.forEach(function(f) {
            if (!assignedIds[Number(f.id)]) $s.after($('<option>').val(f.id).text(f.full_name || ''));
        });
        if ($s.nextAll().length === 0) $s.after($('<option value="" disabled>No more faculty to add</option>'));
    });
}
$('#cfAdd').on('click', function() {
    var fid = $('#cfFaculty').val();
    if (!fid || !currentCourseId) return;
    $.ajax({ url: base + 'actions/course_faculty.php', method: 'POST', contentType: 'application/json', data: JSON.stringify({ course_id: currentCourseId, faculty_id: fid }) }).done(function(r) { if (r.success) { refreshCourseFacultyUI(); showToast('success', r.message || 'Faculty assigned.'); } else showToast('error', r.message || 'Error'); }).fail(function(x) { showToast('error', (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.'); });
});
$(function() {
    loadDepartments();
    loadCourses();
});
</script>
<?php require_once __DIR__ . '/footer.php'; ?>
