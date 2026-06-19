<?php
require_once __DIR__ . '/../includes/auth.php';

izlogoties();
header("Location: login.php");
exit();