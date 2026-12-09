#!/usr/bin/env python3
"""Resume un HAR local del checkout sin emitir datos de sesión o de pago.

Uso: python3 utilidades/diagnosticar_checkout_har.py /ruta/captura.har
No hace solicitudes ni modifica archivos. Solo extrae x-request-id UUID,
hora explícita, estados y códigos conocidos; no imprime cuerpos ni URLs.
El HAR original es privado: no pegarlo en chats ni adjuntarlo a tickets.
"""
import base64
import json
import re
import sys
from datetime import datetime, timezone
from pathlib import Path
from urllib.parse import urlsplit

HOSTS = {"www.mercadopago.com.ar", "api.mercadopago.com", "auth.mercadopago.com"}
# Lista cerrada. Un texto arbitrario en "code" o "error" tampoco se publica.
CODIGOS = frozenset("""
created processing processed failed rejected canceled cancelled pending approved active
payment_creation_failed
accredited action_required waiting_capture bad_filled_card_data invalid_card_token
high_risk rejected_by_issuer required_call_for_authorize max_attempts_exceeded
card_disabled insufficient_amount amount_limit_exceeded invalid_installments
processing_error pending_review_manual in_process refunded partially_refunded
invalid_credentials invalid_token unauthorized forbidden invalid_client invalid_grant
invalid_scope invalid_request unsupported_grant_type unauthorized_client
PA_UNAUTHORIZED_RESULT_FROM_POLICIES internal_error bad_request
required_properties property_value property_type unsupported_properties
minimum_properties json_syntax_error unprocessable_entity invalid_parameter
missing_required_params too_many_requests local_rate_limited usage_quota_exceeded
invalid_users_involved invalid_payer invalid_collector payer_email_invalid
cc_rejected_bad_filled_card_number cc_rejected_bad_filled_date
cc_rejected_bad_filled_other cc_rejected_bad_filled_security_code
cc_rejected_blacklist cc_rejected_call_for_authorize cc_rejected_card_disabled
cc_rejected_card_error cc_rejected_duplicated_payment cc_rejected_high_risk
cc_rejected_insufficient_amount cc_rejected_invalid_installments
cc_rejected_max_attempts cc_rejected_other_reason
""".split())
CAMPOS_CODIGO = {"code", "error", "error_code", "status", "status_detail", "reason",
                 "payment_status", "payment_status_detail"}


def codigos_conocidos(valor):
    encontrados = set()
    pendientes = [(valor, 0)]
    revisados = 0
    while pendientes and revisados < 10000:
        actual, profundidad = pendientes.pop()
        revisados += 1
        if profundidad > 12:
            continue
        if isinstance(actual, dict):
            for clave, hijo in actual.items():
                if clave in CAMPOS_CODIGO and isinstance(hijo, str) and hijo in CODIGOS:
                    encontrados.add(hijo)
                elif isinstance(hijo, (dict, list)):
                    pendientes.append((hijo, profundidad + 1))
        elif isinstance(actual, list):
            pendientes.extend((hijo, profundidad + 1) for hijo in actual[:1000])
    return sorted(encontrados)


def analizar(har):
    filas = []
    entradas = har.get("log", {}).get("entries", [])
    if not isinstance(entradas, list):
        raise ValueError
    for entrada in entradas[:10000]:
        if not isinstance(entrada, dict):
            continue
        peticion = entrada.get("request", {})
        respuesta = entrada.get("response", {})
        if not isinstance(peticion, dict) or not isinstance(respuesta, dict):
            continue
        try:
            url = urlsplit(peticion.get("url", ""))
        except (ValueError, TypeError):
            continue
        if url.hostname not in HOSTS:
            continue
        ruta = url.path.lower()
        if url.hostname == "api.mercadopago.com":
            categoria = "api"
        elif ruta.startswith(("/checkout/", "/cho-off/", "/cho-on/")):
            categoria = "checkout_error" if ruta.endswith("/recover/error") else "checkout"
        else:
            continue
        estado = respuesta.get("status")
        estado = estado if type(estado) is int and 0 <= estado <= 599 else None
        metodo = peticion.get("method")
        metodo = metodo if metodo in {"GET", "POST", "PUT", "PATCH", "DELETE", "OPTIONS", "HEAD"} else "otro"
        contenido = respuesta.get("content", {})
        codigos = []
        if isinstance(contenido, dict) and "json" in str(contenido.get("mimeType", "")).lower():
            texto = contenido.get("text", "")
            if isinstance(texto, str) and len(texto) <= 2_000_000:
                try:
                    if contenido.get("encoding") == "base64":
                        texto = base64.b64decode(texto, validate=True).decode("utf-8")
                    codigos = codigos_conocidos(json.loads(texto))
                except (ValueError, UnicodeError, RecursionError):
                    pass
        # Omitir GET exitosos y recursos estáticos que no aportan al fallo.
        if metodo == "GET" and estado is not None and estado < 400 and not codigos and categoria != "checkout_error":
            continue
        cabeceras = respuesta.get('headers', [])
        request_ids = {header.get('value') for header in cabeceras
                       if isinstance(header, dict) and str(header.get('name', '')).lower() == 'x-request-id'
                       and isinstance(header.get('value'), str)
                       and re.fullmatch(r'[a-fA-F0-9]{8}(?:-[a-fA-F0-9]{4}){3}-[a-fA-F0-9]{12}', header['value'])} if isinstance(cabeceras, list) else set()
        inicio = entrada.get('startedDateTime')
        fecha = None
        if isinstance(inicio, str) and len(inicio) <= 40:
            try:
                date = datetime.fromisoformat(inicio.replace('Z', '+00:00'))
                if date.tzinfo is not None:
                    fecha = date.astimezone(timezone.utc).isoformat(timespec='milliseconds')
            except ValueError:
                pass
        filas.append({"orden": len(filas) + 1, "superficie": categoria,
                      "metodo": metodo, "http": estado, "codigos_conocidos": codigos,
                      "fecha_inicio_utc": fecha, "x_request_id": next(iter(request_ids)) if len(request_ids) == 1 else None})
    return {"solicitudes": filas,
            "limites": "Solo estados HTTP, categorías fijas, códigos conocidos, hora con zona explícita y x-request-id UUID. "
            "Sin cookies, otras cabeceras, cuerpos, tarjetas, IDs de cuentas, URLs ni parámetros. "
            "Códigos desconocidos y errores en HTML no se muestran. "
            "No confirma por sí solo la causa del rechazo."}


def main():
    if len(sys.argv) != 2:
        print("Uso: python3 utilidades/diagnosticar_checkout_har.py captura.har", file=sys.stderr)
        return 2
    try:
        archivo = Path(sys.argv[1])
        if archivo.stat().st_size > 100_000_000:
            raise ValueError
        har = json.loads(archivo.read_text(encoding="utf-8-sig"))
        if not isinstance(har, dict) or not isinstance(har.get("log"), dict):
            raise ValueError
        resultado = analizar(har)
    except (OSError, ValueError, TypeError, RecursionError):
        print("No se pudo leer un HAR válido. Contenido privado omitido.", file=sys.stderr)
        return 1
    print(json.dumps(resultado, ensure_ascii=False, indent=2))
    return 0


if __name__ == "__main__":
    sys.exit(main())
