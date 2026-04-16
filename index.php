<?php
// ============================================
// ЛОГИСТИЧЕСКАЯ КОМПАНИЯ - ПОЛНОСТЬЮ РАБОЧАЯ БД
// ============================================
// Запуск: php -S localhost:8080
// ============================================

// Подключение к SQLite (файл БД создастся сам)
$db = new SQLite3('logistics.db');

// ==================== СОЗДАНИЕ ТАБЛИЦ ====================
$db->exec("
    CREATE TABLE IF NOT EXISTS Client (
        id_client INTEGER PRIMARY KEY AUTOINCREMENT,
        full_name TEXT NOT NULL,
        phone TEXT NOT NULL,
        email TEXT UNIQUE,
        address TEXT
    )
");

$db->exec("
    CREATE TABLE IF NOT EXISTS Cargo (
        id_cargo INTEGER PRIMARY KEY AUTOINCREMENT,
        description TEXT,
        weight_kg REAL,
        volume_m3 REAL,
        status TEXT DEFAULT 'pending'
    )
");

$db->exec("
    CREATE TABLE IF NOT EXISTS Warehouse (
        id_warehouse INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        address TEXT NOT NULL,
        phone TEXT
    )
");

$db->exec("
    CREATE TABLE IF NOT EXISTS Route (
        id_route INTEGER PRIMARY KEY AUTOINCREMENT,
        id_client INTEGER NOT NULL,
        id_cargo INTEGER NOT NULL,
        start_date TEXT NOT NULL,
        end_date TEXT,
        distance_km REAL,
        status TEXT DEFAULT 'planned',
        FOREIGN KEY (id_client) REFERENCES Client(id_client),
        FOREIGN KEY (id_cargo) REFERENCES Cargo(id_cargo)
    )
");

$db->exec("
    CREATE TABLE IF NOT EXISTS Cargo_Warehouse (
        id_record INTEGER PRIMARY KEY AUTOINCREMENT,
        id_cargo INTEGER NOT NULL,
        id_warehouse INTEGER NOT NULL,
        point_type TEXT DEFAULT 'transit',
        arrival_date TEXT,
        departure_date TEXT,
        FOREIGN KEY (id_cargo) REFERENCES Cargo(id_cargo),
        FOREIGN KEY (id_warehouse) REFERENCES Warehouse(id_warehouse)
    )
");

// ==================== ТЕСТОВЫЕ ДАННЫЕ (если таблицы пустые) ====================
$check = $db->querySingle("SELECT COUNT(*) FROM Client");
if ($check == 0) {
    $db->exec("INSERT INTO Client (full_name, phone, email, address) VALUES 
        ('ООО \"Рога и Копыта\"', '+7 (495) 123-45-67', 'roga@example.com', 'г. Москва, ул. Ленина, 1'),
        ('ИП Иванов И.И.', '+7 (812) 234-56-78', 'ivanov@example.com', 'г. Санкт-Петербург, Невский пр., 10'),
        ('ЗАО \"ТрансЛогистик\"', '+7 (343) 345-67-89', 'trans@example.com', 'г. Екатеринбург, ул. Малышева, 5')
    ");
    
    $db->exec("INSERT INTO Cargo (description, weight_kg, volume_m3, status) VALUES 
        ('Строительные материалы', 1500.00, 5.5, 'delivered'),
        ('Электроника', 300.00, 2.0, 'shipped'),
        ('Продукты питания', 800.00, 4.0, 'pending')
    ");
    
    $db->exec("INSERT INTO Warehouse (name, address, phone) VALUES 
        ('Склад Москва-Север', 'г. Москва, ул. Северная, 15', '+7 (495) 111-22-33'),
        ('Склад СПб-Юг', 'г. Санкт-Петербург, Южное шоссе, 8', '+7 (812) 222-33-44'),
        ('Склад Екатеринбург-Центр', 'г. Екатеринбург, ул. Центральная, 20', '+7 (343) 333-44-55')
    ");
    
    $db->exec("INSERT INTO Route (id_client, id_cargo, start_date, end_date, distance_km, status) VALUES 
        (1, 1, '2024-01-15 09:00:00', '2024-01-17 18:00:00', 850.00, 'completed'),
        (2, 2, '2024-01-20 10:00:00', NULL, 700.00, 'in_progress'),
        (3, 3, '2024-01-25 08:00:00', NULL, 1200.00, 'planned')
    ");
    
    $db->exec("INSERT INTO Cargo_Warehouse (id_cargo, id_warehouse, point_type, arrival_date, departure_date) VALUES 
        (1, 1, 'origin', '2024-01-15 09:00:00', '2024-01-15 12:00:00'),
        (1, 2, 'destination', '2024-01-17 17:00:00', '2024-01-17 18:00:00'),
        (2, 2, 'origin', '2024-01-20 10:00:00', '2024-01-20 11:00:00'),
        (3, 3, 'origin', NULL, NULL)
    ");
}

// ==================== ОБРАБОТКА ДЕЙСТВИЙ ====================
$current_table = isset($_GET['table']) ? $_GET['table'] : 'Client';
$id_field = "id_" . $current_table;

// Удаление записи
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->exec("DELETE FROM $current_table WHERE $id_field = $id");
    header("Location: index.php?table=" . $current_table);
    exit();
}

// Добавление записи
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    $table = $_POST['table'];
    
    if ($table == 'Client') {
        $stmt = $db->prepare("INSERT INTO Client (full_name, phone, email, address) VALUES (:full_name, :phone, :email, :address)");
        $stmt->bindValue(':full_name', $_POST['full_name']);
        $stmt->bindValue(':phone', $_POST['phone']);
        $stmt->bindValue(':email', $_POST['email']);
        $stmt->bindValue(':address', $_POST['address']);
        $stmt->execute();
    }
    elseif ($table == 'Cargo') {
        $stmt = $db->prepare("INSERT INTO Cargo (description, weight_kg, volume_m3, status) VALUES (:desc, :weight, :volume, :status)");
        $stmt->bindValue(':desc', $_POST['description']);
        $stmt->bindValue(':weight', (float)$_POST['weight_kg']);
        $stmt->bindValue(':volume', (float)$_POST['volume_m3']);
        $stmt->bindValue(':status', $_POST['status']);
        $stmt->execute();
    }
    elseif ($table == 'Warehouse') {
        $stmt = $db->prepare("INSERT INTO Warehouse (name, address, phone) VALUES (:name, :address, :phone)");
        $stmt->bindValue(':name', $_POST['name']);
        $stmt->bindValue(':address', $_POST['address']);
        $stmt->bindValue(':phone', $_POST['phone']);
        $stmt->execute();
    }
    elseif ($table == 'Route') {
        $stmt = $db->prepare("INSERT INTO Route (id_client, id_cargo, start_date, end_date, distance_km, status) VALUES (:client, :cargo, :start, :end, :dist, :status)");
        $stmt->bindValue(':client', (int)$_POST['id_client']);
        $stmt->bindValue(':cargo', (int)$_POST['id_cargo']);
        $stmt->bindValue(':start', $_POST['start_date']);
        $stmt->bindValue(':end', $_POST['end_date'] ?: null);
        $stmt->bindValue(':dist', (float)$_POST['distance_km']);
        $stmt->bindValue(':status', $_POST['status']);
        $stmt->execute();
    }
    elseif ($table == 'Cargo_Warehouse') {
        $stmt = $db->prepare("INSERT INTO Cargo_Warehouse (id_cargo, id_warehouse, point_type, arrival_date, departure_date) VALUES (:cargo, :warehouse, :type, :arrival, :departure)");
        $stmt->bindValue(':cargo', (int)$_POST['id_cargo']);
        $stmt->bindValue(':warehouse', (int)$_POST['id_warehouse']);
        $stmt->bindValue(':type', $_POST['point_type']);
        $stmt->bindValue(':arrival', $_POST['arrival_date'] ?: null);
        $stmt->bindValue(':departure', $_POST['departure_date'] ?: null);
        $stmt->execute();
    }
    
    header("Location: index.php?table=" . $table);
    exit();
}

// Получение данных для текущей таблицы
$result = $db->query("SELECT * FROM $current_table");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Логистическая компания - База данных</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            padding: 30px;
        }
        h1 { color: #333; margin-bottom: 10px; display: flex; align-items: center; gap: 10px; }
        h1:before { content: "🚚"; font-size: 40px; }
        .subtitle { color: #666; margin-bottom: 30px; padding-bottom: 15px; border-bottom: 2px solid #667eea; }
        .tabs { display: flex; gap: 10px; margin-bottom: 25px; flex-wrap: wrap; }
        .tab-btn {
            padding: 12px 24px;
            background: #f0f0f0;
            text-decoration: none;
            color: #333;
            border-radius: 10px;
            font-weight: 500;
            display: inline-block;
            transition: 0.3s;
        }
        .tab-btn:hover { background: #667eea; color: white; }
        .tab-btn.active { background: #667eea; color: white; }
        .table-container { overflow-x: auto; margin-bottom: 30px; border-radius: 12px; border: 1px solid #eee; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { background: #667eea; color: white; padding: 12px; text-align: left; }
        td { padding: 10px 12px; border-bottom: 1px solid #eee; }
        tr:hover { background: #f8f9ff; }
        .delete-btn {
            background: #ff4757;
            color: white;
            padding: 5px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            display: inline-block;
        }
        .delete-btn:hover { background: #c0392b; }
        .add-form { background: #f8f9ff; padding: 25px; border-radius: 12px; margin-top: 20px; }
        .add-form h3 { margin-bottom: 15px; color: #333; }
        .form-group { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 15px; }
        .form-group input, .form-group select { 
            padding: 10px; 
            border: 1px solid #ddd; 
            border-radius: 8px; 
            flex: 1; 
            min-width: 150px;
            font-size: 14px;
        }
        button { 
            background: #667eea; 
            color: white; 
            padding: 10px 24px; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer;
            font-size: 16px;
        }
        button:hover { background: #5a67d8; }
        .stats { background: #f0f0f0; padding: 10px 15px; border-radius: 8px; margin-bottom: 20px; }
        .success { color: green; }
        .id-col { background: #f0f0f0; font-weight: bold; }
    </style>
</head>
<body>
<div class="container">
    <h1>Логистическая компания</h1>
    <div class="subtitle">📊 Система управления базами данных | SQLite (автономная БД)</div>
    
    <div class="tabs">
        <a href="?table=Client" class="tab-btn <?= $current_table == 'Client' ? 'active' : '' ?>">👥 Клиенты</a>
        <a href="?table=Cargo" class="tab-btn <?= $current_table == 'Cargo' ? 'active' : '' ?>">📦 Грузы</a>
        <a href="?table=Route" class="tab-btn <?= $current_table == 'Route' ? 'active' : '' ?>">🗺️ Маршруты</a>
        <a href="?table=Warehouse" class="tab-btn <?= $current_table == 'Warehouse' ? 'active' : '' ?>">🏢 Склады</a>
        <a href="?table=Cargo_Warehouse" class="tab-btn <?= $current_table == 'Cargo_Warehouse' ? 'active' : '' ?>">🔗 Связи (груз-склад)</a>
    </div>
    
    <div class="stats">
        📋 Таблица: <strong><?= $current_table ?></strong> | 
        Всего записей: <strong><?= $db->querySingle("SELECT COUNT(*) FROM $current_table") ?></strong>
    </div>
    
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <?php
                    $columns = $db->query("PRAGMA table_info($current_table)");
                    while($col = $columns->fetchArray(SQLITE3_ASSOC)):
                    ?>
                        <th><?= htmlspecialchars($col['name']) ?></th>
                    <?php endwhile; ?>
                    <th>⚡ Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php if($result): ?>
                    <?php while($row = $result->fetchArray(SQLITE3_ASSOC)): ?>
                        <tr>
                            <?php foreach($row as $key => $value): ?>
                                <td class="<?= strpos($key, 'id_') === 0 ? 'id-col' : '' ?>">
                                    <?= htmlspecialchars($value ?? '—') ?>
                                </td>
                            <?php endforeach; ?>
                            <td>
                                <a href="?table=<?= $current_table ?>&delete=1&id=<?= $row[$id_field] ?>" 
                                   class="delete-btn" 
                                   onclick="return confirm('Удалить эту запись?')">🗑 Удалить</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div class="add-form">
        <h3>➕ Добавить новую запись</h3>
        <form method="POST">
            <input type="hidden" name="table" value="<?= $current_table ?>">
            <input type="hidden" name="add" value="1">
            
            <div class="form-group">
                <?php if($current_table == 'Client'): ?>
                    <input type="text" name="full_name" placeholder="ФИО / Название" required>
                    <input type="text" name="phone" placeholder="Телефон" required>
                    <input type="email" name="email" placeholder="Email">
                    <input type="text" name="address" placeholder="Адрес">
                    
                <?php elseif($current_table == 'Cargo'): ?>
                    <input type="text" name="description" placeholder="Описание груза">
                    <input type="number" step="0.01" name="weight_kg" placeholder="Вес (кг)">
                    <input type="number" step="0.01" name="volume_m3" placeholder="Объём (м³)">
                    <select name="status">
                        <option value="pending">В ожидании</option>
                        <option value="shipped">В пути</option>
                        <option value="delivered">Доставлен</option>
                        <option value="lost">Утерян</option>
                    </select>
                    
                <?php elseif($current_table == 'Warehouse'): ?>
                    <input type="text" name="name" placeholder="Название склада" required>
                    <input type="text" name="address" placeholder="Адрес" required>
                    <input type="text" name="phone" placeholder="Телефон">
                    
                <?php elseif($current_table == 'Route'): ?>
                    <input type="number" name="id_client" placeholder="ID клиента" required>
                    <input type="number" name="id_cargo" placeholder="ID груза" required>
                    <input type="datetime-local" name="start_date" required>
                    <input type="datetime-local" name="end_date">
                    <input type="number" step="0.01" name="distance_km" placeholder="Расстояние (км)">
                    <select name="status">
                        <option value="planned">Запланирован</option>
                        <option value="in_progress">В пути</option>
                        <option value="completed">Завершён</option>
                        <option value="cancelled">Отменён</option>
                    </select>
                    
                <?php elseif($current_table == 'Cargo_Warehouse'): ?>
                    <input type="number" name="id_cargo" placeholder="ID груза" required>
                    <input type="number" name="id_warehouse" placeholder="ID склада" required>
                    <select name="point_type">
                        <option value="origin">Погрузка (origin)</option>
                        <option value="transit">Транзит (transit)</option>
                        <option value="destination">Разгрузка (destination)</option>
                    </select>
                    <input type="datetime-local" name="arrival_date" placeholder="Дата прибытия">
                    <input type="datetime-local" name="departure_date" placeholder="Дата убытия">
                <?php endif; ?>
            </div>
            <button type="submit">➕ Добавить</button>
        </form>
    </div>
</div>
</body>
</html>