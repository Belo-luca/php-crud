<?php
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'dipendenti');

$link = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if ($link === false) {
    die("ERRORE: Impossibile connettersi al database. " . mysqli_connect_error());
}

mysqli_set_charset($link, "utf8mb4");
