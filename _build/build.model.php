<?php

if (!defined('MODX_BASE_PATH')) {
    require 'build.config.php';
}

/* define sources */
$root = dirname(dirname(__FILE__)) . '/';
$sources = array(
    'root' => $root,
    'build' => $root . '_build/',
    'source_core' => $root . 'core/components/' . PKG_NAME_LOWER,
    'model' => $root . 'core/components/' . PKG_NAME_LOWER . '/model/',
    'schema' => $root . 'core/components/' . PKG_NAME_LOWER . '/model/schema/',
    'xml' => $root . 'core/components/' . PKG_NAME_LOWER . '/model/schema/' . PKG_NAME_LOWER . '.mysql.schema.xml',
);
unset($root);

$build = require $sources['build'] . 'includes/bootstrap.php';
/** @var object $modx */
$modx = $build['modx'];
$modxMajor = (int)$build['major'];

require $sources['build'] . '/includes/functions.php';

if ($modxMajor < 3) {
    $modx->loadClass('transport.modPackageBuilder', '', false, true);
}

if (!defined('XPDO_CLI_MODE') || !XPDO_CLI_MODE) {
    echo '<pre>';
}

/** @var xPDOManager $manager */
$manager = $modx->getManager();
/** @var xPDOGenerator $generator */
$generator = $manager->getGenerator();

// Remove old model
rrmdir($sources['model'] . PKG_NAME_LOWER . '/mysql');

// Generate a new one
$generator->parseSchema($sources['xml'], $sources['model']);

$modx->log(modX::LOG_LEVEL_INFO, 'Model generated.');
if (!defined('XPDO_CLI_MODE') || !XPDO_CLI_MODE) {
    echo '</pre>';
}
