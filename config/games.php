<?php

/*
| Game Management: limits for uploaded HTML5 games and the rules of the approved websites.
| docs/GAME_MANAGEMENT_GUIDE.md explains them. PHP itself may allow less, see App\Services\Games\PackageCheck::maxBytes().
*/
return [
    'package' => [
        'max_zip_bytes' => 50 * 1024 * 1024,
        'max_unpacked_bytes' => 200 * 1024 * 1024,
        'max_files' => 2000,
        'max_depth' => 10,          // folders inside each other
        'max_ratio' => 100,         // unpacked size compared with the ZIP file; more is a sign of a "ZIP bomb"
        'max_path' => 200,          // characters

        // only these types of files are stored, each one is sent to the browser with the type written here
        'types' => [
            'html' => 'text/html; charset=utf-8', 'htm' => 'text/html; charset=utf-8',
            'js' => 'text/javascript; charset=utf-8', 'mjs' => 'text/javascript; charset=utf-8',
            'css' => 'text/css; charset=utf-8', 'json' => 'application/json', 'map' => 'application/json', 'webmanifest' => 'application/manifest+json',
            'txt' => 'text/plain; charset=utf-8', 'md' => 'text/plain; charset=utf-8', 'csv' => 'text/plain; charset=utf-8', 'xml' => 'application/xml',
            'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'avif' => 'image/avif',
            'svg' => 'image/svg+xml', 'ico' => 'image/x-icon', 'cur' => 'image/x-icon', 'bmp' => 'image/bmp',
            'mp3' => 'audio/mpeg', 'ogg' => 'audio/ogg', 'oga' => 'audio/ogg', 'wav' => 'audio/wav', 'm4a' => 'audio/mp4', 'aac' => 'audio/aac', 'flac' => 'audio/flac',
            'mp4' => 'video/mp4', 'webm' => 'video/webm', 'ogv' => 'video/ogg',
            'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf',
            'wasm' => 'application/wasm',
            // data files of common game engines
            'data' => 'application/octet-stream', 'bin' => 'application/octet-stream', 'dat' => 'application/octet-stream', 'mem' => 'application/octet-stream',
            'pck' => 'application/octet-stream', 'unityweb' => 'application/octet-stream', 'atlas' => 'text/plain; charset=utf-8', 'fnt' => 'text/plain; charset=utf-8',
            'plist' => 'application/xml', 'tmx' => 'application/xml', 'tsx' => 'application/xml', 'ldtk' => 'application/json',
            'glb' => 'model/gltf-binary', 'gltf' => 'model/gltf+json', 'obj' => 'text/plain; charset=utf-8', 'mtl' => 'text/plain; charset=utf-8',
            'glsl' => 'text/plain; charset=utf-8', 'vert' => 'text/plain; charset=utf-8', 'frag' => 'text/plain; charset=utf-8',
            'ktx2' => 'image/ktx2', 'basis' => 'application/octet-stream', 'dds' => 'application/octet-stream', 'hdr' => 'application/octet-stream',
        ],
        // files without an ending that are only for reading
        'plain_names' => ['license', 'licence', 'readme', 'copying', 'notice', 'authors', 'credits', 'changelog'],
        // left behind by macOS and Windows, never stored
        'ignored' => ['.ds_store', 'thumbs.db', 'desktop.ini'],
    ],

    // how long an opened game may load its files
    'play_minutes' => 720,
    'preview_minutes' => 120,

    // an upload that was interrupted is marked as failed after this time
    'stuck_minutes' => 30,

    // Super Admins may choose other amounts for a built-in game, but not more than this
    'max_reward_xp' => 500,
    'max_reward_points' => 500,
];
