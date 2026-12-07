<?php
// config/database.php

require_once __DIR__ . '/config.php';

class Database
{
    private string $host;
    private int $port;
    private string $db_name;
    private string $username;
    private string $password;
    public ?PDO $conn = null;

    public function __construct()
    {
        $this->host = DB_HOST;
        $this->port = DB_PORT;
        $this->db_name = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;
    }

    public function getConnection(): PDO
    {
        if ($this->conn instanceof PDO) {
            return $this->conn;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $this->host,
            $this->port,
            $this->db_name
        );

        try {
            $this->conn = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);

            $this->conn->exec('SET NAMES utf8mb4');

            // Alinear MySQL con la zona horaria configurada en PHP.
            $offset = (new DateTimeImmutable('now'))->format('P');
            $this->conn->exec("SET time_zone = " . $this->conn->quote($offset));

            return $this->conn;
        } catch (PDOException $exception) {
            throw new RuntimeException(
                'No se pudo conectar a la base de datos. Verifique la configuración del entorno.',
                0,
                $exception
            );
        }
    }
}
