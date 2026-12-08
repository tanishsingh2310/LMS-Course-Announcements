<?php
// CLI-only isolated checks. Does not bootstrap an LMS.
if (PHP_SAPI !== 'cli') { exit(1); }
define('MOODLE_INTERNAL', true);
class context_course {}
function is_siteadmin($id) { return $id === 1; }
function get_user_roles($context, $id, $parents) {
    if (!$parents) { throw new Exception('Inherited roles must be included'); }
    return array_map(static function($name) { return (object)['shortname'=>$name]; }, [1=>['students'], 2=>['students'], 3=>['teacher'], 4=>['teacher','students'], 5=>[], 6=>['student']][$id] ?? []);
}
require __DIR__.'/../classes/local/manager.php';
use local_courseannouncements\local\manager;
$n = 0;
function check($ok, $label) { global $n; if (!$ok) { throw new Exception($label); } $n++; }
$ctx = new context_course();
foreach ([1=>false,2=>true,3=>false,4=>true,5=>false,6=>false] as $id=>$expected) {
    check(manager::is_student($ctx,$id) === $expected, 'student role '.$id);
}
require __DIR__.'/../lang/en/local_courseannouncements.php';
check($string['notify'] === 'Send a notification to enrolled students', 'notification wording');
check($string['download'] === 'Download', 'visible download label');
$index = file_get_contents(__DIR__.'/../index.php');
check(strpos($index, "get_string('downloadfile', \$c, \$file->get_filename())") !== false, 'file-specific accessible label');
check(strpos($index, "\$file->get_filename(),true)") !== false, 'forced download URL preserved');
$task = file_get_contents(__DIR__.'/../classes/task/notify.php');
check(strpos($task, 'manager::is_student($context, (int)$recipient->id)') !== false, 'task filters recipients');
$css = file_get_contents(__DIR__.'/../styles.css');
check(strpos($css, '.ca-shell .ca-download') !== false && strpos($css, 'max-width:420px') !== false, 'scoped and responsive styling');
echo "$n isolated download and student checks passed.\n";
