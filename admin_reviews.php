<?php
session_start();
require 'connect_pdo.php';

// Обработка действий модерации
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['approve'])) {
            $reviewId = (int)$_POST['review_id'];
            $stmt = $pdo->prepare("UPDATE product_reviews SET status = 'approved', rejection_reason = NULL WHERE id = :id");
            $stmt->bindParam(':id', $reviewId, PDO::PARAM_INT);
            $stmt->execute();
            $_SESSION['message'] = "Отзыв успешно одобрен";
        } elseif (isset($_POST['reject'])) {
            $reviewId = (int)$_POST['review_id'];
            $rejectionReason = $_POST['rejection_reason'];
            
            $stmt = $pdo->prepare("UPDATE product_reviews SET status = 'rejected', rejection_reason = :reason WHERE id = :id");
            $stmt->bindParam(':id', $reviewId, PDO::PARAM_INT);
            $stmt->bindParam(':reason', $rejectionReason, PDO::PARAM_STR);
            $stmt->execute();
            
            $_SESSION['message'] = "Отзыв отклонен";
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } catch (PDOException $e) {
        $_SESSION['error'] = "Ошибка при обработке запроса: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Универсальный запрос для получения отзывов
function getReviews($status) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT pr.*, p.name as product_name 
            FROM product_reviews pr
            LEFT JOIN products p 
                ON pr.product_id = p.id 
                AND pr.product_type = p.category
            WHERE pr.status = :status
            ORDER BY pr.created_at DESC
        ");
        $stmt->bindParam(':status', $status, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    } catch (PDOException $e) {
        die("Ошибка при получении отзывов: " . $e->getMessage());
    }
}

// Получаем отзывы по статусам
$pendingReviews = getReviews('pending');
$approvedReviews = getReviews('approved');
$rejectedReviews = getReviews('rejected');
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление отзывами</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --primary-color: #4a6fa5;
            --secondary-color: #166088;
            --accent-color: #4fc3f7;
            --danger-color: #e74c3c;
            --success-color: #2ecc71;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --border-color: #dee2e6;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f7fa;
        }
        
        .cont {
            display: flex;
            justify-content: center;
            gap: 20px;
            padding: 20px;
            background-color: var(--light-color);
            margin-bottom: 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .cont h1 {
            font-size: 1.5rem;
            color: var(--secondary-color);
            padding: 10px 20px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .cont h1:hover {
            background-color: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto 30px;
            padding: 25px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        h2 {
            color: var(--secondary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--border-color);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            margin-bottom: 30px;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 500;
        }
        
        tr:nth-child(even) {
            background-color: var(--light-color);
        }
        
        tr:hover {
            background-color: rgba(79, 195, 247, 0.1);
        }
        
        button {
            display: inline-block;
            padding: 8px 15px;
            color: white;
            border: none;
            border-radius: 4px;
            font-family: 'Montserrat', sans-serif;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            margin: 2px;
        }
        
        .btn-approve {
            background-color: var(--success-color);
        }
        
        .btn-reject {
            background-color: var(--danger-color);
        }
        
        button:hover {
            transform: translateY(-2px);
        }
        
        .btn-approve:hover {
            background-color: #27ae60;
        }
        
        .btn-reject:hover {
            background-color: #c0392b;
        }
        
        .message {
            padding: 15px;
            margin-bottom: 20px;
            background-color: var(--success-color);
            color: white;
            border-radius: 4px;
        }
        
        .error {
            padding: 15px;
            margin-bottom: 20px;
            background-color: var(--danger-color);
            color: white;
            border-radius: 4px;
        }
        
        .status-pending {
            color: #f39c12;
            font-weight: 500;
        }
        
        .status-approved {
            color: var(--success-color);
            font-weight: 500;
        }
        
        .status-rejected {
            color: var(--danger-color);
            font-weight: 500;
        }
        
        .rejection-reason {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 4px;
            margin-top: 5px;
            font-size: 0.9em;
        }
        
        .rejection-form {
            display: none;
            margin-top: 10px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 4px;
        }
        
        .rejection-form textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: 'Montserrat', sans-serif;
            margin-bottom: 5px;
        }
        
        .rejection-form button {
            margin-right: 5px;
        }
        
        .show-rejection-form {
            background-color: #f8f9fa;
            color: #6c757d;
            border: 1px solid #ddd;
            padding: 5px 10px;
            font-size: 0.8em;
            cursor: pointer;
            border-radius: 4px;
        }
        
        @media (max-width: 1024px) {
            .cont {
                margin-top: 75px;
                text-align: center;
            }
        }
        
        @media (max-width: 768px) {
            .cont {
                flex-direction: column;
                align-items: center;
            }
            
            .container {
                padding: 15px;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
<?php include('header.php'); ?>

<div class="cont">
    <a href="adminka_1.php"><h1>Управление товарами</h1></a>
    <a href="adminka_2.php"><h1>Управление заказами</h1></a>
    <a href="adminka_3.php"><h1>Управление аккаунтами</h1></a>
</div>

<div class="container">
    <?php
    if (isset($_SESSION['message'])) {
        echo '<div class="message">' . $_SESSION['message'] . '</div>';
        unset($_SESSION['message']);
    }
    if (isset($_SESSION['error'])) {
        echo '<div class="error">' . $_SESSION['error'] . '</div>';
        unset($_SESSION['error']);
    }
    ?>
    
    <h1>Управление отзывами</h1>
    
    <!-- Секция отзывов на модерации -->
    <h2>Отзывы на модерации</h2>
    <?php if ($pendingReviews->rowCount() > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Товар</th>
                    <th>Оценка</th>
                    <th>Дата</th>
                    <th>Комментарий</th>
                    <th>Статус</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($review = $pendingReviews->fetch()): ?>
                    <tr>
                        <td><?= htmlspecialchars($review['product_name'] ?? 'Товар удален') ?></td>
                        <td><?= htmlspecialchars($review['rating'] ?? '') ?>/5</td>
                        <td><?= htmlspecialchars($review['created_at'] ?? '') ?></td>
                        <td><?= nl2br(htmlspecialchars($review['comment'] ?? '')) ?></td>
                        <td class="status-pending">На модерации</td>
                        <td>
                            <!-- Форма для одобрения -->
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="review_id" value="<?= $review['id'] ?>">
                                <button type="submit" name="approve" class="btn-approve">Одобрить</button>
                            </form>
                            
                            <!-- Форма для отклонения -->
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="review_id" value="<?= $review['id'] ?>">
                                <button type="button" class="show-rejection-form" onclick="toggleRejectionForm(<?= $review['id'] ?>)">Отклонить</button>
                                
                                <div id="rejection-form-<?= $review['id'] ?>" class="rejection-form">
                                    <textarea name="rejection_reason" placeholder="Укажите причину отклонения" required></textarea>
                                    <button type="submit" name="reject" class="btn-reject">Подтвердить отклонение</button>
                                    <button type="button" onclick="toggleRejectionForm(<?= $review['id'] ?>)" style="background-color: #6c757d;">Отмена</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>Нет отзывов, ожидающих модерации.</p>
    <?php endif; ?>

    <!-- Секция одобренных отзывов -->
    <h2>Одобренные отзывы</h2>
    <?php if ($approvedReviews->rowCount() > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Товар</th>
                    <th>Оценка</th>
                    <th>Дата</th>
                    <th>Комментарий</th>
                    <th>Статус</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($review = $approvedReviews->fetch()): ?>
                    <tr>
                        <td><?= htmlspecialchars($review['product_name'] ?? 'Товар удален') ?></td>
                        <td><?= htmlspecialchars($review['rating'] ?? '') ?>/5</td>
                        <td><?= htmlspecialchars($review['created_at'] ?? '') ?></td>
                        <td><?= nl2br(htmlspecialchars($review['comment'] ?? '')) ?></td>
                        <td class="status-approved">Одобрен</td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>Нет одобренных отзывов.</p>
    <?php endif; ?>

    <!-- Секция отклоненных отзывов -->
    <h2>Отклоненные отзывы</h2>
    <?php if ($rejectedReviews->rowCount() > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Товар</th>
                    <th>Оценка</th>
                    <th>Дата</th>
                    <th>Комментарий</th>
                    <th>Статус</th>
                    <th>Причина</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($review = $rejectedReviews->fetch()): ?>
                    <tr>
                        <td><?= htmlspecialchars($review['product_name'] ?? 'Товар удален') ?></td>
                        <td><?= htmlspecialchars($review['rating'] ?? '') ?>/5</td>
                        <td><?= htmlspecialchars($review['created_at'] ?? '') ?></td>
                        <td><?= nl2br(htmlspecialchars($review['comment'] ?? '')) ?></td>
                        <td class="status-rejected">Отклонен</td>
                        <td><?= nl2br(htmlspecialchars($review['rejection_reason'] ?? 'Причина не указана')) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>Нет отклоненных отзывов.</p>
    <?php endif; ?>
</div>

<?php include('footer.php'); ?>

<script>
    function toggleRejectionForm(reviewId) {
        const form = document.getElementById('rejection-form-' + reviewId);
        form.style.display = form.style.display === 'block' ? 'none' : 'block';
    }
</script>
</body>
</html>