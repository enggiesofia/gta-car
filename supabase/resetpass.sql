
CREATE TABLE IF NOT EXISTS reset_password (
  email          VARCHAR(100) PRIMARY KEY,
  token_hash     VARCHAR(64)  NOT NULL,
  kedaluwarsa    TIMESTAMPTZ  NOT NULL,
  terakhir_kirim TIMESTAMPTZ  NOT NULL DEFAULT now()
);
