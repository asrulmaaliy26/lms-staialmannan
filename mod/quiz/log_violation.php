<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/ddllib.php');

require_login();
require_sesskey();

header('Content-Type: application/json; charset=utf-8');

$attemptid = required_param('attemptid', PARAM_INT);
$action = optional_param('action', 'log', PARAM_ALPHA);
$cmid = optional_param('cmid', 0, PARAM_INT);
$violationtype = optional_param('violationtype', '', PARAM_ALPHANUMEXT);
$details = optional_param('details', '', PARAM_TEXT);

$attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid], '*', MUST_EXIST);
if ((int)$attempt->userid !== (int)$USER->id) {
    throw new moodle_exception('notyourattempt', 'quiz');
}

// Auto-create table on first use (safe for both local and VPS deploys).
$dbman = $DB->get_manager();
$table = new xmldb_table('quiz_proctoring_log');
if (!$dbman->table_exists($table)) {
    $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
    $table->add_field('quizid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('attemptid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('violationtype', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
    $table->add_field('details', XMLDB_TYPE_CHAR, '255', null, null, null, null);
    $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $table->add_index('quiz_attempt_idx', XMLDB_INDEX_NOTUNIQUE, ['quizid', 'attemptid']);
    $table->add_index('user_idx', XMLDB_INDEX_NOTUNIQUE, ['userid']);
    $dbman->create_table($table);
}

if ($action === 'count') {
    $count = $DB->count_records('quiz_proctoring_log', ['attemptid' => $attempt->id]);
    echo json_encode([
        'status' => 'ok',
        'attemptid' => (int)$attempt->id,
        'count' => (int)$count,
        'max' => 3,
    ]);
    exit;
}

if (empty($violationtype)) {
    $violationtype = 'unknown';
}

$record = (object)[
    'quizid' => (int)$attempt->quiz,
    'attemptid' => (int)$attempt->id,
    'userid' => (int)$USER->id,
    'cmid' => (int)$cmid,
    'violationtype' => $violationtype,
    'details' => core_text::substr($details, 0, 255),
    'timecreated' => time(),
];
$DB->insert_record('quiz_proctoring_log', $record);

$count = $DB->count_records('quiz_proctoring_log', ['attemptid' => $attempt->id]);

echo json_encode([
    'status' => 'ok',
    'attemptid' => (int)$attempt->id,
    'count' => (int)$count,
    'max' => 3,
]);
