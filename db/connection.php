<?php

require_once __DIR__ . '/config.php';

function getDatabaseConnection(): mysqli
{
    static $connection = null;

    if ($connection === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $connection = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);

        $connection->set_charset('utf8mb4');
    }

    return $connection;
}
