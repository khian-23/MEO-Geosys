CREATE TABLE IF NOT EXISTS engineering_projects (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_name VARCHAR(255) NOT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    status ENUM('ongoing', 'completed') NOT NULL DEFAULT 'ongoing',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_engineering_projects_status (status),
    INDEX idx_engineering_projects_coordinates (latitude, longitude)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO engineering_projects (project_name, latitude, longitude, status) VALUES
('Municipal Drainage Improvement', 10.3678000, 122.8703000, 'ongoing'),
('Barangay Road Rehabilitation', 10.3545000, 122.8902000, 'completed'),
('Public Market Site Works', 10.3812000, 122.8589000, 'ongoing');
