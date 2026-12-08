<?php
namespace local_courseannouncements\task;
defined('MOODLE_INTERNAL') || die();
use local_courseannouncements\local\manager;
class notify extends \core\task\adhoc_task {
    public function get_name() { return get_string('notificationtask', manager::COMPONENT); }
    public function execute() {
        global $DB;
        $d = $this->get_custom_data();
        $post = $DB->get_record('local_ca_posts', ['id'=>(int)$d->postid,'courseid'=>(int)$d->courseid]);
        $course = $DB->get_record('course',['id'=>(int)$d->courseid]);
        if (!$post || !$course) { return; }
        $context = \context_course::instance($course->id);
        $url = new \moodle_url('/local/courseannouncements/index.php',['id'=>$course->id,'post'=>$post->id]);
        $students = get_enrolled_users($context,'local/courseannouncements:view',0,'u.*',null,0,0,true);
        foreach ($students as $recipient) {
            if ($recipient->id == $post->userid || $recipient->deleted || $recipient->suspended || !manager::can_view($context,$recipient->id)) { continue; }
            try {
                if (!manager::is_student($context, (int)$recipient->id)) { continue; }
                $message = new \core\message\message();
                $message->component = manager::COMPONENT;
                $message->name = 'announcement';
                $message->userfrom = \core_user::get_noreply_user();
                $message->userto = $recipient;
                $message->subject = get_string('notificationtitle',manager::COMPONENT,$post->title ?: format_string($course->fullname));
                $body = get_string('notificationbody',manager::COMPONENT,format_string($course->fullname));
                $message->fullmessage = $body . "\n" . $url->out(false);
                $message->fullmessageformat = FORMAT_PLAIN;
                $message->fullmessagehtml = \html_writer::tag('p',s($body)) . \html_writer::link($url,get_string('announcements',manager::COMPONENT));
                $message->smallmessage = $body;
                $message->notification = 1;
                $message->contexturl = $url->out(false);
                $message->contexturlname = get_string('announcements',manager::COMPONENT);
                if (!message_send($message)) { mtrace('Announcement notification not delivered to student '.$recipient->id); }
            } catch (\Throwable $e) { mtrace('Announcement notification failed for student '.$recipient->id); }
        }
    }
}
