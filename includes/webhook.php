<?php
/**
 * Envía cada lead del formulario de contacto a un webhook externo
 * (n8n, Make, Zapier o un CRM) para automatizar lo que pasa después:
 * avisar al asesor por WhatsApp, crear el contacto en el CRM, etc.
 *
 * Es opcional: si LEAD_WEBHOOK_URL no está definida o está vacía, no hace nada.
 * Si se define LEAD_WEBHOOK_SECRET, el cuerpo se firma con HMAC-SHA256 en la
 * cabecera X-C2A-Signature para que el receptor compruebe que viene del sitio.
 */

function lead_webhook_url(): string
{
    return defined('LEAD_WEBHOOK_URL') ? trim((string) LEAD_WEBHOOK_URL) : '';
}

/**
 * Arma el cuerpo JSON que recibe el webhook.
 */
function lead_webhook_payload(array $lead): string
{
    return json_encode([
        'event'      => 'lead.created',
        'source'     => 'formulario-web',
        'site'       => SITE_URL,
        'created_at' => date(DATE_ATOM),
        'lead'       => [
            'name'    => $lead['nombre'],
            'company' => $lead['empresa'] !== '' ? $lead['empresa'] : null,
            'email'   => $lead['email'],
            'phone'   => preg_replace('/\D/', '', $lead['telefono']),
            'reason'  => $lead['motivo'],
            'message' => $lead['mensaje'],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/**
 * Firma HMAC-SHA256 del cuerpo, en el formato "sha256=<hex>".
 */
function lead_webhook_signature(string $body, string $secret): string
{
    return 'sha256=' . hash_hmac('sha256', $body, $secret);
}

/**
 * Envía el lead al webhook. Devuelve true si el receptor respondió 2xx.
 * Usa un tiempo de espera corto para que el visitante no tenga que esperar
 * si el servicio externo está caído.
 */
function send_lead_webhook(array $lead): bool
{
    $url = lead_webhook_url();
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
        return false;
    }

    $body    = lead_webhook_payload($lead);
    $headers = ['Content-Type: application/json', 'User-Agent: Click2Action-Web/1.0'];

    $secret = defined('LEAD_WEBHOOK_SECRET') ? (string) LEAD_WEBHOOK_SECRET : '';
    if ($secret !== '') {
        $headers[] = 'X-C2A-Signature: ' . lead_webhook_signature($body, $secret);
    }

    $context = stream_context_create(['http' => [
        'method'        => 'POST',
        'header'        => implode("\r\n", $headers),
        'content'       => $body,
        'timeout'       => 4,
        'ignore_errors' => true, // permite leer el código de estado aunque sea 4xx/5xx
    ]]);

    $response = @file_get_contents($url, false, $context);
    $status   = 0;
    foreach ($http_response_header ?? [] as $line) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
            $status = (int) $m[1]; // si hubo redirecciones, queda el último
        }
    }

    if ($response === false || $status < 200 || $status >= 300) {
        error_log("[Click 2 Action] El webhook de leads respondió {$status}");
        return false;
    }
    return true;
}
