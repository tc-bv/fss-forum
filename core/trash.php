<?php

require dirname(__DIR__) . '/config/config.php';
require ND_APP . '/bootstrap.php';
$_GET['trash'] = '1';
require ND_ROOT . '/routes/files/list.php';
