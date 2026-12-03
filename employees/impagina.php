<?php
require_once __DIR__ . "/../app/config.php";

// Numero di dipendenti per pagina
$numeroEmployees = 10;

// Recupero la pagina
if (isset($_GET["pagina"])) {
    $pagina = (int)$_GET["pagina"];
} else {
    $pagina = 1;
}

// Controllo che la pagina sia valida
if ($pagina < 1) {
    $pagina = 1;
}

// Calcolo da quale record partire
$inizio = ($pagina - 1) * $numeroEmployees;

<<<<<<< HEAD

// QUERY DIPENDENTI
$sql = "SELECT * FROM employees LIMIT ? OFFSET ?";
=======
$sql = "SELECT * FROM employees LIMIT ?, ?";
>>>>>>> 33ab9c2 (impagina, prima di rebase)
$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "ii", $numeroEmployees, $inizio);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$employees = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// QUERY CONTEGGIO RECORD
$sqlTotale = "SELECT COUNT(*) AS totale FROM employees";
$prepara = mysqli_prepare($link, $sqlTotale);
mysqli_stmt_execute($prepara);
$resultTotale = mysqli_stmt_get_result($prepara);
$record = mysqli_fetch_assoc($resultTotale);
mysqli_stmt_close($prepara);

// CALCOLO PAGINE
$totaleemployees = $record["totale"];
$totalePagine = ceil($totaleemployees / $numeroEmployees);
?>


<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <title>Piloti</title>
</head>

<body>

    <h1>Lista piloti</h1>

    <table border="1">

        <tr>
            <?php
            // Intestazioni
            $primaRiga = $employees[0] ?? null;

            if ($primaRiga) {
                foreach ($primaRiga as $colonna => $valore) {
                    echo "<th>$colonna</th>";
                }
            }
            ?>
        </tr>

        <?php

        // Visualizzazione piloti

        if ($primaRiga) {

            // Visualizzo il primo pilota recuperato
            echo "<tr>";

            foreach ($primaRiga as $valore) {
                echo "<td>$valore</td>";
            }

            echo "</tr>";

            // Visualizzo gli altri piloti
            while ($employees = mysqli_fetch_assoc($result)) {

                echo "<tr>";

                foreach ($row as $valore) {
                    echo "<td>$valore</td>";
                }

                echo "</tr>";

            }
        }

        ?>

    </table>


    <h3>Pagina:</h3>

    <?php

    // Visualizzazione numeri pagine

    for ($i = 1; $i <= $totalePagine; $i++) {

        echo "<a href='?pagina=$i'>$i</a> ";

    }

    ?>

</body>

</html>