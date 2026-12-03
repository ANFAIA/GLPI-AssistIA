<?php
include_once __DIR__ . "/hook.php";

define('PLUGIN_ASSISTIA_VERSION', '2.2.0');
define('PLUGIN_ASSISTIA_MIN_GLPI', '11.0.0');
define('PLUGIN_ASSISTIA_MAX_GLPI', '12.99.99');

use Glpi\Plugin\Hooks;
use GlpiPlugin\Assistia\TicketTab;

function plugin_init_assistia(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS[Hooks::CSRF_COMPLIANT]['assistia'] = true;

    if (Session::getLoginUserID()) {
        if (Session::haveRight('config', UPDATE)) {
            $PLUGIN_HOOKS[Hooks::CONFIG_PAGE]['assistia'] = 'front/config.form.php';
        }

        Plugin::registerClass(TicketTab::class, [
            'addtabon' => [Ticket::class]
        ]);
    }
}

function plugin_version_assistia(): array
{
    return [
        'name'         => 'GLPI AssistIA (Ollama Local)',
        'version'      => PLUGIN_ASSISTIA_VERSION,
        'author'       => 'Walter Jesús Rodríguez Cervantes',
        'license'      => 'GPLv2+',
        'homepage'     => 'http://localhost',
        'requirements' => [
            'glpi' => [
                'min' => PLUGIN_ASSISTIA_MIN_GLPI,
                'max' => PLUGIN_ASSISTIA_MAX_GLPI,
            ],
            'php' => [
                'min' => '8.2.0',
            ]
        ]
    ];
}

function plugin_assistia_check_prerequisites(): bool
{
    if (!extension_loaded('curl') || !extension_loaded('json')) {
        echo 'Se requieren las extensiones PHP curl y json.';
        return false;
    }
    return true;
}

function plugin_assistia_check_config(bool $verbose = false): bool
{
    return true;
}
