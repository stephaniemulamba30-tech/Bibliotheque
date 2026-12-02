<?php // index.php
require_once __DIR__ . '/config/app.php';
go(!empty($_SESSION['user']) ? '/dashboard/index.php' : '/auth/login.php');
