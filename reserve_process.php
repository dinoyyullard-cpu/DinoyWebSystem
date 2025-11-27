<?php
require "config.php";
session_start();

if (!isset($_SESSION["user_id"])) {
    echo "<script>alert('You must log in first!'); window.location='login.php';</script>";
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

  
    $motorcycle_id = $_POST["motorcycle_id"];
    $motorcycle_name = $_POST["motorcycle_name"];
    $quantity = $_POST["quantity"];
    $date = $_POST["reservation_date"];
    $name = $_POST["customer_name"];
    $email = $_POST["customer_email"];
    $phone = $_POST["customer_phone"];

   
    $user_id = $_SESSION["user_id"];

   
    $stmt = $pdo->prepare("
        INSERT INTO reservations 
        (user_id, motorcycle_id, motorcycle_name, quantity, reservation_date, name, email, phone, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
    ");

    $stmt->execute([
        $user_id,
        $motorcycle_id,
        $motorcycle_name,
        $quantity,
        $date,
        $name,
        $email,
        $phone
    ]);

   
    echo "<script>
            alert('Reservation submitted successfully!');
            window.location='System.php?page=my_reservations';
          </script>";
}
?>
