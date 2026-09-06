<?php
declare(strict_types=1);

/**
 * ITCS333 A6 starter — implement CSRF token helpers.
 * A token is stored in the session and required on state-changing POSTs.
 */

function csrf_token(): string
{
    // TODO: return the session's CSRF token, generating one if absent
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    return '';
}

function csrf_validate(?string $token): bool
{
    // TODO: return true when $token matches the session's token
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    return false;
}
