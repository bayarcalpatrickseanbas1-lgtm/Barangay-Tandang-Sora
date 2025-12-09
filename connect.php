<?php
if(session_status() === PHP_SESSION_NONE){
    session_start();
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "barangay_db";

// MySQLi connection (keep for backward compatibility)
$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$conn->set_charset("utf8mb4");

// ...existing table creation code...

// PDO connection function (for appointments system)
if (!function_exists('get_pdo')) {
    function get_pdo() {
        try {
            $pdo = new PDO(
                'mysql:host=localhost;dbname=barangay_db;charset=utf8mb4',
                'root',
                '',
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
            return $pdo;
        } catch (PDOException $e) {
            error_log('PDO Connection Error: ' . $e->getMessage());
            return null;
        }
    }
}

// Create tables if they don't exist
$sql = "CREATE DATABASE IF NOT EXISTS barangay_db;
USE barangay_db;

-- User table (merged login and user for authentication and profile)
CREATE TABLE IF NOT EXISTS user (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  FirstName VARCHAR(64) NOT NULL COLLATE utf8mb4_unicode_ci,
  LastName VARCHAR(64) NOT NULL COLLATE utf8mb4_unicode_ci,
  Email VARCHAR(100) NOT NULL COLLATE utf8mb4_unicode_ci,
  Username VARCHAR(50) NOT NULL COLLATE utf8mb4_unicode_ci,
  Password VARCHAR(255) NOT NULL COLLATE utf8mb4_unicode_ci,
  Status VARCHAR(50) NOT NULL COLLATE utf8mb4_unicode_ci,
  usertype VARCHAR(10) NOT NULL DEFAULT 'user' COLLATE utf8mb4_unicode_ci,
  Address VARCHAR(100) COLLATE utf8mb4_unicode_ci,
  Birthday DATE,
  ContactNumber VARCHAR(15) COLLATE utf8mb4_unicode_ci,
  profile_pic VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  UNIQUE KEY unique_username (Username),
  UNIQUE KEY unique_email (Email),
  INDEX idx_username (Username),
  INDEX idx_email (Email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add columns if they don't exist
ALTER TABLE user ADD COLUMN IF NOT EXISTS Address VARCHAR(100) COLLATE utf8mb4_unicode_ci;
ALTER TABLE user ADD COLUMN IF NOT EXISTS Birthday DATE;
ALTER TABLE user ADD COLUMN IF NOT EXISTS ContactNumber VARCHAR(15) COLLATE utf8mb4_unicode_ci;
ALTER TABLE user ADD COLUMN IF NOT EXISTS usertype VARCHAR(10) NOT NULL DEFAULT 'user' COLLATE utf8mb4_unicode_ci;
ALTER TABLE user ADD COLUMN IF NOT EXISTS profile_pic VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL;

-- Requests table (new structure for enhanced system)
CREATE TABLE IF NOT EXISTS requests (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  reference_number VARCHAR(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  lastname VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  firstname VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  middlename VARCHAR(50) COLLATE utf8mb4_unicode_ci,
  gender VARCHAR(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  age INT(3) NOT NULL,
  residency VARCHAR(50) COLLATE utf8mb4_unicode_ci,
  address VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  contact VARCHAR(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  email VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  id_type VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  document_type VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  purpose VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  status VARCHAR(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  front_id_path VARCHAR(255) COLLATE utf8mb4_unicode_ci,
  back_id_path VARCHAR(255) COLLATE utf8mb4_unicode_ci,
  Fee VARCHAR(50) COLLATE utf8mb4_unicode_ci DEFAULT '0',
  Payment VARCHAR(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  Service VARCHAR(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reports table for user feedback and system reports
CREATE TABLE IF NOT EXISTS reports (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  email VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  message TEXT COLLATE utf8mb4_unicode_ci NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin
INSERT INTO user (FirstName, LastName, Email, Username, Password, Status, usertype) VALUES ('Admin', 'User', 'admin@barangay.com', 'admin', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Active', 'admin') ON DUPLICATE KEY UPDATE id=id;

-- Insert default user
INSERT INTO user (FirstName, LastName, Email, Username, Password, Status, usertype) VALUES ('user1', 'user1', 'user1@gmail.com', 'user1', '\$2y\$10\$abcdefghijklmnopqrstuvwx.yzABCDEFGHIJKLMNOPQRSTUVWXYZ12', 'Active', 'user') ON DUPLICATE KEY UPDATE id=id;

-- BAMS Tables for Appointment System

-- Appointments table
CREATE TABLE IF NOT EXISTS appointments (
  id INT(11) NOT NULL AUTO_INCREMENT,
  official VARCHAR(255) NOT NULL,
  date DATE NOT NULL,
  time TIME NOT NULL,
  respondent VARCHAR(255) NOT NULL,
  email VARCHAR(255) DEFAULT NULL,
  phone VARCHAR(50) DEFAULT NULL,
  purpose TEXT DEFAULT NULL,
  status ENUM('Pending','Approved','Disapproved','Rescheduled','Cancelled') DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  user_id INT(11) DEFAULT NULL,
  PRIMARY KEY (id),
  KEY user_id (user_id),
  CONSTRAINT appointments_ibfk_1 FOREIGN KEY (user_id) REFERENCES user (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Officials table
CREATE TABLE IF NOT EXISTS officials (
  id INT(11) NOT NULL AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  position VARCHAR(255) NOT NULL,
  category VARCHAR(100) NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- FAQs table
CREATE TABLE IF NOT EXISTS faqs (
  id INT(11) NOT NULL AUTO_INCREMENT,
  question TEXT NOT NULL,
  answer TEXT NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert officials
INSERT INTO officials (name, category) VALUES
('Punong Barangay - HON. MARLOU C. ULANDAY', 'Leadership'),
('Kagawad - HON. CONSOLACION G. APO (Education, Culture & Sports)', 'Barangay Councelor'),
('Kagawad - HON. JADE M. SEVILLA (Livelihood & Ways and Means)', 'Barangay Councelor'),
('Kagawad - HON. EMERLITA B. HERNANDEZ (Livelihood Program)', 'Barangay Councelor'),
('Kagawad - HON. GABRIEL CESAR L. ALCANTARA (Health & Muslim Affairs)', 'Barangay Councelor'),
('Kagawad - HON. BENITO G. RAMOS, JR (Peace and Order)', 'Barangay Councelor'),
('Kagawad - HON. RICHARD E. GERONIMO (Transportation & Communication)', 'Barangay Councelor'),
('Kagawad - HON. PATRICIA CARREON - LOMIBAO (Infrastructure & Family Relations)', 'Barangay Councelor'),
('SK Chairman - HON. JULLES IVAN T. APO (Youth and Sports Development)', 'SK Chairman'),
('Barangay Secretary - FLORY M. PRADO', 'Barangay Staff'),
('Barangay Treasurer - RAYMUNDO A. ALCANTARA', 'Barangay Staff'),
('Administrative Officer - MARK PAUL N. ULANDAY', 'Barangay Staff') ON DUPLICATE KEY UPDATE id=id;

-- Insert FAQs
INSERT INTO faqs (id, question, answer) VALUES
(1, 'How do I schedule an appointment?', 'Click the \'New Appointment\' button. Note: Bookings must be made at least 2 days in advance.'),
(2, 'What are the requirements for a Barangay Clearance?', 'You typically need a valid ID and proof of residency (e.g., utility bill).'),
(3, 'What are the office hours?', 'Monday to Friday, 8:00 AM to 5:00 PM. Closed on Weekends.'),
(4, 'Can I reschedule my appointment?', 'Yes, via the app, subject to available slots.'),
(5, 'Where is the Barangay Hall located?', '116 Mindanao Avenue, Barangay Tandang Sora, Quezon City.'),
(6, 'Who do I contact for emergencies?', 'Hotline: 8-5598-720 or dial 911.') ON DUPLICATE KEY UPDATE id=id;

-- Homepage content table for editable homepage sections
CREATE TABLE IF NOT EXISTS homepage_content (
  section VARCHAR(50) NOT NULL PRIMARY KEY COLLATE utf8mb4_unicode_ci,
  title TEXT COLLATE utf8mb4_unicode_ci,
  content TEXT COLLATE utf8mb4_unicode_ci,
  image_path TEXT COLLATE utf8mb4_unicode_ci,
  link TEXT COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default homepage content
INSERT INTO homepage_content (section, title, content, image_path, link) VALUES
('hero_title', 'TANDANG SORA', 'The Tandang Sora Web System makes requesting documents and setting appointments faster and more convenient for residents...', NULL, NULL),
('hero_button1', 'Document Request', NULL, NULL, 'residents-dashboard-page.php'),
('hero_button2', 'Manage Your Appointment', NULL, NULL, 'user_dashboard.php'),
('infra_title', 'Infrastractures and Sites', 'Barangay Tandang Sora, Quezon City, Metro Manila, Philippines', NULL, NULL),
('infra1_title', 'Tandang Sora National Shrine', 'The Tandang Sora National Shrine, located in Banlat, Quezon City, stands on the former home site of Melchora \"Tandang Sora\" Aquino, known as the \"Mother of the Philippine Revolution.\" It is famous for commemorating her heroism in sheltering, feeding, and caring for Katipuneros during the revolution against Spanish rule, making it an important historical and patriotic landmark.', 'https://img-cache.oppcdn.com/img/v1.0/s:40167/t:QkxBTksrVEVYVCtIRVJF/p:12/g:tl/o:2.5/a:50/q:90/984x588-vK_hNjcS_V86Q49V.jpg/878x588/445bf8a84dbe7eeefb3098ad99039c16.jpg', NULL),
('infra2_title', 'Himalayang Pilipino Memorial Park', 'Himlayang Pilipino Memorial Park, situated along Tandang Sora Avenue in Quezon City, is a large memorial park and cemetery that serves as both a resting place for the dead and a site of historical remembrance. It is famous for its monuments and memorials dedicated to Filipino heroes and martyrs, symbolizing the nation\'s struggle, sacrifice, and love of country.', 'https://i0.wp.com/www.theurbanroamer.com/wp-content/uploads/2015/11/22699216870_2741cca8df_b.jpg', NULL),
('infra3_title', 'Tandang Sora Women\'s Museum', 'The Tandang Sora Women\'s Museum, located near the Tandang Sora Shrine in Quezon City, is a small museum dedicated to preserving the memory of Melchora Aquino and highlighting the role of women in Philippine history. It is famous for its exhibits on Tandang Sora\'s life, her contributions to the 1896 Philippine Revolution, and its promotion of women\'s courage and patriotism.', 'https://od2-image-api.abs-cbn.com/prod/editorImage/174002571248520250219-tandang-sora-womens-museum-MD-1.jpg', NULL),
('infra4_title', 'San Isidro Labrador Parish', 'Tandang Sora Avenue in Quezon City is a major thoroughfare that passes through several communities and areas associated with the legacy of Tandang Sora, and along this road stands the San Isidro Labrador Parish. This parish is famous as a vibrant Catholic church that serves as a religious and community center, hosting Masses, fiestas, and sacraments such as baptisms and weddings for residents in the area.', 'https://lakansining.wordpress.com/wp-content/uploads/2017/07/1987-san-isidro-labrador-parish-church-philand-drive-tandang-sora.jpg', NULL),
('infra5_title', 'Crossroad Park', 'Crossroad Park Mall is a community commercial center that serves nearby residents and commuters. It is known for its convenient mix of shops, eateries, and services, making it a popular stop for daily needs, dining, and casual meetups in the Tandang Sora area.', 'https://scontent.fmnl4-2.fna.fbcdn.net/v/t39.30808-6/481692366_1148395527081233_602200572333365298_n.jpg?_nc_cat=101&ccb=1-7&_nc_sid=cc71e4&_nc_eui2=AeEfGl5xTsMZsh8nqV0cVzYnsFeDyeTS_guwV4PJ5NL-C3V3zvJNi4QXfEcpZvv1RWxVjW4rPAx60EdTrMYLhnrv&_nc_ohc=2BSFTo6xJOEQ7kNvwHfUjUN&_nc_oc=AdmGaX9xOmUEf9Y10FuNrgafc0il3y8qKunoE9XJNkXpThz2IGPsv7Yqd4eJ9b3Sn2V0CU_lhGKhcpNLHh1Sna65&_nc_zt=23&_nc_ht=scontent.fmnl4-2.fna&_nc_gid=H09XbOe9zyqxefT2-t__8A&oh=00_AflCq5lnRlz7PvmmXi6gRBN1waHeZNXtZ3eA4jlI5roLPg&oe=693DD9E5', NULL),
('infra6_title', 'MWSS Administration Building', 'The MWSS (Metropolitan Waterworks and Sewerage System) Administration Building in Barangay Tandang Sora, Quezon City, serves as one of the key offices for managing water and sewerage services in Metro Manila. An important government facility where administrative and operational functions related to the region\'s water supply are planned and coordinated.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/64/MWSS_Building.jpg/2560px-MWSS_Building.jpg', NULL) ON DUPLICATE KEY UPDATE title=VALUES(title), content=VALUES(content), image_path=VALUES(image_path), link=VALUES(link);";

$statements = array_filter(array_map('trim', explode(';', $sql)));
foreach ($statements as $statement) {
    if (!empty($statement)) {
        $conn->query($statement);
    }
}
?>
