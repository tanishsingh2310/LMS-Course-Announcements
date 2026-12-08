<?php
require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');
use local_courseannouncements\local\manager;
$id = required_param('id', PARAM_INT);
$search = trim(optional_param('q', '', PARAM_TEXT));
$filter = optional_param('filter', 'all', PARAM_ALPHA);
$page = max(0, optional_param('page', 0, PARAM_INT));
$focus = optional_param('post', 0, PARAM_INT);
$course = get_course($id);
require_login($course, false);
$context = context_course::instance($id);
manager::require_view($context);
$filter = in_array($filter, ['all','pinned','attachments'], true) ? $filter : 'all';
$base = new moodle_url('/local/courseannouncements/index.php', ['id' => $id]);
$url = new moodle_url($base, ['q' => $search, 'filter' => $filter]);
$PAGE->set_url(new moodle_url($url, ['page' => $page, 'post' => $focus]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('course');
$PAGE->set_secondary_navigation(true);
$PAGE->set_title(get_string('announcements', manager::COMPONENT));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->requires->js_call_amd('local_courseannouncements/feed', 'init', [get_string('copied', manager::COMPONENT)]);
// Fetch author records separately to avoid ambiguous aliases and retain posts by deleted users.
$where = 'p.courseid = :courseid';
$params = ['courseid' => $id];
if ($focus) { $where .= ' AND p.id = :focus'; $params['focus'] = $focus; }
if ($filter === 'pinned') { $where .= ' AND p.pinned = 1'; }
if ($filter === 'attachments') {
    $where .= " AND EXISTS (SELECT 1 FROM {files} f WHERE f.contextid = :ctx AND f.component = :comp AND f.filearea = :area AND f.itemid = p.id AND f.filename <> :dot)";
    $params += ['ctx' => $context->id, 'comp' => manager::COMPONENT, 'area' => 'attachments', 'dot' => '.'];
}
if ($search !== '') {
    $like = '%' . $DB->sql_like_escape($search) . '%';
    $parts = [];
    foreach (['p.title','p.message','u.firstname','u.lastname', $DB->sql_concat('u.firstname', "' '", 'u.lastname')] as $i => $field) {
        $parts[] = $DB->sql_like($field, ':q'.$i, false);
        $params['q'.$i] = $like;
    }
    $where .= ' AND (' . implode(' OR ', $parts) . ')';
}
$from = " FROM {local_ca_posts} p LEFT JOIN {user} u ON u.id = p.userid WHERE $where";
$total = $DB->count_records_sql('SELECT COUNT(1)' . $from, $params);
$perpage = 15;
$page = min($page, max(0, (int)ceil($total / $perpage) - 1));
$posts = $DB->get_records_sql('SELECT p.*' . $from . ' ORDER BY p.pinned DESC, p.timecreated DESC, p.id DESC', $params, $page*$perpage, $perpage);
manager::event('viewed', $context);
$c = manager::COMPONENT;
echo $OUTPUT->header();
echo html_writer::start_div('ca-shell');
echo html_writer::tag('h2', get_string('announcements', $c), ['class' => 'ca-heading']);
if ($focus) { echo html_writer::link($base, get_string('back', $c), ['class' => 'ca-back']); }
if (manager::allowed('post', $context)) {
    $compose = new moodle_url('/local/courseannouncements/edit.php', ['id' => $id]);
    echo html_writer::link($compose, $OUTPUT->user_picture($USER, ['size' => 42, 'link' => false]) .
        html_writer::span(get_string('compose', $c), 'ca-compose-text') . html_writer::span('+', 'ca-compose-plus', ['aria-hidden' => 'true']),
        ['class' => 'ca-compose']);
}
echo html_writer::start_tag('form', ['method' => 'get', 'action' => $base->out_omit_querystring(), 'class' => 'ca-search', 'role' => 'search']);
echo html_writer::empty_tag('input', ['type'=>'hidden','name'=>'id','value'=>$id]);
echo html_writer::empty_tag('input', ['type'=>'search','name'=>'q','value'=>$search,'placeholder'=>get_string('search',$c),'aria-label'=>get_string('search',$c),'class'=>'form-control']);
echo html_writer::select(['all'=>get_string('all',$c),'pinned'=>get_string('pinned',$c),'attachments'=>get_string('withattachments',$c)], 'filter', $filter, false, ['class'=>'form-select custom-select','aria-label'=>get_string('all',$c)]);
echo html_writer::tag('button', get_string('searchbutton',$c), ['type'=>'submit','class'=>'btn ca-primary']);
if ($search !== '' || $filter !== 'all') { echo html_writer::link($base, get_string('clear',$c), ['class'=>'ca-back']); }
echo html_writer::end_tag('form');
if (!$posts) {
    echo html_writer::div(get_string(($search !== '' || $filter !== 'all' || $focus) ? 'nofound' : 'empty', $c), 'ca-empty');
}
$authors = [];
foreach ($posts as $post) {
    $author = $authors[$post->userid] ?? ($authors[$post->userid] = $DB->get_record('user', ['id'=>$post->userid]));
    $authorname = $author && !$author->deleted ? s(fullname($author)) : get_string('unknownauthor',$c);
    $picture = $author && !$author->deleted ? $OUTPUT->user_picture($author,['size'=>48,'link'=>false]) : '';
    $permalink = new moodle_url($base, ['post'=>$post->id]);
    echo html_writer::start_tag('article',['class'=>'ca-card'.($post->pinned?' ca-pinned':''),'id'=>'announcement-'.$post->id]);
    if ($post->pinned) { echo html_writer::div('&#128204; '.get_string('pinnedlabel',$c), 'ca-pinlabel'); }
    echo html_writer::start_div('ca-card-head');
    echo html_writer::div($picture,'ca-avatar');
    echo html_writer::div(html_writer::div($authorname,'ca-author') . html_writer::div(userdate($post->timecreated) .
        ($post->timemodified > $post->timecreated ? ' · '.get_string('edited',$c) : ''),'ca-date'),'ca-authorbox');
    if (manager::allowed('edit',$context,$post) || manager::allowed('delete',$context,$post) || manager::allowed('pin',$context,$post)) {
    echo html_writer::start_tag('details',['class'=>'ca-menu']);
    echo html_writer::tag('summary','&#8942;',['aria-label'=>get_string('actions')]);
    echo html_writer::start_div('ca-menu-items');
    if (manager::allowed('edit',$context,$post)) {
        echo html_writer::link(new moodle_url('/local/courseannouncements/edit.php',['id'=>$id,'post'=>$post->id]),get_string('edit',$c));
    }
    if (manager::allowed('pin',$context,$post)) {
        $pinurl = new moodle_url('/local/courseannouncements/action.php',['id'=>$id,'post'=>$post->id,'action'=>'pin','revision'=>$post->revision,'sesskey'=>sesskey()]);
        echo $OUTPUT->single_button($pinurl,get_string($post->pinned?'unpin':'pin',$c),'post');
    }
    echo html_writer::tag('button',get_string('copylink',$c),['type'=>'button','class'=>'ca-copy','data-url'=>$permalink->out(false)]);
    if (manager::allowed('delete',$context,$post)) {
        echo html_writer::link(new moodle_url('/local/courseannouncements/action.php',['id'=>$id,'post'=>$post->id,'action'=>'delete']),get_string('delete',$c),['class'=>'ca-delete']);
    }
    echo html_writer::end_div();
    echo html_writer::end_tag('details');
    }
    echo html_writer::end_div();
    if ($post->title !== '') { echo html_writer::tag('h3',s($post->title),['class'=>'ca-title']); }
    $content = file_rewrite_pluginfile_urls($post->message,'pluginfile.php',$context->id,$c,'message',$post->id);
    echo html_writer::div(format_text($content,$post->messageformat,['context'=>$context,'noclean'=>false,'filter'=>true]),'ca-content');
    $files = get_file_storage()->get_area_files($context->id,$c,'attachments',$post->id,'filename',false);
    if ($files) {
        echo html_writer::start_div('ca-attachments');
        foreach ($files as $file) {
            $fileurl = moodle_url::make_pluginfile_url($context->id,$c,'attachments',$post->id,$file->get_filepath(),$file->get_filename(),true);
            $preview = '';
            if (in_array($file->get_mimetype(),['image/png','image/jpeg','image/gif','image/webp'],true)) {
                $previewurl = moodle_url::make_pluginfile_url($context->id,$c,'attachments',$post->id,$file->get_filepath(),$file->get_filename(),false);
                $preview = html_writer::empty_tag('img',['src'=>$previewurl->out(false),'alt'=>'','loading'=>'lazy','class'=>'ca-thumbnail']);
            }
            if (!$preview) { $preview = $OUTPUT->pix_icon(file_file_icon($file), '', 'moodle', ['class'=>'ca-fileicon']); }
            echo html_writer::link($fileurl, $preview . html_writer::span(html_writer::span(s($file->get_filename()),'ca-filename') . html_writer::span(display_size($file->get_filesize()),'ca-date'),'ca-filetext') . html_writer::span(html_writer::span('&#8595;', 'ca-download-icon', ['aria-hidden'=>'true']) . html_writer::span(get_string('download', $c), 'ca-download-label'), 'ca-download'), ['class'=>'ca-file', 'aria-label'=>get_string('downloadfile', $c, $file->get_filename())]);
        }
        echo html_writer::end_div();
    }
    echo html_writer::end_tag('article');
}
echo $OUTPUT->paging_bar($total,$page,$perpage,$url);
echo html_writer::end_div();
echo $OUTPUT->footer();
