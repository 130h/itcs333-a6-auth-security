<?php
// CSRF token helpers: the token lives in the server-side session and is
// sent back by the browser inside a hidden form field.

function csrf_start_session()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Returns the current token (creates one the first time)
function csrf_token()
{
    csrf_start_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Hidden input to put inside every POST form
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
}

// True only if the submitted token equals the one stored in the session
function csrf_verify($token)
{
    csrf_start_session();
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}
