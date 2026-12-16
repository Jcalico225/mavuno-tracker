CREATE TABLE harvests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  farmer_name VARCHAR(100) NOT NULL,
  phone VARCHAR(15) NULL,
  plot_name VARCHAR(50) NOT NULL,
  harvest_date DATE NOT NULL,
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE produce_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  harvest_id INT NOT NULL,
  produce_type VARCHAR(50) NOT NULL,
  quantity DECIMAL(10,2) NOT NULL,
  unit VARCHAR(20) NOT NULL,
  price_per_unit DECIMAL(10,2) NOT NULL,
  quality_grade CHAR(1) NOT NULL,
  is_organic TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (harvest_id) REFERENCES harvests(id) ON DELETE CASCADE
);