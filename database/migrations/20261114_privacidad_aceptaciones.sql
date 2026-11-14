-- Agrega una tabla propia; no altera ninguna tabla original de main.
-- Guarda la versión y fecha de cada aceptación, sin IP, documentos ni teléfono.
CREATE TABLE IF NOT EXISTS privacidad_aceptaciones (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NULL,
    accion VARCHAR(32) NOT NULL,
    version VARCHAR(24) NOT NULL,
    id_recurso INT NULL,
    aceptado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX privacidad_usuario_accion (id_usuario, accion)
);
