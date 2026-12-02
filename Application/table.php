
<?php

$evenNumbers = [];

echo "<table border='1' cellpadding='8'>";

echo "<tr>";
echo "<th>Number</th>";
echo "<th>Type</th>";
echo "</tr>";

for ($i = 1; $i <= 10; $i++) {
    if ($i % 2 == 0) {

        $type = "even";
        $evenNumbers[] = $i;

    }
    else {

        $type = "odd";

    }

    echo "<tr>";
    echo "<td>" . $i . "</td>";
    echo "<td>" . $type . "</td>";
    echo "</tr>";

}
echo "</table>";
$total = 0;
foreach ($evenNumbers as $number) {
    $total += $number;

}
echo "<br>Total of even numbers: " . $total;
?>