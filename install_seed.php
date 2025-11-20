<?php
require 'inc/config.php';

try {

    // ตรวจสอบว่ามีไฟล์ schema.sql จริงไหม
    $schema_file = __DIR__ . '/sql/schema.sql';
    if (!file_exists($schema_file)) {
        die("Error: schema.sql ไม่พบในโฟลเดอร์ /sql/");
    }

    // ตรวจสอบตาราง users ว่ามีหรือยัง
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    $exists = $stmt->fetchColumn();

    // ถ้ายังไม่มีตาราง ให้ import schema.sql
    if (!$exists) {
        $sql = file_get_contents($schema_file);
        if (!$sql) {
            die("Error: schema.sql ว่างหรืออ่านไม่ได้");
        }
        $pdo->exec($sql);
    }

    // เช็กว่ามีผู้ใช้ในระบบแล้วหรือยัง
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $countUsers = $stmt->fetchColumn();

    if ($countUsers > 0) {
        echo "Seed already ran (users exist).<br>";
        exit;
    }

    // ==========================
    // ▶ 1. INSERT USERS
    // ==========================
    $users = [
        ['Admin', 'admin@example.com', '1234', 'admin'],
        ['Seller', 'seller@example.com', '1234', 'seller'],
        ['User',   'user@example.com',   '1234', 'user'],
    ];

    $insertUser = $pdo->prepare(
        "INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)"
    );

    foreach ($users as $u) {
        $insertUser->execute([
            $u[0], $u[1], password_hash($u[2], PASSWORD_DEFAULT), $u[3]
        ]);
    }

    // หาค่า id ของผู้ขาย
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(['seller@example.com']);
    $seller_user_id = $stmt->fetchColumn();

    if ($seller_user_id) {

        // ==========================
        // ▶ 2. INSERT SELLER SHOP
        // ==========================
        $pdo->prepare(
            "INSERT INTO sellers (user_id,shop_name,description,approved) 
             VALUES (?,?,?,1)"
        )->execute([
            $seller_user_id,
            "chathai shop",    
            "ร้านตัวอย่าง Chanom"
        ]);

        $seller_id = $pdo->lastInsertId();

        // ==========================
        // ▶ 3. INSERT PRODUCTS
        // ==========================
        $Laptop = [
            ['ASUS Laptop X515', 'ASUS Laptop X515 - 512GB', 13990, 10, 'assets/img/ASUSLaptopX515JA.jpg'],
            ['ASUS ROG Zephyrus M16', 'ASUS ROG Zephyrus M16 - 1TB', 72990, 8, 'assets/img/ASUSROGZephyrusM16.jpg'],
            ['ASUS TUF Gaming F15', 'ASUS TUF Gaming F15 - 512GB', 32990, 12, 'assets/img/ASUSTUFGamingF15.jpg'],
            ['ASUS VivoBook Flip 14', 'ASUS VivoBook Flip 14 - 256GB', 15990, 5, 'assets/img/ASUSVivoBookFlip14.jpg'],
            ['ASUS Zenbook 14 OLED', 'ASUS Zenbook 14 OLED - 512GB', 36990, 7, 'assets/img/ASUSZenbook14OLED.jpg'],
        ];

        $insertProd = $pdo->prepare(
            "INSERT INTO products
             (seller_id,title,description,price,stock,image,published) 
             VALUES (?,?,?,?,?,?,1)"
        );

        foreach ($Laptop as $p) {
            $insertProd->execute([
                $seller_id, $p[0], $p[1], $p[2], $p[3], $p[4]
            ]);
        }
    }

    // ==========================
    // ▶ OUTPUT
    // ==========================
    echo "Seed complete.<br>";
    echo "Accounts:<br>";
    echo "Admin: admin@example.com / 1234<br>";
    echo "Seller: seller@example.com / 1234<br>";
    echo "User: user@example.com / 1234<br>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

