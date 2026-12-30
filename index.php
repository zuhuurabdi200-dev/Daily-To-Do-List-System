<?php
require_once __DIR__ . '/includes/bootstrap.php';
redirect(empty($_SESSION['user_id']) ? 'auth/login.php' : 'dashboard.php');
