<?php
defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\output\before_standard_head_html_generation::class,
        'callback' => '\\local_courseannouncements\\hook_callbacks::before_standard_head_html_generation',
    ],
];
