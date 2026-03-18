<?php

return [
    'domain'          => env('APP_DOMAIN', 'app.test'),
    'master_domain'   => env('MASTER_DOMAIN', 'admin.app.test'),
    'central_domains' => explode(',', env('CENTRAL_DOMAINS', 'admin.app.test,app.test')),
];
