<?php
session_start();
$_SESSION = [];
session_unset();
session_destroy();

setcookie('user_logged', '', time() - 3600, "/");
setcookie('user_key', '', time() - 3600, "/");

header("Location: login.php");
exit;
?>