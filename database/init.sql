-- =====================================================================
-- Logística Integral Perú - Script de inicialización de la base de datos
-- Se ejecuta automáticamente SOLO la primera vez que MySQL inicializa
-- un volumen vacío (carpeta /docker-entrypoint-initdb.d/).
-- =====================================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS logistica_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE logistica_db;

CREATE TABLE IF NOT EXISTS envios (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  codigo      VARCHAR(20)   NOT NULL UNIQUE,
  cliente     VARCHAR(100)  NOT NULL,
  origen      VARCHAR(100)  NOT NULL,
  destino     VARCHAR(100)  NOT NULL,
  peso        DECIMAL(10,2) NOT NULL,
  costo       DECIMAL(10,2) NOT NULL,
  estado      VARCHAR(30)   NOT NULL,
  fecha_envio DATE          NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO envios (codigo, cliente, origen, destino, peso, costo, estado, fecha_envio) VALUES
('ENV001', 'Comercial Sur',          'Arequipa', 'Lima',     25.00,  150.00, 'Entregado',   '2026-11-20'),
('ENV002', 'Distribuidora Andina',   'Cusco',    'Arequipa', 80.00,  320.00, 'En tránsito', '2026-11-21'),
('ENV003', 'Tecno Perú',             'Lima',     'Tacna',    15.00,   90.00, 'Pendiente',   '2026-11-22'),
('ENV004', 'Inversiones Sol',        'Puno',     'Cusco',   120.00,  450.00, 'Entregado',   '2026-11-23'),
('ENV005', 'Agroexport Sur',         'Arequipa', 'Ica',     200.00,  680.00, 'En tránsito', '2026-11-24'),
('ENV006', 'Importaciones Lima',     'Lima',     'Arequipa', 45.00,  210.00, 'Entregado',   '2026-11-25'),
('ENV007', 'Corporación Norte',      'Trujillo', 'Lima',     60.00,  280.00, 'Pendiente',   '2026-11-26'),
('ENV008', 'Mercado Central',        'Cusco',    'Puno',     35.00,  140.00, 'En tránsito', '2026-11-27'),
('ENV009', 'Logística Pacífico',     'Tacna',    'Arequipa', 95.00,  390.00, 'Entregado',   '2026-11-28'),
('ENV010', 'Servicios Globales',     'Ica',      'Lima',     55.00,  230.00, 'Pendiente',   '2026-11-29');
