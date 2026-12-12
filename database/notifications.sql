-- Jalankan sekali pada database Counseling Platform yang sudah ada.
-- Untuk instalasi baru, tabel ini juga perlu disertakan dalam dump database utama.
CREATE TABLE IF NOT EXISTS `notifications` (
  `id_notification` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_user` int(10) unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_notification`),
  KEY `idx_notifications_user_read_created` (`id_user`, `read_at`, `created_at`),
  CONSTRAINT `notifications_ibfk_1`
    FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
