-- Penugasan petugas check-in ke event.
-- Idempoten agar aman dijalankan pada database yang sudah memiliki tabel.
CREATE TABLE IF NOT EXISTS event_officers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_event_officers_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    CONSTRAINT fk_event_officers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_event_officers (event_id, user_id),
    INDEX idx_event_officers_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
