<?php

// Settings of the PDF package. The PDFs use no pictures or files, so all access to files and the internet is off.
return [
    'show_warnings' => false,
    'public_path' => null,
    'convert_entities' => false,

    'options' => [
        // prepared font data; this folder always exists and is not public
        'font_dir' => storage_path('framework/cache'),
        'font_cache' => storage_path('framework/cache'),
        'temp_dir' => sys_get_temp_dir(),
        'chroot' => public_path(),
        'allowed_protocols' => ['data://' => ['rules' => []]],
        'log_output_file' => null,
        // only the letters that are used are put in the file, which keeps it small
        'enable_font_subsetting' => true,
        'pdf_backend' => 'CPDF',
        'default_media_type' => 'print',
        'default_paper_size' => 'a4',
        'default_paper_orientation' => 'portrait',
        // supports accents, Greek, Cyrillic and most symbols
        'default_font' => 'DejaVu Sans',
        'dpi' => 96,
        'enable_php' => false,
        'enable_javascript' => false,
        'enable_remote' => false,
        'allowed_remote_hosts' => [],
        'font_height_ratio' => 1.1,
        'enable_html5_parser' => true,
    ],
];
