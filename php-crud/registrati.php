<?php
require_once "app/config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$nome = trim((string) ($_POST["nome"] ?? ""));
$password = (string) ($_POST["password"] ?? "");
$password_ripeti = (string) ($_POST["password_ripeti"] ?? "");
$ruolo = (string) ($_POST["ruolo"] ?? "1");

if ($nome === "" || $password === "") {
    header("Location: index.php?errore=registrazione");
    exit;
}

if ($password !== $password_ripeti) {
    header("Location: index.php?errore=password");
    exit;
}

if (!in_array($ruolo, ["1", "2", "3", "4"], true)) {
    $ruolo = "1";
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stato = 0;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $query = mysqli_prepare($link, "INSERT INTO utenza (nome, password, verifica, ruolo) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($query, "ssis", $nome, $hash, $stato, $ruolo);
    mysqli_stmt_execute($query);
    mysqli_stmt_close($query);

    header("Location: index.php?ok=registrato");
    exit;
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() == 1062) {
        header("Location: index.php?errore=utente");
    } else {
        header("Location: index.php?errore=registrazione");
    }
    exit;
}
