<?php
session_start();
require_once 'connect_pdo.php'; // Подключите ваш файл с подключением к БД

if (isset($_SESSION['user_id'])) {
    // Сохраняем корзину перед выходом
    $cart_data = serialize($_SESSION['cart'] ?? []);
    $stmt = $pdo->prepare("UPDATE users SET cart_data = ? WHERE id = ?");
    $stmt->execute([$cart_data, $_SESSION['user_id']]);
}

session_destroy();
header("Location: index.php");
exit();
?>