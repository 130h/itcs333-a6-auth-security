<?php
session_start();
$_SESSION = [];        // clear the data
session_destroy();     // destroy the session on the server
header("Location: login.php");
exit;