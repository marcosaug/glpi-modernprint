<?php

declare(strict_types=1);

define('PLUGIN_MODERNPRINT_VERSION', '1.2.0');
define('PLUGIN_MODERNPRINT_MIN_GLPI', '10.0.0');

function plugin_init_modernprint(): void {
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['modernprint'] = true;

    if (Session::getLoginUserID()) {
        Plugin::registerClass('PluginModernprintPrint', [
            'addtabon' => ['Ticket']
        ]);
    }
}

function plugin_version_modernprint(): array {
    return [
        'name'           => __('Modern Print', 'modernprint'),
        'version'        => PLUGIN_MODERNPRINT_VERSION,
        'author'         => 'Equipe Interna TI',
        'license'        => 'GPLv2+',
        'homepage'       => '',
        'requirements'   => [
            'glpi' => [
                'min' => PLUGIN_MODERNPRINT_MIN_GLPI,
            ]
        ]
    ];
}

function plugin_modernprint_check_prerequisites(): bool {
    return true;
}

function plugin_modernprint_check_config(): bool {
    return true;
}

