<?php

declare(strict_types=1);

use App\Config\Config;

/**
 * Local development credential seed for all ERP roles sharing a common dev password.
 * Disabled automatically when APP_ENV=production.
 */
return static function (PDO $pdo, Config $config): void {
    if ($config->get('app.env', 'local') === 'production') {
        return;
    }

    $commonPassword = 'SbmAdmin@2026';
    $passwordHash = password_hash($commonPassword, PASSWORD_DEFAULT);

    $accounts = [
        [
            'email' => 'admin@sbmstone.local',
            'phone' => '9848000001',
            'full_name' => 'SBM System Owner',
            'is_super_admin' => 1,
            'role_id' => 1, // OWNER
        ],
        [
            'email' => 'owner@sbmstone.local',
            'phone' => '9848000002',
            'full_name' => 'SBM Company Owner',
            'is_super_admin' => 0,
            'role_id' => 1, // OWNER
        ],
        [
            'email' => 'manager@sbmstone.local',
            'phone' => '9848000003',
            'full_name' => 'Bhongir Plant Manager',
            'is_super_admin' => 0,
            'role_id' => 2, // PLANT_MANAGER
        ],
        [
            'email' => 'weighbridge@sbmstone.local',
            'phone' => '9848000004',
            'full_name' => 'Weighbridge Operator',
            'is_super_admin' => 0,
            'role_id' => 3, // WEIGHBRIDGE_OPERATOR
        ],
        [
            'email' => 'accountant@sbmstone.local',
            'phone' => '9848000005',
            'full_name' => 'SBM Chief Accountant',
            'is_super_admin' => 0,
            'role_id' => 4, // ACCOUNTANT
        ],
        [
            'email' => 'hr@sbmstone.local',
            'phone' => '9848000006',
            'full_name' => 'HR & Compliance Officer',
            'is_super_admin' => 0,
            'role_id' => 5, // HR_ADMIN
        ],
        [
            'email' => 'viewer@sbmstone.local',
            'phone' => '9848000007',
            'full_name' => 'Management Viewer',
            'is_super_admin' => 0,
            'role_id' => 6, // VIEWER
        ],
    ];

    $findUser = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $insertUser = $pdo->prepare(
        'INSERT INTO users (email, phone, full_name, password_hash, is_super_admin, is_active)
         VALUES (:email, :phone, :full_name, :hash, :sa, 1)'
    );
    $updateUser = $pdo->prepare(
        'UPDATE users SET phone = :phone, full_name = :full_name, password_hash = :hash, is_super_admin = :sa, is_active = 1 WHERE id = :id'
    );
    $upsertRole = $pdo->prepare(
        'INSERT INTO user_company_roles (user_id, company_id, role_id, all_plants, is_active)
         VALUES (:uid, 1, :rid, 1, 1)
         ON DUPLICATE KEY UPDATE role_id = VALUES(role_id), all_plants = 1, is_active = 1'
    );

    foreach ($accounts as $acct) {
        $findUser->execute([':email' => $acct['email']]);
        $existingId = $findUser->fetchColumn();
        if ($existingId === false) {
            $insertUser->execute([
                ':email' => $acct['email'],
                ':phone' => $acct['phone'],
                ':full_name' => $acct['full_name'],
                ':hash' => $passwordHash,
                ':sa' => $acct['is_super_admin'],
            ]);
            $userId = (int) $pdo->lastInsertId();
        } else {
            $userId = (int) $existingId;
            $updateUser->execute([
                ':phone' => $acct['phone'],
                ':full_name' => $acct['full_name'],
                ':hash' => $passwordHash,
                ':sa' => $acct['is_super_admin'],
                ':id' => $userId,
            ]);
        }

        $upsertRole->execute([
            ':uid' => $userId,
            ':rid' => $acct['role_id'],
        ]);
    }
};
