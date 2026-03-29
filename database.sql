-- ============================================================
--  PayFlow — Complete Database Schema
--  Database : ahad_ahad
-- ============================================================

SET SQL_MODE   = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone  = "+00:00";
SET NAMES utf8mb4;

-- ── Users ─────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
  `id`                 INT(11)        NOT NULL AUTO_INCREMENT,
  `username`           VARCHAR(50)    NOT NULL,
  `email`              VARCHAR(100)   NOT NULL,
  `password`           VARCHAR(255)   NOT NULL,
  `full_name`          VARCHAR(100)   DEFAULT NULL,
  `phone`              VARCHAR(25)    DEFAULT NULL,
  `profile_pic`        VARCHAR(255)   DEFAULT 'default.png',
  `balance`            DECIMAL(15,2)  DEFAULT '0.00',
  `currency`           VARCHAR(3)     DEFAULT 'USD',
  `is_verified`        TINYINT(1)     DEFAULT '0',
  `verification_token` VARCHAR(128)   DEFAULT NULL,
  `twofa_enabled`      TINYINT(1)     DEFAULT '0',
  `reset_token`        VARCHAR(128)   DEFAULT NULL,
  `reset_expires`      DATETIME       DEFAULT NULL,
  `status`             ENUM('active','suspended','banned') DEFAULT 'active',
  `last_login`         DATETIME       DEFAULT NULL,
  `created_at`         TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`),
  UNIQUE KEY `uk_email`    (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Transactions ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `transactions` (
  `id`             INT(11)        NOT NULL AUTO_INCREMENT,
  `transaction_id` VARCHAR(64)    NOT NULL,
  `sender_id`      INT(11)        DEFAULT NULL,
  `receiver_id`    INT(11)        DEFAULT NULL,
  `amount`         DECIMAL(15,2)  NOT NULL,
  `fee`            DECIMAL(15,2)  DEFAULT '0.00',
  `type`           ENUM('send','receive','add_funds','withdraw','request') NOT NULL,
  `status`         ENUM('pending','completed','failed','cancelled') DEFAULT 'completed',
  `note`           TEXT           DEFAULT NULL,
  `created_at`     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_txn_id` (`transaction_id`),
  KEY `fk_sender`   (`sender_id`),
  KEY `fk_receiver` (`receiver_id`),
  CONSTRAINT `fk_txn_sender`   FOREIGN KEY (`sender_id`)   REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_txn_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Wallet Cards ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `wallet_cards` (
  `id`           INT(11)     NOT NULL AUTO_INCREMENT,
  `user_id`      INT(11)     NOT NULL,
  `card_type`    VARCHAR(20) DEFAULT 'visa',
  `card_last4`   VARCHAR(4)  NOT NULL,
  `card_holder`  VARCHAR(100) NOT NULL,
  `expiry_month` VARCHAR(2)  NOT NULL,
  `expiry_year`  VARCHAR(4)  NOT NULL,
  `is_default`   TINYINT(1)  DEFAULT '0',
  `created_at`   TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_card_user` (`user_id`),
  CONSTRAINT `fk_wc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Notifications ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `notifications` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `user_id`    INT(11)      NOT NULL,
  `title`      VARCHAR(255) NOT NULL,
  `message`    TEXT         NOT NULL,
  `type`       ENUM('success','warning','info','danger') DEFAULT 'info',
  `is_read`    TINYINT(1)   DEFAULT '0',
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_notif_user` (`user_id`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── 2FA Codes ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `twofa_codes` (
  `id`         INT(11)   NOT NULL AUTO_INCREMENT,
  `user_id`    INT(11)   NOT NULL,
  `code`       VARCHAR(6) NOT NULL,
  `expires_at` DATETIME  NOT NULL,
  `used`       TINYINT(1) DEFAULT '0',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_2fa_user` (`user_id`),
  CONSTRAINT `fk_2fa_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Money Requests ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `money_requests` (
  `id`                    INT(11)       NOT NULL AUTO_INCREMENT,
  `request_id`            VARCHAR(64)   NOT NULL,
  `requester_id`          INT(11)       NOT NULL,
  `requested_from_email`  VARCHAR(100)  NOT NULL,
  `requested_from_id`     INT(11)       DEFAULT NULL,
  `amount`                DECIMAL(15,2) NOT NULL,
  `note`                  TEXT          DEFAULT NULL,
  `status`                ENUM('pending','paid','declined','cancelled') DEFAULT 'pending',
  `created_at`            TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_req_id` (`request_id`),
  KEY `fk_req_user` (`requester_id`),
  CONSTRAINT `fk_req_user` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
