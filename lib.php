<?php
defined('MOODLE_INTERNAL') || die();

/** Add a native course navigation link. No other navigation nodes are modified. */
function local_courseannouncements_extend_settings_navigation($settingsnav, $context) {
    global $PAGE;
    if ($context->contextlevel !== CONTEXT_COURSE || $PAGE->course->id == SITEID ||
            !\local_courseannouncements\local\manager::can_view($context)) {
        return;
    }
    $parent = $settingsnav->find('courseadmin', navigation_node::TYPE_COURSE);
    if (!$parent || $parent->get('local_courseannouncements')) {
        return;
    }
    $url = new moodle_url('/local/courseannouncements/index.php', ['id' => $context->instanceid]);
    $node = $parent->add(get_string('announcements', 'local_courseannouncements'), $url,
        navigation_node::TYPE_SETTING, null, 'local_courseannouncements');
    $node->set_force_into_more_menu(false);
    if (method_exists($node, 'set_show_in_secondary_navigation')) {
        $node->set_show_in_secondary_navigation(true);
    }
    if ($PAGE->url->compare($url, URL_MATCH_BASE) ||
            $PAGE->url->compare(new moodle_url('/local/courseannouncements/edit.php'), URL_MATCH_BASE) ||
            $PAGE->url->compare(new moodle_url('/local/courseannouncements/action.php'), URL_MATCH_BASE)) {
        $node->make_active();
    }
}

/** Serve only files of a visible announcement in the requested course. */
function local_courseannouncements_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB;
    if ($context->contextlevel !== CONTEXT_COURSE || $context->instanceid != $course->id ||
            !in_array($filearea, ['message', 'attachments'], true) || count($args) < 2) {
        return false;
    }
    require_login($course, false);
    if (!\local_courseannouncements\local\manager::can_view($context)) {
        return false;
    }
    $id = (int)array_shift($args);
    if (!$DB->record_exists('local_ca_posts', ['id' => $id, 'courseid' => $course->id])) {
        return false;
    }
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    $file = get_file_storage()->get_file($context->id, 'local_courseannouncements', $filearea, $id, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }
    // Only raster images are served inline. Other files are always downloads.
    $inline = in_array($file->get_mimetype(), ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true);
    send_stored_file($file, 0, 0, $forcedownload || !$inline, $options);
}
