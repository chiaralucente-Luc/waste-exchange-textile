<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/Core/Autoloader.php';
\App\Core\Autoloader::register();
\App\Core\Autoloader::addNamespace('App', dirname(__DIR__) . '/src');

$cases = [
    "<script>alert('hack')</script>"               => 'plain script tag',
    "<script src='evil.js'></script>Hello"         => 'script with src + text',
    "Hello <b>bold</b>"                            => 'bold tag',
    '<a href="javascript:alert(1)">link</a>'       => 'javascript URI',
    '<img src=x onerror=alert(1)>'                 => 'img with onerror',
    '&lt;script&gt;alert(1)&lt;/script&gt;'        => 'entity-encoded script',
    '<iframe src="evil.com"></iframe>fine text'    => 'iframe',
    '<svg onload=alert(1)>x</svg>'                 => 'svg with onload',
    'Ritagli denim <em>premium</em> 250kg'         => 'realistic input',
    'normal text without anything'                 => 'plain',
    '<style>body{display:none}</style>visible'     => 'style block',
    'data:text/html;base64,PHNjcmlwdD4='           => 'data URI',
    '<a onmouseover="alert(1)">x</a>'              => 'event handler',
];

foreach ($cases as $input => $desc) {
    $out = \App\Core\Validator::xssStrip($input);
    $safe = !preg_match('/<script|<iframe|<svg|on\w+\s*=|javascript:|data:/i', $out);
    printf("[%s] in='%s'\n         out='%s' (%s)\n\n",
        $safe ? 'SAFE' : 'UNSAFE', $input, $out, $desc);
}
