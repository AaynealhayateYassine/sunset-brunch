<?php
/*
 * PDO Database wrapper
 * Connects to MySQL, prepares statements, binds values, returns results.
 */
class Database
{
    private $dbh;
    private $stmt;

    public function __construct()
    {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
            // Use real prepared statements on the MySQL server
            PDO::ATTR_EMULATE_PREPARES => false,
            // Strict mode: invalid values (bad ENUM, out-of-range) raise errors instead of being silently changed.
            // Same timezone as PHP, so NOW() / created_at match the times PHP displays.
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION', "
                . "time_zone = '" . date('P') . "'",
        ];

        try {
            $this->dbh = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log the real error (it can contain credentials/host), throw a generic one
            error_log('DB connection failed: ' . $e->getMessage());
            throw new RuntimeException('Database connection failed.');
        }
    }

    public function query(string $sql): void
    {
        $this->stmt = $this->dbh->prepare($sql);
    }

    public function bind(string $param, $value, $type = null): void
    {
        if (is_null($type)) {
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                is_null($value) => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
        }
        $this->stmt->bindValue($param, $value, $type);
    }

    public function execute(): bool
    {
        return $this->stmt->execute();
    }

    // All rows as objects
    public function resultSet(): array
    {
        $this->execute();
        return $this->stmt->fetchAll();
    }

    // One row as an object, or false
    public function single()
    {
        $this->execute();
        return $this->stmt->fetch();
    }

    public function rowCount(): int
    {
        return $this->stmt->rowCount();
    }

    public function lastInsertId(): string
    {
        return $this->dbh->lastInsertId();
    }

    public function beginTransaction(): bool
    {
        return $this->dbh->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->dbh->commit();
    }

    public function rollBack(): bool
    {
        return $this->dbh->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->dbh->inTransaction();
    }
}
