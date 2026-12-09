<?php
/** El transporte simulado puede entregar el mismo contrato HTTP que cURL. */
final class MercadoPagoRespuestaHttp
{
    public function __construct(public readonly int $estado, public readonly string|false $cuerpo, public readonly ?string $requestId = null) {}
}
