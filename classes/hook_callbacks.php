<?php
namespace local_courseannouncements;

defined('MOODLE_INTERNAL') || die();

/** Modern output hook for the scoped course-navigation enhancement. */
final class hook_callbacks {
    public static function before_standard_head_html_generation(
        \core\hook\output\before_standard_head_html_generation $hook
    ): void {
        global $PAGE;
        if (during_initial_install() || !get_config('local_courseannouncements', 'version') ||
                !$PAGE || $PAGE->course->id == SITEID) {
            return;
        }
        $context = $PAGE->context;
        if (!($context instanceof \context_course) ||
                !\local_courseannouncements\local\manager::can_view($context)) {
            return;
        }
        $PAGE->requires->js_call_amd('local_courseannouncements/navigation', 'init', [
            $PAGE->course->id,
            (new \moodle_url('/local/courseannouncements/index.php'))->out(false),
            get_string('announcements', 'local_courseannouncements'),
        ]);
    }
}
