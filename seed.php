<?php
include 'db.php';
mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 0");
mysqli_query($conn, "TRUNCATE TABLE vacations");
mysqli_query($conn, "TRUNCATE TABLE workers");
mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");

$first_names = ['JESUS','Mervat', 'Maria', 'John', 'Johnathan', 'bavly', 'peter', 'Chris', 'David', 'bola', 'daniel'];
$last_names = ['JESUS','shenouda', 'waheeb', 'luke', 'paul', 'andrew', 'nagy', 'isaiah', 'thomas'];

echo "Inserting 200 Workers with Random Days/Months...<br>";

for ($i = 1; $i <= 200; $i++) {
    $full_name = $first_names[array_rand($first_names)] . " " . $last_names[array_rand($last_names)];
    $unique_tel = "01" . str_pad($i, 9, "0", STR_PAD_LEFT); 
    
    // Generate a completely random date (day, month, year)
    $hiring = date('Y-m-d', strtotime("-" . rand(30, 1800) . " days")); // hire within last 5 years
    $birth = date('Y-m-d', strtotime("-" . rand(7000, 18000) . " days")); // birth between 20 and 50 years old

    $sql = "INSERT INTO workers (name, telephone, hiring_date, birth_date) 
            VALUES ('$full_name', '$unique_tel', '$hiring', '$birth')";
    mysqli_query($conn, $sql);
}
echo "Done! Check your table now.";
?>