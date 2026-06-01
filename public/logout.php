<?php
require_once __DIR__ . '/../includes/auth.php';
session_init();
logout_user();
redirect(BASE_URL . '/login.php');
