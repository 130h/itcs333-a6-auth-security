<?php
declare(strict_types=1);
// ITCS333 A6 starter — protected dashboard. See README rubric.
session_start();

// TODO: if the user is not logged in, redirect (302) to login.php.
//       Otherwise greet the user (do NOT display the password).
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Dashboard</title></head>
<body>
  <h1>Dashboard</h1>
  <p>Welcome.</p>
  <p><a href="logout.php">Logout</a></p>
</body></html>
