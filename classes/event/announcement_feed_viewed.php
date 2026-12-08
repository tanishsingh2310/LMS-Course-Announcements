<?php
namespace local_courseannouncements\event;
defined('MOODLE_INTERNAL') || die();
class announcement_feed_viewed extends \core\event\base {
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
    }
    public static function get_name() { return get_string('eventviewed', 'local_courseannouncements'); }
    public function get_description() { return "User {$this->userid} viewed the announcement feed in course {$this->courseid}."; }
    public function get_url() { return new \moodle_url('/local/courseannouncements/index.php', ['id' => $this->courseid]); }
}
