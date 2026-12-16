<?php
session_start();

if (!isset($_SESSION["ruolo"])) {
    header("Location: ../index.php?errore=sessione");
    exit;
}

$ruolo = (string) $_SESSION["ruolo"];
if ($ruolo !== "4") {
    header("Location: index.php");
    exit;
}

if (isset($_POST["id"]) && !empty($_POST["id"])) {
    require_once __DIR__ . "/../app/config.php";
    $param_id = (int) trim($_POST["id"]);

    // Rimuove l'eventuale foto associata
    if ($stmt_foto = mysqli_prepare($link, "SELECT foto FROM employees WHERE id = ?")) {
        mysqli_stmt_bind_param($stmt_foto, "i", $param_id);
        mysqli_stmt_execute($stmt_foto);
        $res_foto = mysqli_stmt_get_result($stmt_foto);
        if ($r = mysqli_fetch_assoc($res_foto)) {
            $percorso = __DIR__ . "/../assets/uploads/" . $r["foto"];
            if (!empty($r["foto"]) && file_exists($percorso)) {
                unlink($percorso);
            }
        }
        mysqli_stmt_close($stmt_foto);
    }

    $sql = "DELETE FROM employees WHERE id = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $param_id);
        if (mysqli_stmt_execute($stmt)) {
            header("location: index.php");
            exit();
        } else {
            echo "Oops! Something went wrong. Please try again later.";
        }
        mysqli_stmt_close($stmt);
    }
    mysqli_close($link);
} else {
    if (empty(trim($_GET["id"] ?? ""))) {
        header("location: error.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Delete Record</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .wrapper { width: 600px; margin: 0 auto; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <h2 class="mt-5 mb-3">Delete Record</h2>
                    <form action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="post">
                        <div class="alert alert-danger">
                            <input type="hidden" name="id" value="<?= (int) trim($_GET["id"]) ?>"/>
                            <p>Are you sure you want to delete this employee record?</p>
                            <p>
                                <input type="submit" value="Yes" class="btn btn-danger">
                                <a href="index.php" class="btn btn-secondary">No</a>
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
