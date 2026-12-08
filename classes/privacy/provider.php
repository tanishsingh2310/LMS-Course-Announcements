<?php
namespace local_courseannouncements\privacy;
defined('MOODLE_INTERNAL') || die();
use core_privacy\local\metadata\collection;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\writer;
use local_courseannouncements\local\manager;
class provider implements \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider, \core_privacy\local\request\core_userlist_provider {
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_ca_posts', [
            'userid'=>'privacy:metadata:userid','courseid'=>'privacy:metadata:courseid',
            'title'=>'privacy:metadata:title','message'=>'privacy:metadata:message',
            'timecreated'=>'privacy:metadata:timecreated','timemodified'=>'privacy:metadata:timemodified'],
            'privacy:metadata:local_ca_posts');
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:files');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:messages');
        return $collection;
    }
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $list->add_from_sql('SELECT DISTINCT c.id FROM {context} c JOIN {local_ca_posts} p ON p.courseid=c.instanceid WHERE c.contextlevel=:level AND p.userid=:uid',
            ['level'=>CONTEXT_COURSE,'uid'=>$userid]);
        return $list;
    }
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_COURSE) { return; }
        $userlist->add_from_sql('userid','SELECT DISTINCT userid FROM {local_ca_posts} WHERE courseid=:course',['course'=>$context->instanceid]);
    }
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_COURSE) { continue; }
            foreach ($DB->get_records('local_ca_posts',['courseid'=>$context->instanceid,'userid'=>$contextlist->get_user()->id]) as $post) {
                $path = [get_string('privacy:export',manager::COMPONENT), (string)$post->id];
                writer::with_context($context)->export_data($path,$post);
                foreach (['message','attachments'] as $area) {
                    writer::with_context($context)->export_area_files(array_merge($path,[$area]),manager::COMPONENT,$area,$post->id);
                }
            }
        }
    }
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context->contextlevel !== CONTEXT_COURSE) { return; }
        foreach ($DB->get_records('local_ca_posts',['courseid'=>$context->instanceid]) as $post) { manager::delete_post($post,$context); }
    }
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_COURSE) { continue; }
            foreach ($DB->get_records('local_ca_posts',['courseid'=>$context->instanceid,'userid'=>$contextlist->get_user()->id]) as $post) { manager::delete_post($post,$context); }
        }
    }
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_COURSE) { return; }
        foreach ($userlist->get_userids() as $userid) {
            foreach ($DB->get_records('local_ca_posts',['courseid'=>$context->instanceid,'userid'=>$userid]) as $post) { manager::delete_post($post,$context); }
        }
    }
}
