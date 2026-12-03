<?php
require_once __DIR__ . "/../app/config.php";    
$numeroEmployees = 10;

if (isset($_GET["pagina"])) {
    $pagina = $_GET["pagina"];
} else {
    $pagina = 1;
}

$inizio = ($pagina - 1) * $numeroEmployees;


// 5. Query per prendere i piloti
$sql = "SELECT * FROM employees LIMIT ?, ?";
$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "ii", $inizio, $numeroEmployees);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);


// 6. Numero totale di piloti
$sqlTotale = "SELECT COUNT(*) AS totale FROM piloti";

$resultTotale = mysqli_query($conn, $sqlTotale);

$rowTotale = mysqli_fetch_assoc($resultTotale);

$totalePiloti = $rowTotale["totale"];


// 7. Calcolo del numero di pagine
$totalePagine = ceil($totalePiloti / $numeroPiloti);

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
            $primaRiga = mysqli_fetch_assoc($result);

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
            while ($row = mysqli_fetch_assoc($result)) {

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