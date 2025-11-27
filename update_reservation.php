<?php
session_start();
require "config.php";

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

if (!isset($_GET["id"]) || !isset($_GET["status"])) {
    echo json_encode(["success" => false, "message" => "Missing parameters"]);
    exit;
}

$id = intval($_GET["id"]);
$status = ucfirst(strtolower($_GET["status"]));

if (!in_array($status, ["Approved", "Declined"])) {
    echo json_encode(["success" => false, "message" => "Invalid status"]);
    exit;
}

$stmt = $pdo->prepare("UPDATE reservations SET status=? WHERE id=?");
$success = $stmt->execute([$status, $id]);

if ($success) {
    echo json_encode(["success" => true, "status" => $status]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to update status"]);
}
?>
