<?php

require __DIR__ . '/config/config.php';
require ND_APP . '/bootstrap.php';

if (isset($_GET['r'])) {
    $legacy = (string) $_GET['r'];
    $params = $_GET;
    unset($params['r']);
    $map = nd_page_files();
    if (isset($map[$legacy])) {
        redirect(url($legacy, $params));
    }
    redirect(url('home'));
}

require ND_ROOT . '/routes/home.php';
