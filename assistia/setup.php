<?php

use GlpiPlugin\Assistia\TicketTab;

define('PLUGIN_ASSISTIA_VERSION', '1.3.0');

function plugin_init_assistia(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['assistia'] = true;

    if (Session::getLoginUserID()) {
        if (Session::haveRight('config', UPDATE)) {
            $PLUGIN_HOOKS['config_page']['assistia'] = 'front/config.form.php';
        }

        Plugin::registerClass(TicketTab::class, [
            'addtabon' => [Ticket::class],
        ]);

        $PLUGIN_HOOKS['add_css']['assistia']        = 'css/chat_widget.css';$PLUGIN_HOOKS['add_javascript']['assistia'] = 'js/chat_widget.js';
    }
}

function plugin_version_assistia(): array
{
    return [
        'name'         => 'GLPI AssistIA (Ollama Local)',
        'version'      => PLUGIN_ASSISTIA_VERSION,
        'author'       => 'GLPI AssistIA',
        'license'      => 'GPLv3+',
        'homepage'     => '',
        'requirements' => [
            'glpi' => [
                'min' => '10.0.0',
                'max' => '12.99.99',
            ],
        ],
    ];
}

function plugin_assistia_check_prerequisites(): bool
{
    return true;
}

function plugin_assistia_check_config(): bool
{
    return true;
}
