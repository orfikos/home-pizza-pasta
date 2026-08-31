<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/bootstrap.php';

use App\AuthService;
use App\CsrfService;
use App\Database;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

if (!CsrfService::validate($_POST['_csrf'] ?? null)) {
    http_response_code(403);
    exit('Invalid request.');
}

$auth = new AuthService(Database::connection());

$auth->logout();

CsrfService::regenerate();

header('Location: login.php');
exit;