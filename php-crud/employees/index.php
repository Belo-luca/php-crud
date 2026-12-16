<?php
session_start();
require_once __DIR__ . "/../app/config.php";

// Controllo autenticazione
if (!isset($_SESSION["ruolo"])) {
    header("Location: ../index.php?errore=sessione");
    exit;
}

$ruolo = (string) $_SESSION["ruolo"];
$is_admin = !empty($_SESSION["admin"]);

// Costruzione filtro da GET (funziona insieme alla paginazione)
$where = " WHERE 1=1";
$types = "";
$params = [];
$filtro_attivo = false;

$f_id       = trim((string) ($_GET["id"] ?? ""));
$f_name     = trim((string) ($_GET["name"] ?? ""));
$f_address  = trim((string) ($_GET["address"] ?? ""));
$f_salary   = trim((string) ($_GET["salary"] ?? ""));
$f_telefono = trim((string) ($_GET["telefono"] ?? ""));

if ($f_id !== "" && is_numeric($f_id)) {
    $where .= " AND id = ?";
    $types .= "i";
    $params[] = (int) $f_id;
    $filtro_attivo = true;
}
if ($f_name !== "") {
    $where .= " AND name LIKE ?";
    $types .= "s";
    $params[] = "%" . $f_name . "%";
    $filtro_attivo = true;
}
if ($f_address !== "") {
    $where .= " AND address LIKE ?";
    $types .= "s";
    $params[] = "%" . $f_address . "%";
    $filtro_attivo = true;
}
if ($f_salary !== "" && is_numeric($f_salary)) {
    $where .= " AND salary = ?";
    $types .= "i";
    $params[] = (int) $f_salary;
    $filtro_attivo = true;
}
if ($f_telefono !== "") {
    $where .= " AND telefono LIKE ?";
    $types .= "s";
    $params[] = "%" . $f_telefono . "%";
    $filtro_attivo = true;
}

// 1) Conta il totale dei record (filtrati) per la paginazione
$sql_count = "SELECT COUNT(*) AS totale FROM employees" . $where;
$stmt_count = mysqli_prepare($link, $sql_count);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt_count, $types, ...$params);
}
mysqli_stmt_execute($stmt_count);
$res_count = mysqli_stmt_get_result($stmt_count);
$totale_righe = (int) mysqli_fetch_assoc($res_count)["totale"];
mysqli_stmt_close($stmt_count);

// Calcolo pagine
$per_pagina = 20;
$totale_pagine = max(1, (int) ceil($totale_righe / $per_pagina));
$pagina = (isset($_GET["page"]) && is_numeric($_GET["page"])) ? (int) $_GET["page"] : 1;
if ($pagina < 1) $pagina = 1;
if ($pagina > $totale_pagine) $pagina = $totale_pagine;
$offset = ($pagina - 1) * $per_pagina;

// 2) Recupera solo i record della pagina corrente
$sql_data = "SELECT id, name, address, salary, telefono, foto FROM employees" . $where . " ORDER BY id ASC LIMIT ? OFFSET ?";
$stmt_data = mysqli_prepare($link, $sql_data);
$types_data = $types . "ii";
$params_data = array_merge($params, [$per_pagina, $offset]);
mysqli_stmt_bind_param($stmt_data, $types_data, ...$params_data);
mysqli_stmt_execute($stmt_data);
$result = mysqli_stmt_get_result($stmt_data);

$righe = [];
while ($row = mysqli_fetch_assoc($result)) {
    $righe[] = $row;
}
mysqli_stmt_close($stmt_data);

function linkPagina(int $p): string
{
    $q = $_GET;
    $q["page"] = $p;
    return "index.php?" . http_build_query($q);
}
?>
<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Employees</title>

    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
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
                <div>
                    <h2 class="mb-0">Employees Details</h2>
                    <small class="text-muted">
                        Utente: <?= htmlspecialchars($_SESSION["nome"] ?? "") ?> | Risultati: <?= $totale_righe ?>
                    </small>
                </div>

                <div class="dashboard-buttons d-flex align-items-center">
                    <?php if (in_array($ruolo, ["2", "3", "4"], true)): ?>
                        <a href="create.php" class="btn btn-success mr-2">
                            <i class="fa fa-plus"></i> Add New Employee
                        </a>
                    <?php endif; ?>

                    <button type="button" class="btn btn-primary mr-2" data-toggle="modal" data-target="#filterModal">
                        <i class="fa fa-filter"></i> Filter
                    </button>

                    <?php if ($filtro_attivo): ?>
                        <a href="index.php" class="btn btn-secondary mr-2">
                            <i class="fa fa-undo"></i> Reset Filtro
                        </a>
                    <?php endif; ?>

                    <?php if ($is_admin): ?>
                        <a href="../admin/admin.php" class="btn btn-dark mr-2">
                            <i class="fa fa-users"></i> Utenti
                        </a>
                    <?php endif; ?>

                    <a href="../logout.php" class="btn btn-outline-danger">
                        <i class="fa fa-sign-out"></i> Esci
                    </a>
                </div>
            </div>

            <div class="table-container">
                <?php if (count($righe) > 0): ?>
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Foto</th>
                                <th>Name</th>
                                <th>Address</th>
                                <th>Telefono</th>
                                <th>Salary</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($righe as $row): ?>
                                <tr>
                                    <td><?= (int) $row["id"] ?></td>
                                    <td class="text-center">
                                        <?php if (!empty($row["foto"])): ?>
                                            <img src="../assets/uploads/<?= htmlspecialchars($row["foto"]) ?>"
                                                alt="Foto"
                                                style="width:42px; height:42px; object-fit:cover; border-radius:50%;">
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($row["name"]) ?></td>
                                    <td><?= htmlspecialchars($row["address"]) ?></td>
                                    <td><?= $row["telefono"] !== "" ? htmlspecialchars($row["telefono"]) : "-" ?></td>
                                    <td><?= htmlspecialchars($row["salary"]) ?></td>
                                    <td>
                                        <a href="read.php?id=<?= (int) $row["id"] ?>" class="mr-3 action-icon" title="Visualizza" data-toggle="tooltip">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        <?php if ($ruolo === "3" || $ruolo === "4"): ?>
                                            <a href="update.php?id=<?= (int) $row["id"] ?>" class="mr-3 action-icon" title="Modifica" data-toggle="tooltip">
                                                <i class="fa fa-pencil"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($ruolo === "4"): ?>
                                            <a href="delete.php?id=<?= (int) $row["id"] ?>" class="action-icon text-danger" title="Elimina" data-toggle="tooltip">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- PAGINAZIONE -->
                    <?php if ($totale_pagine > 1): ?>
                        <nav aria-label="Navigazione pagine">
                            <ul class="pagination justify-content-center mb-0">
                                <li class="page-item <?= ($pagina <= 1) ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= htmlspecialchars(linkPagina($pagina - 1)) ?>">Precedente</a>
                                </li>

                                <?php
                                $inizio = max(1, $pagina - 2);
                                $fine   = min($totale_pagine, $pagina + 2);
                                if ($inizio > 1): ?>
                                    <li class="page-item"><a class="page-link" href="<?= htmlspecialchars(linkPagina(1)) ?>">1</a></li>
                                    <?php if ($inizio > 2): ?><li class="page-item disabled"><span class="page-link">...</span></li><?php endif; ?>
                                <?php endif; ?>

                                <?php for ($i = $inizio; $i <= $fine; $i++): ?>
                                    <li class="page-item <?= ($i === $pagina) ? 'active' : '' ?>">
                                        <a class="page-link" href="<?= htmlspecialchars(linkPagina($i)) ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($fine < $totale_pagine): ?>
                                    <?php if ($fine < $totale_pagine - 1): ?><li class="page-item disabled"><span class="page-link">...</span></li><?php endif; ?>
                                    <li class="page-item"><a class="page-link" href="<?= htmlspecialchars(linkPagina($totale_pagine)) ?>"><?= $totale_pagine ?></a></li>
                                <?php endif; ?>

                                <li class="page-item <?= ($pagina >= $totale_pagine) ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= htmlspecialchars(linkPagina($pagina + 1)) ?>">Successiva</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="alert alert-warning mb-0">
                        <i class="fa fa-info-circle"></i> Nessun dipendente trovato.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- MODAL FILTRO -->
    <div class="modal fade" id="filterModal" tabindex="-1" role="dialog" aria-labelledby="filterTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="filterTitle">
                        <i class="fa fa-filter"></i> Filtra dipendenti
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Chiudi">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="GET" action="index.php">
                    <div class="modal-body">
                        <p class="text-muted">Inserisci uno o più campi per filtrare i risultati.</p>
                        <hr>
                        <div class="form-group">
                            <label for="filter-id">Id</label>
                            <input type="number" class="form-control" id="filter-id" name="id" value="<?= htmlspecialchars($f_id) ?>" placeholder="ID esatto">
                        </div>
                        <div class="form-group">
                            <label for="filter-name">Nome</label>
                            <input type="text" class="form-control" id="filter-name" name="name" value="<?= htmlspecialchars($f_name) ?>" placeholder="Nome (anche parziale)">
                        </div>
                        <div class="form-group">
                            <label for="filter-address">Indirizzo</label>
                            <input type="text" class="form-control" id="filter-address" name="address" value="<?= htmlspecialchars($f_address) ?>" placeholder="Indirizzo (anche parziale)">
                        </div>
                        <div class="form-group">
                            <label for="filter-telefono">Telefono</label>
                            <input type="text" class="form-control" id="filter-telefono" name="telefono" value="<?= htmlspecialchars($f_telefono) ?>" placeholder="Telefono (anche parziale)">
                        </div>
                        <div class="form-group">
                            <label for="filter-salary">Salario</label>
                            <input type="number" class="form-control" id="filter-salary" name="salary" step="1" value="<?= htmlspecialchars($f_salary) ?>" placeholder="Salario esatto">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fa fa-times"></i> Annulla
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-search"></i> Cerca
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>

</html>
<?php mysqli_close($link); ?>