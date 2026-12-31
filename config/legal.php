<?php

/*
|--------------------------------------------------------------------------
| Trust pages: /privacy, /terms, /refund, /contact
|--------------------------------------------------------------------------
|
| A page is public only when "published" is true and nothing on it is still
| missing. Until then it is a 404 for the public and a marked draft for staff.
| See App\Support\Legal. Run "php artisan config:cache" after a change.
|
*/

return [

    'published' => filter_var(env('LEGAL_PUBLISHED', false), FILTER_VALIDATE_BOOLEAN),

    'effective_date' => env('LEGAL_EFFECTIVE_DATE'),

    'business_name' => env('LEGAL_BUSINESS_NAME'),
    'registration_number' => env('LEGAL_REGISTRATION_NUMBER'),
    'address' => env('LEGAL_ADDRESS'),
    'contact_email' => env('LEGAL_CONTACT_EMAIL'),
    'phone' => env('LEGAL_PHONE'),

    // Business choices, approved by the owner. Each is the sentence shown on
    // the page; an environment value replaces it. "?:" so an empty one does not.
    'refund_window' => env('LEGAL_REFUND_WINDOW') ?: 'You can ask for a full refund within 7 days of paying, as long as no puzzle in what you bought has been solved.',
    'after_solving' => env('LEGAL_AFTER_SOLVING') ?: 'Once you have solved a puzzle, we no longer refund a paid challenge because you changed your mind. This does not limit the rights the law gives buyers.',
    'damaged_lost' => env('LEGAL_DAMAGED_LOST') ?: 'If your medal arrives damaged or is lost on the way, we replace it free while stock lasts. If we cannot, we refund you.',
    'delivery_time' => env('LEGAL_DELIVERY_TIME') ?: 'We send your medal within 7 working days of your request. Delivery within Malaysia then usually takes 3 to 7 working days.',
    'minimum_age' => env('LEGAL_MINIMUM_AGE') ?: 'You must be at least 13 to have an account. If you are under 18, a parent or guardian must agree, and they must make any purchase.',
    'data_retention' => env('LEGAL_DATA_RETENTION') ?: 'We keep your data while your account is open. When it is deleted, anything of yours that is still left is removed within 30 days of you asking us by email.',

    // The Malay privacy notice. The default applies only with the default
    // English: a changed English sentence needs its own translation.
    'minimum_age_ms' => env('LEGAL_MINIMUM_AGE_MS') ?: (env('LEGAL_MINIMUM_AGE') ? null : 'Anda mestilah berumur sekurang-kurangnya 13 tahun untuk mempunyai akaun. Jika anda berumur di bawah 18 tahun, ibu bapa atau penjaga mesti bersetuju, dan merekalah yang mesti membuat sebarang pembelian.'),
    'data_retention_ms' => env('LEGAL_DATA_RETENTION_MS') ?: (env('LEGAL_DATA_RETENTION') ? null : 'Kami menyimpan data anda selagi akaun anda masih dibuka. Apabila akaun itu dipadamkan, apa-apa data anda yang masih tinggal akan dibuang dalam tempoh 30 hari selepas anda memintanya melalui e-mel.'),

    'hosting_location' => env('LEGAL_HOSTING_LOCATION'),

];
