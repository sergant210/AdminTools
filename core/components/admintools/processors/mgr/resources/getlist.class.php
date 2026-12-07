<?php
/**
 * Get all resources of the specified template
 */
class templatesResourcesGetListProcessor extends \AdminTools\Compat\modObjectGetListProcessor {
    public $objectType = 'modResource';
	public $classKey = 'modResource';
    public $languageTopics = array('admintools:default');
    public $defaultSortField = 'id';
    public $defaultSortDirection = 'ASC';
    //public $permission = 'view';

    /**
     * @return mixed
     */
    public function initialize() {
        $access = admintools_processor_access($this, 'template_resource_relationship', array('view_template'));
        if ($access !== true) {
            return $access;
        }

        $this->classKey = admintools_class($this->classKey);
        return parent::initialize();
    }

    public function prepareQueryBeforeCount($c) {
        $tid = $this->getProperty('tid');
        if ($tid) {
            $c->where(array(
                'template' => $tid,
            ));
        }

        return $c;
    }

    /**
     * @param xPDOObject $object
     *
     * @return array
     */
    public function prepareRow($object) {
        $array = $object->toArray();
        $array['pagetitle'] = '<a href="index.php?a=resource/update&id='. $array['id'] . '">' . $array['pagetitle'] . '</a>';

        return $array;
    }
}
return 'templatesResourcesGetListProcessor';