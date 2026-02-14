<?php
require_once '../includes/config.php';

$query = "SELECT Id, Cat_Name FROM category ORDER BY Cat_Name";
$stmt = $db->conn->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($categories);
?>