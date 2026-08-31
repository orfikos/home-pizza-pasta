<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * AuthService
 *
 * Handles administrator authentication.
 *
 * Responsibilities:
 * - Find administrator accounts by email.
 * - Verify submitted passwords against password hashes.
 * - Create the authenticated session state.
 * - Check whether an administrator is logged in.
 * - Destroy authentication state during logout.
 *
 * Passwords are never stored or compared as plain text.
 */
final class AuthService
{
    public function __construct(
        private PDO $pdo
    ) {
    }

    /**
     * Attempts to authenticate an administrator.
     *
     * @return bool True when credentials are valid, otherwise false.
     */
    public function login(string $email, string $password): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT id, email, password_hash
             FROM admin_users
             WHERE email = :email
             LIMIT 1'
        );

        $statement->execute([
            'email' => $email,
        ]);

        $admin = $statement->fetch();

        if (!$admin) {
            return false;
        }

        if (!password_verify($password, $admin['password_hash'])) {
            return false;
        }

        /*
         * Regenerating the session ID after authentication protects against
         * session fixation attacks.
         */
        session_regenerate_id(true);

        $_SESSION['admin'] = [
            'id' => (int) $admin['id'],
            'email' => $admin['email'],
        ];

        return true;
    }

    /**
     * Returns whether an administrator is currently authenticated.
     */
    public function check(): bool
    {
        return isset(
            $_SESSION['admin']['id'],
            $_SESSION['admin']['email']
        );
    }

    /**
     * Returns the authenticated administrator data.
     */
    public function user(): ?array
    {
        return $this->check()
            ? $_SESSION['admin']
            : null;
    }

    /**
     * Logs the administrator out.
     */
    public function logout(): void
    {
        unset($_SESSION['admin']);

        session_regenerate_id(true);
    }
}