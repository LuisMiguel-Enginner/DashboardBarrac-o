-- Barracão Oficina - Schema MySQL
CREATE DATABASE IF NOT EXISTS `barracao` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `barracao`;

-- Usuários (gestor/mecânico/admin)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120),
  email VARCHAR(200) UNIQUE NOT NULL,
  role ENUM('gestor','mecanico','admin') DEFAULT 'gestor',
  password_hash VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Clientes
CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  phone VARCHAR(40),
  email VARCHAR(200),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Veículos
CREATE TABLE IF NOT EXISTS vehicles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  plate VARCHAR(16) NOT NULL,
  brand VARCHAR(60),
  model VARCHAR(80),
  year SMALLINT,
  vin VARCHAR(32),
  qr_token VARCHAR(64),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (plate),
  CONSTRAINT fk_vehicle_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Mecânicos
CREATE TABLE IF NOT EXISTS mechanics (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  specialty VARCHAR(120),
  photo_url VARCHAR(255),
  active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tipos de serviço
CREATE TABLE IF NOT EXISTS service_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  category VARCHAR(80) NULL
) ENGINE=InnoDB;

-- Ordens de Serviço
CREATE TABLE IF NOT EXISTS work_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  vehicle_id INT NOT NULL,
  service_type_id INT NULL,
  status ENUM('Aguardando','Em Execução','Teste de Rua','Finalizado') DEFAULT 'Aguardando',
  priority ENUM('Baixa','Média','Alta') DEFAULT 'Média',
  reported_problem TEXT,
  resolved_problem TEXT,
  estimated_value DECIMAL(10,2) DEFAULT 0,
  due_date DATE NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX (status), INDEX (priority), INDEX (due_date),
  CONSTRAINT fk_os_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_os_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
  CONSTRAINT fk_os_service FOREIGN KEY (service_type_id) REFERENCES service_types(id)
) ENGINE=InnoDB;

-- Atribuições de O.S. para mecânicos
CREATE TABLE IF NOT EXISTS work_order_assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  work_order_id INT NOT NULL,
  mechanic_id INT NOT NULL,
  assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY u1 (work_order_id, mechanic_id),
  CONSTRAINT fk_assign_os FOREIGN KEY (work_order_id) REFERENCES work_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_assign_mech FOREIGN KEY (mechanic_id) REFERENCES mechanics(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Logs de tempo (cronômetro)
CREATE TABLE IF NOT EXISTS time_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  work_order_id INT NOT NULL,
  mechanic_id INT NULL,
  start_at DATETIME NOT NULL,
  end_at DATETIME NULL,
  seconds INT GENERATED ALWAYS AS (TIMESTAMPDIFF(SECOND, start_at, end_at)) VIRTUAL,
  CONSTRAINT fk_time_os FOREIGN KEY (work_order_id) REFERENCES work_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_time_mech FOREIGN KEY (mechanic_id) REFERENCES mechanics(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Anexos (antes/depois)
CREATE TABLE IF NOT EXISTS attachments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  work_order_id INT NOT NULL,
  kind ENUM('antes','depois','outros') DEFAULT 'outros',
  file_path VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_att_os FOREIGN KEY (work_order_id) REFERENCES work_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Agenda / Pré-cadastro
CREATE TABLE IF NOT EXISTS schedule_slots (
  id INT AUTO_INCREMENT PRIMARY KEY,
  day DATE NOT NULL,
  time TIME NOT NULL,
  customer_id INT NULL,
  vehicle_id INT NULL,
  service_type_id INT NULL,
  priority ENUM('Baixa','Média','Alta') DEFAULT 'Média',
  confirmed TINYINT(1) DEFAULT 0,
  CONSTRAINT fk_slot_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  CONSTRAINT fk_slot_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
  CONSTRAINT fk_slot_service FOREIGN KEY (service_type_id) REFERENCES service_types(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Checklist da O.S.
CREATE TABLE IF NOT EXISTS checklist_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  work_order_id INT NOT NULL,
  description VARCHAR(200) NOT NULL,
  completed TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_chk_os FOREIGN KEY (work_order_id) REFERENCES work_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Assinaturas de relatório (envio automático)
CREATE TABLE IF NOT EXISTS report_subscriptions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  target_type ENUM('email','whatsapp') NOT NULL,
  target VARCHAR(160) NOT NULL,
  format ENUM('pdf','excel') DEFAULT 'pdf',
  cron_expression VARCHAR(64) NULL,
  active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Seeds básicos (alinhados ao mock)
INSERT IGNORE INTO service_types (id,name,category) VALUES
  (1,'Troca de óleo','Manutenção'),
  (2,'Alinhamento','Suspensão'),
  (3,'Diagnóstico injeção','Injeção');

INSERT IGNORE INTO customers (id,name,phone,email) VALUES
  (1,'Marcos','(11) 99999-0001','marcos@example.com'),
  (2,'Lucia','(11) 99999-0002','lucia@example.com'),
  (3,'Pedro','(11) 99999-0003','pedro@example.com');

INSERT IGNORE INTO vehicles (id,customer_id,plate,brand,model,year,vin,qr_token) VALUES
  (1,1,'ABC-1234','VW','Gol 1.6',2012,'VINABC1234','QR-ABC1234'),
  (2,2,'XYZ-5678','GM','Onix 1.0',2020,'VINXYZ5678','QR-XYZ5678'),
  (3,3,'DEF-4321','Toyota','Hilux',2016,'VINDEF4321','QR-DEF4321'),
  (4,1,'GHI-8765','Honda','Civic',2015,'VINGHI8765','QR-GHI8765');

INSERT IGNORE INTO mechanics (id,name,specialty,photo_url) VALUES
  (1,'Carlos','Injeção Eletrônica',NULL),
  (2,'Ana','Suspensão',NULL),
  (3,'João','Elétrica',NULL);

INSERT IGNORE INTO work_orders (id,customer_id,vehicle_id,service_type_id,status,priority,reported_problem,resolved_problem,estimated_value,due_date,created_at) VALUES
  (101,1,1,3,'Aguardando','Alta','Falha de partida',NULL,350.00,DATE_ADD(CURDATE(), INTERVAL 1 DAY),CURDATE()),
  (102,2,2,2,'Em Execução','Média','Barulho suspensão',NULL,780.00,CURDATE(),CURDATE()),
  (103,3,3,3,'Teste de Rua','Baixa','Luz injeção','Sensor trocado',1200.00,DATE_ADD(CURDATE(), INTERVAL 2 DAY),CURDATE()),
  (104,1,4,1,'Finalizado','Alta','Trepidação freio','Pastilhas e discos',950.00,DATE_SUB(CURDATE(), INTERVAL 1 DAY),CURDATE());

INSERT IGNORE INTO schedule_slots (id,day,time,customer_id,vehicle_id,service_type_id,priority,confirmed) VALUES
  (1,CURDATE(),'09:00:00',1,1,1,'Baixa',1),
  (2,CURDATE(),'10:00:00',2,2,2,'Média',0),
  (3,CURDATE(),'14:00:00',3,3,3,'Alta',1);
