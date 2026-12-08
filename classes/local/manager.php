<?php
namespace local_courseannouncements\local;
defined('MOODLE_INTERNAL') || die();

final class manager {
    public const COMPONENT = 'local_courseannouncements';
    public static function can_view(\context_course $context, $userid = null): bool {
        global $USER;
        $userid = $userid ?? $USER->id;
        return $context->instanceid != SITEID && $userid > 0 && !isguestuser($userid) &&
            has_capability('local/courseannouncements:view', $context, $userid) &&
            (is_enrolled($context, $userid, '', true) || has_capability('moodle/course:view', $context, $userid)) &&
            (!empty(get_course($context->instanceid)->visible) ||
                has_capability('moodle/course:viewhiddencourses', $context, $userid));
    }
    /** Notification recipients must have the institutional student role in the course context chain. */
    public static function is_student(\context_course $context, int $userid): bool {
        if (is_siteadmin($userid)) { return false; }
        foreach (get_user_roles($context, $userid, true) as $role) {
            if ($role->shortname === 'students') { return true; }
        }
        return false;
    }
    public static function require_view(\context_course $context): void {
        if (!self::can_view($context)) {
            throw new \moodle_exception('notallowed', self::COMPONENT);
        }
    }
    public static function allowed(string $action, \context_course $context, ?\stdClass $post = null): bool {
        global $USER;
        if (!self::can_view($context) || ($post && $post->courseid != $context->instanceid)) {
            return false;
        }
        if (has_capability('local/courseannouncements:manage', $context)) {
            return in_array($action, ['post','edit','delete','pin'], true);
        }
        if ($action === 'post' || $action === 'pin') {
            return has_capability('local/courseannouncements:' . $action, $context);
        }
        return in_array($action, ['edit','delete'], true) && $post && $post->userid == $USER->id &&
            has_capability('local/courseannouncements:' . $action . 'own', $context);
    }
    public static function require_action(string $action, \context_course $context, ?\stdClass $post = null): void {
        if (!self::allowed($action, $context, $post)) {
            throw new \moodle_exception('notallowed', self::COMPONENT);
        }
    }
    public static function get_post(int $courseid, int $id): \stdClass {
        global $DB;
        $post = $DB->get_record('local_ca_posts', ['courseid' => $courseid, 'id' => $id]);
        if (!$post) {
            throw new \moodle_exception('missing', self::COMPONENT);
        }
        return $post;
    }
    public static function lock(int $id) {
        $factory = \core\lock\lock_config::get_lock_factory(self::COMPONENT);
        $lock = $factory->get_lock('post_' . $id, 10);
        if (!$lock) { throw new \moodle_exception('stale', self::COMPONENT); }
        return $lock;
    }
    public static function check_revision(\stdClass $post, int $revision): void {
        if ((int)$post->revision !== $revision) { throw new \moodle_exception('stale', self::COMPONENT); }
    }
    public static function file_options(\stdClass $course, \context_course $context): array {
        global $CFG;
        require_once($CFG->dirroot . '/repository/lib.php');
        $max = get_max_upload_file_size($CFG->maxbytes, $course->maxbytes);
        return ['editor' => ['context' => $context, 'maxfiles' => 10, 'maxbytes' => $max,
            'subdirs' => 0, 'trusttext' => false, 'noclean' => false, 'accepted_types' => ['image']],
            'attachments' => ['maxfiles' => 10, 'maxbytes' => $max, 'subdirs' => 0,
                'accepted_types' => '*', 'return_types' => \FILE_INTERNAL]];
    }
    public static function delete_post(\stdClass $post, \context_course $context): void {
        global $DB;
        $DB->delete_records('local_ca_posts', ['id' => $post->id, 'courseid' => $context->instanceid]);
        foreach (['message','attachments'] as $area) {
            get_file_storage()->delete_area_files($context->id, self::COMPONENT, $area, $post->id);
        }
    }
    public static function course_deleted(\core\event\course_deleted $event): void {
        global $DB;
        $DB->delete_records('local_ca_posts', ['courseid' => $event->objectid]);
        // Course context deletion removes associated file areas.
    }
    public static function event(string $type, \context_course $context, ?\stdClass $post = null): void {
        $classes = [
            'viewed' => \local_courseannouncements\event\announcement_feed_viewed::class,
            'created' => \local_courseannouncements\event\announcement_created::class,
            'updated' => \local_courseannouncements\event\announcement_updated::class,
            'deleted' => \local_courseannouncements\event\announcement_deleted::class,
            'pinned' => \local_courseannouncements\event\announcement_pinned::class,
        ];
        if (!isset($classes[$type])) {
            throw new \coding_exception('Unknown announcement event type.');
        }
        $class = $classes[$type];
        $data = ['context' => $context];
        if ($post) { $data['objectid'] = $post->id; }
        $event = $class::create($data);
        if ($post) { $event->add_record_snapshot('local_ca_posts', $post); }
        $event->trigger();
    }
    public static function queue_notification(int $postid, int $courseid): void {
        $task = new \local_courseannouncements\task\notify();
        $task->set_custom_data(['postid' => $postid, 'courseid' => $courseid]);
        \core\task\manager::queue_adhoc_task($task, true);
    }
}
