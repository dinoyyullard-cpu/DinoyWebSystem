<?php
require "config.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $motorcycle_id = $_POST["motorcycle_id"];
    $customer_name = $_POST["customer_name"];
    $monthly_payment = $_POST["monthly_payment"];
    $months = $_POST["months"];

    $stmt = $pdo->prepare("INSERT INTO loans (motorcycle_id, customer_name, monthly_payment, months, status) 
                           VALUES (?, ?, ?, ?, 'Pending')");
    $stmt->execute([$motorcycle_id, $customer_name, $monthly_payment, $months]);

    echo "<script>alert('Loan request submitted! Wait for admin approval.'); window.location='index.php';</script>";
}
?>
