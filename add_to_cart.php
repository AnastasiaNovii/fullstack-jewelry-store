<?php
session_start();
require_once 'connect_pdo.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$cart_data = serialize($_SESSION['cart']);


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    try {
        // Валидация входных данных
        $item_id = (int)$_POST['item_id'];
        $category = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_STRING);
        $quantity = max(1, (int)($_POST['quantity'] ?? 1));

        // 1. Получить информацию о товаре
        $stmt = $pdo->prepare("
            SELECT * 
            FROM products 
            WHERE id = ? 
            AND category = ?
        ");
        $stmt->execute([$item_id, $category]);
        $product = $stmt->fetch();

        if (!$product) {
            throw new Exception('Товар не найден');
        }

        // Проверка доступного количества
        if ($product['quantity'] < $quantity) {
            throw new Exception('Недостаточно товара на складе');
        }

        // 2. Добавить в сессию корзины
        $_SESSION['cart'] ??= [];
        $cart_key = $product['category'] . '_' . $product['id'];

        if (isset($_SESSION['cart'][$cart_key])) {
            // Обновляем количество, не превышая доступное
            $new_qty = $_SESSION['cart'][$cart_key]['quantity'] + $quantity;
            $_SESSION['cart'][$cart_key]['quantity'] = min($new_qty, $product['quantity']);
        } else {
            $_SESSION['cart'][$cart_key] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $quantity,
                'image' => $product['image'],
                'category' => $product['category']
            ];
        }

        // 3. Удалить из избранного
        $stmt = $pdo->prepare("
            DELETE FROM favorites 
            WHERE user_id = ? 
            AND item_id = ?
        ");
        $stmt->execute([$user_id, $item_id]);

        $_SESSION['message'] = 'Товар "' . htmlspecialchars($product['name']) . '" добавлен в корзину!';

    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
    }
    
    header("Location: favorites.php");
    exit();
}