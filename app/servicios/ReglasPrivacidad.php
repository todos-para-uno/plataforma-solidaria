<?php
/** Versión común de los avisos y reglas que se muestran antes de cada acción. */
final class ReglasPrivacidad
{
    public const VERSION = '2026-11-14.1';

    public static function exigir(array $entrada, string $campo): void
    {
        if (($entrada[$campo] ?? null) !== self::VERSION) {
            throw new InvalidArgumentException('Leé el aviso y confirmá tu aceptación antes de continuar.');
        }
    }

    public static function confirmar(PDO $pdo, int $usuario, string $accion, Closure $guardar): mixed
    {
        $externa = $pdo->inTransaction();
        if ($externa) $pdo->exec('SAVEPOINT privacidad_accion'); else $pdo->beginTransaction();
        try {
            $resultado = $guardar();
            self::registrar($pdo, $usuario, $accion);
            if ($externa) $pdo->exec('RELEASE SAVEPOINT privacidad_accion'); else $pdo->commit();
            return $resultado;
        } catch (Throwable $e) {
            if ($externa) $pdo->exec('ROLLBACK TO SAVEPOINT privacidad_accion'); else $pdo->rollBack();
            throw $e;
        }
    }

    public static function registrar(PDO $pdo, int $usuario, string $accion, ?int $recurso = null): void
    {
        if (!in_array($accion, ['publicar_campana', 'guardar_documento', 'compartir_telefono', 'vincular_mercadopago'], true)) {
            throw new InvalidArgumentException('La aceptación no corresponde a una acción válida.');
        }
        $q = $pdo->prepare('INSERT INTO privacidad_aceptaciones (id_usuario,accion,version,id_recurso) VALUES (?,?,?,?)');
        $q->execute([$usuario, $accion, self::VERSION, $recurso]);
    }
}
