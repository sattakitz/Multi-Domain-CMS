<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Legacy Database Connection Name
    |--------------------------------------------------------------------------
    | Import backend_articles.sql (sql_new_bk) into a temporary MySQL database
    | and configure LEGACY_DB_* in .env before running `php artisan cms:import-legacy`.
    */
    'connection' => env('LEGACY_DB_CONNECTION', 'legacy'),

    /*
    |--------------------------------------------------------------------------
    | Exact Legacy Table & Column Mapping (sql_new_bk / backend_articles.sql)
    |--------------------------------------------------------------------------
    */
    'tables' => [
        'role_user' => [
            'table' => 'role_user',
            'id' => 'id',
            'name' => 'name',
            'keyword' => 'keyword',
        ],
        'user' => [
            'table' => 'user',
            'id' => 'id',
            'role_id' => 'role_id',
            'firstname' => 'firstname',
            'lastname' => 'lastname',
            'username' => 'username',
            'password' => 'password',
            'image_path' => 'image_path',
        ],
        'category' => [
            'table' => 'category',
            'id' => 'id',
            'name' => 'name',
        ],
        'tag' => [
            'table' => 'tag',
            'id' => 'id',
            'name' => 'name',
            'tag_url' => 'tag_url',
            'user_id' => 'user_id',
            'create_at' => 'create_at',
        ],
        'articles' => [
            'table' => 'articles',
            'id' => 'id',
            'category_id' => 'category_id',
            'user_id' => 'user_id',
            'topic_name' => 'topic_name',
            'descripion' => 'descripion',          // สะกดตามตารางจริงใน SQL เดิม
            'image_banner' => 'image_banner',
            'view' => 'view',
            'keyword_seo' => 'keyword_seo',
            'descripion_seo' => 'descripion_seo',  // สะกดตามตารางจริงใน SQL เดิม
            'url_articles_seo' => 'url_articles_seo',
            'create_at' => 'create_at',
            'update_at' => 'update_at',
            'update_by' => 'update_by',
        ],
        'tag_log' => [
            'table' => 'tag_log',
            'id' => 'id',
            'tag_id' => 'tag_id',
            'articles_id' => 'articles_id',
            'create_by' => 'create_by',
        ],
        'image_articles' => [
            'table' => 'image_articles',
            'id' => 'id',
            'name' => 'name',
            'create_at' => 'create_at',
            'user_id' => 'user_id',
        ],
        'comment' => [
            'table' => 'comment',
            'id' => 'id',
            'user_id' => 'user_id',
            'avthur_name' => 'avthur_name',        // สะกดตามตารางจริงใน SQL เดิม
            'rating_score' => 'rating_score',
            'title' => 'title',
            'comment' => 'comment',
            'create_at' => 'create_at',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Legacy Role Mapping (รองรับทั้ง keyword: A/B และ name: Admin/Webmaster)
    |--------------------------------------------------------------------------
    */
    'role_map' => [
        'a' => 'admin_dev',
        'admin' => 'admin_dev',
        'admin_dev' => 'admin_dev',
        'superadmin' => 'admin_dev',
        'b' => 'admin_webmaster',
        'webmaster' => 'admin_webmaster',
        'admin_webmaster' => 'admin_webmaster',
    ],
];
