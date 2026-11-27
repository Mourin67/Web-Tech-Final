
<?php

$item = "Notebook";
$qty = 4;
$price = 12.5;

echo "Item: " . $item . "<br>";
echo "Quantity: " . $qty . "<br>";
echo "Total: " . ($qty * $price) . "<br>";

$qty = 6;

echo "Total after change: " . ($qty * $price);

?>