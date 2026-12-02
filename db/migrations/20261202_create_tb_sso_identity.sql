-- Run once on the application's production database before enabling Portal SSO.
-- The application deliberately does not auto-link accounts by username alone.
CREATE TABLE IF NOT EXISTS `tb_sso_identity` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `karyawan_id` int(11) NOT NULL,
  `auth_source` varchar(100) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sso_provider_subject` (`auth_source`, `subject`),
  UNIQUE KEY `uq_sso_karyawan_provider` (`karyawan_id`, `auth_source`),
  CONSTRAINT `fk_sso_identity_karyawan`
    FOREIGN KEY (`karyawan_id`) REFERENCES `tb_karyawan` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
