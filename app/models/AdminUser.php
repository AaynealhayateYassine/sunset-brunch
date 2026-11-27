<?php

class AdminUser
{
    private Database $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    /**
     * Returns the admin if the username + password are correct, otherwise null.
     */
    public function verifyCredentials(string $username, string $password): ?object
    {
        $this->db->query('SELECT id, username, password_hash FROM admins WHERE username = :username');
        $this->db->bind(':username', $username);
        $admin = $this->db->single();

        if (!$admin) {
            // Still run a hash check so "unknown user" takes as long as "wrong password"
            // (prevents guessing valid usernames from the response time)
            password_verify($password, '$2y$10$jMXUFEoJRQDWV5mOZt8W7ee.7QUCOcp/j06LzIbwMLFl8hyp2qJEC');
            return null;
        }

        if (!password_verify($password, $admin->password_hash)) {
            return null;
        }

        // If PHP's default algorithm/cost changed since the hash was made, upgrade it
        if (password_needs_rehash($admin->password_hash, PASSWORD_DEFAULT)) {
            $this->db->query('UPDATE admins SET password_hash = :hash WHERE id = :id');
            $this->db->bind(':hash', password_hash($password, PASSWORD_DEFAULT));
            $this->db->bind(':id', (int) $admin->id);
            $this->db->execute();
        }

        unset($admin->password_hash);
        return $admin;
    }
}
