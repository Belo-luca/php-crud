<?php
session_start();
require_once __DIR__ . "/../app/config.php";

if (!isset($_SESSION["ruolo"])) {
    header("Location: ../index.php?errore=sessione");
    exit;
}

$ruolo = (string) $_SESSION["ruolo"];
if (!in_array($ruolo, ["3", "4"], true)) {
    header("Location: index.php");
    exit;
}

$name = $address = $salary = $telefono = "";
$foto_attuale = null;
$name_err = $address_err = $salary_err = $telefono_err = $foto_err = "";

$regex_telefono = '/^(\+39\s?)?3\d{2}[\s\-]?\d{3}[\s\-]?\d{4}$/';

if (isset($_POST["id"]) && !empty($_POST["id"])) {
    $id = (int) $_POST["id"];

    // Recupera la foto attuale dal DB
    $stmt_old = mysqli_prepare($link, "SELECT foto FROM employees WHERE id = ?");
    mysqli_stmt_bind_param($stmt_old, "i", $id);
    mysqli_stmt_execute($stmt_old);
    $res_old = mysqli_stmt_get_result($stmt_old);
    if ($row_old = mysqli_fetch_assoc($res_old)) {
        $foto_attuale = $row_old["foto"];
    }
    mysqli_stmt_close($stmt_old);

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

    // Convalida telefono con regex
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

    // Convalida nuova foto (opzionale)
    $nuova_foto = $foto_attuale;
    $file_pronto = false;
    if (isset($_FILES["foto"]) && $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
            $foto_err = "Errore nel caricamento dell'immagine.";
        } elseif ($_FILES["foto"]["size"] > 2 * 1024 * 1024) {
            $foto_err = "L'immagine supera i 2 MB.";
        } else {
            $ext = strtolower(pathinfo($_FILES["foto"]["name"], PATHINFO_EXTENSION));
            if (!in_array($ext, ["jpg", "jpeg", "png", "gif", "webp"], true) || @getimagesize($_FILES["foto"]["tmp_name"]) === false) {
                $foto_err = "Formato immagine non valido.";
            } else {
                $nuova_foto = uniqid("emp_", true) . "." . $ext;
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
            move_uploaded_file($_FILES["foto"]["tmp_name"], $upload_dir . $nuova_foto);
            if (!empty($foto_attuale) && file_exists($upload_dir . $foto_attuale)) {
                unlink($upload_dir . $foto_attuale);
            }
        }

        $sql = "UPDATE employees SET name=?, address=?, salary=?, telefono=?, foto=? WHERE id=?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            $param_salary = (int) $salary;
            mysqli_stmt_bind_param($stmt, "ssissi", $name, $address, $param_salary, $telefono, $nuova_foto, $id);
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
} else {
    if (isset($_GET["id"]) && !empty(trim($_GET["id"]))) {
        $id = (int) trim($_GET["id"]);

        $sql = "SELECT * FROM employees WHERE id = ?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $id);
            if (mysqli_stmt_execute($stmt)) {
                $result = mysqli_stmt_get_result($stmt);
                if (mysqli_num_rows($result) == 1) {
                    $row = mysqli_fetch_array($result, MYSQLI_ASSOC);
                    $name = $row["name"];
                    $address = $row["address"];
                    $salary = $row["salary"];
                    $telefono = $row["telefono"];
                    $foto_attuale = $row["foto"];
                } else {
                    header("location: error.php");
                    exit();
                }
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_close($link);
    } else {
        header("location: error.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Update Record</title>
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
                    <h2 class="mt-5">Update Record</h2>
                    <p>Please edit the input values and submit to update the employee record.</p>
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
                            <label>Foto (lascia vuoto per mantenere quella attuale)</label>
                            <?php if (!empty($foto_attuale)): ?>
                                <div class="mb-2">
                                    <img src="../assets/uploads/<?= htmlspecialchars($foto_attuale) ?>" alt="Foto attuale" style="width:70px; height:70px; object-fit:cover; border-radius:6px;">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="foto" accept="image/*" class="form-control-file <?= (!empty($foto_err)) ? 'is-invalid' : '' ?>">
                            <span class="invalid-feedback d-block"><?= $foto_err ?></span>
                        </div>
                        <input type="hidden" name="id" value="<?= (int) $id ?>" />
                        <input type="submit" class="btn btn-primary" value="Submit">
                        <a href="index.php" class="btn btn-secondary ml-2">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
