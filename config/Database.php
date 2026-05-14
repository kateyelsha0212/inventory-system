<?php

class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            // Read from .env (loaded by bootstrap) so host/db/user/pass are correct
            $host   = Env::get('DB_HOST', 'casestudy');
            $port   = Env::get('DB_PORT', '3306');
            $dbname = Env::get('DB_NAME', 'inventory_abtc');
            $user   = Env::get('DB_USER', 'root');
            $pass   = Env::get('DB_PASS', '');

            try {
                self::$instance = new PDO(
                    "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8",
                    $user,
                    $pass
                );
                self::$instance->setAttribute(PDO::ATTR_ERRMODE,            PDO::ERRMODE_EXCEPTION);
                self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                self::$instance->setAttribute(PDO::ATTR_EMULATE_PREPARES,   false);
            } catch (PDOException $e) {
                die(json_encode([
                    'success' => false,
                    'message' => 'Database connection failed: ' . $e->getMessage()
                ]));
            }
        }

        return self::$instance;
    }
}