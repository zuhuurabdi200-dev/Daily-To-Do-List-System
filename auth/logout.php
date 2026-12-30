<?php
require_once __DIR__ . '/../includes/bootstrap.php';
// Only a POST with a valid token (checked in bootstrap) can log out.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../dashboard.php');
end_session();
redirect('login.php');
