<?php
session_start();

require_once __DIR__ . "/../app/config.php";

// Controllo autenticazione
if (!isset($_SESSION["ruolo"])) {
    header("Location: ../login.php");
    exit;
}
$ruolo = (string) $_SESSION["ruolo"];

// Recupera i dipendenti
$sql = "SELECT * FROM employees ORDER BY id";
$result = mysqli_query($link, $sql);
if (!isset($_SESSION["filtro"]) || $_SESSION["filtro"] == false ) {
    $righe = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $righe[] = $row;
    }
} else {
    $righe = $_SESSION["risultati"];
}

if (!$result) {
    die("Errore nel recupero dei dipendenti.");
}
?>

<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Dashboard | Employees</title>

    <link rel="stylesheet"
        href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

    <link rel="stylesheet"
        href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <link rel="stylesheet" href="../assets/index_employees.css">

    <script>
        $(document).ready(function() {
            $('[data-toggle="tooltip"]').tooltip();
        });
    </script>

</head>

<body>

    <div class="wrapper">
        <div class="container-fluid">
            <div class="dashboard-header d-flex justify-content-between align-items-center">
                <h2 class="mb-0">Employees Details</h2>
                <div class="dashboard-buttons d-flex align-items-center">
                    <?php if ($ruolo === "4" || $ruolo === "3"): ?>

                        <a href="create.php" class="btn btn-success mr-2">
                            <i class="fa fa-plus"></i>
                            Add New Employee
                        </a>
                    <?php endif; ?>
                    <button type="button"
                        class="btn btn-primary"
                        data-toggle="modal"
                        data-target="#filterModal">
                        <i class="fa fa-filter" aria-hidden="true"></i>
                        Filter
                    </button>
                    <?php
                    if (isset($_SESSION["filtro"]) && $_SESSION["filtro"] == true) {
                        $_SESSION["filtro"] = false;
                        echo '<a href="index.php" class="btn btn-primary mr-2"><i class="fa-solid fa-arrow-rotate-left"></i> Reset Filtro</a>';
                    }
                    ?>
                </div>
            </div>

            <div class="table-container">

                <?php if (mysqli_num_rows($result) > 0): ?>

                    <table class="table table-bordered table-striped table-hover">

                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Address</th>
                                <th>Salary</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($righe as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row["id"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["name"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["address"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["salary"]); ?></td>
                                    <td>
                                        <a href="read.php?id=<?php echo (int)$row["id"]; ?>"
                                            class="mr-3 action-icon"
                                            title="Visualizza"
                                            data-toggle="tooltip">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        <?php if ($ruolo === "3" || $ruolo === "4"): ?>
                                            <a href="update.php?id=<?php echo (int)$row["id"]; ?>"
                                                class="mr-3 action-icon"
                                                title="Modifica"
                                                data-toggle="tooltip">
                                                <i class="fa fa-pencil"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($ruolo === "4"): ?>
                                            <a href="delete.php?id=<?php echo (int)$row["id"]; ?>"
                                                class="action-icon text-danger"
                                                title="Elimina"
                                                data-toggle="tooltip">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="fa fa-info-circle"></i>
                        Nessun dipendente trovato.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>


    <!-- MODAL FILTRO -->
    <div class="modal fade"
        id="filterModal"
        tabindex="-1"
        role="dialog"
        aria-labelledby="filterTitle"
        aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered" role="document">

            <div class="modal-content">

                <!-- HEADER -->
                <div class="modal-header">

                    <h5 class="modal-title" id="filterTitle">
                        <i class="fa fa-user-plus"></i>
                        Filtra utenti
                    </h5>

                    <button type="button"
                        class="close"
                        data-dismiss="modal"
                        aria-label="Chiudi">

                        <span aria-hidden="true">&times;</span>

                    </button>

                </div>


                <!-- FORM -->
                <form method="GET" action="filtro.php">
                    <div class="modal-body">
                        <p class="text-muted">
                            Inserisci i dati per filtrare i risultati, puoi lasciare i campi vuoti per non filtrare.
                        </p>
                        <hr>
                        <div class="form-group">
                            <label for="filter-id">
                                Id
                            </label>
                            <input type="number"
                                class="form-control"
                                id="filter-id"
                                name="id"
                                placeholder="Inserisci l'id esatto dell'utenete da vedere">
                        </div>
                        <div class="form-group">
                            <label for="filter-address">
                                Indirizzo
                            </label>
                            <input type="text"
                                class="form-control"
                                id="filter-address"
                                name="address"
                                placeholder="Inserisci l'indirizzo dell'utenete da vedere">
                        </div>
                        <div class="form-group">
                            <label for="filter-name">
                                Nome
                            </label>
                            <input type="text"
                                class="form-control"
                                id="filter-name"
                                name="name"
                                placeholder="Inserisci il nome dell'utenete da vedere">
                        </div>
                        <div class="form-group">
                            <label for="filter-salary">
                                Salario
                            </label>
                            <input type="number"
                                class="form-control"
                                id="filter-salary"
                                name="salary"
                                step="1"
                                placeholder="Inserisci il salario dell'utenete da vedere">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button"
                            class="btn btn-secondary"
                            data-dismiss="modal">
                            <i class="fa fa-times"></i>
                            Annulla
                        </button>
                        <button type="submit"
                            class="btn btn-primary">
                            <i class="fa fa-search"></i>
                            Cerca
                        </button>
                </form>
            </div>
        </div>
    </div>
    </div>
</body>

</html>

</form>
</div>
</form>
</div>
</div>
</div>
</body>

</html>

<?php
mysqli_free_result($result);
mysqli_close($link);
?>