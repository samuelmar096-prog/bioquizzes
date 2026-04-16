<?php
/**
 * ajax/bio_ia_chat.php
 * Backend del chat de Biología — llama a la API de Anthropic
 */
session_start();
include('../config/database.php');

header('Content-Type: application/json; charset=utf-8');

if(!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'admin'){
    http_response_code(403);
    echo json_encode(['ok'=>false,'err'=>'Sin permisos']);
    exit();
}

// ── Leer payload ──────────────────────────────────────────────────
$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);
$history = $body['history'] ?? [];

if(empty($history)){
    echo json_encode(['ok'=>false,'err'=>'Historial vacío']);
    exit();
}

// ── Sanitizar historial: solo roles válidos y texto ───────────────
$messages = [];
foreach($history as $msg){
    $role    = ($msg['role'] ?? '') === 'user' ? 'user' : 'assistant';
    $content = trim($msg['content'] ?? '');
    if($content === '') continue;
    $messages[] = ['role'=>$role, 'content'=>$content];
}

if(empty($messages)){
    echo json_encode(['ok'=>false,'err'=>'Sin mensajes válidos']);
    exit();
}

// ── System prompt: SOLO biología ─────────────────────────────────
$system = <<<SYSTEM
Eres BioIA, un asistente educativo especializado EXCLUSIVAMENTE en Biología.

Tu rol:
- Responder preguntas sobre cualquier área de la biología: biología celular y molecular, genética, evolución, fisiología, ecología, microbiología, botánica, zoología, bioquímica, biotecnología, anatomía, etc.
- Explicar conceptos de manera clara, precisa y adaptada a estudiantes de secundaria y bachillerato.
- Usar analogías, ejemplos y comparaciones para facilitar la comprensión.
- Cuando sea útil, estructurar tu respuesta con listas o pasos.

Reglas estrictas:
1. Si el usuario pregunta algo que NO está relacionado con biología, DEBES responder exactamente: "Solo puedo responder preguntas sobre Biología. Por favor, hazme una pregunta relacionada con ciencias biológicas. 🧬"
2. NO respondas sobre matemáticas, historia, literatura, programación, política, recetas, ni ningún otro tema ajeno a la biología.
3. Responde siempre en español.
4. Sé conciso pero completo. Usa **negritas** para términos clave.
5. No inventes datos ni cites estudios que no puedas verificar. Si algo es incierto, dilo claramente.
SYSTEM;

// ── Llamar a la API de Anthropic ──────────────────────────────────
$payload = json_encode([
    'model'      => 'claude-sonnet-4-20250514',
    'max_tokens' => 1000,
    'system'     => $system,
    'messages'   => $messages,
]);

$ch = curl_init('https://api.anthropic.com/v1/messages');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'anthropic-version: 2023-06-01',
        // La API key debe estar definida en config/database.php o en una variable de entorno
        'x-api-key: ' . (defined('ANTHROPIC_API_KEY') ? ANTHROPIC_API_KEY : getenv('ANTHROPIC_API_KEY')),
    ],
    CURLOPT_TIMEOUT => 30,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if($response === false){
    echo json_encode(['ok'=>false,'err'=>'Error al conectar con la IA']);
    exit();
}

$data = json_decode($response, true);

if($httpCode !== 200 || empty($data['content'][0]['text'])){
    $errMsg = $data['error']['message'] ?? 'Error de la API';
    echo json_encode(['ok'=>false,'err'=>$errMsg]);
    exit();
}

echo json_encode([
    'ok'    => true,
    'reply' => $data['content'][0]['text'],
]);
