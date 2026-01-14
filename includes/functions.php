<?php
// Помощни функции

// Функции за автентикация
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function redirectIfLoggedIn() {
    if (isLoggedIn()) {
        header('Location: index.php');
        exit();
    }
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUsername() {
    return $_SESSION['username'] ?? null;
}

// Сигурност
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Форматиране
function formatMoney($amount) {
    return number_format($amount, 2, '.', ' ') . ' ' . CURRENCY;
}

function formatDate($date) {
    return date('d.m.Y', strtotime($date));
}

function getMonthName($month) {
    $months = [
        1 => 'Януари', 2 => 'Февруари', 3 => 'Март',
        4 => 'Април', 5 => 'Май', 6 => 'Юни',
        7 => 'Юли', 8 => 'Август', 9 => 'Септември',
        10 => 'Октомври', 11 => 'Ноември', 12 => 'Декември'
    ];
    return $months[$month] ?? '';
}

// Флаш съобщения
function setMessage($message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

function getMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'];
        
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        
        return ['message' => $message, 'type' => $type];
    }
    return null;
}

// Изчисления за транзакции
function getTotalIncome($db, $userId, $month = null) {
    $sql = "SELECT COALESCE(SUM(amount), 0) as total 
            FROM transactions 
            WHERE user_id = ? AND type = 'income'";
    
    if ($month) {
        $sql .= " AND DATE_FORMAT(transaction_date, '%Y-%m') = ?";
    }
    
    $stmt = $db->prepare($sql);
    
    if ($month) {
        $stmt->bind_param("is", $userId, $month);
    } else {
        $stmt->bind_param("i", $userId);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return (float) $row['total'];
}

function getTotalExpense($db, $userId, $month = null) {
    $sql = "SELECT COALESCE(SUM(amount), 0) as total 
            FROM transactions 
            WHERE user_id = ? AND type = 'expense'";
    
    if ($month) {
        $sql .= " AND DATE_FORMAT(transaction_date, '%Y-%m') = ?";
    }
    
    $stmt = $db->prepare($sql);
    
    if ($month) {
        $stmt->bind_param("is", $userId, $month);
    } else {
        $stmt->bind_param("i", $userId);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return (float) $row['total'];
}

function getBalance($db, $userId, $month = null) {
    return getTotalIncome($db, $userId, $month) - getTotalExpense($db, $userId, $month);
}
?>

