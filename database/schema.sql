CREATE DATABASE IF NOT EXISTS `api_gymmaster_id`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `api_gymmaster_id`;

CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `member_code` VARCHAR(24) NULL DEFAULT NULL,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(30) NOT NULL,
    `province_id` INT UNSIGNED NOT NULL,
    `city_id` INT UNSIGNED NOT NULL,
    `district_id` INT UNSIGNED NOT NULL,
    `sub_district_id` INT UNSIGNED NOT NULL,
    `post_code` VARCHAR(10) NOT NULL,
    `address` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `users_member_code_unique` (`member_code`),
    UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `token` VARCHAR(64) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
    KEY `personal_access_tokens_user_id_index` (`user_id`),
    CONSTRAINT `personal_access_tokens_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gym_brands` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `gym_code` VARCHAR(30) NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `city` VARCHAR(80) NOT NULL,
    `address` TEXT NOT NULL,
    `description` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `gym_brands_gym_code_unique` (`gym_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `member_gym_access_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `gym_brand_id` BIGINT UNSIGNED NOT NULL,
    `access_method` VARCHAR(30) NOT NULL DEFAULT 'qr',
    `accessed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `member_gym_access_logs_user_index` (`user_id`),
    KEY `member_gym_access_logs_brand_index` (`gym_brand_id`),
    KEY `member_gym_access_logs_accessed_at_index` (`accessed_at`),
    CONSTRAINT `member_gym_access_logs_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `member_gym_access_logs_gym_brand_id_foreign`
        FOREIGN KEY (`gym_brand_id`) REFERENCES `gym_brands` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `member_gym_access_requests` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `gym_brand_id` BIGINT UNSIGNED NOT NULL,
    `request_token` CHAR(64) NOT NULL,
    `status` ENUM('pending', 'scanned', 'expired') NOT NULL DEFAULT 'pending',
    `requested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME NOT NULL,
    `scanned_at` DATETIME NULL DEFAULT NULL,
    `access_log_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `member_gym_access_requests_token_unique` (`request_token`),
    KEY `member_gym_access_requests_user_brand_status_index` (`user_id`, `gym_brand_id`, `status`),
    KEY `member_gym_access_requests_expires_at_index` (`expires_at`),
    KEY `member_gym_access_requests_access_log_id_index` (`access_log_id`),
    CONSTRAINT `member_gym_access_requests_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `member_gym_access_requests_gym_brand_id_foreign`
        FOREIGN KEY (`gym_brand_id`) REFERENCES `gym_brands` (`id`) ON DELETE CASCADE,
    CONSTRAINT `member_gym_access_requests_access_log_id_foreign`
        FOREIGN KEY (`access_log_id`) REFERENCES `member_gym_access_logs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `member_gym_joins` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `gym_brand_id` BIGINT UNSIGNED NOT NULL,
    `status` ENUM('pending', 'joined') NOT NULL DEFAULT 'pending',
    `requested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `approved_at` DATETIME NULL DEFAULT NULL,
    `joined_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `member_gym_joins_user_brand_unique` (`user_id`, `gym_brand_id`),
    KEY `member_gym_joins_brand_index` (`gym_brand_id`),
    KEY `member_gym_joins_status_index` (`status`),
    CONSTRAINT `member_gym_joins_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `member_gym_joins_gym_brand_id_foreign`
        FOREIGN KEY (`gym_brand_id`) REFERENCES `gym_brands` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (
    `member_code`,
    `name`,
    `email`,
    `password`,
    `phone`,
    `province_id`,
    `city_id`,
    `district_id`,
    `sub_district_id`,
    `post_code`,
    `address`
)
SELECT
    'ED2S-QKGX-GK07-M162',
    'Aizen',
    'aizen@dummy.com',
    'password',
    '0884748384',
    12,
    167,
    2551,
    29361,
    '46462',
    'Bandung'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `users` WHERE `email` = 'aizen@dummy.com'
);

INSERT INTO `gym_brands` (`gym_code`, `name`, `city`, `address`, `description`)
SELECT 'GM-BDG-01', 'GymMaster Braga', 'Bandung', 'Jl. Braga No. 10, Bandung', 'Cabang pusat GymMaster area Bandung.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `gym_brands` WHERE `gym_code` = 'GM-BDG-01');

INSERT INTO `gym_brands` (`gym_code`, `name`, `city`, `address`, `description`)
SELECT 'GM-JKT-01', 'GymMaster Sudirman', 'Jakarta', 'Jl. Jend. Sudirman No. 88, Jakarta', 'Cabang premium untuk area Jakarta pusat.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `gym_brands` WHERE `gym_code` = 'GM-JKT-01');

INSERT INTO `gym_brands` (`gym_code`, `name`, `city`, `address`, `description`)
SELECT 'GM-SBY-01', 'GymMaster Tunjungan', 'Surabaya', 'Jl. Tunjungan No. 15, Surabaya', 'Cabang GymMaster untuk area Surabaya.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `gym_brands` WHERE `gym_code` = 'GM-SBY-01');

INSERT INTO `gym_brands` (`gym_code`, `name`, `city`, `address`, `description`)
SELECT 'GM-BKS-01', 'GymMaster Summarecon', 'Bekasi', 'Jl. Bulevar Summarecon No. 21, Bekasi', 'Cabang ramai untuk area Bekasi.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `gym_brands` WHERE `gym_code` = 'GM-BKS-01');

INSERT INTO `gym_brands` (`gym_code`, `name`, `city`, `address`, `description`)
SELECT 'GM-YK-01', 'GymMaster Malioboro', 'Yogyakarta', 'Jl. Malioboro No. 50, Yogyakarta', 'Cabang strategis untuk area Yogyakarta.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `gym_brands` WHERE `gym_code` = 'GM-YK-01');

INSERT INTO `gym_brands` (`gym_code`, `name`, `city`, `address`, `description`)
SELECT
    brand_seed.`gym_code`,
    brand_seed.`name`,
    brand_seed.`city`,
    brand_seed.`address`,
    brand_seed.`description`
FROM (
    SELECT
        CONCAT('GM-', city_seed.`city_code`, '-', LPAD(numbers.`seq_num`, 3, '0')) AS `gym_code`,
        CONCAT('GymMaster ', city_seed.`branch_name`, ' ', LPAD(numbers.`seq_num`, 3, '0')) AS `name`,
        city_seed.`city` AS `city`,
        CONCAT(city_seed.`street_name`, ' No. ', numbers.`seq_num`, ', ', city_seed.`city`) AS `address`,
        CONCAT(city_seed.`description_prefix`, ' Cabang ke-', numbers.`seq_num`, '.') AS `description`
    FROM (
        SELECT ones.`digit` + (tens.`digit` * 10) + (hundreds.`digit` * 100) + 1 AS `seq_num`
        FROM (
            SELECT 0 AS `digit` UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
            UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
        ) AS `ones`
        CROSS JOIN (
            SELECT 0 AS `digit` UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
            UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
        ) AS `tens`
        CROSS JOIN (
            SELECT 0 AS `digit` UNION ALL SELECT 1
        ) AS `hundreds`
    ) AS `numbers`
    INNER JOIN (
        SELECT 0 AS `sort_order`, 'BDG' AS `city_code`, 'Cihampelas' AS `branch_name`, 'Bandung' AS `city`, 'Jl. Cihampelas' AS `street_name`, 'Cabang aktif untuk area Bandung.' AS `description_prefix`
        UNION ALL SELECT 1, 'JKT', 'Kuningan', 'Jakarta', 'Jl. HR Rasuna Said', 'Cabang premium untuk area Jakarta.'
        UNION ALL SELECT 2, 'SBY', 'Darmo', 'Surabaya', 'Jl. Raya Darmo', 'Cabang favorit member area Surabaya.'
        UNION ALL SELECT 3, 'BKS', 'Harapan Indah', 'Bekasi', 'Jl. Harapan Indah Boulevard', 'Cabang berkembang pesat di area Bekasi.'
        UNION ALL SELECT 4, 'YK', 'Kaliurang', 'Yogyakarta', 'Jl. Kaliurang', 'Cabang strategis untuk area Yogyakarta.'
        UNION ALL SELECT 5, 'DPS', 'Renon', 'Denpasar', 'Jl. Raya Puputan', 'Cabang populer untuk area Denpasar.'
        UNION ALL SELECT 6, 'SMG', 'Simpang Lima', 'Semarang', 'Jl. Pandanaran', 'Cabang ramai untuk area Semarang.'
        UNION ALL SELECT 7, 'MLG', 'Soekarno Hatta', 'Malang', 'Jl. Soekarno Hatta', 'Cabang andalan untuk area Malang.'
        UNION ALL SELECT 8, 'MDN', 'Ringroad', 'Medan', 'Jl. Gagak Hitam', 'Cabang utama untuk area Medan.'
        UNION ALL SELECT 9, 'PKB', 'Sudirman', 'Pekanbaru', 'Jl. Jenderal Sudirman', 'Cabang pilihan untuk area Pekanbaru.'
    ) AS `city_seed`
        ON city_seed.`sort_order` = MOD(numbers.`seq_num` - 6, 10)
    WHERE numbers.`seq_num` BETWEEN 6 AND 200
) AS `brand_seed`
LEFT JOIN `gym_brands` AS `existing`
    ON `existing`.`gym_code` = `brand_seed`.`gym_code`
WHERE `existing`.`id` IS NULL;

INSERT INTO `member_gym_joins` (`user_id`, `gym_brand_id`, `status`, `requested_at`, `approved_at`, `joined_at`, `created_at`, `updated_at`)
SELECT u.id, gb.id, 'joined', NOW(), NOW(), NOW(), NOW(), NOW()
FROM `users` u
INNER JOIN `gym_brands` gb ON gb.`gym_code` = 'GM-BDG-01'
WHERE u.`member_code` = 'ED2S-QKGX-GK07-M162'
  AND NOT EXISTS (
      SELECT 1 FROM `member_gym_joins` mgj WHERE mgj.`user_id` = u.`id` AND mgj.`gym_brand_id` = gb.`id`
  );

INSERT INTO `member_gym_joins` (`user_id`, `gym_brand_id`, `status`, `requested_at`, `approved_at`, `joined_at`, `created_at`, `updated_at`)
SELECT u.id, gb.id, 'joined', NOW(), NOW(), NOW(), NOW(), NOW()
FROM `users` u
INNER JOIN `gym_brands` gb ON gb.`gym_code` = 'GM-JKT-01'
WHERE u.`member_code` = 'ED2S-QKGX-GK07-M162'
  AND NOT EXISTS (
      SELECT 1 FROM `member_gym_joins` mgj WHERE mgj.`user_id` = u.`id` AND mgj.`gym_brand_id` = gb.`id`
  );

