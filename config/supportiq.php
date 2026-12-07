<?php

/*
| SupportIQ application settings. Validation, services and the UI all read
| these values, so limits are defined once.
*/

return [

    'tickets' => [
        // PRD M5 / NFR-06: ticket lists paginate at 25 per page.
        'per_page' => 25,
    ],

    'attachments' => [
        // NFR-04: private disk (storage/app/private), served only through
        // the authorised attachments.show route.
        'disk' => env('ATTACHMENTS_DISK', 'local'),

        // FR-10: up to 5 files of at most 5 MB each; images, PDF, TXT.
        'max_files' => 5,
        'max_kilobytes' => 5 * 1024,

        // Allowed extension => MIME types its contents may be detected as.
        // A .txt file is any plain text, so logs or exports that look like
        // CSV or JSON are accepted too.
        'types' => [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'txt' => ['text/plain', 'text/csv', 'application/json'],
        ],
    ],

];
