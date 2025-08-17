<?php

return [
    'uploads_dir' => env('UPLOADS_DIR', DIR_STORAGE . '/uploads'),
    'max_upload_size' => 10485760, // 10MB
    'allowed_file_types' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'docx'],
    'tmp_dir' => sys_get_temp_dir(),
    'token_duration' => 3600,
    'public' => [
        'dir' => DIR_STORAGE . '/uploads',
        'url' => '/uploads/'
    ],
    'private' => [
        'dir' => DIR_STORAGE . '/private',
        'url' => '/download.php?file='
    ],
];
