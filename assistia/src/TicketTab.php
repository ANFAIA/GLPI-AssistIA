<?php

namespace GlpiPlugin\Assistia;

use CommonGLPI;
use Html;
use Plugin;
use Session;
use Ticket;

class TicketTab extends CommonGLPI
{
    public static function getTypeName($nb = 0): string
    {
        return 'Asistente IA';
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0): string
    {
        if ($item instanceof Ticket && !$withtemplate) {
            return self::createTabEntry('Asistente IA (Ollama)', 0, $item::getType(), 'ti ti-robot');
        }
        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0): bool
    {
        if (!($item instanceof Ticket)) {
            return false;
        }

        $ticketId = (int)$item->getID();
        $cfg = Config::getConfig();
        $model = htmlspecialchars((string)($cfg['ollama_model'] ?? 'qwen2.5:7b'), ENT_QUOTES, 'UTF-8');
        $ajaxUrl = ($GLOBALS['CFG_GLPI']['root_doc'] ?? '') . '/plugins/assistia' . '/front/ajax_generate.php';
        $csrfToken = Session::getNewCSRFToken();

        echo "<div class='card p-3'>";
        echo "<h4 class='mb-1'><i class='ti ti-robot me-2'></i>Asistente Técnico Local — Modelo: <code>{$model}</code></h4>";
        echo "<p class='text-muted mb-3'>Analiza asunto, descripción e historial del ticket #{$ticketId} mediante tu instancia local de Ollama.</p>";

        echo "<div class='mb-3'>";
        echo "<label class='form-label'><strong>Instrucción adicional (opcional):</strong></label>";
        echo "<input type='text' id='assistia_extra_prompt' class='form-control' placeholder='Ej. Resume el problema en 3 pasos y redacta respuesta amable al usuario'>";
        echo "</div>";

        echo "<div class='d-flex flex-wrap gap-2 mb-3'>";
        echo "<button type='button' id='btn_assistia_generate' class='btn btn-primary'><i class='ti ti-sparkles me-1'></i>Generar Diagnóstico / Respuesta</button>";
        echo "<button type='button' id='btn_assistia_followup' class='btn btn-success' style='display:none;'><i class='ti ti-message-plus me-1'></i>Guardar como Seguimiento</button>";
        echo "</div>";

        echo "<div id='assistia_status' class='mb-2 text-info fw-bold' style='display:none;'>Consultando Ollama en local, por favor espera...</div>";
        echo "<textarea id='assistia_output' class='form-control' rows='11' placeholder='Aquí aparecerá la respuesta generada por Ollama...'></textarea>";
        echo "</div>";

        echo Html::scriptBlock("
            document.getElementById('btn_assistia_generate').addEventListener('click', async function() {
                const btn = this;
                const status = document.getElementById('assistia_status');
                const output = document.getElementById('assistia_output');
                const btnFollowup = document.getElementById('btn_assistia_followup');
                const extra = document.getElementById('assistia_extra_prompt').value;

                btn.disabled = true;
                status.style.display = 'block';
                btnFollowup.style.display = 'none';
                output.value = '';

                try {
                    const res = await fetch('{$ajaxUrl}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Glpi-Csrf-Token': '{$csrfToken}'
                        },
                        body: JSON.stringify({
                            action: 'generate',
                            tickets_id: {$ticketId},
                            extra_prompt: extra
                        })
                    });
                    const data = await res.json();
                    if (data.success) {
                        output.value = data.reply;
                        btnFollowup.style.display = 'inline-block';
                    } else {
                        output.value = 'Error: ' + (data.error || 'Fallo al consultar Ollama.');
                    }
                } catch (e) {
                    output.value = 'Error de conexión: ' + e.message;
                } finally {
                    btn.disabled = false;
                    status.style.display = 'none';
                }
            });

            document.getElementById('btn_assistia_followup').addEventListener('click', async function() {
                const btn = this;
                const content = document.getElementById('assistia_output').value.trim();
                if (!content) return;

                btn.disabled = true;
                try {
                    const res = await fetch('{$ajaxUrl}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Glpi-Csrf-Token': '{$csrfToken}'
                        },
                        body: JSON.stringify({
                            action: 'add_followup',
                            tickets_id: {$ticketId},
                            content: content
                        })
                    });
                    const data = await res.json();
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert('No se pudo guardar el seguimiento: ' + (data.error || 'Error'));
                        btn.disabled = false;
                    }
                } catch (e) {
                    alert('Error de conexión: ' + e.message);
                    btn.disabled = false;
                }
            });
        ");

        return true;
    }
}
