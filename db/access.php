<?php
defined('MOODLE_INTERNAL') || die();
$capabilities = [
    'local/courseannouncements:view' => ['captype' => 'read', 'contextlevel' => CONTEXT_COURSE,
        'archetypes' => ['student' => CAP_ALLOW, 'teacher' => CAP_ALLOW, 'editingteacher' => CAP_ALLOW, 'manager' => CAP_ALLOW]],
];
foreach (['post', 'editown', 'deleteown', 'pin', 'manage'] as $action) {
    $capabilities['local/courseannouncements:' . $action] = [
        'riskbitmask' => RISK_SPAM | RISK_PERSONAL,
        'captype' => 'write', 'contextlevel' => CONTEXT_COURSE,
        'archetypes' => $action === 'manage' ? ['manager' => CAP_ALLOW] :
            ['teacher' => CAP_ALLOW, 'editingteacher' => CAP_ALLOW, 'manager' => CAP_ALLOW],
    ];
}
