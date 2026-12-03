<?php

include('../../../inc/includes.php');

use GlpiPlugin\Assistia\Config;

header('Content-Type: application/json; charset=utf-8');

if (!Session::getLoginUserID()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Sesión no iniciada']);
    exit;
}

$csrfHeader = $_SERVER['HTTP_X_GLPI_CSRF_TOKEN'] ?? '';
if ($csrfHeader === '' || !Session::validateCSRF(['_glpi_csrf_token' => $csrfHeader])) {
    if (empty($_SESSION['glpicsrftokens']) || !in_array($csrfHeader, $_SESSION['glpicsrftokens'], true)) {
        http_response_code(419);
        echo json_encode(['success' => false, 'error' => 'Token CSRF inválido o expirado']);
        exit;
    }
}

$payload = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($payload) || empty($payload['tickets_id'])) {
    echo json_encode(['success' => false, 'error' => 'Solicitud incompleta']);
    exit;
}

$ticketId = (int)$payload['tickets_id'];
$action = (string)($payload['action'] ?? 'generate');

$ticket = new Ticket();
if (!$ticket->getFromDB($ticketId) || !$ticket->can($ticketId, READ)) {
    echo json_encode(['success' => false, 'error' => 'Ticket no encontrado o sin permisos de lectura']);
    exit;
}

if ($action === 'add_followup') {
    if (!$ticket->can($ticketId, UPDATE)) {
        echo json_encode(['success' => false, 'error' => 'Sin permisos para agregar seguimientos']);
        exit;
    }

    $content = trim((string)($payload['content'] ?? ''));
    if ($content === '') {
        echo json_encode(['success' => false, 'error' => 'El texto del seguimiento está vacío']);
        exit;
    }

    $followup = new ITILFollowup();
    $newId = $followup->add([
        'items_id'   => $ticketId,
        'itemtype'   => Ticket::class,
        'content'    => nl2br(htmlspecialchars($content, ENT_QUOTES, 'UTF-8')),
        'is_private' => 0
    ]);

    echo json_encode(['success' => (bool)$newId, 'followup_id' => $newId]);
    exit;
}

$cfg = Config::getConfig();
$ollamaBase = rtrim((string)($cfg['ollama_url'] ?? 'http://127.0.0.1:11434'), '/');
$model = (string)($cfg['ollama_model'] ?? 'qwen2.5:7b');
$systemPrompt = (string)($cfg['system_prompt'] ?? 'Eres un ingeniero experto de soporte técnico TI.');

$title = (string)($ticket->fields['name'] ?? '');
$description = trim(strip_tags(html_entity_decode((string)($ticket->fields['content'] ?? ''), ENT_QUOTES, 'UTF-8')));
$extraPrompt = trim((string)($payload['extra_prompt'] ?? ''));

$followupsText = '';
$fup = new ITILFollowup();
$rows = $fup->find(['items_id' => $ticketId, 'itemtype' => Ticket::class], ['date ASC']);
foreach ($rows as $row) {
    $cleanText = trim(strip_tags(html_entity_decode((string)($row['content'] ?? ''), ENT_QUOTES, 'UTF-8')));
    if ($cleanText !== '') {
        $followupsText .= "- [{$row['date']}]: {$cleanText}\n";
    }
}

$promptUsuario = "Ticket #{$ticketId}\nAsunto: {$title}\nDescripción:\n{$description}\n";
if ($followupsText !== '') {
    $promptUsuario .= "\nSeguimientos previos:\n{$followupsText}";
}
if ($extraPrompt !== '') {
    $promptUsuario .= "\nInstrucción adicional: {$extraPrompt}";
}

$bodyJson = json_encode([
    'model'    => $model,
    'stream'   => false,
    'messages' => [
        ['role' => 'system', 'content' => $systemPrompt],
        ['role' => 'user', 'content' => $promptUsuario]
    ]
]);

$ch = curl_init($ollamaBase . '/api/chat');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $bodyJson,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT        => 180
]);

$rawResponse = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($curlError !== '') {
    echo json_encode(['success' => false, 'error' => "Error cURL hacia Ollama: {$curlError}"]);
    exit;
}

if ($httpCode !== 200 || !is_string($rawResponse)) {
    echo json_encode(['success' => false, 'error' => "Ollama respondió HTTP {$httpCode}"]);
    exit;
}

$decoded = json_decode($rawResponse, true);
$reply = trim((string)($decoded['message']['content'] ?? ''));

echo json_encode([
    'success' => $reply !== '',
    'reply'   => $reply !== '' ? $reply : 'Ollama devolvió una respuesta vacía.'
]);
