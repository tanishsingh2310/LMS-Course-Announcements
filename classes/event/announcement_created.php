<?php
namespace local_courseannouncements\event;
defined('MOODLE_INTERNAL') || die();
class announcement_created extends \core\event\base {
    protected function init() {
        $this->data['objecttable'] = 'local_ca_posts';
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
    }
    public static function get_name() { return get_string('eventcreated', 'local_courseannouncements'); }
    public function get_description() { return "User {$this->userid} created an announcement in course {$this->courseid}."; }
    public function get_url() { return new \moodle_url('/local/courseannouncements/index.php', ['id' => $this->courseid]); }
}
