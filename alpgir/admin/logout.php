<?php
session_start();

define('ACCESS_ALLOWED', true);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/includes/auth.php';

$adminAuth->logout();

setFlashMessage('success', 'با موفقیت از سیستم خارج شدید');

redirect(BASE_URL . '/admin/login.php');