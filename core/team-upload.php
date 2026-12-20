<?php

require dirname(__DIR__) . '/config/config.php';
require ND_APP . '/bootstrap.php';
$_GET['scope'] = 'group';
$_GET['group'] = (int) query('id', 0);
$_GET['dir'] = (int) query('dir', 0);
require ND_ROOT . '/routes/files/upload.php';
