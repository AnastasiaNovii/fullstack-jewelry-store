<?php
require_once 'connect_pdo.php';

header('Content-Type: text/plain'); 

// Проверяем, что запрос POST и телефон отправлен
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['phone'])) {
    $phone = trim($_POST['phone']);
    
    // Проверка формата телефона
    if (!preg_match('/^\+7\d{10}$/', $phone)) {
        echo 'invalid';
        exit;
    }
    
    try {
        // Проверяем, есть ли уже такой номер в базе
        $stmt = $pdo->prepare("SELECT id FROM subscribers WHERE phone = ?");
        $stmt->execute([$phone]);
        
        if ($stmt->rowCount() > 0) {
            echo 'exists';
        } else {
            // Добавляем новый номер
            $stmt = $pdo->prepare("INSERT INTO subscribers (phone) VALUES (?)");
            $stmt->execute([$phone]);
            
            // Здесь должна быть реальная отправка SMS с подтверждением
            echo 'success';
        }
    } catch (PDOException $e) {
        error_log("Ошибка подписки: " . $e->getMessage());
        echo 'error';
    }
} else {
    echo 'error';
}
exit;