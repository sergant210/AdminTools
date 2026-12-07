<?php
/**
 * Get list of edited elements
 */
class EditedElementGetListProcessor extends \AdminTools\Compat\modObjectGetListProcessor {
    public $objectType = 'modManagerLog';
	public $classKey = 'modManagerLog';
    public $languageTopics = array('modmanagerlog:default');
    public $defaultSortField = 'modManagerLog.occurred';
    public $defaultSortDirection = 'DESC';
    //public $permission = 'view';

    /**
     * @return mixed
     */
    public function initialize() {
        $access = admintools_processor_access($this, 'elements_log', array('element_tree'));
        if ($access !== true) {
            return $access;
        }

        $this->classKey = admintools_class($this->classKey);
        return parent::initialize();
    }

    public function prepareQueryBeforeCount($c) {
        if (method_exists($c, 'setClassAlias')) {
            $c->setClassAlias('modManagerLog');
        }
        $log = admintools_class('modManagerLog');
        $c->select($this->modx->getSelectColumns($log, 'modManagerLog', '', array('action'), true));
//        $c->select($this->modx->getSelectColumns($log, $log));
        $c->select(array('User.username','Template.templatename','Chunk.name as chunkname','Snippet.name as snippetname','Plugin.name as pluginname','TV.name as tvname'));
        $c->innerJoin(admintools_class('modUser'), 'User');
        $c->leftJoin(admintools_class('modTemplate'), 'Template', '`modManagerLog`.item = `Template`.`id` AND ' . $this->classKeyInSql('modTemplate'));
        $c->leftJoin(admintools_class('modChunk'), 'Chunk', '`modManagerLog`.item = `Chunk`.`id` AND ' . $this->classKeyInSql('modChunk'));
        $c->leftJoin(admintools_class('modSnippet'), 'Snippet', '`modManagerLog`.item = `Snippet`.`id` AND ' . $this->classKeyInSql('modSnippet'));
        $c->leftJoin(admintools_class('modPlugin'), 'Plugin', '`modManagerLog`.item = `Plugin`.`id` AND ' . $this->classKeyInSql('modPlugin'));
        $c->leftJoin(admintools_class('modTemplateVar'), 'TV', '`modManagerLog`.item = `TV`.`id` AND ' . $this->classKeyInSql('modTemplateVar'));
        $query = trim($this->getProperty('query'));
        if ($query) {
            $c->where(
                '(Template.templatename LIKE "%'.$query.'%" OR Chunk.name LIKE "%'.$query.'%" OR Snippet.name LIKE "%'.$query.'%" OR Plugin.name LIKE "%'.$query.'%" OR TV.name LIKE "%'.$query.'%")'
            );
        } else {
            $c->where(
                '(modManagerLog.action LIKE "template_%" OR modManagerLog.action LIKE "chunk_%" OR modManagerLog.action LIKE "snippet_%" OR modManagerLog.action LIKE "plugin_%" OR modManagerLog.action LIKE "tv_%")'
            );
        }
        $user = intval($this->getProperty('user'));
        if ($user) {
            $c->andCondition(array('modManagerLog.user' => $user));
        }
        $dateStart = trim($this->getProperty('datestart'));
        if ($dateStart) {
            $dateStart = date('Y-m-d',strtotime($dateStart));
            $c->andCondition(array('modManagerLog.occurred:>=' => $dateStart));
        }
        $dateEnd = trim($this->getProperty('dateend'));
        if ($dateEnd) {
            $dateEnd = date('Y-m-d 23:59:59',strtotime($dateEnd));
            $c->andCondition(array('modManagerLog.occurred:<=' => $dateEnd));
        }

        return $c;
    }

    /**
     * @param string $class
     * @return string
     */
    protected function classKeyInSql($class)
    {
        $keys = array_map(array($this->modx, 'quote'), admintools_class_keys($class));
        return '`modManagerLog`.`classKey` IN (' . implode(',', $keys) . ')';
    }

    /**
     * @param xPDOObject $object
     *
     * @return array
     */
    public function prepareRow($object) {
        $array = $object->toArray();
        $classKey = $array['classKey'];
        if (in_array($classKey, admintools_class_keys('modTemplate'), true)) {
            $classKey = 'modTemplate';
        } elseif (in_array($classKey, admintools_class_keys('modChunk'), true)) {
            $classKey = 'modChunk';
        } elseif (in_array($classKey, admintools_class_keys('modSnippet'), true)) {
            $classKey = 'modSnippet';
        } elseif (in_array($classKey, admintools_class_keys('modPlugin'), true)) {
            $classKey = 'modPlugin';
        } elseif (in_array($classKey, admintools_class_keys('modTemplateVar'), true)) {
            $classKey = 'modTemplateVar';
        }
        $array['classKey'] = $classKey;
        $array['key'] = $array['classKey'].'-'.$array['item'];
        switch ($array['classKey']) {
            case 'modTemplate':
                $array['name'] = '<a href="index.php?a=element/template/update&id='. $array['item'] . '">' . $array['templatename'] . '</a>';
                break;
            case 'modChunk':
                $array['name'] = '<a href="index.php?a=element/chunk/update&id='. $array['item'] . '">' . $array['chunkname'] . '</a>';
                break;
            case 'modSnippet':
                $array['name'] = '<a href="index.php?a=element/snippet/update&id='. $array['item'] . '">' . $array['snippetname'] . '</a>';
                break;
            case 'modPlugin':
                $array['name'] = '<a href="index.php?a=element/plugin/update&id='. $array['item'] . '">' . $array['pluginname'] . '</a>';
                break;
            case 'modTemplateVar':
                $array['name'] = '<a href="index.php?a=element/tv/update&id='. $array['item'] . '">' . $array['tvname'] . '</a>';
                break;
        }
        if (!isset($array['name'])) $array['name'] = '('.$this->modx->lexicon('deleted').')';

        unset($array['templatename'],$array['chunkname'],$array['snippetname'],$array['pluginname'],$array['id']);
        $array['actions'][] = array(
            'cls' => '',
            'icon' => 'icon icon-pencil-square-o ',
            'title' => $this->modx->lexicon('admintools_open'),
            //'multiple' => $this->modx->lexicon('fullcalendar_items_update'),
            'action' => 'openElement',
            'button' => true,
            'menu' => true,
        );

        return $array;
    }
}
return 'EditedElementGetListProcessor';