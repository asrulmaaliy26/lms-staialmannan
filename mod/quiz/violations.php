<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

$id = required_param('id', PARAM_INT); // Course Module ID.
$format = optional_param('format', 'html', PARAM_ALPHA);

$cm = get_coursemodule_from_id('quiz', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$quiz = $DB->get_record('quiz', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, false, $cm);
$context = context_module::instance($cm->id);

// JSON summary check used by quiz view page to show button only to lecturers/admins.
if ($format === 'summary') {
    header('Content-Type: application/json; charset=utf-8');
    $canview = has_capability('mod/quiz:viewreports', $context);
    $count = 0;
    if ($canview && $DB->get_manager()->table_exists('quiz_proctoring_log')) {
        $count = $DB->count_records('quiz_proctoring_log', ['quizid' => $quiz->id]);
    }
    echo json_encode(['canview' => $canview, 'count' => (int)$count]);
    exit;
}

require_capability('mod/quiz:viewreports', $context);

$PAGE->set_url('/mod/quiz/violations.php', ['id' => $cm->id]);
$PAGE->set_title('Log Pelanggaran Ujian - ' . format_string($quiz->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_pagelayout('incourse');

echo $OUTPUT->header();
echo $OUTPUT->heading('Log Pelanggaran Ujian: ' . format_string($quiz->name), 3);

echo html_writer::div(
    html_writer::link(
        new moodle_url('/mod/quiz/view.php', ['id' => $cm->id]),
        '&larr; Kembali ke Halaman Quiz',
        ['class' => 'btn btn-outline-secondary btn-sm mb-3']
    )
);

if (!$DB->get_manager()->table_exists('quiz_proctoring_log')) {
    echo html_writer::div('Belum ada pelanggaran yang tercatat pada kuis ini.', 'alert alert-info');
    echo $OUTPUT->footer();
    exit;
}

$sql = "SELECT l.*, u.firstname, u.lastname, u.username, qa.attempt
          FROM {quiz_proctoring_log} l
          JOIN {user} u ON u.id = l.userid
     LEFT JOIN {quiz_attempts} qa ON qa.id = l.attemptid
         WHERE l.quizid = :quizid
      ORDER BY l.timecreated DESC";
$logs = $DB->get_records_sql($sql, ['quizid' => $quiz->id]);

if (empty($logs)) {
    echo html_writer::div('Belum ada pelanggaran yang tercatat pada kuis ini.', 'alert alert-info');
    echo $OUTPUT->footer();
    exit;
}

$labels = [
    'tab_switch'      => 'Pindah Tab / Minimize Browser',
    'window_blur'     => 'Keluar Jendela Quiz',
    'exit_fullscreen' => 'Keluar Mode Layar Penuh',
];

$table = new html_table();
$table->attributes['class'] = 'generaltable table-striped';
$table->head = ['No', 'Waktu', 'Mahasiswa', 'Username', 'Attempt', 'Jenis Pelanggaran', 'Detail'];

$no = 1;
foreach ($logs as $log) {
    $badge = $labels[$log->violationtype] ?? s($log->violationtype);
    $table->data[] = [
        $no++,
        userdate($log->timecreated, '%d %b %Y, %H:%M:%S'),
        fullname($log),
        s($log->username),
        $log->attempt ? '#' . (int)$log->attempt : '-',
        html_writer::tag('span', $badge, ['class' => 'badge bg-danger text-white']),
        s($log->details),
    ];
}

echo html_writer::table($table);
echo $OUTPUT->footer();
