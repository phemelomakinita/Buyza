<?php
// Create the account requests table if it does not exist yet.
if (!function_exists('buyza_sync_settings_request_schema')) {
    function buyza_sync_settings_request_schema($conn)
    {
        $conn->query("
            CREATE TABLE IF NOT EXISTS account_requests (
                request_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                request_type VARCHAR(60) NOT NULL,
                request_label VARCHAR(120) NOT NULL,
                request_note TEXT NOT NULL,
                status ENUM('pending','reviewed','completed') NOT NULL DEFAULT 'pending',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_account_requests_user_status (user_id, status),
                INDEX idx_account_requests_created (created_at)
            )
        ");
    }
}

// Central list of request types shown in the settings sidebar.
if (!function_exists('buyza_settings_request_types')) {
    function buyza_settings_request_types()
    {
        return [
            'change_email' => [
                'label' => 'Change Email',
                'note' => 'User requested an email address update.',
            ],
            'change_password' => [
                'label' => 'Change Password',
                'note' => 'User requested password help or a password reset.',
            ],
            'update_phone' => [
                'label' => 'Update Phone Number',
                'note' => 'User requested a phone number update.',
            ],
            'update_location' => [
                'label' => 'Update Location',
                'note' => 'User requested a location update.',
            ],
            'delete_account' => [
                'label' => 'Delete Account',
                'note' => 'User asked for account deletion review.',
            ],
            'request_verification' => [
                'label' => 'Request Verification',
                'note' => 'Seller asked for a trust or verification review.',
            ],
        ];
    }
}

if (!function_exists('buyza_settings_request_config')) {
    function buyza_settings_request_config($requestType)
    {
        $requestTypes = buyza_settings_request_types();

        if (isset($requestTypes[$requestType])) {
            return $requestTypes[$requestType];
        }

        return null;
    }
}

// Save a new request from the settings sidebar.
if (!function_exists('buyza_submit_settings_request')) {
    function buyza_submit_settings_request($conn, $userId, $requestType)
    {
        buyza_sync_settings_request_schema($conn);

        $safeUserId = (int) $userId;
        $requestConfig = buyza_settings_request_config($requestType);

        if ($safeUserId <= 0 || !$requestConfig) {
            return 'invalid';
        }

        $safeRequestType = $conn->real_escape_string($requestType);
        $existingRequestQuery = "
            SELECT request_id
            FROM account_requests
            WHERE user_id = $safeUserId
              AND request_type = '$safeRequestType'
              AND status = 'pending'
            LIMIT 1
        ";
        $existingRequestResult = $conn->query($existingRequestQuery);

        if ($existingRequestResult && $existingRequestResult->num_rows > 0) {
            return 'exists';
        }

        $safeLabel = $conn->real_escape_string($requestConfig['label']);
        $safeNote = $conn->real_escape_string($requestConfig['note']);
        $insertQuery = "
            INSERT INTO account_requests (user_id, request_type, request_label, request_note)
            VALUES ($safeUserId, '$safeRequestType', '$safeLabel', '$safeNote')
        ";

        if ($conn->query($insertQuery)) {
            return 'sent';
        }

        return 'error';
    }
}

// Load all pending request types for one user.
if (!function_exists('buyza_user_pending_settings_requests')) {
    function buyza_user_pending_settings_requests($conn, $userId)
    {
        buyza_sync_settings_request_schema($conn);

        $safeUserId = (int) $userId;
        $pendingRequests = [];

        if ($safeUserId <= 0) {
            return $pendingRequests;
        }

        $query = "
            SELECT request_type
            FROM account_requests
            WHERE user_id = $safeUserId
              AND status = 'pending'
        ";
        $result = $conn->query($query);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $requestType = $row['request_type'] ?? '';

                if ($requestType !== '') {
                    $pendingRequests[$requestType] = true;
                }
            }
        }

        return $pendingRequests;
    }
}

// Count requests by status for admin dashboard cards.
if (!function_exists('buyza_settings_request_count')) {
    function buyza_settings_request_count($conn, $status = 'pending')
    {
        buyza_sync_settings_request_schema($conn);

        $allowedStatuses = ['pending', 'reviewed', 'completed'];

        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'pending';
        }

        $safeStatus = $conn->real_escape_string($status);
        $result = $conn->query("SELECT COUNT(*) AS total FROM account_requests WHERE status = '$safeStatus'");

        if ($result && $row = $result->fetch_assoc()) {
            return (int) ($row['total'] ?? 0);
        }

        return 0;
    }
}

// Mark one or more request types as reviewed or completed.
if (!function_exists('buyza_complete_settings_requests')) {
    function buyza_complete_settings_requests($conn, $userId, $requestTypes, $status = 'completed')
    {
        buyza_sync_settings_request_schema($conn);

        $safeUserId = (int) $userId;

        if ($safeUserId <= 0) {
            return false;
        }

        if (!is_array($requestTypes)) {
            $requestTypes = [$requestTypes];
        }

        $safeTypeList = [];

        foreach (array_unique($requestTypes) as $requestType) {
            if (buyza_settings_request_config($requestType)) {
                $safeTypeList[] = "'" . $conn->real_escape_string($requestType) . "'";
            }
        }

        if (count($safeTypeList) === 0) {
            return false;
        }

        $allowedStatuses = ['reviewed', 'completed'];

        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'completed';
        }

        $safeStatus = $conn->real_escape_string($status);
        $query = "
            UPDATE account_requests
            SET status = '$safeStatus'
            WHERE user_id = $safeUserId
              AND request_type IN (" . implode(', ', $safeTypeList) . ")
              AND status = 'pending'
        ";

        return (bool) $conn->query($query);
    }
}
