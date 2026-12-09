-- Solo la tabla propia de Mercado Pago. Las órdenes existentes siguen en OAuth.
-- Aplicar antes de desplegar el código que registra el contexto por intento.
ALTER TABLE mercadopago_pagos
    ADD COLUMN IF NOT EXISTS origen_credencial VARCHAR(16) NOT NULL DEFAULT 'oauth' AFTER produccion,
    ADD COLUMN IF NOT EXISTS mp_aplicacion VARCHAR(32) NULL AFTER origen_credencial;
