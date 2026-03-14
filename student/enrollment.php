<?php
require_once __DIR__ . '/../auth/check_role.php';
require_role('student');
$pageTitle = 'Course Enrollment';
require_once __DIR__ . '/header.php';
?>
<div class="container py-4">
    <h1>Course Enrollment</h1>
    <p class="text-muted" id="sessionName">Loading session...</p>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Credits</th>
                <th>Semester</th>
                <th>Prerequisite</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody id="courseList"></tbody>
    </table>
</div>
<script>
var base = '<?php echo $base ?? "../"; ?>';
$(document).ready(function() {
    function loadCourses() {
        $.get(base + 'actions/enrollment.php')
            .done(function(data) {
                if (data.success && data.academic_session_name) {
                    $('#sessionName').text('Academic session: ' + data.academic_session_name);
                } else if (data.success === false && data.message) {
                    $('#sessionName').text(data.message);
                }
                var list = (data.courses || []);
                var $tbody = $('#courseList').empty();
                if (!list.length) {
                    $tbody.append($('<tr><td colspan="6" class="text-muted">No courses available.</td></tr>'));
                    return;
                }
                list.forEach(function(c) {
                    var prereq = (c.prerequisite_code && c.prerequisite_name)
                        ? (c.prerequisite_code + ' - ' + c.prerequisite_name) : '—';
                    var $btn = $('<button class="btn btn-sm btn-primary">Enroll</button>')
                        .prop('disabled', !!c.enrolled)
                        .data('courseId', c.id)
                        .data('sessionId', data.academic_session_id);
                    if (c.enrolled) $btn.text('Enrolled');
                    $btn.on('click', function() {
                        var $b = $(this);
                        if ($b.prop('disabled')) return;
                        $.ajax({
                            url: base + 'actions/enrollment.php',
                            type: 'POST',
                            contentType: 'application/json',
                            data: JSON.stringify({
                                course_id: $b.data('courseId'),
                                academic_session_id: $b.data('sessionId')
                            })
                        }).done(function(res) {
                            showToast('success', res.message || 'Enrolled successfully.');
                            loadCourses();
                        }).fail(function(xhr) {
                            var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Enrollment failed';
                            showToast('error', msg);
                        });
                    });
                    $tbody.append($('<tr>').append(
                        $('<td>').text(c.code),
                        $('<td>').text(c.name),
                        $('<td>').text(c.credit_hours),
                        $('<td>').text(c.semester),
                        $('<td>').text(prereq),
                        $('<td>').append($btn)
                    ));
                });
            })
            .fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to load courses';
                $('#sessionName').text(msg);
                $('#courseList').html($('<tr><td colspan="6" class="text-danger">' + msg + '</td></tr>'));
            });
    }
    loadCourses();
});
</script>
<?php require_once __DIR__ . '/footer.php'; ?>
