<?php
// API بسيطة ترجع حالة آخر طلب للزبون (JSON)
session_start();
header('Content-Type: application/json');

$clientName = $_SESSION['client_name'] ?? null;
if(!$clientName){ echo json_encode(['error'=>'not logged in']); exit(); }

$conn = new mysqli("localhost","root","","restaurant_db");
$stmt = $conn->prepare("SELECT id,status,accepted_by_chef,accepted_at_chef,accepted_by_delivery,delivered_at,rating FROM orders WHERE client_name=? ORDER BY id DESC LIMIT 1");
$stmt->bind_param("s",$clientName);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();
$conn->close();

echo json_encode($order ?: ['error'=>'no orders']);
?>