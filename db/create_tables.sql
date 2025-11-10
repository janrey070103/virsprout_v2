USE virsprout_v2_db;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150),
  email VARCHAR(150) UNIQUE,
  password VARCHAR(255),
  email_verified TINYINT(1) DEFAULT 0,
  province VARCHAR(100),
  city VARCHAR(100),
  barangay VARCHAR(100),
  address_detail VARCHAR(255),
  profile_img VARCHAR(255),
  role ENUM('user','admin') DEFAULT 'user',
  archived TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE otp_codes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  code VARCHAR(6),
  expires_at DATETIME,
  used TINYINT(1) DEFAULT 0
);

CREATE TABLE donations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  type ENUM('in-kind','resource','financial','anonymous'),
  category VARCHAR(100),
  description TEXT,
  quantity INT,
  status ENUM('pending','received','used','completed') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE resource_needs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255),
  category VARCHAR(100),
  target_qty INT,
  current_qty INT DEFAULT 0,
  deadline DATE,
  archived TINYINT(1) DEFAULT 0
);

CREATE TABLE volunteers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  event_id INT,
  status ENUM('pending','confirmed','cancelled') DEFAULT 'pending'
);

CREATE TABLE events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255),
  description TEXT,
  location VARCHAR(255),
  start_date DATE,
  end_date DATE,
  capacity INT,
  image_path VARCHAR(255),
  archived TINYINT(1) DEFAULT 0
);

CREATE TABLE charity_updates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT,
  title VARCHAR(255),
  content TEXT,
  image_path VARCHAR(255),
  archived TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  from_role ENUM('admin','user'),
  type ENUM('email','update','inapp'),
  title VARCHAR(255),
  message TEXT,
  status ENUM('queued','sent','seen') DEFAULT 'queued',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
