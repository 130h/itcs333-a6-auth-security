<?php
require_once __DIR__ . '/../src/csrf.php';
require_once __DIR__ . '/../src/users.php';

csrf_start_session();
$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // 1. CSRF: POST without a valid token is rejected
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        echo "Invalid CSRF token";
        exit;
    }

    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // 2. Validation (empty / strlen / preg_match as in the lectures)
    if (empty($username) || empty($password)) {
        http_response_code(422);
        $message = "Some fields are empty";
    } else if (!is_string($username) || !preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)) {
        http_response_code(422);
        $message = "Username must be 3-30 letters, numbers, . _ -";
    } else if (!is_string($password) || strlen($password) < 8) {
        http_response_code(422);
        $message = "Password must be at least 8 characters";
    } else if (user_find($username)) {
        http_response_code(409);
        $message = "Username already taken";
    } else {
        // 3. users.php stores ONLY password_hash() of the password (never plaintext)
        if (user_create($username, $password)) {
            header("Location: login.php");
            exit;
        }
        http_response_code(409);
        $message = "Username already taken";
    }
}
?>
<!DOCTYPE html>
<html>
<body>
    <h1>Register | Sign up</h1>
    <form method="POST" action="">
        <?php echo csrf_field(); ?>
        Username: <input type="text" name="username"><br/>
        Password: <input type="password" name="password"><br/>
        <button type="submit">Sign up</button>
    </form>
    <?php echo htmlspecialchars($message); ?>
</body>
</html>
