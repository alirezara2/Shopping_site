<?php
session_start();

require_once __DIR__ . '/../config/constants.php';

header('Location: ' . BASE_URL . '/admin/dashboard.php');
exit;