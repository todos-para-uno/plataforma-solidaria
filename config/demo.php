<?php
/** La demo comienza bloqueada. El archivo local permite habilitar pruebas coordinadas. */
function demoEnPreparacion(): bool
{
    $local = is_file(__DIR__ . '/demo.local.php') ? require __DIR__ . '/demo.local.php' : [];
    return ($local['en_preparacion'] ?? true) !== false;
}
