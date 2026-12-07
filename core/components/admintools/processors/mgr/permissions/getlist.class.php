<?php
/**
 * Get permissions
 */
class ResourcePermissionsGetListProcessor extends \AdminTools\Compat\modObjectGetListProcessor {
    /**
     * @return bool|string
     */
    public function initialize()
    {
        $access = admintools_processor_access($this, 'alternative_permissions', array('access_permissions'));
        if ($access !== true) {
            return $access;
        }
        return parent::initialize();
    }

    public $objectType = 'admintools_permissions';
	public $classKey = 'adminToolsPermissions';
    //public $languageTopics = array('admintools:default');
    public $defaultSortField = 'Permissions.weight';
    public $defaultSortDirection = 'ASC';
    public $permission = 'access_permissions';

    /**
     * @return mixed
     */
    public function prepareQueryBeforeCount($c) {
        $rid = trim($this->getProperty('resource'));
        $c->setClassAlias('Permissions');
        $c->leftJoin(admintools_class('modUserProfile'),'User', 'Permissions.principal = User.internalKey AND Permissions.principal_type = "usr"');
        $c->leftJoin(admintools_class('modUserGroup'),'Group', 'Permissions.principal = Group.id AND Permissions.principal_type = "grp"');
        $c->select('Permissions.*, User.fullname, Group.name as groupname');
        $c->where(array(
            'Permissions.rid' => $rid,
        ));
        $c->sortby('Permissions.weight', 'ASC');
        //$c->sortby('Permissions.priority', 'DESC');

        return $c;
    }
    //TODO Debug
    public function prepareQueryAfterCount($c) {
//        $c->prepare();
//        $this->modx->log($this->modx::LOG_LEVEL_ERROR, $c->toSQL());
        return $c;
    }
    /**
     * @param xPDOObject $object
     *
     * @return array
     */
    public function prepareRow($object) {
        $array = $object->toArray();
        switch ($array['principal_type']) {
            case 'all':
                $array['principal_name'] = $this->modx->lexicon('admintools_permissions_all');
                break;
            case 'gst':
                $array['principal_name'] = $this->modx->lexicon('admintools_permissions_guest');
                break;
            case 'grp':
                $array['principal_name'] = $array['groupname'];
                unset($array['groupname']);
                break;
            case 'usr':
                $array['principal_name'] = $array['fullname'];
                unset($array['fullname']);
                break;
        }
        // Edit note
        $array['actions'][] = array(
            'cls' => '',
            'icon' => 'icon icon-pencil-square-o ',
            'title' => $this->modx->lexicon('admintools_edit'),
            //'multiple' => $this->modx->lexicon('fullcalendar_items_update'),
            'action' => 'updatePermission',
            'button' => true,
            'menu' => true,
        );
        // Remove note
        $array['actions'][] = array(
            'cls' => '',
            'icon' => 'icon icon-trash-o action-red',
            'title' => $this->modx->lexicon('admintools_remove'),
            //'multiple' => $this->modx->lexicon('admintools_notes_remove'),
            'action' => 'removePermission',
            'button' => true,
            'menu' => true,
        );

        return $array;
    }
}
return 'ResourcePermissionsGetListProcessor';