<?php
/**
 * Bootstrap MODX for build scripts (MODX 2.x / 3.x).
 *
 * Expects MODX_CORE_PATH to be defined (load build.config.php first).
 *
 * @return array{modx:object, major:int, xPDOTransport:string, modPackageBuilder:string, xPDO:string}
 */

if (!defined('MODX_CORE_PATH')) {
    throw new RuntimeException('MODX_CORE_PATH is not defined. Load build.config.php first.');
}

$modx3Autoload = MODX_CORE_PATH . 'vendor/autoload.php';
$modx2Class = MODX_CORE_PATH . 'model/modx/modx.class.php';

// Reuse existing initialized MODX instance when bootstrap is included more than once.
if (isset($modx) && is_object($modx)) {
    if (class_exists('\\MODX\\Revolution\\modX') && $modx instanceof \MODX\Revolution\modX) {
        $modxMajor = 3;
    } elseif (class_exists('modX') && $modx instanceof modX) {
        $modxMajor = 2;
    } else {
        $modxMajor = defined('MODX_REVOLUTION_VERSION') ? 3 : 2;
    }
} else {
    $modxMajor = null;
    $modx = null;

    if (is_file($modx3Autoload)) {
        require_once $modx3Autoload;
    }

    if (class_exists('\\MODX\\Revolution\\modX')) {
        $modxMajor = 3;
        if (!class_exists('modX')) {
            class_alias('\\MODX\\Revolution\\modX', 'modX');
        }
        if (!class_exists('xPDO') && class_exists('\\xPDO\\xPDO')) {
            class_alias('\\xPDO\\xPDO', 'xPDO');
        }
        if (!class_exists('xPDOTransport') && class_exists('\\xPDO\\Transport\\xPDOTransport')) {
            class_alias('\\xPDO\\Transport\\xPDOTransport', 'xPDOTransport');
        }
        if (!class_exists('modPackageBuilder') && class_exists('\\MODX\\Revolution\\Transport\\modPackageBuilder')) {
            class_alias('\\MODX\\Revolution\\Transport\\modPackageBuilder', 'modPackageBuilder');
        }
        $modx = new \MODX\Revolution\modX();
    } elseif (is_file($modx2Class)) {
        require_once $modx2Class;
        if (!class_exists('modX')) {
            throw new RuntimeException('modX class not found after loading MODX 2 bootstrap.');
        }
        $modxMajor = 2;
        $modx = new modX();
    } else {
        throw new RuntimeException('Cannot bootstrap MODX: neither MODX 3 autoload nor MODX 2 modx.class.php found.');
    }

    $modx->initialize('mgr');

    if ($modxMajor === 3) {
        $modx->getService('error', 'MODX\\Revolution\\Error\\modError');
        if (class_exists('\\xPDO\\xPDO')) {
            $modx->setLogLevel(\xPDO\xPDO::LOG_LEVEL_INFO);
        }
    } else {
        $modx->getService('error', 'error.modError');
        $modx->setLogLevel(modX::LOG_LEVEL_INFO);
    }
    $modx->setLogTarget('ECHO');
}

return [
    'modx' => $modx,
    'major' => $modxMajor,
    'xPDO' => class_exists('\\xPDO\\xPDO') ? '\\xPDO\\xPDO' : 'xPDO',
    'xPDOTransport' => class_exists('\\xPDO\\Transport\\xPDOTransport') ? '\\xPDO\\Transport\\xPDOTransport' : 'xPDOTransport',
    'modPackageBuilder' => class_exists('\\MODX\\Revolution\\Transport\\modPackageBuilder') ? '\\MODX\\Revolution\\Transport\\modPackageBuilder' : 'modPackageBuilder',
];
