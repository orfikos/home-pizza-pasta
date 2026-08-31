<?php

declare(strict_types=1);

namespace App;

/**
 * CsrfService
 *
 * Provides CSRF token generation and validation for state-changing forms.
 *
 * CSRF protection is required for actions such as:
 * - Login
 * - Logout
 * - Reservation creation/editing
 * - Menu changes
 * - Settings changes
 * - Content updates
 *
 * Tokens are stored in the current PHP session.
 */
final class CsrfService
{
    private const SESSION_KEY = '_csrf_token';

    /**
     * Returns the current CSRF token.
     *
     * A secure random token is generated once per session and reused.
     */
    public static function token(): string
    {
        if (
            !isset($_SESSION[self::SESSION_KEY]) ||
            !is_string($_SESSION[self::SESSION_KEY])
        ) {
            $_SESSION[self::SESSION_KEY] = bin2hex(
                random_bytes(32)
            );
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Validates a submitted CSRF token.
     *
     * hash_equals() is used to avoid timing-based comparison attacks.
     */
    public static function validate(?string $token): bool
    {
        if (
            $token === null ||
            !isset($_SESSION[self::SESSION_KEY]) ||
            !is_string($_SESSION[self::SESSION_KEY])
        ) {
            return false;
        }

        return hash_equals(
            $_SESSION[self::SESSION_KEY],
            $token
        );
    }

    /**
     * Regenerates the CSRF token.
     *
     * Useful after authentication or other security-sensitive state changes.
     */
    public static function regenerate(): void
    {
        $_SESSION[self::SESSION_KEY] = bin2hex(
            random_bytes(32)
        );
    }
}