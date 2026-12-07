<?php

/**
 * Remove resource permissions
 */
class resourcePermissionsRemoveProcessor extends \AdminTools\Compat\modObjectProcessor {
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
    public $permission = 'access_permissions';


	/**
	 * @return array|string
	 */
	public function process() {
		$ids = $this->modx->fromJSON($this->getProperty('ids'));
		if (empty($ids)) {
			return $this->failure($this->modx->lexicon('admintools_permissions_err_ns'));
		}

		foreach ($ids as $id) {
			/** @var adminToolsPermissions $object */
			if (!$object = $this->modx->getObject($this->classKey, $id)) {
				return $this->failure($this->modx->lexicon('admintools_permissions_err_nf'));
			}

			$object->remove();
		}

		return $this->success();
	}

}

return 'resourcePermissionsRemoveProcessor';