-- Migrasi tabel ulasan untuk rating & komentar kepuasan pelanggan (MySQL)
USE `rimbarent`;

CREATE TABLE IF NOT EXISTS `ulasan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `penyewaan_id` INT NOT NULL UNIQUE,
  `user_id` INT NOT NULL,
  `rating` TINYINT NOT NULL,
  `komentar` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_ulasan_penyewaan` FOREIGN KEY (`penyewaan_id`) REFERENCES `penyewaan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ulasan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_ulasan_rating` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
