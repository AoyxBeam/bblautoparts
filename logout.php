<?php
require_once __DIR__ . '/config/config.php';

logout_user();
header('Location: login.php');
exit;
