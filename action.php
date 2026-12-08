<?php
require_once(__DIR__ . '/../../config.php');
use local_courseannouncements\local\manager;
$id = required_param('id', PARAM_INT);
$postid = required_param('post', PARAM_INT);
$action = required_param('action', PARAM_ALPHA);
$course = get_course($id);
require_login($course, false);
$context = context_course::instance($id);
if (!in_array($action, ['delete', 'pin'], true)) { throw new moodle_exception('notallowed', manager::COMPONENT); }
$post = manager::get_post($id, $postid);
manager::require_action($action, $context, $post);
$back = new moodle_url('/local/courseannouncements/index.php', ['id' => $id]);
$url = new moodle_url('/local/courseannouncements/action.php', ['id' => $id, 'post' => $postid, 'action' => $action]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('course');
$PAGE->set_secondary_navigation(true);
$PAGE->set_title(get_string('announcements', manager::COMPONENT));
$PAGE->set_heading(format_string($course->fullname));
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_sesskey();
    $revision = required_param('revision', PARAM_INT);
    $lock = manager::lock($postid);
    try {
        $post = manager::get_post($id, $postid);
        manager::require_action($action, $context, $post);
        manager::check_revision($post, $revision);
        $transaction = $DB->start_delegated_transaction();
        if ($action === 'delete') {
            manager::delete_post($post, $context);
            manager::event('deleted', $context, $post);
        } else {
            $post->pinned = empty($post->pinned) ? 1 : 0;
            $post->revision++;
            $DB->update_record('local_ca_posts', $post);
            manager::event('pinned', $context, $post);
        }
        $transaction->allow_commit();
    } finally { $lock->release(); }
    redirect($back, get_string($action === 'delete' ? 'deleted' : 'pinupdated', manager::COMPONENT));
}
if ($action !== 'delete') { throw new moodle_exception('notallowed', manager::COMPONENT); }
$files = get_file_storage()->get_area_files($context->id, manager::COMPONENT, 'attachments', $postid, 'id', false);
$count = count($files) + count(get_file_storage()->get_area_files($context->id, manager::COMPONENT, 'message', $postid, 'id', false));
$info = (object)['title' => s($post->title ?: get_string('untitled', manager::COMPONENT)), 'count' => $count];
$confirm = new single_button(new moodle_url($url, ['revision' => $post->revision, 'sesskey' => sesskey()]),
    get_string('confirmbutton', manager::COMPONENT), 'post');
echo $OUTPUT->header();
echo html_writer::start_div('ca-shell ca-confirm');
echo $OUTPUT->heading(get_string('confirmdelete', manager::COMPONENT));
echo $OUTPUT->confirm(get_string('deletequestion', manager::COMPONENT, $info), $confirm, $back);
echo html_writer::end_div();
echo $OUTPUT->footer();
