<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
}

function logAction($pdo, $user_id, $role, $action) {
    $sql = "INSERT INTO Audit_Log (User_ID, Role, Action_Performed) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $role, $action]);
}

function checkRole($required_role) {
    if ($_SESSION['role'] != $required_role) {
        header("Location: ../../dashboard.php");
        exit();
    }
}
?>