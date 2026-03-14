<?php
require_once __DIR__ . '/../auth/check_role.php';
require_role('admin');
$pageTitle = 'Generate Timetable';
require_once __DIR__ . '/header.php';
?>
<div class="container-fluid py-4">
    <h2>Generate Timetable</h2>
    <div class="alert alert-info small mb-3">
        <strong>How it works:</strong> An <strong>Academic Session</strong> (e.g. Fall 2026) is a time period — you set its <strong>Start date</strong> and <strong>End date</strong> in <a href="sessions.php">Sessions</a> when creating or editing it. When you click <strong>Generate</strong> here, you choose that session plus <strong>Semester</strong> and <strong>Section</strong>. By default, the system schedules <em>all</em> courses that have that semester number. Use the course list below to <strong>select only the courses</strong> you want for this session (e.g. only 3 courses for Fall).
    </div>
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-4">
                    <label class="form-label">Academic Session</label>
                    <select id="genSession" class="form-select"><option value="">-- Select --</option></select>
                    <small class="text-muted">Start/End dates are set in <a href="sessions.php">Sessions</a></small>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Semester</label>
                    <input type="number" id="genSemester" class="form-control" value="1" min="1">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Section</label>
                    <input type="text" id="genSection" class="form-control" value="A" placeholder="A">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-check">
                        <input type="checkbox" id="genClear" class="form-check-input" checked>
                        <label class="form-check-label" for="genClear">Clear existing first</label>
                    </div>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-primary" id="genBtn">Generate</button>
                </div>
            </div>
            <div class="mt-3" id="genCourseChoiceWrap">
                <label class="form-label">Courses to include (for the semester above)</label>
                <p class="text-muted small mb-1">Select which courses to schedule. If none selected, all courses for this semester are used.</p>
                <div id="genCourseList" class="border rounded p-2 bg-light" style="max-height:180px;overflow-y:auto;"></div>
            </div>
            <div id="genResult" class="mt-2"></div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <h5>Generated Schedule (view)</h5>
            <p class="text-muted small mb-2">
                This table shows assignments created when you click <strong>Generate</strong> above. Course, room, slot, semester, and section come from that generated data. To add or edit <strong>courses</strong>, <strong>rooms</strong>, or <strong>faculty</strong>, use <a href="courses.php">Courses</a>, <a href="rooms.php">Rooms</a>, and <a href="faculty.php">Faculty</a> in the menu. Here you can only <strong>view</strong> the schedule and <strong>Move</strong> a class to another room/slot.
            </p>
            <div class="mb-2">
                <label class="form-label">Filter by session</label>
                <select id="viewSession" class="form-select w-auto"><option value="">-- Select --</option></select>
            </div>
            <div id="scheduleTableWrap"></div>
            <div id="moveModal" class="modal fade" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header"><h5 class="modal-title">Manual move (conflict check)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <input type="hidden" id="moveScheduleId">
                            <div id="moveConflict" class="alert alert-danger d-none"></div>
                            <div class="mb-2"><label class="form-label">New Room</label><select id="moveRoom" class="form-select"><option value="">-- Select --</option></select></div>
                            <div class="mb-2"><label class="form-label">New Slot</label><select id="moveSlot" class="form-select"><option value="">-- Select --</option></select></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-primary" id="moveConfirm">Confirm move</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function loadSessionsForSelect($sel) {
    $.get(base + 'actions/sessions.php').done(function(list) {
        $sel.find('option:not(:first)').remove();
        var arr = Array.isArray(list) ? list : [];
        arr.forEach(function(s) { $sel.append($('<option>').val(s.id).text(s.name)); });
    });
}
function loadCoursesForSemester() {
    var sem = parseInt($('#genSemester').val(), 10) || 1;
    $.get(base + 'actions/courses.php').done(function(list) {
        var arr = Array.isArray(list) ? list : [];
        var forSem = arr.filter(function(c) { return parseInt(c.semester, 10) === sem; });
        var $wrap = $('#genCourseList').empty();
        if (forSem.length === 0) {
            $wrap.html('<span class="text-muted">No courses for semester ' + sem + '. Add courses in <a href="courses.php">Courses</a>.</span>');
            return;
        }
        forSem.forEach(function(c) {
            $wrap.append($('<label class="d-block mb-1"><input type="checkbox" class="form-check-input me-2 gen-course-cb" value="' + c.id + '"> ' + (c.code || '') + ' – ' + (c.name || '') + '</label>'));
        });
    });
}
$('#genSemester').on('change', loadCoursesForSemester);
$('#genBtn').on('click', function() {
    var session_id = $('#genSession').val();
    if (!session_id) { $('#genResult').html('<span class="text-danger">Select a session.</span>'); return; }
    var course_ids = [];
    $('#genCourseList input.gen-course-cb:checked').each(function() { course_ids.push(parseInt($(this).val(), 10)); });
    $('#genResult').html('<span class="text-info">Generating...</span>');
    var payload = {
        academic_session_id: parseInt(session_id, 10),
        semester: parseInt($('#genSemester').val(), 10) || 1,
        section: $('#genSection').val() || 'A',
        clear_first: $('#genClear').is(':checked')
    };
    if (course_ids.length > 0) payload.course_ids = course_ids;
    $.ajax({
        url: base + 'actions/generate.php',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(payload)
    }).done(function(r) {
        if (r.success) { $('#genResult').html('<span class="text-success">' + r.message + '</span>'); showToast('success', r.message); loadScheduleView(); }
        else { $('#genResult').html('<span class="text-danger">' + (r.message || 'Error') + '</span>'); showToast('error', r.message || 'Error'); }
    }).fail(function(x) {
        var msg = (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.';
        if (msg === 'Request failed.' && x.responseText) {
            var txt = x.responseText.trim();
            if (txt.length > 400) txt = txt.substring(0, 400) + '...';
            if (txt && txt.indexOf('{') !== 0) msg = msg + ' (Server: ' + txt + ')';
            else if (x.status) msg = msg + ' HTTP ' + x.status;
        }
        $('#genResult').empty().append($('<span class="text-danger">').text(msg)); showToast('error', msg);
    });
});
function loadScheduleView() {
    var sid = $('#viewSession').val();
    if (!sid) return;
    $.get(base + 'actions/schedule.php?academic_session_id=' + sid).done(function(data) {
        var list = data.list || data;
        if (!list.length) { $('#scheduleTableWrap').html('<p>No schedule entries.</p>'); return; }
        var $t = $('<table class="table table-bordered table-sm"><thead><tr><th>Course</th><th>Department</th><th>Faculty</th><th>Room</th><th>Slot</th><th>Semester</th><th>Section</th><th></th></tr></thead><tbody></tbody></table>');
        list.forEach(function(row) {
            $t.find('tbody').append($('<tr>').append(
                $('<td>').text(row.course_name || row.course_code),
                $('<td>').text(row.department_name || '-'),
                $('<td>').text(row.faculty_name),
                $('<td>').text(row.room_number),
                $('<td>').text(row.slot_label),
                $('<td>').text(row.semester),
                $('<td>').text(row.section),
                $('<td>').html('<button class="btn btn-sm btn-outline-primary move-row" data-id="'+row.id+'" data-room="'+row.room_id+'" data-slot="'+row.time_slot_id+'">Move</button>')
            ));
        });
        $('#scheduleTableWrap').html($t);
    });
}
$('#viewSession').on('change', loadScheduleView);

function loadRoomsAndSlotsForMove() {
    $.get(base + 'actions/rooms.php').done(function(list) {
        var $r = $('#moveRoom').find('option:first').nextAll().remove().end();
        (list||[]).forEach(function(x) { $r.after($('<option>').val(x.id).text(x.room_number)); });
    });
    $.get(base + 'actions/time_slots.php').done(function(list) {
        var $s = $('#moveSlot').find('option:first').nextAll().remove().end();
        (list||[]).forEach(function(x) { $s.after($('<option>').val(x.id).text(x.slot_label)); });
    });
}
$(document).on('click', '.move-row', function() {
    var id = $(this).data('id'), roomId = $(this).data('room'), slotId = $(this).data('slot');
    $('#moveScheduleId').val(id);
    $('#moveConflict').addClass('d-none').text('');
    $('#moveRoom').val(roomId || '');
    $('#moveSlot').val(slotId || '');
    loadRoomsAndSlotsForMove();
    setTimeout(function() { $('#moveRoom').val(roomId); $('#moveSlot').val(slotId); }, 100);
    $('#moveModal').modal('show');
});
$('#moveConfirm').on('click', function() {
    var sid = $('#moveScheduleId').val(), roomId = $('#moveRoom').val(), slotId = $('#moveSlot').val();
    if (!roomId || !slotId) { $('#moveConflict').removeClass('d-none').text('Select both room and slot.'); return; }
    $.ajax({
        url: base + 'actions/schedule_move.php',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ schedule_id: sid, room_id: roomId, time_slot_id: slotId })
    }).done(function(r) {
        if (r.success) { $('#moveModal').modal('hide'); loadScheduleView(); showToast('success', r.message || 'Schedule updated.'); }
        else { $('#moveConflict').removeClass('d-none').text(r.message || 'Conflict or error.'); showToast('error', r.message || 'Conflict or error.'); }
    }).fail(function(x) { var msg = (x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Request failed.'; $('#moveConflict').removeClass('d-none').text(msg); showToast('error', msg); });
});
$(function() {
    loadSessionsForSelect($('#genSession'));
    loadSessionsForSelect($('#viewSession'));
    loadCoursesForSemester();
});
</script>
<?php require_once __DIR__ . '/footer.php'; ?>
