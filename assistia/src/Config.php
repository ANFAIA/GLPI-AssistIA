<?php

namespace GlpiPlugin\Assistia;

use CommonDBTM;
use Config as GlpiConfig;

class Config extends CommonDBTM
{
    public static function getConfig(): array
    {
        return GlpiConfig::getConfigurationValues('plugin:assistia');
    }

    public static function updateConfig(array $values): void
    {
        $url = trim((string)($values['ollama_url'] ?? 'http://127.0.0.1:11434'));
        $model = trim((string)($values['ollama_model'] ?? 'qwen2.5:7b'));
        $prompt = trim((string)($values['system_prompt'] ?? ''));

        GlpiConfig::setConfigurationValues('plugin:assistia', [
            'ollama_url'    => $url !== '' ? $url : 'http://127.0.0.1:11434',
            'ollama_model'  => $model !== '' ? $model : 'qwen2.5:7b',
            'system_prompt' => $prompt
        ]);
    }
}
