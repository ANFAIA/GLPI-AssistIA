<?php

include('../../../inc/includes.php');

use GlpiPlugin\Assistia\Config;

Session::checkRight('config', UPDATE);

if (isset($_POST['update_assistia'])) {
    Config::updateConfig($_POST);
    Session::addMessageAfterRedirect('Configuración de GLPI AssistIA actualizada.', true, INFO);
    Html::back();
}

$cfg = Config::getConfig();

Html::header('Configuración GLPI AssistIA', $_SERVER['REQUEST_URI'], 'config', 'plugins');

echo "<div class='card p-4' style='max-width: 760px; margin: auto;'>";
echo "<h3 class='mb-3'>Configuración de Ollama Local — GLPI AssistIA</h3>";
echo "<form method='post' action='" . htmlspecialchars($_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8') . "'>";
echo Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken()]);

echo "<div class='mb-3'>";
echo "<label class='form-label'><strong>URL de Ollama:</strong></label>";
echo "<input type='text' name='ollama_url' class='form-control' required value='" . htmlspecialchars((string)($cfg['ollama_url'] ?? 'http://127.0.0.1:11434'), ENT_QUOTES, 'UTF-8') . "'>";
echo "</div>";

echo "<div class='mb-3'>";
echo "<label class='form-label'><strong>Modelo local en Ollama:</strong></label>";
echo "<input type='text' name='ollama_model' class='form-control' required value='" . htmlspecialchars((string)($cfg['ollama_model'] ?? 'qwen2.5:7b'), ENT_QUOTES, 'UTF-8') . "'>";
echo "</div>";

echo "<div class='mb-3'>";
echo "<label class='form-label'><strong>Prompt del sistema:</strong></label>";
echo "<textarea name='system_prompt' class='form-control' rows='4'>" . htmlspecialchars((string)($cfg['system_prompt'] ?? ''), ENT_QUOTES, 'UTF-8') . "</textarea>";
echo "</div>";

echo "<button type='submit' name='update_assistia' class='btn btn-primary'><i class='ti ti-device-floppy me-1'></i>Guardar Configuración</button>";
echo "</form>";
echo "</div>";

Html::footer();
