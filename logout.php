<?php
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::verifyCsrf()) {
    Auth::logout();
}
Response::redirect('login.php');
