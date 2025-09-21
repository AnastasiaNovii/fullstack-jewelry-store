<?php
session_start();
require 'connect_pdo.php';

// Обработка удаления аккаунта
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    try {
        $user_id = (int)$_POST['user_id'];
        
        // Проверка существования пользователя
        $check_stmt = $pdo->prepare("SELECT id FROM users WHERE id = :id");
        $check_stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            // Удаление пользователя
            $delete_stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
            $delete_stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
            
            if ($delete_stmt->execute()) {
                $_SESSION['message'] = "Аккаунт успешно удален";
            } else {
                $_SESSION['error'] = "Ошибка при удалении аккаунта";
            }
        } else {
            $_SESSION['error'] = "Пользователь не найден";
        }
        
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Ошибка базы данных: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление аккаунтами</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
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
            background-color: var(--danger-color);
            color: white;
            border: none;
            border-radius: 4px;
            font-family: 'Montserrat', sans-serif;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        button:hover {
            background-color: #c0392b;
            transform: translateY(-2px);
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
    <a href="admin_reviews.php"><h1>Управление отзывами</h1></a>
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
    
    <h2>Список всех аккаунтов</h2>
    
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Имя пользователя</th>
                <th>Email</th>
                <th>Администратор</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php
            try {
                // Получаем всех пользователей
                $stmt = $pdo->query("SELECT id, username, email, is_admin FROM users");
                
                if ($stmt->rowCount() > 0) {
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        echo "<tr>
                                <td>{$row['id']}</td>
                                <td>" . htmlspecialchars($row['username']) . "</td>
                                <td>" . htmlspecialchars($row['email']) . "</td>
                                <td>" . ($row['is_admin'] ? 'Да' : 'Нет') . "</td>
                                <td>
                                    <form method='POST' onsubmit='return confirm(\"Вы уверены, что хотите удалить этот аккаунт?\");'>
                                        <input type='hidden' name='user_id' value='{$row['id']}'>
                                        <button type='submit' name='delete_user'>Удалить</button>
                                    </form>
                                </td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='5'>Нет аккаунтов</td></tr>";
                }
            } catch (PDOException $e) {
                echo "<tr><td colspan='5'>Ошибка при получении данных: " . htmlspecialchars($e->getMessage()) . "</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<?php include('footer.php'); ?>
</body>
</html>