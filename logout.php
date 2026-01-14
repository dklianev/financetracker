<?php
// Изход - унищожаване на сесията и пренасочване

require_once 'config/config.php';
require_once 'includes/functions.php';

$_SESSION = [];
session_destroy();

header("Location: login.php");
exit();
?>

