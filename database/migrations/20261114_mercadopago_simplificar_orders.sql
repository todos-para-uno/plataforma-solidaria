-- Ejecutar seleccionando la base de la aplicación, con el sitio y el worker detenidos.
-- Solo modifica tablas mercadopago_*. No altera tablas ni registros de main.
-- Conservar un respaldo. Si hay operaciones antiguas de Payments/Preferences,
-- detenerse: la migración las detecta y no las borra ni las convierte a Orders.
-- Requiere las migraciones base y de autorización OAuth.

DROP PROCEDURE IF EXISTS solidaria_simplificar_orders;
DELIMITER //
CREATE PROCEDURE solidaria_simplificar_orders()
BEGIN
    DECLARE existe INT DEFAULT 0;
    DECLARE cola_anterior INT DEFAULT 0;
    DECLARE cola_orders INT DEFAULT 0;
    DECLARE canonica_orders INT DEFAULT 0;

    -- Todas las comprobaciones de datos se hacen antes de cambiar las tablas.
    SELECT COUNT(*) INTO existe FROM information_schema.tables
        WHERE table_schema=DATABASE() AND table_name='mercadopago_transacciones';
    IF existe > 0 THEN
        SELECT COUNT(*) INTO existe FROM mercadopago_transacciones;
        IF existe > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Hay transacciones Payments guardadas. No se modificaron las tablas: requieren una migracion de datos especifica.';
        END IF;
    END IF;

    SELECT COUNT(*) INTO existe FROM information_schema.columns
        WHERE table_schema=DATABASE() AND table_name='mercadopago_pagos' AND column_name='preference_id';
    IF existe > 0 THEN
        SET @solidaria_sql='SELECT COUNT(*) INTO @solidaria_legacy FROM mercadopago_pagos WHERE preference_id IS NOT NULL';
        PREPARE solidaria_stmt FROM @solidaria_sql;
        EXECUTE solidaria_stmt;
        DEALLOCATE PREPARE solidaria_stmt;
        IF @solidaria_legacy > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Hay preferencias guardadas. No se modificaron las tablas: conservar y revisar esas operaciones antes de simplificar.';
        END IF;
    END IF;
    SELECT COUNT(*) INTO existe FROM information_schema.columns
        WHERE table_schema=DATABASE() AND table_name='mercadopago_pagos' AND column_name='payment_id';
    IF existe > 0 THEN
        SET @solidaria_sql='SELECT COUNT(*) INTO @solidaria_legacy FROM mercadopago_pagos WHERE payment_id IS NOT NULL';
        PREPARE solidaria_stmt FROM @solidaria_sql;
        EXECUTE solidaria_stmt;
        DEALLOCATE PREPARE solidaria_stmt;
        IF @solidaria_legacy > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Hay identificadores Payments guardados. No se modificaron las tablas.';
        END IF;
    END IF;

    SELECT COUNT(*) INTO cola_anterior FROM information_schema.columns
        WHERE table_schema=DATABASE() AND table_name='mercadopago_notificaciones' AND column_name='payment_id';
    IF cola_anterior > 0 THEN
        SELECT COUNT(*) INTO existe FROM mercadopago_notificaciones;
        IF existe > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Hay avisos Payments guardados. No se modificaron las tablas: revisar esos avisos antes de simplificar.';
        END IF;
    END IF;
    SELECT COUNT(*) INTO cola_orders FROM information_schema.tables
        WHERE table_schema=DATABASE() AND table_name='mercadopago_order_notificaciones';
    SELECT COUNT(*) INTO canonica_orders FROM information_schema.columns
        WHERE table_schema=DATABASE() AND table_name='mercadopago_notificaciones' AND column_name='order_id';
    IF cola_orders > 0 AND canonica_orders > 0 THEN
        SET @solidaria_sql='SELECT COUNT(*) INTO @solidaria_conflictos FROM mercadopago_notificaciones n JOIN mercadopago_order_notificaciones o ON o.order_id=n.order_id WHERE o.mp_usuario<>n.mp_usuario';
        PREPARE solidaria_stmt FROM @solidaria_sql;
        EXECUTE solidaria_stmt;
        DEALLOCATE PREPARE solidaria_stmt;
        IF @solidaria_conflictos > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Las colas tienen receptores distintos para una misma order. No se modificaron las tablas.';
        END IF;
    END IF;

    IF cola_anterior > 0 THEN
        DROP TABLE mercadopago_notificaciones;
    END IF;
    CREATE TABLE IF NOT EXISTS mercadopago_notificaciones (
        order_id VARCHAR(64) PRIMARY KEY,
        mp_usuario VARCHAR(32) NOT NULL,
        pendiente BOOLEAN NOT NULL DEFAULT TRUE,
        intentos INT NOT NULL DEFAULT 0,
        proximo_intento BIGINT NOT NULL DEFAULT 0,
        actualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    IF cola_orders > 0 THEN
        SET @solidaria_sql='INSERT INTO mercadopago_notificaciones (order_id,mp_usuario,pendiente,intentos,proximo_intento,actualizado) SELECT order_id,mp_usuario,pendiente,intentos,proximo_intento,actualizado FROM mercadopago_order_notificaciones WHERE TRUE ON DUPLICATE KEY UPDATE pendiente=(mercadopago_notificaciones.pendiente OR VALUES(pendiente)),intentos=GREATEST(mercadopago_notificaciones.intentos,VALUES(intentos)),proximo_intento=LEAST(mercadopago_notificaciones.proximo_intento,VALUES(proximo_intento)),actualizado=GREATEST(mercadopago_notificaciones.actualizado,VALUES(actualizado))';
        PREPARE solidaria_stmt FROM @solidaria_sql;
        EXECUTE solidaria_stmt;
        DEALLOCATE PREPARE solidaria_stmt;
        DROP TABLE mercadopago_order_notificaciones;
    END IF;

    CREATE TABLE IF NOT EXISTS mercadopago_oauth_estados (
        state_hash CHAR(64) PRIMARY KEY,
        id_usuario INT NOT NULL,
        verifier_cifrado TEXT NOT NULL,
        volver VARCHAR(30) NOT NULL,
        vence_en BIGINT NOT NULL,
        consumido BOOLEAN NOT NULL DEFAULT FALSE,
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
    );
    DROP TABLE IF EXISTS mercadopago_transacciones;
    ALTER TABLE mercadopago_pagos
        DROP COLUMN IF EXISTS preference_id,
        DROP COLUMN IF EXISTS payment_id;
END//
DELIMITER ;
CALL solidaria_simplificar_orders();
DROP PROCEDURE solidaria_simplificar_orders;
