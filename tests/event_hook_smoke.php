<?php
// CLI-only isolated regression test. Does not bootstrap a live LMS.
namespace core\event {
    abstract class base {
        protected $data = [];
        const LEVEL_PARTICIPATING = 2;
        public static $triggered = [];
        abstract protected function init();
        public static function create($data) {
            $name = (new \ReflectionClass(static::class))->getShortName();
            if (!preg_match('/^[a-z]+(?:_[a-z]+)+$/', $name)) {
                throw new \Exception('Invalid event class name: ' . $name);
            }
            $event = new static();
            $event->data = $data;
            $event->init();
            if (isset($data['objectid']) !== isset($event->data['objecttable'])) {
                throw new \Exception('Invalid event object metadata');
            }
            return $event;
        }
        public function add_record_snapshot($table, $post) {
            if ($table !== $this->data['objecttable'] || $post->id !== $this->data['objectid']) {
                throw new \Exception('Invalid snapshot');
            }
        }
        public function trigger() { self::$triggered[] = static::class; }
    }
}
namespace core\hook\output { class before_standard_head_html_generation {} }
namespace {
    if (PHP_SAPI !== 'cli') { exit(1); }
    define('MOODLE_INTERNAL', true); define('SITEID', 1);
    class context_course { public $instanceid = 2; }
    class coding_exception extends \Exception {}
    class moodle_url { public function __construct($url) {} public function out($escaped) { return '/local/courseannouncements/index.php'; } }
    class requirements { public $calls = []; public function js_call_amd(...$args) { $this->calls[] = $args; } }
    $USER = (object)['id'=>7]; $initial = false; $installed = true; $canview = true;
    function during_initial_install() { global $initial; return $initial; }
    function get_config($component, $key) { global $installed; return $installed ? 2026120802 : false; }
    function get_string($key, $component) { return $key; }
    function isguestuser($id) { return false; }
    function has_capability($cap, $ctx, $userid=null) { global $canview; return $canview; }
    function is_enrolled(...$args) { return true; }
    function get_course($id) { return (object)['visible'=>1]; }
    function check($condition, $label) { global $count; if (!$condition) { throw new \Exception($label); } $count++; }
    $count = 0;
    require __DIR__.'/../classes/local/manager.php';
    require __DIR__.'/../classes/hook_callbacks.php';
    require __DIR__.'/../lib.php';
    foreach (glob(__DIR__.'/../classes/event/*.php') as $file) { require $file; }
    $ctx = new context_course(); $post = (object)['id'=>12];
    $expected = ['viewed'=>'announcement_feed_viewed', 'created'=>'announcement_created', 'updated'=>'announcement_updated', 'deleted'=>'announcement_deleted', 'pinned'=>'announcement_pinned'];
    foreach ($expected as $type=>$class) {
        \local_courseannouncements\local\manager::event($type, $ctx, $type === 'viewed' ? null : $post);
        check(end(\core\event\base::$triggered) === 'local_courseannouncements\\event\\'.$class, 'event '.$type);
    }
    try { \local_courseannouncements\local\manager::event('bad', $ctx); throw new \Exception('Unexpected dispatch'); }
    catch (coding_exception $e) { check(true, 'unknown event rejected'); }
    require __DIR__.'/../db/hooks.php';
    check(count($callbacks) === 1 && is_callable($callbacks[0]['callback']), 'valid hook registration');
    check(!function_exists('local_courseannouncements_before_standard_html_head'), 'no deprecated callback');
    $hook = new \core\hook\output\before_standard_head_html_generation();
    $PAGE = (object)['course'=>(object)['id'=>2], 'context'=>$ctx, 'requires'=>new requirements()];
    $call = $callbacks[0]['callback'];
    $call($hook);
    check(count($PAGE->requires->calls) === 1, 'allowed course registers navigation');
    $canview = false; $call($hook); check(count($PAGE->requires->calls) === 1, 'denied course skipped');
    $canview = true; $PAGE->course->id = SITEID; $call($hook); check(count($PAGE->requires->calls) === 1, 'site skipped');
    $PAGE->course->id = 2; $initial = true; $call($hook); check(count($PAGE->requires->calls) === 1, 'install skipped');
    $initial = false; $installed = false; $call($hook); check(count($PAGE->requires->calls) === 1, 'uninstalled skipped');
    $installed = true; $PAGE->context = new \stdClass(); $call($hook); check(count($PAGE->requires->calls) === 1, 'noncourse context skipped');
    echo "$count isolated event and hook checks passed.\n";
}
