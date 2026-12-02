
<?php

$student = [
    "name" => "Sadia Mourin",
    "id" => "24-57563-2",
    "dept" => "CSE",
    "cgpa" => 3.65
];


echo $student["name"] . "<br><br>";


foreach ($student as $key => $value) {
    echo "$key: $value <br>";
}

$student["semester"] = "Fall 2026-27";


$student["cgpa"] = 3.70;

echo "<br>Updated Student Information:<br>";


foreach ($student as $key => $value) {
    echo "$key: $value <br>";
}

?>