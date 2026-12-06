<?php

/*
 * UserFrosting Account Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-account
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-account/blob/master/LICENSE.md (MIT License)
 */

/*
 * Account production config file for UserFrosting. You may override/extend this in your site's configuration file to customize deploy settings.
 */
return [
    /*
    * ----------------------------------------------------------------------
    * Throttles Configuration
    * ----------------------------------------------------------------------
    * Enable throttling in production mode.
    * See http://security.stackexchange.com/a/59550/74909 for the
    * inspiration for our throttling system
    */
    'throttles' => [
        'check_username_request' => [
            'method'   => 'ip',
            'interval' => 3600,
            'delays'   => [
                40 => 1000,
            ],
        ],
        'suggest_username' => [
            'method'   => 'ip',
            'interval' => 3600,
            'delays'   => [
                40 => 1000,
            ],
        ],
        'registration_attempt' => [
            'method'   => 'ip',
            'interval' => 3600,
            'delays'   => [
                2 => 5,
                3 => 10,
                4 => 20,
                5 => 40,
                6 => 80,
                7 => 600,
            ],
        ],
        'registration_email_attempt' => [
            'method'   => 'data',
            'interval' => 3600,
            'delays'   => [
                2 => 5,
                3 => 10,
                4 => 20,
                5 => 40,
                6 => 80,
                7 => 600,
            ],
        ],
        'sign_in_attempt' => [
            'method'   => 'ip',
            'interval' => 3600,
            'delays'   => [
                4 => 5,
                5 => 10,
                6 => 20,
                7 => 40,
                8 => 80,
                9 => 600,
            ],
        ],
        'account.password.reset.request' => [
            'method'   => 'ip',
            'interval' => 3600,
            'delays'   => [
                2 => 5,
                3 => 10,
                4 => 20,
                5 => 40,
                6 => 80,
                7 => 600,
            ],
        ],
        'otp.attempt.email' => [
            'method'   => 'data',
            'interval' => 3600,
            'delays'   => [
                2 => 10,
                3 => 100,
                4 => 300,
                5 => 600,
            ],
        ],
        'otp.attempt.ip' => [
            'method'   => 'ip',
            'interval' => 3600,
            'delays'   => [
                2 => 10,
                3 => 100,
                4 => 300,
                5 => 600,
            ],
        ],
        'account.verify.request' => [
            'method'   => 'ip',
            'interval' => 3600,
            'delays'   => [
                2 => 5,
                3 => 10,
                4 => 20,
                5 => 40,
                6 => 80,
                7 => 600,
            ],
        ],
        'account.verify.email' => [
            'method'   => 'ip',
            'interval' => 3600,
            'delays'   => [
                2 => 5,
                3 => 10,
                4 => 20,
                5 => 40,
                6 => 80,
                7 => 600,
            ],
        ],
    ],
];
