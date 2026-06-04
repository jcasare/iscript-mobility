<?php

return [

    'documents_disk' => env('DOCUMENTS_DISK', 'local'),

    'max_file_kb' => (int) env('DOCUMENTS_MAX_FILE_KB', 5120),

    'mimes' => ['jpg', 'jpeg', 'png', 'pdf', 'webp'],

];
