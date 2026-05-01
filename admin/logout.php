<?php
// admin/logout.php
require_once __DIR__ . '/../includes/config.php';
session_destroy();
header('Location: ' . SITE_URL . '/admin/login.php');
exit;
