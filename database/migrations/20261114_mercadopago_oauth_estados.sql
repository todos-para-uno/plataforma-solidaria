-- Seleccionar la base de la aplicación antes de importar.
-- Requiere mercadopago_cuentas y mercadopago_pagos de las migraciones anteriores.
-- Estado temporal del flujo OAuth, independiente de la API de pagos elegida.
-- Puede ejecutarse aunque la tabla ya se haya creado mediante el esquema completo
-- o la migración histórica de Preferences. No elimina datos existentes.
CREATE TABLE IF NOT EXISTS mercadopago_oauth_estados (
    state_hash CHAR(64) PRIMARY KEY,
    id_usuario INT NOT NULL,
    verifier_cifrado TEXT NOT NULL,
    volver VARCHAR(30) NOT NULL,
    vence_en BIGINT NOT NULL,
    consumido BOOLEAN NOT NULL DEFAULT FALSE,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
);
