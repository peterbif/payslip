<?php
// ... (previous functions remain the same)

function getStaffCount() {
    $db = (new Database())->connect();
    $query = "SELECT COUNT(*) as count FROM staff";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
}

function getPayslipsCount($month, $year) {
    $db = (new Database())->connect();
    $query = "SELECT COUNT(*) as count FROM payslip_documents WHERE month = :month AND year = :year";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':month', $month);
    $stmt->bindParam(':year', $year);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
}

function getPendingRequestsCount() {
    $db = (new Database())->connect();
    $query = "SELECT COUNT(*) as count FROM user_requests WHERE status = 'pending'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'];
}

