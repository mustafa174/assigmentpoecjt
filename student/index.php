<?php
require_once __DIR__ . '/../auth/check_role.php';
require_role('student');
$pageTitle = 'My Timetable';
require_once __DIR__ . '/header.php';
?>
<div class="container-fluid py-4">
    <h2>My Timetable</h2>
    <p class="text-muted">Filtered by your department, semester and section.</p>
    <div class="mb-3">
        <label class="form-label">Academic Session</label>
        <select id="sessionSelect" class="form-select w-auto"><option value="">-- Select session --</option></select>
    </div>
    <div class="card mb-3">
        <div class="card-body">
            <div id="timetableBody">
                <p class="text-muted">Select a session to load your schedule.</p>
            </div>
            <div id="timetableTableSection" class="d-none">
                <div class="timetable-table-wrapper table-responsive">
                    <table class="table table-striped table-management table-schedule" id="timetableTable">
                        <thead><tr><th>Course</th><th>Faculty</th><th>Room</th><th>Slot</th><th>Time</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2" id="timetablePager">
                    <div>
                        <label class="small text-muted me-1">Show</label>
                        <select id="timetablePageSize" class="form-select form-select-sm d-inline-block" style="width:auto">
                            <option value="25" selected>25</option>
                            <option value="50">50</option>
                            <option value="75">75</option>
                            <option value="100">100</option>
                        </select>
                        <span class="small text-muted ms-1">rows</span>
                    </div>
                    <div class="small text-muted" id="timetablePageInfo"></div>
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-secondary me-1" id="timetablePrev">Previous</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="timetableNext">Next</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="export-btn-group">
        <button type="button" class="btn btn-success" id="exportExcel">Export Excel (CSV)</button>
        <button type="button" class="btn btn-danger" id="exportPdf">Export / Print PDF</button>
        <button type="button" class="btn btn-primary" id="exportIcs">Export to Calendar</button>
    </div>
</div>
<script>
var base = '../';
var currentScheduleData = [];
var ttPage = 1;
var ttPageSize = 25;
var ttTotal = 0;
function refreshTimetablePager() {
    var $info = $('#timetablePageInfo');
    if (!ttTotal) {
        $info.text('No classes scheduled for your semester/section. (Rows: 0 / 0)');
        $('#timetablePrev').prop('disabled', true);
        $('#timetableNext').prop('disabled', true);
        return;
    }
    var start = (ttPage - 1) * ttPageSize + 1;
    var end = Math.min(ttTotal, ttPage * ttPageSize);
    var totalPages = Math.max(1, Math.ceil(ttTotal / ttPageSize));
    var shown = end - start + 1;
    $info.text('Showing ' + start + '–' + end + ' of ' + ttTotal + ' (Page ' + ttPage + ' of ' + totalPages + ', Rows: ' + shown + ' / ' + ttTotal + ')');
    $('#timetablePrev').prop('disabled', ttPage <= 1);
    $('#timetableNext').prop('disabled', ttPage >= totalPages);
}
function to12h(t) {
    if (!t) return '';
    var parts = t.split(':');
    if (!parts.length) return t;
    var h = parseInt(parts[0], 10);
    var m = parts[1] || '00';
    if (isNaN(h)) return t;
    var ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12;
    if (h === 0) h = 12;
    return h + ':' + m + ' ' + ampm;
}
function renderTimetableRows(list) {
    var $tbody = $('#timetableTable tbody').empty();
    if (!list.length) {
        $('#timetableBody').html('<p>No classes scheduled for your semester/section.</p>');
        $('#timetableTableSection').addClass('d-none');
        ttTotal = 0;
        refreshTimetablePager();
        return;
    }
    $('#timetableBody').empty();
    $('#timetableTableSection').removeClass('d-none');
    ttTotal = list.length;
    var startIndex = (ttPage - 1) * ttPageSize;
    var endIndex = Math.min(ttTotal, ttPage * ttPageSize);
    for (var i = startIndex; i < endIndex; i++) {
        var r = list[i];
        var timeText = to12h(r.start_time) + ' - ' + to12h(r.end_time);
        $('#timetableTable tbody').append($('<tr>').append(
            $('<td>').text(r.course_name + ' (' + r.course_code + ')'),
            $('<td>').text(r.faculty_name),
            $('<td>').text(r.room_number),
            $('<td>').text(r.slot_label),
            $('<td>').text(timeText.trim())
        ));
    }
    refreshTimetablePager();
}
$.get(base + 'actions/sessions.php').done(function(list) {
    var $s = $('#sessionSelect');
    var arr = Array.isArray(list) ? list : [];
    arr.forEach(function(s) { $s.append($('<option>').val(s.id).text(s.name)); });
}).fail(function() {
    $('#sessionSelect').after('<span class="text-danger small ms-2">Could not load sessions.</span>');
});
$('#sessionSelect').on('change', function() {
    var sid = $(this).val();
    if (!sid) { $('#timetableBody').html('<p class="text-muted">Select a session.</p>'); $('#timetableTableSection').addClass('d-none'); currentScheduleData = []; ttTotal = 0; refreshTimetablePager(); return; }
    $.get(base + 'actions/schedule.php', {
        academic_session_id: sid,
        paged: 1,
        page: 1,
        page_size: 100
    }).done(function(data) {
        var list = (data && data.list) || data.list || data;
        currentScheduleData = Array.isArray(list) ? list : [];
        ttPage = 1;
        renderTimetableRows(currentScheduleData);
    });
});
$('#timetablePageSize').on('change', function() {
    ttPageSize = parseInt($(this).val(), 10) || 25;
    ttPage = 1;
    renderTimetableRows(currentScheduleData);
});
$('#timetablePrev').on('click', function() {
    if (ttPage > 1) {
        ttPage--;
        renderTimetableRows(currentScheduleData);
    }
});
$('#timetableNext').on('click', function() {
    if (ttPage * ttPageSize < ttTotal) {
        ttPage++;
        renderTimetableRows(currentScheduleData);
    }
});
$('#exportExcel').on('click', function() {
    if (!currentScheduleData.length) { alert('Load a schedule first.'); return; }
    window.location.href = base + 'actions/export.php?format=csv&academic_session_id=' + $('#sessionSelect').val();
});
$('#exportPdf').on('click', function() {
    if (!currentScheduleData.length) { alert('Load a schedule first.'); return; }
    var w = window.open(base + 'actions/export.php?format=pdf&academic_session_id=' + $('#sessionSelect').val(), '_blank', 'width=800,height=600');
    if (w) w.onload = function() { w.print(); };
});
$('#exportIcs').on('click', function() {
    if (!currentScheduleData.length) { alert('Load a schedule first.'); return; }
    window.location.href = base + 'actions/export.php?format=ics&academic_session_id=' + $('#sessionSelect').val();
});
</script>
<?php require_once __DIR__ . '/footer.php'; ?>
