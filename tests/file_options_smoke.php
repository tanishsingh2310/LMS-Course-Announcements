<?php
// CLI-only isolated regression test; does not bootstrap a live LMS.
if (PHP_SAPI !== 'cli') { exit(1); }
define('MOODLE_INTERNAL', true);
class context_course {}
function get_max_upload_file_size($site, $course) { return min($site, $course); }
require __DIR__ . '/../classes/local/manager.php';
use local_courseannouncements\local\manager;
$dir = sys_get_temp_dir() . '/ca_file_options_' . bin2hex(random_bytes(8));
mkdir($dir, 0700);
mkdir($dir . '/repository', 0700);
file_put_contents($dir . '/repository/lib.php', "<?php\ndefine('FILE_INTERNAL', 2);\n");
$CFG = (object)['dirroot' => $dir, 'maxbytes' => 10485760];
$course = (object)['maxbytes' => 5242880];
$ctx = new context_course();
$n = 0;
function check($ok, $label) { global $n; if (!$ok) { throw new Exception($label); } $n++; }
try {
    check(!defined('FILE_INTERNAL'), 'cold start');
    $opts = manager::file_options($course, $ctx);
    check(defined('FILE_INTERNAL'), 'repository loaded');
    check($opts['attachments']['return_types'] === FILE_INTERNAL, 'internal attachments');
    check($opts['attachments']['maxfiles'] === 10 && $opts['attachments']['maxbytes'] === 5242880, 'limits preserved');
    check($opts['editor']['context'] === $ctx && $opts['editor']['accepted_types'] === ['image'], 'editor options preserved');
    check(manager::file_options($course, $ctx) === $opts, 'repeat initialization');
    echo "$n isolated file option checks passed.\n";
} finally {
    unlink($dir . '/repository/lib.php');
    rmdir($dir . '/repository');
    rmdir($dir);
}
