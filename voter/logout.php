<?php
// voter/logout.php
require_once __DIR__ . '/../includes/config.php';
session_destroy();
header('Location: ' . SITE_URL . '/voter/login.php');
exit;
