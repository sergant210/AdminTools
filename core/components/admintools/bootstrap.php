<?php
/**
 * MODX 3 bootstrap for AdminTools package.
 *
 * @var object $modx
 */

if (!isset($modx) || !($modx instanceof \MODX\Revolution\modX)) {
    return;
}

$corePath = $modx->getOption('admintools_core_path', null, $modx->getOption('core_path') . 'components/admintools/');
require_once $corePath . 'services/compat.php';
$loaded = $modx->addPackage('AdminTools\\Model', $corePath . 'src/', null, 'AdminTools\\');
if (!$loaded) {
    $modx->log($modx::LOG_LEVEL_ERROR, '[AdminTools] Could not load MODX 3 model package from bootstrap.');
    return;
}

$aliases = array(
    'adminNotes' => 'AdminTools\\Model\\adminNotes',
    'adminToolsPermissions' => 'AdminTools\\Model\\adminToolsPermissions',
);
foreach ($aliases as $short => $fqcn) {
    if (class_exists($fqcn) && !class_exists($short)) {
        class_alias($fqcn, $short);
    }
}
