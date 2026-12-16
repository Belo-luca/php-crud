<?php
session_start();
require_once __DIR__ . "/../app/config.php";

if (!isset($_SESSION["ruolo"])) {
    header("Location: ../index.php?errore=sessione");
    exit;
}

$ruolo = (string) $_SESSION["ruolo"];
if (!in_array($ruolo, ["2", "3", "4"], true)) {
    header("Location: index.php");
    exit;
}

$name = $address = $salary = $telefono = "";
$name_err = $address_err = $salary_err = $telefono_err = $foto_err = "";

// Regex originale: numero di cellulare italiano (es. +39 333 123 4567 oppure 333-123-4567 oppure 3331234567)
$regex_telefono = '/^(\+39\s?)?3\d{2}[\s\-]?\d{3}[\s\-]?\d{4}$/';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Convalida nome
    $input_name = trim($_POST["name"] ?? "");
    if (empty($input_name)) {
        $name_err = "Please enter a name.";
    } elseif (!preg_match("/^[a-zA-Z'\s]+$/", $input_name)) {
        $name_err = "Please enter a valid name.";
    } else {
        $name = $input_name;
    }

    // Convalida indirizzo
    $input_address = trim($_POST["address"] ?? "");
    if (empty($input_address)) {
        $address_err = "Please enter an address.";
    } else {
        $address = $input_address;
    }

    // Convalida telefono con regex originale
    $input_telefono = trim($_POST["telefono"] ?? "");
    if (empty($input_telefono)) {
        $telefono_err = "Inserisci un numero di telefono.";
    } elseif (!preg_match($regex_telefono, $input_telefono)) {
        $telefono_err = "Formato non valido. Usa un cellulare italiano (es. +39 333 123 4567 o 333-123-4567).";
    } else {
        $telefono = $input_telefono;
    }

    // Convalida stipendio
    $input_salary = trim($_POST["salary"] ?? "");
    if (empty($input_salary)) {
        $salary_err = "Please enter the salary amount.";
    } elseif (!ctype_digit($input_salary)) {
        $salary_err = "Please enter a positive integer value.";
    } else {
        $salary = $input_salary;
    }

    // Convalida immagine (opzionale)
    $foto_nome = null;
    $file_pronto = false;
    if (isset($_FILES["foto"]) && $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
            $foto_err = "Errore nel caricamento dell'immagine.";
        } elseif ($_FILES["foto"]["size"] > 2 * 1024 * 1024) {
            $foto_err = "L'immagine supera i 2 MB.";
        } else {
            $ext = strtolower(pathinfo($_FILES["foto"]["name"], PATHINFO_EXTENSION));
            $estensioni_valide = ["jpg", "jpeg", "png", "gif", "webp"];
            if (!in_array($ext, $estensioni_valide, true) || @getimagesize($_FILES["foto"]["tmp_name"]) === false) {
                $foto_err = "Formato immagine non valido (usa JPG, PNG, GIF o WEBP).";
            } else {
                $foto_nome = uniqid("emp_", true) . "." . $ext;
                $file_pronto = true;
            }
        }
    }

    if (empty($name_err) && empty($address_err) && empty($salary_err) && empty($telefono_err) && empty($foto_err)) {
        if ($file_pronto) {
            $upload_dir = __DIR__ . "/../assets/uploads/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            move_uploaded_file($_FILES["foto"]["tmp_name"], $upload_dir . $foto_nome);
        }

        $sql = "INSERT INTO employees (name, address, salary, telefono, foto) VALUES (?, ?, ?, ?, ?)";
        if ($stmt = mysqli_prepare($link, $sql)) {
            $param_salary = (int) $salary;
            mysqli_stmt_bind_param($stmt, "ssiss", $name, $address, $param_salary, $telefono, $foto_nome);
            if (mysqli_stmt_execute($stmt)) {
                header("location: index.php");
                exit();
            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }
            mysqli_stmt_close($stmt);
        }
    }

    mysqli_close($link);
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Create Record</title>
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
                    <h2 class="mt-5">Create Record</h2>
                    <p>Please fill this form and submit to add employee record to the database.</p>
                    <form action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="post" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Name</label>
                            <input type="text" name="name" class="form-control <?= (!empty($name_err)) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($name) ?>">
                            <span class="invalid-feedback"><?= $name_err ?></span>
                        </div>
                        <div class="form-group">
                            <label>Address</label>
                            <textarea name="address" class="form-control <?= (!empty($address_err)) ? 'is-invalid' : '' ?>"><?= htmlspecialchars($address) ?></textarea>
                            <span class="invalid-feedback"><?= $address_err ?></span>
                        </div>
                        <div class="form-group">
                            <label>Telefono (cellulare italiano, es. +39 333 123 4567)</label>
                            <input type="text" name="telefono" class="form-control <?= (!empty($telefono_err)) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($telefono) ?>">
                            <span class="invalid-feedback"><?= $telefono_err ?></span>
                        </div>
                        <div class="form-group">
                            <label>Salary</label>
                            <input type="text" name="salary" class="form-control <?= (!empty($salary_err)) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($salary) ?>">
                            <span class="invalid-feedback"><?= $salary_err ?></span>
                        </div>
                        <div class="form-group">
                            <label>Foto (opzionale, max 2MB)</label>
                            <input type="file" name="foto" accept="image/*" class="form-control-file <?= (!empty($foto_err)) ? 'is-invalid' : '' ?>">
                            <span class="invalid-feedback d-block"><?= $foto_err ?></span>
                        </div>
                        <input type="submit" class="btn btn-primary" value="Submit">
                        <a href="index.php" class="btn btn-secondary ml-2">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
