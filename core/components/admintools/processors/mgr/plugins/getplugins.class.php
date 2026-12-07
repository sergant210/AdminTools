<?php
/**
 * Get plugins
 */
class adminToolsPluginGetListProcessor extends \AdminTools\Compat\modObjectGetListProcessor {
    public $objectType = 'admintools_plugin';
    public $classKey = 'modPlugin';
//    public $languageTopics = array('admintools:default');
    public $defaultSortField = 'name';
    public $defaultSortDirection = 'ASC';
    public $permission = 'edit_plugin';

    /**
     * @param xPDOQuery $c
     *
     * @return xPDOQuery
     */
    public function initialize() {
        $access = admintools_processor_access($this, 'plugins_events', array());
        if ($access !== true) {
            return $access;
        }

        $this->classKey = admintools_class($this->classKey);
        return parent::initialize();
    }

    public function prepareQueryBeforeCount($c) {
        $query = trim($this->getProperty('query'));
        if ($query) {
            $c->where(array(
                'name:LIKE' => "%{$query}%",
            ));
        }

        return $c;
    }
}
return 'adminToolsPluginGetListProcessor';