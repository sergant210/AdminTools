<?php
/**
 * Remove element from the last edited list
 * @deprecated Not used
 */
class adminToolsNotesRemoveProcessor extends \AdminTools\Compat\modProcessor {
    /**
     * @return bool|string
     */
    public function initialize()
    {
        $access = admintools_processor_access($this, 'notes', array());
        if ($access !== true) {
            return $access;
        }
        return parent::initialize();
    }

    public $objectType = 'admintools_notes';
    public $classKey = 'adminNotes';
//    public $languageTopics = array('admintools:default');
//    public $permission = 'remove_notes';

    /**
     * @return array|string
     */
    public function process() {
        /*if (!$this->checkPermissions()) {
            return $this->failure($this->modx->lexicon('access_denied'));
        }*/

        $ids = $this->modx->fromJSON($this->getProperty('ids'));
        if (empty($ids)) {
            return $this->failure($this->modx->lexicon('admintools_notes_err_ns'));
        }

        foreach ($ids as $id) {
            /** @var adminNotes $object */
            if (!$object = $this->modx->getObject($this->classKey, $id)) {
                return $this->failure($this->modx->lexicon('admintools_notes_err_nf'));
            }

            $object->remove();
        }

        return $this->success();
    }
}
return 'adminToolsNotesRemoveProcessor';