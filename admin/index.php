<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/bootstrap.php';

use App\AuthService;
use App\Database;

$auth = new AuthService(Database::connection());

if (!$auth->check()) {
    header('Location: login.php');
    exit;
}

header('Location: reservations/index.php?view=today');
exit;