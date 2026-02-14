<?php
require_once '../includes/config.php';

if (isset($_GET['cat_id'])) {
    $stmt = $pdo->prepare("SELECT Id, Sub_Cat_Name FROM subcategory WHERE Cat_Id = ?");
    $stmt->execute([$_GET['cat_id']]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}
?>
