<?php
/**
 * ajax/bio_ia_calificar.php
 * Usa IA para sugerir calificación de una pregunta abierta de biología.
 * Devuelve: { ok, correcto (1|0), justificacion, confianza ('alta'|'media'|'baja') }
 */
session_start();
include('../config/database.php');

header('Content-Type: application/json; charset=utf-8');

if(!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'admin'){
    http_response_code(403);
    echo json_encode(['ok'=>false,'err'=>'Sin permisos']);
    exit();
}

$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);

$rid       = (int)($body['rid']      ?? 0);   // respuestas_intento.id
$pregunta  = trim($body['pregunta']  ?? '');
$respuesta = trim($body['respuesta'] ?? '');
$explicacion = trim($body['explicacion'] ?? ''); // retroalimentación de la pregunta (respuesta esperada)

if(!$rid || !$pregunta || !$respuesta){
    echo json_encode(['ok'=>false,'err'=>'Datos incompletos']);
    exit();
}

// Verificar que la respuesta existe y pertenece a una pregunta abierta
$check = $conn->query("
    SELECT ri.id FROM respuestas_intento ri
    JOIN preguntas p ON p.id = ri.pregunta_id
    WHERE ri.id = $rid AND p.tipo = 'abierta'
")->fetch_assoc();

if(!$check){
    echo json_encode(['ok'=>false,'err'=>'Respuesta no encontrada']);
    exit();
}

// ── Prompt para calificar ─────────────────────────────────────────
$contexto_extra = $explicacion
    ? "\nLa retroalimentación o respuesta esperada por el profesor es: \"$explicacion\""
    : '';

$prompt = <<<PROMPT
Eres un evaluador experto en Biología para nivel de secundaria y bachillerato.

Tu tarea es evaluar la respuesta de un estudiante a una pregunta abierta de biología.

**Pregunta:**
$pregunta
$contexto_extra

**Respuesta del estudiante:**
$respuesta

Evalúa si la respuesta es CORRECTA o INCORRECTA según los criterios:
- Correcta: demuestra comprensión del concepto biológico, aunque no sea perfecta. Puede tener pequeños errores ortográficos o de redacción pero el contenido es sustancialmente correcto.
- Incorrecta: no responde lo que se pregunta, es completamente errónea, está en blanco o es irrelevante.

Responde ÚNICAMENTE con este JSON (sin texto adicional, sin markdown, sin explicaciones fuera del JSON):
{
  "correcto": 1,
  "justificacion": "Explicación breve de por qué es correcta o incorrecta (máx 120 caracteres)",
  "confianza": "alta"
}

Donde:
- "correcto": 1 si es correcta, 0 si es incorrecta
- "justificacion": texto breve explicando la decisión
- "confianza": "alta" si estás muy seguro, "media" si hay dudas, "baja" si la respuesta es ambigua
PROMPT;

// ── Llamar API ─────────────────────────────────────────────────────
$payload = json_encode([
    'model'      => 'claude-sonnet-4-20250514',
    'max_tokens' => 300,
    'messages'   => [['role'=>'user','content'=>$prompt]],
]);

$ch = curl_init('https://api.anthropic.com/v1/messages');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'anthropic-version: 2023-06-01',
        'x-api-key: ' . (defined('ANTHROPIC_API_KEY') ? ANTHROPIC_API_KEY : getenv('ANTHROPIC_API_KEY')),
    ],
    CURLOPT_TIMEOUT => 20,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if($response === false || $httpCode !== 200){
    echo json_encode(['ok'=>false,'err'=>'Error al conectar con la IA']);
    exit();
}

$data    = json_decode($response, true);
$rawText = trim($data['content'][0]['text'] ?? '');

// Extraer JSON aunque haya texto extra
preg_match('/\{.*\}/s', $rawText, $matches);
$jsonStr = $matches[0] ?? '{}';
$result  = json_decode($jsonStr, true);

if(!is_array($result) || !isset($result['correcto'])){
    echo json_encode(['ok'=>false,'err'=>'La IA no pudo evaluar esta respuesta']);
    exit();
}

echo json_encode([
    'ok'           => true,
    'correcto'     => (int)$result['correcto'],
    'justificacion'=> $result['justificacion'] ?? '',
    'confianza'    => $result['confianza']      ?? 'media',
]);
