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

if (!function_exists('admintools_modx3')) {
    function admintools_modx3()
    {
        return class_exists('MODX\\Revolution\\modX');
    }
}

if (!function_exists('admintools_class')) {
    /**
     * Resolve MODX core class name for MODX 2/3.
     *
     * @param string $class
     * @return string
     */
    function admintools_class($class)
    {
        static $map = array(
            'modUser' => 'MODX\\Revolution\\modUser',
            'modUserProfile' => 'MODX\\Revolution\\modUserProfile',
            'modUserGroup' => 'MODX\\Revolution\\modUserGroup',
            'modUserGroupMember' => 'MODX\\Revolution\\modUserGroupMember',
            'modUserGroupRole' => 'MODX\\Revolution\\modUserGroupRole',
            'modUserMessage' => 'MODX\\Revolution\\modUserMessage',
            'modUserSetting' => 'MODX\\Revolution\\modUserSetting',
            'modResource' => 'MODX\\Revolution\\modResource',
            'modTemplate' => 'MODX\\Revolution\\modTemplate',
            'modTemplateVar' => 'MODX\\Revolution\\modTemplateVar',
            'modChunk' => 'MODX\\Revolution\\modChunk',
            'modSnippet' => 'MODX\\Revolution\\modSnippet',
            'modPlugin' => 'MODX\\Revolution\\modPlugin',
            'modCategory' => 'MODX\\Revolution\\modCategory',
            'modContext' => 'MODX\\Revolution\\modContext',
            'modManagerLog' => 'MODX\\Revolution\\modManagerLog',
            'modEvent' => 'MODX\\Revolution\\modEvent',
            'modPluginEvent' => 'MODX\\Revolution\\modPluginEvent',
            'modElementPropertySet' => 'MODX\\Revolution\\modElementPropertySet',
            'modPropertySet' => 'MODX\\Revolution\\modPropertySet',
            'modSystemSetting' => 'MODX\\Revolution\\modSystemSetting',
            'modNamespace' => 'MODX\\Revolution\\modNamespace',
        );
        if (!admintools_modx3()) {
            return $class;
        }
        return isset($map[$class]) ? $map[$class] : $class;
    }
}

if (!function_exists('admintools_class_keys')) {
    /**
     * Return class key candidates for MODX 2/3 comparisons.
     *
     * @param string $class
     * @return array
     */
    function admintools_class_keys($class)
    {
        $resolved = admintools_class($class);
        return array_values(array_unique(array($class, $resolved)));
    }
}

if (!function_exists('admintools_query')) {
    /**
     * Create xPDO query with stable short alias for MODX 2/3.
     *
     * @param object $modx
     * @param string $class
     * @param mixed $criteria
     * @return object
     */
    function admintools_query($modx, $class, $criteria = null)
    {
        $resolved = admintools_class($class);
        $query = $modx->newQuery($resolved, $criteria);
        if ($query && $resolved !== $class) {
            if (method_exists($query, 'setClassAlias')) {
                $query->setClassAlias($class);
            } elseif (property_exists($query, 'alias')) {
                $query->alias = $class;
            }
        }
        return $query;
    }
}

if (!function_exists('admintools_service')) {
    /**
     * Load (or reuse) the AdminTools service.
     *
     * @param object $modx
     * @return AdminTools|null
     */
    function admintools_service($modx)
    {
        if (!is_object($modx)) {
            return null;
        }
        $path = $modx->getOption('admintools_core_path', null, $modx->getOption('core_path') . 'components/admintools/') . 'services/';
        $service = $modx->getService('admintools', 'AdminTools', $path, array());
        return $service instanceof AdminTools ? $service : null;
    }
}

if (!function_exists('admintools_processor_access')) {
    /**
     * Check feature flag and permission for an AdminTools processor.
     *
     * Returns true when access is allowed, otherwise a failure message.
     *
     * @param object $processor
     * @param string $feature
     * @param array $permissions
     * @return bool|string
     */
    function admintools_processor_access($processor, $feature = '', $permissions = array())
    {
        if (!isset($processor->modx) || !is_object($processor->modx)) {
            return true;
        }
        $service = admintools_service($processor->modx);
        if (!$service) {
            return $processor->modx->lexicon('permission_denied');
        }
        return $service->checkProcessorAccess($processor, $feature, $permissions);
    }
}


if (!function_exists('admintools_mail_service_class')) {
    /**
     * Resolve the mail service class name for MODX 2/3.
     *
     * @return string
     */
    function admintools_mail_service_class()
    {
        if (class_exists('MODX\\Revolution\\Mail\\modPHPMailer')) {
            return 'MODX\\Revolution\\Mail\\modPHPMailer';
        }
        return 'mail.modPHPMailer';
    }
}

if (!function_exists('admintools_modmail_class')) {
    /**
     * Resolve the modMail constants holder for MODX 2/3.
     *
     * @return string
     */
    function admintools_modmail_class()
    {
        if (class_exists('MODX\\Revolution\\Mail\\modMail')) {
            return 'MODX\\Revolution\\Mail\\modMail';
        }
        return 'modMail';
    }
}
