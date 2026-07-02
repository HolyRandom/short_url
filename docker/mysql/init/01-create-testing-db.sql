-- Создаём отдельную базу данных для тестового набора и выдаём пользователю приложения
-- доступ как к рабочей, так и к тестовой базе данных.
CREATE DATABASE IF NOT EXISTS `url_shorter_testing`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

GRANT ALL PRIVILEGES ON `url_shorter`.* TO 'laravel'@'%';
GRANT ALL PRIVILEGES ON `url_shorter_testing`.* TO 'laravel'@'%';
FLUSH PRIVILEGES;
