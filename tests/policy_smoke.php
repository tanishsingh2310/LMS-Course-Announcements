<?php
// CLI-only isolated permission-policy smoke test. No LMS bootstrap needed.
if (PHP_SAPI !== 'cli') { exit(1); }
define('MOODLE_INTERNAL', true); define('SITEID', 1);
class context_course { public $instanceid = 2; }
class moodle_exception extends Exception { public function __construct($code, $component = "") { parent::__construct($component . ":" . $code); } }
$USER = (object)['id'=>7]; $caps=[]; $enrolled=true; $visible=true; $guest=false;
function isguestuser($id) { global $guest; return $guest; }
function has_capability($name,$ctx,$userid=null) { global $caps; return !empty($caps[$name]); }
function is_enrolled(...$args) { global $enrolled; return $enrolled; }
function get_course($id) { global $visible; return (object)['visible'=>$visible]; }
require __DIR__.'/../classes/local/manager.php';
use local_courseannouncements\local\manager;
$ctx=new context_course(); $own=(object)['userid'=>7,'courseid'=>2,'revision'=>3]; $other=(object)['userid'=>8,'courseid'=>2]; $foreign=(object)['userid'=>7,'courseid'=>3];
$n=0; function check($value,$label) { global $n; if (!$value) { throw new Exception($label); } $n++; }
check(!manager::can_view($ctx),'no view');
$caps['local/courseannouncements:view']=true; check(manager::can_view($ctx),'view');
check(!manager::allowed('post',$ctx),'student post denied');
check(!manager::allowed('edit',$ctx,$own),'student edit denied');
$caps['local/courseannouncements:post']=true; check(manager::allowed('post',$ctx),'staff post');
$caps['local/courseannouncements:editown']=true; check(manager::allowed('edit',$ctx,$own),'own edit');
check(!manager::allowed('edit',$ctx,$other),'others edit denied');
check(!manager::allowed('edit',$ctx,$foreign),'foreign course denied');
$caps['local/courseannouncements:manage']=true; check(manager::allowed('delete',$ctx,$other),'manager delete');
$enrolled=false; check(!manager::can_view($ctx),'unenrolled denied');
$caps['moodle/course:view']=true; check(manager::can_view($ctx),'authorised staff course access');
$visible=false; check(!manager::can_view($ctx),'hidden course denied');
$caps['moodle/course:viewhiddencourses']=true; check(manager::can_view($ctx),'authorised hidden course');
$guest=true; check(!manager::can_view($ctx),'guest denied');
$guest=false; $ctx->instanceid=SITEID; check(!manager::can_view($ctx),'front page denied');
manager::check_revision($own,3); check(true,'valid revision');
try { manager::check_revision($own,2); check(false,'stale should throw'); } catch (moodle_exception $e) { check(true,'stale denied'); }
echo "$n isolated permission/revision checks passed.\n";
