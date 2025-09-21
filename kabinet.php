<?php
session_start();
require_once 'connect_pdo.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header("Location: vhod.php");
    exit();
}

$userId = $_SESSION['user_id'];

try {
    $userQuery = $pdo->prepare("SELECT username, is_admin FROM users WHERE id = :userId");
    $userQuery->bindParam(':userId', $userId, PDO::PARAM_INT);
    $userQuery->execute();
    $user = $userQuery->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        throw new Exception("Пользователь не найден");
    }
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
} catch (Exception $e) {
    die("Ошибка: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Montserrat', sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 20px auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            padding: 20px;
            background: #FFF9E6;
            color: black;
        }
        
        .welcome-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .welcome-text h1 {
            font-size: 1.8rem;
            margin-bottom: 5px;
        }
        
        .user-actions {
            display: flex;
            gap: 10px;
        }
        
        .action-btn {
            padding: 10px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .logout-btn {
            background: #e74c3c;
            color: white;
        }
        
        .logout-btn:hover {
            background: #c0392b;
        }
        
        .admin-btn {
            background: #3498db;
            color: white;
        }
        
        .admin-btn:hover {
            background: #2980b9;
        }
        
        .content {
            padding: 20px;
        }
        
        .section-title {
            font-size: 1.5rem;
            margin: 20px 0 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #eee;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .order-list, .review-list {
            display: grid;
            gap: 15px;
        }
        
        .order-card, .review-card {
            background: white;
            border-radius: 6px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            border: 1px solid #eee;
            overflow: hidden;
        }
        
        .order-header {
            padding: 15px;
            background: #f8f9fa;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .order-id {
            font-weight: bold;
        }
        
        .order-total {
            font-weight: bold;
            color: #27ae60;
        }
        
        .order-details {
            padding: 15px;
        }
        
        .order-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .order-table th, .order-table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .order-table th {
            background: #f8f9fa;
        }
        
        .review-card {
            padding: 15px;
            position: relative;
        }
        
        .review-status {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .pending .review-status {
            background: #fff3cd;
            color: #856404;
        }
        
        .approved .review-status {
            background: #d4edda;
            color: #155724;
        }
        
        .rejected .review-status {
            background: #f8d7da;
            color: #721c24;
        }
        
        .review-product {
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .review-rating {
            color: #f39c12;
            margin-bottom: 10px;
        }
        
        .review-comment {
            margin-bottom: 10px;
            padding-left: 10px;
            border-left: 2px solid #eee;
        }
        
        .review-rejection {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 4px;
            margin-top: 10px;
            font-size: 0.9em;
        }
        
        .review-meta {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .no-data {
            text-align: center;
            padding: 30px;
            color: #95a5a6;
        }
        
        @media (max-width: 768px) {
            .welcome-section {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .order-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
<?php include('header.php'); ?>

<div class="container">
    <div class="header">
        <div class="welcome-section">
            <div class="welcome-text">
                <h1>Добро пожаловать, <?php echo htmlspecialchars($user['username']); ?>!</h1>
            </div>
            <div class="user-actions">
                <a href="logout.php" class="action-btn logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Выйти
                </a>
                <?php if ($user['is_admin'] == 1): ?>
                    <a href="adminka_1.php" class="action-btn admin-btn">
                        <i class="fas fa-crown"></i> Админ-панель
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="section-title">
            <i class="fas fa-shopping-bag"></i>
            <span>Ваши заказы</span>
        </div>

        <div class="order-list">
            <?php
            $ordersQuery = $pdo->prepare("
                SELECT o.id, o.order_date, o.total_price, oi.item_name, oi.item_price, oi.quantity 
                FROM orders o
                JOIN order_items oi ON o.id = oi.order_id
                WHERE o.user_id = :userId
                ORDER BY o.order_date DESC, o.id
            ");
            $ordersQuery->bindParam(':userId', $userId, PDO::PARAM_INT);
            $ordersQuery->execute();
            $orders = $ordersQuery->fetchAll(PDO::FETCH_ASSOC);

            if (count($orders) > 0) {
                $currentOrderId = null;
                foreach ($orders as $row) {
                    if ($currentOrderId != $row['id']) {
                        if ($currentOrderId !== null) {
                            echo '</table></div></div>';
                        }
                        echo '<div class="order-card">';
                        echo '<div class="order-header">';
                        echo '<div class="order-id">Заказ #' . $row['id'] . '</div>';
                        echo '<div class="order-date">' . htmlspecialchars($row['order_date']) . '</div>';
                        echo '<div class="order-total">' . htmlspecialchars($row['total_price']) . ' руб.</div>';
                        echo '</div>';
                        echo '<div class="order-details">';
                        echo '<table class="order-table">';
                        echo '<tr><th>Название товара</th><th>Цена</th><th>Количество</th></tr>';
                        $currentOrderId = $row['id'];
                    }
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($row['item_name']) . '</td>';
                    echo '<td>' . htmlspecialchars($row['item_price']) . ' руб.</td>';
                    echo '<td>' . htmlspecialchars($row['quantity']) . '</td>';
                    echo '</tr>';
                }
                echo '</table></div></div>';
            } else {
                echo '<div class="no-data">';
                echo '<i class="fas fa-box-open" style="font-size: 2rem; margin-bottom: 10px;"></i>';
                echo '<p>У вас еще нет заказов</p>';
                echo '</div>';
            }
            ?>
        </div>

        <div class="section-title">
            <i class="fas fa-star"></i>
            <span>Мои отзывы</span>
        </div>

        <div class="review-list">
            <?php
            $reviewsQuery = $pdo->prepare("
                SELECT pr.*, p.name as product_name 
                FROM product_reviews pr
                JOIN products p ON pr.product_id = p.id
                WHERE pr.user_id = :userId
                ORDER BY pr.created_at DESC
            ");
            $reviewsQuery->bindParam(':userId', $userId, PDO::PARAM_INT);
            $reviewsQuery->execute();
            $reviews = $reviewsQuery->fetchAll(PDO::FETCH_ASSOC);

            if (count($reviews) > 0) {
                foreach ($reviews as $review) {
                    $statusClass = strtolower($review['status']);
                    $statusText = [
                        'approved' => 'Одобрен',
                        'rejected' => 'Отклонен',
                        'pending' => 'На модерации'
                    ][$statusClass];
                    ?>
                    
                    <div class="review-card <?= $statusClass ?>">
                        <div class="review-status"><?= $statusText ?></div>
                        <div class="review-product">
                            <i class="fas fa-gem"></i>
                            <?= htmlspecialchars($review['product_name']) ?>
                        </div>
                        <div class="review-rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star<?= $i > $review['rating'] ? '-o' : '' ?>"></i>
                            <?php endfor; ?>
                            <span>(<?= htmlspecialchars($review['rating']) ?>/5)</span>
                        </div>
                        <div class="review-comment"><?= nl2br(htmlspecialchars($review['comment'])) ?></div>
                        
                        <?php if ($review['status'] === 'rejected' && !empty($review['rejection_reason'])): ?>
                            <div class="review-rejection">
                                <strong>Причина отклонения:</strong>
                                <?= nl2br(htmlspecialchars($review['rejection_reason'])) ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="review-meta">
                            <span>Дата: <?= htmlspecialchars($review['created_at']) ?></span>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo '<div class="no-data">';
                echo '<i class="fas fa-comment-alt" style="font-size: 2rem; margin-bottom: 10px;"></i>';
                echo '<p>Вы еще не оставляли отзывов</p>';
                echo '</div>';
            }
            ?>
        </div>
    </div>
</div>
<?php include('footer.php'); ?>
</body>
</html>