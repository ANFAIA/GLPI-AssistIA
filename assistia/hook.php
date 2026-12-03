<?php

function plugin_assistia_install(): bool
{
    Config::setConfigurationValues('plugin:assistia', [
        'ollama_url'    => 'http://127.0.0.1:11434',
        'ollama_model'  => 'qwen2.5:7b',
        'system_prompt' => 'Eres un ingeniero experto de soporte técnico TI (Mesa de Ayuda). Analiza el ticket de GLPI y redacta un diagnóstico claro, pasos de solución y una respuesta profesional para el usuario en español.'
    ]);

    return true;
}

function plugin_assistia_uninstall(): bool
{
    $config = new Config();
    $config->deleteByCriteria(['context' => 'plugin:assistia']);

    return true;
}
