<?php
/**
 * Cache manager compatibility layer for AdminTools.
 *
 * MODX 2 provides modCacheManager (global). MODX 3 provides namespaced
 * cache manager classes; extend the most specific available base so the
 * refresh() override works on both versions without requiring removed files.
 */

if (!class_exists('atCacheManagerBase', false)) {
    $baseClass = null;

    if (class_exists('\\MODX\\Revolution\\modCacheManager')) {
        $baseClass = '\\MODX\\Revolution\\modCacheManager';
    } elseif (class_exists('modCacheManager')) {
        $baseClass = 'modCacheManager';
    } elseif (class_exists('\\xPDO\\Cache\\xPDOCacheManager')) {
        $baseClass = '\\xPDO\\Cache\\xPDOCacheManager';
    } else {
        $modx2CacheManager = defined('MODX_CORE_PATH')
            ? MODX_CORE_PATH . 'model/modx/modcachemanager.class.php'
            : null;
        if ($modx2CacheManager && is_file($modx2CacheManager)) {
            require_once $modx2CacheManager;
        }
        if (class_exists('modCacheManager')) {
            $baseClass = 'modCacheManager';
        }
    }

    if ($baseClass === null) {
        throw new RuntimeException('AdminTools: compatible cache manager base class not found');
    }

    class_alias($baseClass, 'atCacheManagerBase');
}

if (!class_exists('atCacheManager', false)) {
    class atCacheManager extends atCacheManagerBase
    {
        public function refresh(array $providers = [], array &$results = [])
        {
            $modx = isset($this->modx) ? $this->modx : (isset($this->xpdo) ? $this->xpdo : null);
            if ($modx && $modx->getOption('admintools_clear_only_resource_cache', null, false) && !empty($modx->_clearResourceCache)) {
                $modx->_clearResourceCache = false;
                unset($providers['resource']);
                $modx->cacheManager = null;
                $modx->getCacheManager();
            }

            return parent::refresh($providers, $results);
        }
    }
}
