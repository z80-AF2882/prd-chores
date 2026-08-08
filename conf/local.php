<?php

return [
    'dev' => true,
    'apiPath' => '/chores',
    'db' => [
        'host' => 'localhost',
        'port' => 5432,
        'database' => 'chores',
        'user' => 'chores',
        'password' => 'chores',
        'schema' => 'chores',
    ],
    'jwt' => [
        'issuer' => 'chores',
        'secret' => '8aae62365323bf43a4f5b94f0bf9882e707f5695b962de8bd525910182fceee8',
        'algorithm' => 'HS256',
        'expire' => 3600,

    ]
];