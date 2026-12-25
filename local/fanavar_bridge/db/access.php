<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = [
    'local/fanavar_bridge:use' => [
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'manager' => CAP_ALLOW,
            'editingteacher' => CAP_ALLOW
        ],
    ],
];
