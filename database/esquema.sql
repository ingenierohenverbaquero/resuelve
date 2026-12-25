-- Resuelve: estructura de la base de datos
CREATE DATABASE IF NOT EXISTS resuelve CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE resuelve;

DROP TABLE IF EXISTS intentos_login, eventos, comentarios, tickets, prioridades, categorias, usuarios;

CREATE TABLE usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    correo VARCHAR(120) NOT NULL UNIQUE,
    clave_hash VARCHAR(255) NOT NULL,
    rol ENUM('cliente', 'tecnico', 'admin') NOT NULL DEFAULT 'cliente',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categorias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Las horas límite viven en la tabla: cambiar un tiempo no exige tocar código.
CREATE TABLE prioridades (
    id TINYINT UNSIGNED PRIMARY KEY,
    nombre VARCHAR(20) NOT NULL UNIQUE,
    horas_limite SMALLINT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE tickets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(120) NOT NULL,
    descripcion TEXT NOT NULL,
    estado ENUM('abierto', 'proceso', 'espera', 'resuelto') NOT NULL DEFAULT 'abierto',
    categoria_id INT UNSIGNED NOT NULL,
    prioridad_id TINYINT UNSIGNED NOT NULL,
    cliente_id INT UNSIGNED NOT NULL,
    tecnico_id INT UNSIGNED NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    vence_en DATETIME NOT NULL,
    espera_desde DATETIME NULL, -- mientras tenga fecha, el plazo está en pausa
    resuelto_en DATETIME NULL,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id),
    FOREIGN KEY (prioridad_id) REFERENCES prioridades(id),
    FOREIGN KEY (cliente_id) REFERENCES usuarios(id),
    FOREIGN KEY (tecnico_id) REFERENCES usuarios(id),
    INDEX idx_estado_vence (estado, vence_en)
) ENGINE=InnoDB AUTO_INCREMENT=1001;

CREATE TABLE comentarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    texto TEXT NOT NULL,
    interno TINYINT(1) NOT NULL DEFAULT 0,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Historial: quién cambió qué y cuándo.
CREATE TABLE eventos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    detalle VARCHAR(200) NOT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE intentos_login (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    correo VARCHAR(120) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_correo_ip (correo, ip, creado_en)
) ENGINE=InnoDB;

INSERT INTO categorias (nombre) VALUES ('Equipos'), ('Red e internet'), ('Correo'), ('Programas'), ('Accesos'), ('Impresoras'), ('Audio y video');
INSERT INTO prioridades (id, nombre, horas_limite) VALUES (1, 'Crítica', 4), (2, 'Alta', 8), (3, 'Media', 24), (4, 'Baja', 72);
