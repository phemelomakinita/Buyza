<?php
// Small helper to check whether a table already has a column.
if (!function_exists('buyza_table_column_exists')) {
    function buyza_table_column_exists($conn, $tableName, $columnName)
    {
        $safeTableName = preg_replace('/[^a-zA-Z0-9_]/', '', $tableName);
        $safeColumnName = preg_replace('/[^a-zA-Z0-9_]/', '', $columnName);
        $result = $conn->query("SHOW COLUMNS FROM `$safeTableName` LIKE '$safeColumnName'");

        return $result && $result->num_rows > 0;
    }
}

// Keep the extra marketplace tables and columns available.
if (!function_exists('buyza_sync_commerce_schema')) {
    function buyza_sync_commerce_schema($conn)
    {
        if (!buyza_table_column_exists($conn, 'users', 'seller_verified')) {
            $conn->query("ALTER TABLE users ADD COLUMN seller_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER status");
        }

        if (!buyza_table_column_exists($conn, 'products', 'status')) {
            $conn->query("ALTER TABLE products ADD COLUMN status ENUM('available','sold') NOT NULL DEFAULT 'available' AFTER image");
        }

        $conn->query("
            CREATE TABLE IF NOT EXISTS transactions (
                transaction_id INT AUTO_INCREMENT PRIMARY KEY,
                product_id INT NOT NULL,
                buyer_id INT NOT NULL,
                seller_id INT NOT NULL,
                price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                service_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                payment_method VARCHAR(30) NOT NULL,
                delivery_option VARCHAR(30) NOT NULL,
                meetup_point VARCHAR(255) DEFAULT NULL,
                card_last4 VARCHAR(4) DEFAULT NULL,
                card_brand VARCHAR(30) DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_transactions_buyer (buyer_id),
                INDEX idx_transactions_seller (seller_id),
                INDEX idx_transactions_product (product_id),
                INDEX idx_transactions_created (created_at)
            )
        ");

        $conn->query("
            CREATE TABLE IF NOT EXISTS notifications (
                notification_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                type VARCHAR(50) NOT NULL,
                message VARCHAR(255) NOT NULL,
                related_product_id INT DEFAULT NULL,
                related_transaction_id INT DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_notifications_user (user_id),
                INDEX idx_notifications_created (created_at)
            )
        ");
    }
}

// Check whether a product is still available.
if (!function_exists('buyza_product_is_sold')) {
    function buyza_product_is_sold($productData)
    {
        if (!is_array($productData)) {
            return false;
        }

        $status = $productData['status'] ?? 'available';

        return $status === 'sold';
    }
}

// Check whether a seller has been verified by admin.
if (!function_exists('buyza_user_is_verified_seller')) {
    function buyza_user_is_verified_seller($userData)
    {
        if (!is_array($userData)) {
            return false;
        }

        return (int) ($userData['seller_verified'] ?? 0) === 1;
    }
}

// Turn the stored payment value into a friendlier label.
if (!function_exists('buyza_format_payment_label')) {
    function buyza_format_payment_label($paymentMethod)
    {
        if ($paymentMethod === 'escrow') {
            return 'Escrow';
        }

        return 'Direct';
    }
}

// Load a short list of recent notifications for one user.
if (!function_exists('buyza_fetch_notifications')) {
    function buyza_fetch_notifications($conn, $userId, $limit = 12)
    {
        $safeUserId = (int) $userId;
        $safeLimit = max(1, (int) $limit);
        $notifications = [];

        $query = "
            SELECT notification_id, message, related_product_id, created_at
            FROM notifications
            WHERE user_id = $safeUserId
            ORDER BY created_at DESC, notification_id DESC
            LIMIT $safeLimit
        ";
        $result = $conn->query($query);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $notifications[] = $row;
            }
        }

        return $notifications;
    }
}

// Count how many successful sales a seller has.
if (!function_exists('buyza_count_seller_sales')) {
    function buyza_count_seller_sales($conn, $sellerId)
    {
        $safeSellerId = (int) $sellerId;
        $result = $conn->query("SELECT COUNT(*) AS total FROM transactions WHERE seller_id = $safeSellerId");

        if ($result && $row = $result->fetch_assoc()) {
            return (int) ($row['total'] ?? 0);
        }

        return 0;
    }
}

// Save a short notification in the database.
if (!function_exists('buyza_create_notification')) {
    function buyza_create_notification($conn, $userId, $type, $message, $relatedProductId = null, $relatedTransactionId = null)
    {
        $safeUserId = (int) $userId;
        $safeType = $conn->real_escape_string((string) $type);
        $safeMessage = $conn->real_escape_string((string) $message);
        $productValue = $relatedProductId !== null ? (int) $relatedProductId : "NULL";
        $transactionValue = $relatedTransactionId !== null ? (int) $relatedTransactionId : "NULL";

        $query = "
            INSERT INTO notifications (user_id, type, message, related_product_id, related_transaction_id)
            VALUES ($safeUserId, '$safeType', '$safeMessage', $productValue, $transactionValue)
        ";

        return (bool) $conn->query($query);
    }
}

// Run the schema sync every time this file is loaded.
buyza_sync_commerce_schema($conn);
