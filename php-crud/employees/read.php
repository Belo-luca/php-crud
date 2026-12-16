<?php
session_start();
if (!isset($_SESSION["ruolo"])) {
    header("Location: ../index.php?errore=sessione");
    exit;
}

if (isset($_GET["id"]) && !empty(trim($_GET["id"]))) {
    require_once __DIR__ . "/../app/config.php";

    $sql = "SELECT * FROM employees WHERE id = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        $param_id = (int) trim($_GET["id"]);
        mysqli_stmt_bind_param($stmt, "i", $param_id);

        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            if (mysqli_num_rows($result) == 1) {
                $row = mysqli_fetch_array($result, MYSQLI_ASSOC);
            } else {
                header("location: error.php");
                exit();
            }
        } else {
            echo "Oops! Something went wrong. Please try again later.";
            exit();
        }
        mysqli_stmt_close($stmt);
    }
    mysqli_close($link);
} else {
    header("location: error.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>View Record</title>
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
                    <h1 class="mt-5 mb-3">View Record</h1>
                    <?php if (!empty($row["foto"])): ?>
                        <div class="form-group">
                            <img src="../assets/uploads/<?= htmlspecialchars($row["foto"]) ?>" alt="Foto dipendente" class="img-thumbnail" style="max-width: 220px;">
                        </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Name</label>
                        <p><b><?= htmlspecialchars($row["name"]) ?></b></p>
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <p><b><?= htmlspecialchars($row["address"]) ?></b></p>
                    </div>
                    <div class="form-group">
                        <label>Telefono</label>
                        <p><b><?= $row["telefono"] !== "" ? htmlspecialchars($row["telefono"]) : "-" ?></b></p>
                    </div>
                    <div class="form-group">
                        <label>Salary</label>
                        <p><b><?= htmlspecialchars($row["salary"]) ?></b></p>
                    </div>
                    <p><a href="index.php" class="btn btn-primary">Back</a></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
