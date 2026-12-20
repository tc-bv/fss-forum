<?php

define('ND_PW_PREFIX', 'sha256');
define('ND_PW_ROUNDS', 60000);

function pw_stretch($password, $salt, $rounds)
{
    $password = (string) $password;
    $rounds = (int) $rounds;
    $h = hash('sha256', $salt . "\x00" . $password, true);
    for ($i = 0; $i < $rounds; $i++) {
        $h = hash('sha256', $h . $salt . $password, true);
    }
    return bin2hex($h);
}

function pw_hash($password)
{
    $salt = bin2hex(random_bytes(16));
    return ND_PW_PREFIX . '$' . ND_PW_ROUNDS . '$' . $salt . '$' . pw_stretch($password, $salt, ND_PW_ROUNDS);
}

function pw_verify($password, $stored)
{
    $stored = (string) $stored;
    if ($stored === '') {
        return false;
    }
    $parts = explode('$', $stored);
    if (count($parts) !== 4 || $parts[0] !== ND_PW_PREFIX) {
        return false;
    }
    $rounds = (int) $parts[1];
    if ($rounds < 1 || $rounds > 2000000 || $parts[2] === '' || $parts[3] === '') {
        return false;
    }
    return hash_equals($parts[3], pw_stretch($password, $parts[2], $rounds));
}

function pw_strength_ok($password)
{
    $len = strlen((string) $password);
    return $len >= 8 && $len <= 128;
}

function token_hex($bytes = 20)
{
    return bin2hex(random_bytes($bytes));
}
