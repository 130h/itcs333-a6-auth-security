<?php
require_once __DIR__ . '/../src/csrf.php';
require_once __DIR__ . '/../src/auth_store.php';

csrf_start_session();
$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // 1. CSRF check first
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        echo "Invalid CSRF token";
        exit;
    }

    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $user = null;
    if (is_string($username) && is_string($password) && !empty($username) && !empty($password)) {
        $user = auth_find_user($username);
    }

    // 2. password_verify compares the typed password with the stored hash
    if ($user && password_verify($password, $user[AUTH_HASH_COLUMN])) {
        // 3. New session id after login (prevents session fixation)
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        header("Location: dashboard.php");
        exit;
    }

    http_response_code(401);
    $message = "Invalid username or password!";
}
?>
<!DOCTYPE html>
<html>
<body>
    <h1>Login | Sign in</h1>
    <form method="POST" action="">
        <?php echo csrf_field(); ?>
        Username: <input type="text" name="username"><br/>
        Password: <input type="password" name="password"><br/>
        <button type="submit">Login</button>
    </form>
    <?php echo htmlspecialchars($message); ?>
</body>
</html>

