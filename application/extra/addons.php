<?php

return [
    'autoload' => false,
    'hooks' => [
        'config_init' => [
            'qcloudsms',
        ],
        'sms_send' => [
            'qcloudsms',
        ],
        'sms_notice' => [
            'qcloudsms',
        ],
        'sms_check' => [
            'qcloudsms',
        ],
    ],
    'route' => [],
    'priority' => [],
    'domain' => '',
];
