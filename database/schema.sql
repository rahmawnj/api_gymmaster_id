CREATE DATABASE IF NOT EXISTS `api_gymmaster_id`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `api_gymmaster_id`;

CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `member_code` VARCHAR(24) NOT NULL,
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

CREATE TABLE IF NOT EXISTS `member_gym_joins` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `gym_brand_id` BIGINT UNSIGNED NOT NULL,
    `joined_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `member_gym_joins_user_brand_unique` (`user_id`, `gym_brand_id`),
    KEY `member_gym_joins_brand_index` (`gym_brand_id`),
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

INSERT INTO `member_gym_joins` (`user_id`, `gym_brand_id`, `joined_at`, `created_at`)
SELECT u.id, gb.id, NOW(), NOW()
FROM `users` u
INNER JOIN `gym_brands` gb ON gb.`gym_code` = 'GM-BDG-01'
WHERE u.`member_code` = 'ED2S-QKGX-GK07-M162'
  AND NOT EXISTS (
      SELECT 1 FROM `member_gym_joins` mgj WHERE mgj.`user_id` = u.`id` AND mgj.`gym_brand_id` = gb.`id`
  );

INSERT INTO `member_gym_joins` (`user_id`, `gym_brand_id`, `joined_at`, `created_at`)
SELECT u.id, gb.id, NOW(), NOW()
FROM `users` u
INNER JOIN `gym_brands` gb ON gb.`gym_code` = 'GM-JKT-01'
WHERE u.`member_code` = 'ED2S-QKGX-GK07-M162'
  AND NOT EXISTS (
      SELECT 1 FROM `member_gym_joins` mgj WHERE mgj.`user_id` = u.`id` AND mgj.`gym_brand_id` = gb.`id`
  );
