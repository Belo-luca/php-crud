<?php
session_start();
require_once __DIR__ . "/../app/config.php";

if (empty($_SESSION["admin"]) || $_SESSION["admin"] !== true) {
    header("Location: ../index.php?errore=sessione");
    exit;
}

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

$messaggio = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["azione"])) {

    if (!isset($_POST["csrf"]) || !hash_equals($_SESSION["csrf"], $_POST["csrf"])) {
        http_response_code(403);
        die("Richiesta non valida.");
    }

    $azione = $_POST["azione"];

    // CREATE utente
    if ($azione === "aggiungi") {
        $nome = trim((string) ($_POST["nome"] ?? ""));
        $password = (string) ($_POST["password"] ?? "");
        $ruolo = (string) ($_POST["ruolo"] ?? "1");
        $verifica = isset($_POST["verifica"]) ? 1 : 0;

        if ($nome === "" || $password === "" || !in_array($ruolo, ["1", "2", "3", "4"], true)) {
            $messaggio = "Compila tutti i campi correttamente.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($link, "INSERT INTO utenza (nome, password, verifica, ruolo) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssis", $nome, $hash, $verifica, $ruolo);
            if (@mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: admin.php");
                exit;
            } else {
                $messaggio = "Errore: nome utente probabilmente già esistente.";
                mysqli_stmt_close($stmt);
            }
        }
    }

    // UPDATE utente (nome, ruolo, stato, password opzionale)
    if ($azione === "modifica" && isset($_POST["id"])) {
        $id = filter_var($_POST["id"], FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
        $nome = trim((string) ($_POST["nome"] ?? ""));
        $ruolo = (string) ($_POST["ruolo"] ?? "1");
        $verifica = ((string) ($_POST["verifica"] ?? "0") === "1") ? 1 : 0;
        $nuova_password = (string) ($_POST["nuova_password"] ?? "");

        if ($id !== false && $nome !== "" && in_array($ruolo, ["1", "2", "3", "4"], true)) {
            if ($nuova_password !== "") {
                $hash = password_hash($nuova_password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($link, "UPDATE utenza SET nome = ?, ruolo = ?, verifica = ?, password = ? WHERE id = ? AND nome NOT IN ('Admin', 'Anonimo')");
                mysqli_stmt_bind_param($stmt, "ssisi", $nome, $ruolo, $verifica, $hash, $id);
            } else {
                $stmt = mysqli_prepare($link, "UPDATE utenza SET nome = ?, ruolo = ?, verifica = ? WHERE id = ? AND nome NOT IN ('Admin', 'Anonimo')");
                mysqli_stmt_bind_param($stmt, "ssii", $nome, $ruolo, $verifica, $id);
            }
            @mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            header("Location: admin.php");
            exit;
        }
    }

    // DELETE utente
    if ($azione === "elimina" && isset($_POST["id"])) {
        $id = filter_var($_POST["id"], FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
        if ($id !== false) {
            $stmt = mysqli_prepare($link, "DELETE FROM utenza WHERE id = ? AND nome NOT IN ('Admin', 'Anonimo')");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            header("Location: admin.php");
            exit;
        }
    }
}

$stmt = mysqli_prepare($link, "SELECT id, nome, verifica, ruolo FROM utenza WHERE nome NOT IN ('Admin', 'Anonimo') ORDER BY id ASC");
mysqli_stmt_execute($stmt);
$risultato = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard amministratore</title>
</head>

<body>
    <h1>Dashboard amministratore - Gestione utenti</h1>

    <p>
        <a href="../employees/index.php">Vai alla tabella Dipendenti</a> |
        <a href="../logout.php">Logout</a>
    </p>

    <?php if ($messaggio !== ""): ?>
        <p style="color: red;"><strong><?= htmlspecialchars($messaggio, ENT_QUOTES, "UTF-8") ?></strong></p>
    <?php endif; ?>

    <h3>Aggiungi nuovo utente</h3>
    <form method="POST">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8") ?>">
        <input type="hidden" name="azione" value="aggiungi">

        <input type="text" name="nome" placeholder="Nome utente" required>
        <input type="password" name="password" placeholder="Password" required>
        <select name="ruolo">
            <option value="1">1 - Utente (solo lettura)</option>
            <option value="2">2 - Dipendente (lettura + crea)</option>
            <option value="3">3 - Admin (lettura + crea + modifica)</option>
            <option value="4">4 - Re del mondo (tutto)</option>
        </select>
        <label>
            <input type="checkbox" name="verifica" value="1" checked> Autorizzato
        </label>
        <button type="submit">Crea utente</button>
    </form>

    <br>

    <h3>Utenti registrati</h3>
    <table border="1" cellpadding="8">
        <tr>
            <th>ID</th>
            <th>Nome</th>
            <th>Ruolo</th>
            <th>Stato</th>
            <th>Nuova Password (opzionale)</th>
            <th>Azioni</th>
        </tr>

        <?php while ($utente = mysqli_fetch_assoc($risultato)): ?>
            <tr>
                <form method="POST">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8") ?>">
                    <input type="hidden" name="id" value="<?= (int) $utente["id"] ?>">

                    <td><?= (int) $utente["id"] ?></td>
                    <td>
                        <input type="text" name="nome" value="<?= htmlspecialchars($utente["nome"], ENT_QUOTES, "UTF-8") ?>" required>
                    </td>
                    <td>
                        <select name="ruolo">
                            <option value="1" <?= ((string)$utente["ruolo"] === "1") ? "selected" : "" ?>>1 - Utente</option>
                            <option value="2" <?= ((string)$utente["ruolo"] === "2") ? "selected" : "" ?>>2 - Dipendente</option>
                            <option value="3" <?= ((string)$utente["ruolo"] === "3") ? "selected" : "" ?>>3 - Admin</option>
                            <option value="4" <?= ((string)$utente["ruolo"] === "4") ? "selected" : "" ?>>4 - Re del mondo</option>
                        </select>
                    </td>
                    <td>
                        <select name="verifica">
                            <option value="1" <?= ((int)$utente["verifica"] === 1) ? "selected" : "" ?>>Autorizzato</option>
                            <option value="0" <?= ((int)$utente["verifica"] !== 1) ? "selected" : "" ?>>In attesa</option>
                        </select>
                    </td>
                    <td>
                        <input type="password" name="nuova_password" placeholder="Lascia vuoto per non cambiare">
                    </td>
                    <td>
                        <button type="submit" name="azione" value="modifica">Salva</button>
                        <button type="submit" name="azione" value="elimina" onclick="return confirm('Vuoi eliminare questo utente?')">Elimina</button>
                    </td>
                </form>
            </tr>
        <?php endwhile; ?>
    </table>
</body>

</html>
