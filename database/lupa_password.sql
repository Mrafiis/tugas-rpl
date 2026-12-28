ALTER TABLE users ADD COLUMN no_hp VARCHAR(20) DEFAULT NULL;

CREATE TABLE password_resets (
  user_id INT(11) NOT NULL PRIMARY KEY,
  otp_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  attempts INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

--Nanti ganti dengan nomor WA asli pemilik akun
UPDATE users SET no_hp = '08xxxxxxxxx' WHERE username = 'agnia123';
