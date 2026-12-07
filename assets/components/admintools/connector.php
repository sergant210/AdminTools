<?php
/**
 * AdminTools connector
 */

$bootstrapReady = defined('MODX_CORE_PATH') && MODX_CORE_PATH !== ''
    && defined('MODX_CONFIG_KEY') && MODX_CONFIG_KEY !== ''
    && defined('MODX_CONNECTORS_PATH') && MODX_CONNECTORS_PATH !== ''
    && is_file(MODX_CORE_PATH . 'config/' . MODX_CONFIG_KEY . '.inc.php')
    && is_file(MODX_CONNECTORS_PATH . 'index.php');

if (!$bootstrapReady) {
    $coreConfig = '';
    $dir = __DIR__;
    for ($i = 0; $i < 10; $i++) {
        $candidate = $dir . '/config.core.php';
        if (is_file($candidate)) {
            $coreConfig = $candidate;
            break;
        }
        $parent = dirname($dir);
        if ($parent === $dir) {
            break;
        }
        $dir = $parent;
    }

    if ($coreConfig === '') {
        header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . ' 500 Internal Server Error');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'success' => false,
            'message' => 'AdminTools connector error: config.core.php was not found.',
            'code' => 500,
        ));
        exit;
    }

    if (!is_readable($coreConfig)) {
        header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . ' 500 Internal Server Error');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'success' => false,
            'message' => 'AdminTools connector error: config.core.php is not readable.',
            'code' => 500,
        ));
        exit;
    }

    require_once $coreConfig;
}

if (!defined('MODX_CORE_PATH') || MODX_CORE_PATH === '' || !defined('MODX_CONFIG_KEY') || MODX_CONFIG_KEY === '') {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . ' 500 Internal Server Error');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array(
        'success' => false,
        'message' => 'AdminTools connector error: MODX_CORE_PATH/MODX_CONFIG_KEY is not defined after loading config.core.php.',
        'code' => 500,
    ));
    exit;
}

$configInc = MODX_CORE_PATH . 'config/' . MODX_CONFIG_KEY . '.inc.php';
if (!is_file($configInc)) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . ' 500 Internal Server Error');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array(
        'success' => false,
        'message' => 'AdminTools connector error: MODX config file was not found.',
        'code' => 500,
    ));
    exit;
}
require_once $configInc;

if (!defined('MODX_CONNECTORS_PATH') || MODX_CONNECTORS_PATH === '' || !is_file(MODX_CONNECTORS_PATH . 'index.php')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . ' 500 Internal Server Error');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array(
        'success' => false,
        'message' => 'AdminTools connector error: MODX connectors bootstrap was not found.',
        'code' => 500,
    ));
    exit;
}

require_once MODX_CONNECTORS_PATH . 'index.php';

/** @var object|null $modx */
if (!isset($modx) || !is_object($modx) || !method_exists($modx, 'getOption')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . ' 500 Internal Server Error');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array(
        'success' => false,
        'message' => 'AdminTools connector error: MODX was not initialized.',
        'code' => 500,
    ));
    exit;
}

$hasMgrSession = $modx->user && method_exists($modx->user, 'hasSessionContext') && $modx->user->hasSessionContext('mgr');
if (!$hasMgrSession) {
    if (method_exists($modx, 'lexicon')) {
        $modx->lexicon->load('core:default');
    }
    $message = method_exists($modx, 'lexicon') ? $modx->lexicon('access_denied') : 'Access denied';
    if (!is_string($message) || $message === '' || $message === 'access_denied') {
        $message = 'Access denied';
    }
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . ' 403 Forbidden');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array(
        'success' => false,
        'message' => $message,
        'code' => 403,
    ));
    exit;
}

$corePath = $modx->getOption('admintools_core_path', null, $modx->getOption('core_path') . 'components/admintools/');
require_once $corePath . 'services/compat.php';

/** @var AdminTools $AdminTools */
$AdminTools = $modx->getService('admintools', 'AdminTools', $corePath . 'services/');
$modx->lexicon->load('admintools:default');

if (!is_object($AdminTools) || !method_exists($AdminTools, 'getOptions')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . ' 500 Internal Server Error');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array(
        'success' => false,
        'message' => 'AdminTools connector error: service could not be loaded.',
        'code' => 500,
    ));
    exit;
}

// handle request
$path = $modx->getOption('processorsPath', $AdminTools->getOptions(), $corePath . 'processors/');
$modx->request->handleRequest(array(
    'processors_path' => $path,
    'location' => '',
));
