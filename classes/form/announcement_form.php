<?php
namespace local_courseannouncements\form;
defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/formslib.php');
class announcement_form extends \moodleform {
    protected function definition() {
        $m = $this->_form;
        $c = 'local_courseannouncements';
        $opts = $this->_customdata;
        foreach (['id','post','revision'] as $key) {
            $m->addElement('hidden', $key); $m->setType($key, PARAM_INT);
        }
        $m->addElement('text', 'title', get_string('title', $c), ['maxlength' => 255, 'size' => 60]);
        $m->setType('title', PARAM_TEXT);
        $m->addRule('title', null, 'maxlength', 255, 'server');
        $m->addElement('editor', 'message_editor', get_string('message', $c), ['rows' => 8], $opts['editor']);
        $m->setType('message_editor', PARAM_RAW);
        $m->addElement('filemanager', 'attachments_filemanager', get_string('attachments', $c), null, $opts['attachments']);
        $m->addElement('static', 'filehint', '', get_string('filelimit', $c));
        if (!$opts['editing']) {
            $m->addElement('advcheckbox', 'notify', get_string('notify', $c));
            $m->setDefault('notify', 1);
        }
        $this->add_action_buttons(true, get_string($opts['editing'] ? 'save' : 'post', $c));
    }
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $text = $data['message_editor']['text'] ?? '';
        $clean = clean_text($text, $data['message_editor']['format'] ?? FORMAT_HTML);
        $plain = trim(html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (!preg_match('/[^\s\x{00A0}]/u', $plain) && !preg_match('/<img\b[^>]*\bsrc\s*=/i', $clean)) {
            $errors['message_editor'] = get_string('requiredmessage', 'local_courseannouncements');
        }
        return $errors;
    }
}
