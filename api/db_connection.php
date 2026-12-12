<?php

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(
    dirname(__DIR__)
);

$dotenv->safeLoad();

class Database
{
    private static $instance = null;
    private $connection;

    private function __construct()
    {
        $host = $_ENV['DB_HOST']
            ?? getenv('DB_HOST') ?: '127.0.0.1';

        $username = $_ENV['DB_USERNAME']
            ?? getenv('DB_USERNAME') ?: 'root';

        $password = $_ENV['DB_PASSWORD']
            ?? (getenv('DB_PASSWORD') ?: '');

        $database = $_ENV['DB_DATABASE']
            ?? getenv('DB_DATABASE') ?: 'school_credentials';

        $port = (int) (
            $_ENV['DB_PORT']
            ?? getenv('DB_PORT') ?: 3306
        );

        $this->connection = new mysqli(
            $host,
            $username,
            $password,
            $database,
            $port
        );

        $this->connection->set_charset("utf8mb4");
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }

        return self::$instance;
    }

    public function getConnection()
    {
        return $this->connection;
    }
}
?>