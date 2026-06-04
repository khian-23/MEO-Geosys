<?php
$conn = new mysqli("localhost", "root", "", "municipal_engineering");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function ensure_column(mysqli $conn, string $table, string $column, string $definition): void
{
    $tableEsc = $conn->real_escape_string($table);
    $columnEsc = $conn->real_escape_string($column);
    $check = $conn->query("SHOW COLUMNS FROM `{$tableEsc}` LIKE '{$columnEsc}'");

    if ($check && $check->num_rows === 0) {
        $conn->query("ALTER TABLE `{$tableEsc}` ADD COLUMN `{$column}` {$definition}");
    }
}

// Create applications table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reference_number VARCHAR(50) NOT NULL UNIQUE,
    project_name VARCHAR(255) NOT NULL,
    project_location VARCHAR(255) NOT NULL,
    building_type VARCHAR(100) NOT NULL,
    num_floors INT DEFAULT 1,
    estimated_cost DECIMAL(15,2) NOT NULL,
    owner_name VARCHAR(255) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_notes TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status)
)");

ensure_column($conn, 'applications', 'latitude', 'DECIMAL(10,7) NULL AFTER project_location');
ensure_column($conn, 'applications', 'longitude', 'DECIMAL(10,7) NULL AFTER latitude');
ensure_column($conn, 'applications', 'mapped_address', 'VARCHAR(255) NULL AFTER longitude');
ensure_column($conn, 'applications', 'barangay_name', 'VARCHAR(120) NULL AFTER mapped_address');
ensure_column($conn, 'applications', 'lot_corners_json', 'LONGTEXT NULL AFTER barangay_name');
ensure_column($conn, 'applications', 'lot_area_sqm', 'DECIMAL(12,2) NULL AFTER lot_corners_json');
ensure_column($conn, 'applications', 'location_capture_mode', 'VARCHAR(50) NULL AFTER lot_area_sqm');
ensure_column($conn, 'applications', 'source_system', "VARCHAR(50) NOT NULL DEFAULT 'web' AFTER location_capture_mode");
ensure_column($conn, 'applications', 'external_application_id', 'INT NULL AFTER source_system');
ensure_column($conn, 'applications', 'synced_at', 'TIMESTAMP NULL DEFAULT NULL AFTER external_application_id');

// Create approved_applications table
$conn->query("CREATE TABLE IF NOT EXISTS approved_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    user_id INT NOT NULL,
    reference_number VARCHAR(50) NOT NULL,
    project_name VARCHAR(255) NOT NULL,
    project_location VARCHAR(255) NOT NULL,
    building_type VARCHAR(100) NOT NULL,
    num_floors INT DEFAULT 1,
    estimated_cost DECIMAL(15,2) NOT NULL,
    owner_name VARCHAR(255) NOT NULL,
    permit_number VARCHAR(100),
    assessment_fee DECIMAL(15,2),
    approved_date DATE,
    engineer_name VARCHAR(255),
    inspector_name VARCHAR(255),
    additional_remarks TEXT,
    approved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_application_id (application_id)
)");

ensure_column($conn, 'approved_applications', 'latitude', 'DECIMAL(10,7) NULL AFTER project_location');
ensure_column($conn, 'approved_applications', 'longitude', 'DECIMAL(10,7) NULL AFTER latitude');
ensure_column($conn, 'approved_applications', 'mapped_address', 'VARCHAR(255) NULL AFTER longitude');
ensure_column($conn, 'approved_applications', 'barangay_name', 'VARCHAR(120) NULL AFTER mapped_address');
ensure_column($conn, 'approved_applications', 'lot_corners_json', 'LONGTEXT NULL AFTER barangay_name');
ensure_column($conn, 'approved_applications', 'lot_area_sqm', 'DECIMAL(12,2) NULL AFTER lot_corners_json');
ensure_column($conn, 'approved_applications', 'location_capture_mode', 'VARCHAR(50) NULL AFTER lot_area_sqm');
ensure_column($conn, 'approved_applications', 'source_system', "VARCHAR(50) NOT NULL DEFAULT 'web' AFTER location_capture_mode");
ensure_column($conn, 'approved_applications', 'external_application_id', 'INT NULL AFTER source_system');
ensure_column($conn, 'approved_applications', 'synced_at', 'TIMESTAMP NULL DEFAULT NULL AFTER external_application_id');

// Create application_requirements table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS application_requirements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    requirement_id INT NOT NULL,
    file_path VARCHAR(255),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_application_id (application_id),
    INDEX idx_requirement_id (requirement_id)
)");

// Create notifications table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT DEFAULT 0,
    file_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read)
)");

// Create application_scanned_forms table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS application_scanned_forms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    form_id INT NOT NULL,
    image_data LONGTEXT NOT NULL,
    scanned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_application_id (application_id),
    INDEX idx_form_id (form_id)
)");

// Create application_attachments table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS application_attachments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(100),
    file_size INT,
    uploaded_by INT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_application_id (application_id)
)");


?>
