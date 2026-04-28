<?php

define('PLUGIN_LICENCEITEMS_VERSION', '1.1.12');

function plugin_version_licenceitems() {
    return [
        'name'           => 'Licence Items',
        'version'        => PLUGIN_LICENCEITEMS_VERSION,
        'author'         => 'OpenAI',
        'license'        => 'GPLv2+',
        'homepage'       => '',
        'requirements'   => [
            'glpi' => [
                'min' => '11.0.0',
                'max' => '11.99.99'
            ]
        ]
    ];
}

function plugin_init_licenceitems() {
    global $PLUGIN_HOOKS;

    Plugin::registerClass(
        PluginLicenceitemsSoftware::class,
        [
            'addtabon' => ['Software']
        ]
    );

    $PLUGIN_HOOKS['csrf_compliant']['licenceitems'] = true;
}

function plugin_licenceitems_check_prerequisites() {
    return true;
}

function plugin_licenceitems_check_config($verbose = false) {
    return true;
}

function plugin_licenceitems_install() {
    return true;
}

function plugin_licenceitems_uninstall() {
    return true;
}
