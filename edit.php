<?php
require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');
use local_courseannouncements\local\manager;
use local_courseannouncements\form\announcement_form;
$id = required_param('id', PARAM_INT);
$postid = optional_param('post', 0, PARAM_INT);
$course = get_course($id);
require_login($course, false);
$context = context_course::instance($id);
$post = $postid ? manager::get_post($id, $postid) : null;
manager::require_action($post ? 'edit' : 'post', $context, $post);
$back = new moodle_url('/local/courseannouncements/index.php', ['id' => $id]);
$url = new moodle_url('/local/courseannouncements/edit.php', ['id' => $id, 'post' => $postid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('course');
$PAGE->set_secondary_navigation(true);
$PAGE->set_title(get_string($post ? 'edit' : 'create', manager::COMPONENT));
$PAGE->set_heading(format_string($course->fullname));
$opts = manager::file_options($course, $context);
$opts['editing'] = (bool)$post;
$form = new announcement_form($url, $opts);
if ($form->is_cancelled()) { redirect($back); }
if ($data = $form->get_data()) {
    require_sesskey();
    if ((int)$data->id !== $id || (int)$data->post !== $postid) {
        throw new moodle_exception('notallowed', manager::COMPONENT);
    }
    $lock = $postid ? manager::lock($postid) : null;
    try {
        $transaction = $DB->start_delegated_transaction();
        if ($postid) {
            $record = manager::get_post($id, $postid);
            manager::require_action('edit', $context, $record);
            manager::check_revision($record, (int)$data->revision);
            $record->revision++;
        } else {
            manager::require_action('post', $context);
            $record = (object)['courseid' => $id, 'userid' => $USER->id, 'pinned' => 0,
                'title' => '', 'message' => '', 'messageformat' => FORMAT_HTML,
                'timecreated' => time(), 'timemodified' => time(), 'revision' => 1];
            $record->id = $DB->insert_record('local_ca_posts', $record);
        }
        $data = file_postupdate_standard_editor($data, 'message', $opts['editor'], $context,
            manager::COMPONENT, 'message', $record->id);
        $data = file_postupdate_standard_filemanager($data, 'attachments', $opts['attachments'], $context,
            manager::COMPONENT, 'attachments', $record->id);
        $record->title = trim($data->title ?? '');
        $record->message = $data->message;
        $record->messageformat = $data->messageformat;
        $record->timemodified = time();
        $DB->update_record('local_ca_posts', $record);
        manager::event($postid ? 'updated' : 'created', $context, $record);
        $transaction->allow_commit();
    } finally {
        if ($lock) { $lock->release(); }
    }
    $status = get_string($postid ? 'saved' : 'posted', manager::COMPONENT);
    if (!$postid && !empty($data->notify)) {
        try { manager::queue_notification($record->id, $id); }
        catch (\Throwable $e) { $status .= ' ' . get_string('notifyfailed', manager::COMPONENT); }
    }
    redirect($back, $status);
}
$initial = $post ? clone $post : (object)['message' => '', 'messageformat' => FORMAT_HTML, 'title' => '', 'revision' => 0];
$initial = file_prepare_standard_editor($initial, 'message', $opts['editor'], $context, manager::COMPONENT, 'message', $postid ?: null);
$initial = file_prepare_standard_filemanager($initial, 'attachments', $opts['attachments'], $context, manager::COMPONENT, 'attachments', $postid ?: null);
$initial->id = $id;
$initial->post = $postid;
$form->set_data($initial);
echo $OUTPUT->header();
echo html_writer::start_div('ca-shell ca-editor');
echo html_writer::link($back, get_string('back', manager::COMPONENT), ['class' => 'ca-back']);
echo $OUTPUT->heading(get_string($post ? 'edit' : 'create', manager::COMPONENT));
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
