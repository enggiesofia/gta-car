-- Jalankan sekali di Supabase: SQL Editor > New query > tempel > Run
CREATE TABLE IF NOT EXISTS users (
  id_user    VARCHAR(50) PRIMARY KEY,
  nama_user  VARCHAR(100) NOT NULL,
  email      VARCHAR(100) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  no_hp_user VARCHAR(30)  NOT NULL,
  role       VARCHAR(20)  NOT NULL DEFAULT 'pelanggan' CHECK (role IN ('admin','pelanggan','pengunjung')),
  google_id  VARCHAR(64)  UNIQUE
);

CREATE TABLE IF NOT EXISTS mobil (
  id_mobil      VARCHAR(50) PRIMARY KEY,
  nama_mobil    VARCHAR(100) NOT NULL,
  brand         VARCHAR(50)  NOT NULL,
  fuel          VARCHAR(50)  NOT NULL,
  kursi         INT NOT NULL,
  transmisi     VARCHAR(50)  NOT NULL,
  harga_perhari INT NOT NULL,
  image         VARCHAR(255) NOT NULL,
  status        VARCHAR(20)  NOT NULL DEFAULT 'available' CHECK (status IN ('available','unavailable')),
  tahun         INT NOT NULL,
  kategori      VARCHAR(50)  NOT NULL
);

CREATE TABLE IF NOT EXISTS driver (
  id_driver    VARCHAR(50) PRIMARY KEY,
  nama_driver  VARCHAR(50) NOT NULL,
  no_hp_driver VARCHAR(50) NOT NULL,
  photo        VARCHAR(255) NOT NULL,
  daily_fee    INT NOT NULL DEFAULT 0,
  status       VARCHAR(20) NOT NULL DEFAULT 'available'
);

CREATE TABLE IF NOT EXISTS booking (
  id_booking   VARCHAR(50) PRIMARY KEY,
  id_user      VARCHAR(50) NOT NULL REFERENCES users(id_user),
  id_mobil     VARCHAR(50) NOT NULL REFERENCES mobil(id_mobil),
  id_driver    VARCHAR(50) REFERENCES driver(id_driver),
  tgl_pinjam   DATE NOT NULL,
  tgl_kembali  DATE NOT NULL,
  total_harga  INT NOT NULL,
  lokasi_ambil VARCHAR(200) NOT NULL,
  status       VARCHAR(20) NOT NULL DEFAULT 'menunggu'
               CHECK (status IN ('menunggu','dikonfirmasi','berlangsung','selesai','batal'))
);

CREATE TABLE IF NOT EXISTS payment (
  id_payment       VARCHAR(50) PRIMARY KEY,
  id_booking       VARCHAR(50) NOT NULL REFERENCES booking(id_booking),
  id_order         VARCHAR(50) NOT NULL,
  id_transaksi     VARCHAR(100),
  method           VARCHAR(50),
  redirect_url     TEXT,
  status_transaksi VARCHAR(20) NOT NULL DEFAULT 'pending'
                   CHECK (status_transaksi IN ('pending','settlement','capture','deny','cancel','expire','refund')),
  tgl_payment      TIMESTAMPTZ NOT NULL DEFAULT now(),
  gross_amount     INT NOT NULL,
  perlu_refund     SMALLINT NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS review (
  id_review VARCHAR(50) PRIMARY KEY,
  id_user   VARCHAR(50) NOT NULL REFERENCES users(id_user),
  id_mobil  VARCHAR(50) NOT NULL REFERENCES mobil(id_mobil),
  rating    VARCHAR(3)  NOT NULL CHECK (rating IN ('1/5','2/5','3/5','4/5','5/5')),
  komen     VARCHAR(200) NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_booking_user  ON booking(id_user);
CREATE INDEX IF NOT EXISTS idx_booking_mobil ON booking(id_mobil);
CREATE INDEX IF NOT EXISTS idx_payment_book  ON payment(id_booking);

-- PENTING: tanpa ini, data bisa dibaca publik lewat API Supabase dengan anon key.
-- Aplikasi PHP tersambung sebagai pemilik tabel, jadi tetap bisa mengakses.
ALTER TABLE users   ENABLE ROW LEVEL SECURITY;
ALTER TABLE mobil   ENABLE ROW LEVEL SECURITY;
ALTER TABLE driver  ENABLE ROW LEVEL SECURITY;
ALTER TABLE booking ENABLE ROW LEVEL SECURITY;
ALTER TABLE payment ENABLE ROW LEVEL SECURITY;
ALTER TABLE review  ENABLE ROW LEVEL SECURITY;

-- Data awal
INSERT INTO mobil (id_mobil,nama_mobil,brand,fuel,kursi,transmisi,harga_perhari,image,status,tahun,kategori) VALUES
('M001','Mercedes-AMG GT R / GT C','Mercedes-Benz','Bensin',2,'Automatic',4500000,'M001.png','available',2022,'Sports Car'),
('M002','Mercedes-AMG C63 S Coupe','Mercedes-Benz','Bensin',4,'Automatic',3000000,'M002.png','available',2021,'Coupe'),
('M003','Mercedes-AMG A45 S','Mercedes-Benz','Bensin',5,'Automatic',2500000,'M003.png','available',2023,'Hatchback'),
('M004','Mercedes-AMG CLA 45 S','Mercedes-Benz','Bensin',5,'Automatic',2750000,'M004.png','available',2023,'Coupe'),
('M005','Mercedes-Benz SL 43 AMG','Mercedes-Benz','Bensin',2,'Automatic',4000000,'M005.png','available',2023,'Convertible'),
('M006','BMW M4 Competition','BMW','Diesel',4,'Automatic',4000000,'M006.png','available',2023,'Coupe'),
('M007','BMW M3 Competition','BMW','Bensin',5,'Automatic',3750000,'M007.png','available',2023,'Sedan'),
('M008','BMW M2','BMW','Bensin',4,'Automatic',3000000,'M008.png','available',2024,'Coupe'),
('M009','BMW Z4 M40i','BMW','Bensin',2,'Automatic',2750000,'M009.png','available',2023,'Convertible'),
('M010','BMW M850i xDrive Coupe','BMW','Bensin',4,'Automatic',4500000,'M010.png','available',2022,'Coupe'),
('M011','Porsche 911 Carrera S / GTS','Porsche','Bensin',4,'Automatic',5000000,'M011.png','available',2023,'Sports Car'),
('M012','Porsche 718 Cayman GT4 / GTS','Porsche','Bensin',2,'Manual',4000000,'M012.png','available',2022,'Sports Car'),
('M013','Porsche 718 Boxster S','Porsche','Bensin',2,'Automatic',3500000,'M013.png','available',2022,'Convertible'),
('M014','Porsche Taycan Turbo S','Porsche','Listrik',4,'Automatic',5000000,'M014.png','available',2023,'Electric Car'),
('M015','Porsche Panamera GTS','Porsche','Bensin',4,'Automatic',4500000,'M015.png','available',2022,'Sedan'),
('M016','Toyota GR Supra (A90)','Toyota','Bensin',2,'Automatic',2500000,'M016.png','available',2023,'Sports Car'),
('M017','Toyota GR86','Toyota','Bensin',4,'Manual',1500000,'M017.png','available',2023,'Sports Car'),
('M018','Honda NSX','Honda','Bensin',2,'Automatic',4500000,'M018.png','available',2022,'Sports Car'),
('M019','Mazda RX-7','Mazda','Bensin',2,'Manual',2000000,'M019.png','available',2002,'Sports Car'),
('M020','Mazda3 Hatchback','Mazda','Bensin',5,'Automatic',1000000,'M020.png','available',2024,'Hatchback')
ON CONFLICT (id_mobil) DO NOTHING;

INSERT INTO driver (id_driver,nama_driver,no_hp_driver,photo,daily_fee,status) VALUES
('D001','Bima','08123456781','D001.png',700000,'available'),
('D002','Arya','08123456782','D002.png',700000,'available'),
('D003','Rahmat','08123456783','D003.png',700000,'available'),
('D004','Raka','08123456784','D004.png',700000,'available'),
('D005','Ardi','08123456785','D005.png',700000,'available'),
('D006','Dika','08123456786','D006.png',700000,'unavailable'),
('D007','Rafi','08123456787','D007.png',700000,'unavailable'),
('D008','Fahri','08123456788','D008.png',700000,'unavailable'),
('D009','Edo','08123456789','D009.png',700000,'available'),
('D010','Aril','08123456710','D010.png',700000,'available')
ON CONFLICT (id_driver) DO NOTHING;
