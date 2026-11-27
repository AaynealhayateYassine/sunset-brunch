<?php

/**
 * Counts recent attempts per action + IP address, to slow down spam bots and password guessing.
 */
class RateLimit
{
    private Database $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    public function tooManyAttempts(string $action, string $ip, int $max, int $windowSeconds): bool
    {
        $this->db->query(
            'SELECT COUNT(*) AS attempts FROM rate_limits
             WHERE action = :action AND ip = :ip AND created_at > NOW() - INTERVAL :window SECOND'
        );
        $this->db->bind(':action', $action);
        $this->db->bind(':ip', $ip);
        $this->db->bind(':window', $windowSeconds);

        return (int) $this->db->single()->attempts >= $max;
    }

    public function hit(string $action, string $ip): void
    {
        $this->db->query('INSERT INTO rate_limits (action, ip) VALUES (:action, :ip)');
        $this->db->bind(':action', $action);
        $this->db->bind(':ip', $ip);
        $this->db->execute();

        // Housekeeping: old attempts are useless, keep the table small
        $this->db->query('DELETE FROM rate_limits WHERE created_at < NOW() - INTERVAL 1 DAY');
        $this->db->execute();
    }

    public function clear(string $action, string $ip): void
    {
        $this->db->query('DELETE FROM rate_limits WHERE action = :action AND ip = :ip');
        $this->db->bind(':action', $action);
        $this->db->bind(':ip', $ip);
        $this->db->execute();
    }
}
