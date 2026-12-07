<?php
/**
 * Creates a plugin
 *
 * @param string $name The name of the plugin
 * @param string $plugincode The code of the plugin.
 * @param string $description (optional) A description of the plugin.
 * @param integer $category (optional) The category for the plugin. Defaults to
 * no category.
 * @param boolean $locked (optional) If true, can only be accessed by
 * administrators. Defaults to false.
 * @param boolean $disabled (optional) If true, the plugin does not execute.
 * @param string $events (optional) A JSON array of system events to associate
 * this plugin with.
 *
 * @package admintools
 */

if (!class_exists('AdminToolsPluginCreateProcessorBase', false)) {
    if (class_exists(\MODX\Revolution\Processors\Element\Create::class)) {
        class_alias(\MODX\Revolution\Processors\Element\Create::class, 'AdminToolsPluginCreateProcessorBase');
    } elseif (class_exists('modElementCreateProcessor')) {
        class_alias('modElementCreateProcessor', 'AdminToolsPluginCreateProcessorBase');
    } else {
        $legacyCreateProcessor = defined('MODX_PROCESSORS_PATH')
            ? MODX_PROCESSORS_PATH . 'element/create.class.php'
            : null;
        if ($legacyCreateProcessor && is_file($legacyCreateProcessor)) {
            require_once $legacyCreateProcessor;
        }
        if (class_exists('modElementCreateProcessor')) {
            class_alias('modElementCreateProcessor', 'AdminToolsPluginCreateProcessorBase');
        } else {
            throw new RuntimeException('AdminTools: compatible element create processor base class not found');
        }
    }
}

class adminToolsPluginCreateProcessor extends AdminToolsPluginCreateProcessorBase {
    public $classKey = 'modPlugin';
    public $languageTopics = array('plugin','category','element');
    public $permission = 'new_plugin';
    public $objectType = 'plugin';
    public $beforeSaveEvent = 'OnBeforePluginFormSave';
    public $afterSaveEvent = 'OnPluginFormSave';

    public function initialize() {
        $access = admintools_processor_access($this, 'plugins_events', array());
        if ($access !== true) {
            return $access;
        }

        $this->classKey = admintools_class($this->classKey);
        if (class_exists(\MODX\Revolution\modPlugin::class)) {
            $this->classKey = \MODX\Revolution\modPlugin::class;
        }
        return parent::initialize();
    }

    public function afterSave() {
        $this->saveEvents();
        return parent::afterSave();
    }

    /**
     * Save system events
     * 
     * @return void
     */
    public function saveEvents() {
        $events = $this->getProperty('events', null);
        if (!empty($events)) {
            $events = is_array($events) ? $events : $this->modx->fromJSON($events);
            $processor = class_exists(\MODX\Revolution\Processors\Element\Plugin\Event\Update::class)
                ? \MODX\Revolution\Processors\Element\Plugin\Event\Update::class
                : 'element/plugin/event/update';
            foreach ($events as $event) {
                $eventName = is_array($event) ? ($event['name'] ?? $event['event'] ?? null) : $event;
                if (empty($eventName)) {
                    continue;
                }
                $properties = array(
                    'plugin' => $this->object->get('id'),
                    'event' => $eventName,
                    'enabled' => isset($event['enabled']) ? (bool)$event['enabled'] : true,
                );
                if (is_array($event)) {
                    if (isset($event['priority'])) {
                        $properties['priority'] = (int)$event['priority'];
                    }
                    if (isset($event['propertyset'])) {
                        $properties['propertyset'] = (int)$event['propertyset'];
                    }
                }
                /** @var modProcessorResponse $response */
                $response = $this->modx->runProcessor($processor, $properties);
                if ($response->isError()) {
                    $this->modx->log($this->modx::LOG_LEVEL_ERROR, $response->getMessage() . print_r($properties, true));
                }
            }
        }
    }
}

return 'adminToolsPluginCreateProcessor';
