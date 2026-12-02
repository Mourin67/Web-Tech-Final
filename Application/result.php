
<?php
/*
$name = "Nadia Rahman";
$id = "23-45678-1";
$dept = "CSE";

$marks = [

    "Programming" => 78,
    "Web Technologies" => 85,
    "Database" => 69,
    "Mathematics" => 74,
    "English" => 81

];

function average(array $marks): float {

    $total = 0;
    foreach ($marks as $mark) {

        $total += $mark;
    }
    return $total / count($marks);

}

echo "<h2>$name | $id | $dept</h2>";


echo "<table border='1' cellpadding='8'>";
echo "<tr>";
echo "<th>Course</th>";
echo "<th>Mark</th>";
echo "</tr>";

foreach ($marks as $course => $mark) {

    echo "<tr>";
    echo "<td>" . $course . "</td>";
    echo "<td>" . $mark . "</td>";
    echo "</tr>";

}

echo "</table>";

// Calculate avg
$avg = average($marks);

echo "<br>Average: " . $avg;

if ($avg >= 80) {
    $grade = "A+";

}
elseif ($avg >= 70) {
    $grade = "A";

}
elseif ($avg >= 60) {
    $grade = "B";

}
elseif ($avg >= 50) {
    $grade = "C";

}
else {
    $grade = "F";

}
echo "<br>Grade: " . $grade;

?>
*/



class Student {

    private string $name;
    private string $id;
    private string $dept;
    private array $marks;

    function __construct(
        string $name,
        string $id,
        string $dept,
        array $marks
    ) {

        $this->name = $name;
        $this->id = $id;
        $this->dept = $dept;
        $this->marks = $marks;

    }

    function getAverage(): float {

        $total = 0;

        foreach ($this->marks as $mark) {

            $total += $mark;

        }

        return $total / count($this->marks);

    }

    function getName(): string {
        return $this->name;
    }

    function getId(): string {
        return $this->id;
    }

    function getDept(): string {
        return $this->dept;
    }

    function getMarks(): array {
        return $this->marks;
    }

}

$marks = [

    "Programming" => 78,
    "Web Technologies" => 85,
    "Database" => 69,
    "Mathematics" => 74,
    "English" => 81

];

$student = new Student(
    "Nadia Rahman",
    "23-45678-1",
    "CSE",
    $marks
);

echo "<h2>";
echo $student->getName() . " | ";
echo $student->getId() . " | ";
echo $student->getDept();
echo "</h2>";

echo "<table border='1' cellpadding='8'>";

echo "<tr><th>Course</th><th>Mark</th></tr>";

foreach ($student->getMarks() as $course => $mark) {

    echo "<tr>";
    echo "<td>$course</td>";
    echo "<td>$mark</td>";
    echo "</tr>";

}

echo "</table>";

$avg = $student->getAverage();

echo "<br>Average: " . $avg;

if ($avg >= 80) {
    $grade = "A+";
}
elseif ($avg >= 70) {
    $grade = "A";
}
elseif ($avg >= 60) {
    $grade = "B";
}
elseif ($avg >= 50) {
    $grade = "C";
}
else {
    $grade = "F";
}

echo "<br>Grade: " . $grade;

?>