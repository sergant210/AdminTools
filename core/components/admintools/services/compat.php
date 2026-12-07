<?php
/**
 * MODX 2/3 class compatibility aliases for AdminTools.
 */

if (!defined('ADMINTTOOLS_COMPAT_LOADED')) {
    define('ADMINTTOOLS_COMPAT_LOADED', true);

    $isMODX3 = class_exists('MODX\\Revolution\\modX');

    $aliases = array();
    if ($isMODX3) {
        $aliases = array(
            'AdminTools\\Compat\\modX' => 'MODX\\Revolution\\modX',
            'AdminTools\\Compat\\modProcessor' => 'MODX\\Revolution\\Processors\\Processor',
            'AdminTools\\Compat\\modObjectProcessor' => 'MODX\\Revolution\\Processors\\ModelProcessor',
            'AdminTools\\Compat\\modObjectGetProcessor' => 'MODX\\Revolution\\Processors\\Model\\GetProcessor',
            'AdminTools\\Compat\\modObjectCreateProcessor' => 'MODX\\Revolution\\Processors\\Model\\CreateProcessor',
            'AdminTools\\Compat\\modObjectUpdateProcessor' => 'MODX\\Revolution\\Processors\\Model\\UpdateProcessor',
            'AdminTools\\Compat\\modObjectRemoveProcessor' => 'MODX\\Revolution\\Processors\\Model\\RemoveProcessor',
            'AdminTools\\Compat\\modObjectGetListProcessor' => 'MODX\\Revolution\\Processors\\Model\\GetListProcessor',
            'AdminTools\\Compat\\modExtraManagerController' => 'MODX\\Revolution\\modExtraManagerController',
            'AdminTools\\Compat\\modSystemEvent' => 'MODX\\Revolution\\modSystemEvent',
        );
    } else {
        $aliases = array(
            'AdminTools\\Compat\\modX' => 'modX',
            'AdminTools\\Compat\\modProcessor' => 'modProcessor',
            'AdminTools\\Compat\\modObjectProcessor' => 'modObjectProcessor',
            'AdminTools\\Compat\\modObjectGetProcessor' => 'modObjectGetProcessor',
            'AdminTools\\Compat\\modObjectCreateProcessor' => 'modObjectCreateProcessor',
            'AdminTools\\Compat\\modObjectUpdateProcessor' => 'modObjectUpdateProcessor',
            'AdminTools\\Compat\\modObjectRemoveProcessor' => 'modObjectRemoveProcessor',
            'AdminTools\\Compat\\modObjectGetListProcessor' => 'modObjectGetListProcessor',
            'AdminTools\\Compat\\modExtraManagerController' => 'modExtraManagerController',
            'AdminTools\\Compat\\modSystemEvent' => 'modSystemEvent',
        );
    }

    foreach ($aliases as $alias => $target) {
        if (class_exists($target) && !class_exists($alias)) {
            class_alias($target, $alias);
        }
    }
}
