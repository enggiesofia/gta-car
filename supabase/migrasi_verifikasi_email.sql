-- Jalankan sekali di Supabase: SQL Editor > New query > tempel > Run
ALTER TABLE users ADD COLUMN IF NOT EXISTS email_verified BOOLEAN NOT NULL DEFAULT false;

-- Akun Google (emailnya sudah diverifikasi Google) dan admin langsung dianggap terverifikasi.
-- Pelanggan lama yang daftar manual akan diminta verifikasi kode saat login berikutnya.
UPDATE users SET email_verified = true WHERE google_id IS NOT NULL OR role = 'admin';

CREATE TABLE IF NOT EXISTS verifikasi_email (
  email          VARCHAR(100) PRIMARY KEY,
  tujuan         VARCHAR(10)  NOT NULL CHECK (tujuan IN ('daftar','login')),
  kode_hash      VARCHAR(255) NOT NULL,
  data           TEXT,
  kedaluwarsa    TIMESTAMPTZ  NOT NULL,
  percobaan      INT          NOT NULL DEFAULT 0,
  terakhir_kirim TIMESTAMPTZ  NOT NULL DEFAULT now()
);
