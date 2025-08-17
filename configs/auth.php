<?php

/**
 * Configure Session Authentication
 * used by auth_ functions
 */

return [
    'table' => 'users',                         // db table where users are registered
    'pk' => 'id',                               // tablle primary key
    'login' => 'email',                         // witch field $login are done with 
    'password' => 'password',                   // password column name
    'role' => 'role',                           // column or tables references where user role is retrived table1.field@table2.referencename
    'providers' => [
        // used by auth_login_token()
        // provider_name => column_name in table
        'google' => 'gg_token_id',
        'facebook' => 'fb_token_id',
        'github' => 'gh_token_id',
    ],
    'profiles' => [
        // user type|role => table
        'admin' => 'users'
    ],
];
