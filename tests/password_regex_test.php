<?php
$cases = [
    'Password123!'  => 'valid 12char A 1 !',
    'PASSWORD123!'  => 'valid 12 all upper',
    'password123!'  => 'no upper -> fail',
    'Password!'     => '9 char -> fail',
    'Password1234'  => 'no symbol -> fail',
    'PASSWORDABC!'  => 'no digit -> fail',
    'Pass1!'        => '6 char -> fail',
    'Abcdefghij1!'  => 'valid 12 ascii',
    'Azienda2026!@' => 'valid realistic',
    'SmartVibe+@2026+' => 'valid the SmartVibe sample',
];
foreach ($cases as $pw => $exp) {
    $len = mb_strlen($pw);
    $hasU = (bool) preg_match('/[A-Z]/', $pw);
    $hasD = (bool) preg_match('/\d/', $pw);
    $hasS = (bool) preg_match('/[^A-Za-z0-9]/', $pw);
    $ok = $len >= 12 && $hasU && $hasD && $hasS;
    printf("%-20s len=%-2d U=%d D=%d S=%d => %s  (%s)\n",
        $pw, $len, $hasU, $hasD, $hasS, $ok ? 'PASS' : 'FAIL', $exp);
}
