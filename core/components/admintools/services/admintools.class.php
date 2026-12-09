<?php

/**
 * The base class for AdminTools.
 */
class AdminTools
{
    /* @var object $modx */
    public $modx;
    public $initialized = [];
    protected $config = [];

    /**
     * @param object $modx
     * @param array $config
     */
    function __construct($modx, array $config = [])
    {
        $this->modx = $modx;
        $corePath = $this->modx->getOption('admintools_core_path', $config, $this->modx->getOption('core_path') . 'components/admintools/');
        $assetsUrl = $this->modx->getOption('admintools_assets_url', $config, $this->modx->getOption('assets_url') . 'components/admintools/');
        $connectorUrl = $assetsUrl . 'connector.php';
        $this->config = array_merge([
            'assetsUrl' => $assetsUrl,
            'cssUrl' => $assetsUrl . 'css/',
            'jsUrl' => $assetsUrl . 'js/',
            'connectorUrl' => $connectorUrl,
            'corePath' => $corePath,
            'modelPath' => $corePath . 'model/',
            'templatesPath' => $corePath . 'elements/templates/',
            'processorsPath' => $corePath . 'processors/',
        ], $config);
        $this->loadModelPackage();
        $defaults = $this->getFeatureDefaults();
        $this->config = array_merge([
            'unlockCode' => $this->modx->getOption('admintools_unlock_code', null, $defaults['admintools_unlock_code']),
            'lockTimeout' => (int)$this->modx->getOption('admintools_lock_timeout', null, $defaults['admintools_lock_timeout']) * 60 * 1000,
            'show_lockmenu' => (bool)$this->modx->getOption('admintools_show_lockmenu', null, $defaults['admintools_show_lockmenu']),
        ], $this->config);
        $this->modx->lexicon->load('admintools:default');
    }

    /**
     * Load AdminTools model for MODX 2 (xPDO 2) or MODX 3 (xPDO 3).
     */
    protected function loadModelPackage()
    {
        $isMODX3 = class_exists('MODX\\Revolution\\modX');
        if ($isMODX3) {
            $loaded = $this->modx->addPackage('AdminTools\\Model', $this->config['corePath'] . 'src/', null, 'AdminTools\\');
            if ($loaded) {
                $this->registerModelAliases();
                return;
            }
            $this->modx->log($this->modx::LOG_LEVEL_ERROR, '[adminTools] Can\'t load MODX 3 model package.');
            return;
        }

        if (!$this->modx->addPackage('admintools', $this->config['modelPath'])) {
            $this->modx->log($this->modx::LOG_LEVEL_ERROR, '[adminTools] Can\'t load the package.');
        }
    }

    /**
     * Register short class aliases for MODX 3 namespaced model classes.
     */
    protected function registerModelAliases()
    {
        $aliases = array(
            'adminNotes' => 'AdminTools\\Model\\adminNotes',
            'adminToolsPermissions' => 'AdminTools\\Model\\adminToolsPermissions',
        );
        foreach ($aliases as $short => $fqcn) {
            if (class_exists($fqcn) && !class_exists($short)) {
                class_alias($fqcn, $short);
            }
        }
    }

    public function initialize($ctx = 'mgr')
    {
        switch ($ctx) {
            case 'mgr':
                if (empty($this->initialized[$ctx])) {
                    if (!$this->canUseManagerController()) {
                        return false;
                    }
                    $this->modx->controller->addLexiconTopic('admintools:default');
                    $this->modx->controller->addCss($this->config['cssUrl'] . 'mgr/main.css');
                    $theme = (string)$this->getSetting('admintools_theme', 'default');
                    $theme = trim($theme) === 'default' ? '' : trim($theme);
                    if (!empty($theme)) {
                        $themeCssFile = 'mgr/themes/' . $theme . '.css';
                        $this->modx->controller->addCss($this->config['cssUrl'] . $themeCssFile);
                        $theme .= '-theme';
                    }
                    $customCSS = (string)$this->getSetting('admintools_custom_css', '');
                    if ($customCSS !== '') {
                        foreach (explode(',', $customCSS) as $cssFile) {
                            $cssFile = str_replace('{adminToolsCss}', $this->config['cssUrl'] . 'mgr/', trim($cssFile));
                            if ($cssFile !== '' && $this->isSafeCustomAssetUrl($cssFile)) {
                                $this->modx->controller->addCss($cssFile);
                            }
                        }
                    }
                    $this->modx->controller->addJavascript($this->config['jsUrl'] . 'mgr/admintools.js');
                    $pElementTree = $this->modx->hasPermission('element_tree');
                    $isMODX3 = class_exists('MODX\\Revolution\\modX');
                    $hasExtManager = !$isMODX3 || $this->hasManagerExtApi();
                    // favorite elements
                    if ($hasExtManager && $pElementTree && $this->isFeatureEnabled('favorite_elements')) {
                        $this->modx->controller->addLastJavascript($this->config['jsUrl'] . 'mgr/favorites.js');
                        $states = $this->getFromProfile('adminToolsStates');
                        if (empty($states)) {
                            $_SESSION['admintools']['favoriteElements']['states'] = ['template' => false, 'chunk' => false, 'tv' => false, 'plugin' => false, 'snippet' => false];
                            $this->saveToProfile($_SESSION['admintools']['favoriteElements']['states'], 'adminToolsStates');
                        } else {
                            $_SESSION['admintools']['favoriteElements']['states'] = $states;
                        }
                        $elements = $this->getFromProfile('adminToolsElements');
                        if (empty($elements)) {
                            $_SESSION['admintools']['favoriteElements']['elements'] = [
                                'templates' => [],
                                'tvs' => [],
                                'chunks' => [],
                                'plugins' => [],
                                'snippets' => [],
                            ];
                            $this->saveToProfile($_SESSION['admintools']['favoriteElements']['elements'], 'adminToolsElements');
                        } else {
                            $_SESSION['admintools']['favoriteElements']['elements'] = $elements;
                        }
                        $_SESSION['admintools']['favoriteElements']['icon'] = $this->getSetting('admintools_favorites_icon', '') ? 'icon ' . $this->getSetting('admintools_favorites_icon', '') : '';
                    }
                    // system settings
                    if ($hasExtManager && $this->modx->hasPermission('settings') && $this->isFeatureEnabled('remember_system_settings')) {
                        $this->modx->controller->addLastJavascript($this->config['jsUrl'] . 'mgr/systemsettings.js');
                        $settings = $this->getFromProfile('systemSettings');
                        if (empty($settings)) {
                            $_SESSION['admintools']['systemSettings'] = ['namespace' => 'core', 'area' => ''];
                            $this->saveToProfile($_SESSION['admintools']['systemSettings'], 'systemSettings');
                        } else {
                            $_SESSION['admintools']['systemSettings'] = $settings;
                        }
                        if (empty($_SESSION['admintools']['systemSettings']['namespace'])) {
                            $_SESSION['admintools']['systemSettings']['namespace'] = 'core';
                        }
                    }
                    // edited elements log
                    if ($hasExtManager && $pElementTree && $this->isFeatureEnabled('elements_log')) {
                        $this->modx->controller->addLastJavascript($this->config['jsUrl'] . 'mgr/elementlog.js');
                        $this->modx->controller->addLexiconTopic('manager_log');
                    }
                    // admin notes
                    if ($hasExtManager && $this->isFeatureEnabled('notes')) {
                        $this->modx->controller->addLastJavascript($this->config['jsUrl'] . 'mgr/notes.js');
                    }
                    $_css = '';
                    if ($this->getSetting('admintools_hide_component_description', true)) {
                        $_css .= "\t#limenu-components ul.modx-subnav li a span.description {display: none;}\n";
                    }
                    if ($this->getSetting('admintools_animate_menu', true)) {
                        $_css .= "\t#modx-navbar ul.modx-subnav,  #modx-navbar ul.modx-subsubnav {transition: all .2s ease-in .2s;} \n";
                        $_css .= "\t#modx-navbar ul.modx-subsubnav {display:block !important;opacity: 0; visibility: hidden;} \n";
                        $_css .= "\t#modx-navbar ul.modx-subnav li:hover ul.modx-subsubnav {opacity: 1; visibility: visible;} \n";
                    }
                    if ($_css) {
                        $this->modx->controller->addHtml("<style type=\"text/css\">\n" . $_css . "</style>");
                    }
                    // Plugins
                    if ($hasExtManager && $pElementTree && $this->isFeatureEnabled('plugins_events')) {
                        $this->modx->controller->addLastJavascript($this->config['jsUrl'] . 'mgr/plugins.js');
                    }
                    $region = $this->getSetting('admintools_modx_tree_position', 'left') === 'right' ? 'east' : 'west';
                    if ($region === 'east' && $hasExtManager && isset($this->modx->smarty) && is_object($this->modx->smarty) && method_exists($this->modx->smarty, 'get_template_vars') && method_exists($this->modx->smarty, 'assign')) {
                        $scripts = "<script>let sideBarRegion = 'east'</script>\n";
                        $scripts .= (string)$this->modx->smarty->get_template_vars('maincssjs');
                        $layout_src = $this->getOption('jsUrl') . 'mgr/core/modx.layout.js';
                        $scripts .= '<script src="' . htmlspecialchars($layout_src, ENT_QUOTES, 'UTF-8') . '"></script>';
                        $this->modx->smarty->assign('maincssjs', $scripts);
                    }
                    $messageNumber = $this->getSetting('admintools_messages', true)
                        ? $this->modx->getCount(admintools_class('modUserMessage'), ['recipient' => $this->modx->user->id, 'read' => 0])
                        : -1;
                    $_SESSION['admintools']['locked'] = isset($_SESSION['admintools']['locked']) ? $_SESSION['admintools']['locked'] : false;
                    $_SESSION['admintools']['config'] = [
                        'connector_url' => $this->config['assetsUrl'] . 'connector.php',
                        'theme' => $theme,
                        'region' => $region,
                        'lock_timeout' => (int)$this->config['lockTimeout'],
                        'show_lockmenu' => (bool)$this->config['show_lockmenu'],
                        'messages' => (int)$messageNumber,
                    ];
                    $scripts = "<script>\n";
                    $scripts .= "\tlet adminToolsSettings = " . $this->modx->toJSON(array_merge($_SESSION['admintools'], ['currentUser' => $this->modx->user->id])) . ";\n";
                    $packageActions = (string)$this->getSetting('admintools_package_actions', '{}');
                    $decoded = json_decode($packageActions, true);
                    if (!is_array($decoded)) {
                        $packageActions = '{}';
                    }
                    $scripts .= "\tlet adminToolsPackageActions = " . $packageActions . ";\n";
                    $scripts .= "</script>";
                    $this->modx->controller->addHtml($scripts);
                    $customJS = (string)$this->getSetting('admintools_custom_js', '');
                    if ($customJS !== '') {
                        foreach (explode(',', $customJS) as $jsFile) {
                            $jsFile = str_replace('{adminToolsJs}', $this->config['jsUrl'] . 'mgr/', trim($jsFile));
                            if ($jsFile !== '' && $this->isSafeCustomAssetUrl($jsFile)) {
                                $this->modx->controller->addLastJavascript($jsFile);
                            }
                        }
                    }

                    $this->initialized[$ctx] = true;
                }
                break;
            case 'web':
                break;
        }
        return true;
    }

    /**
     * @param $key
     * @param mixed $value
     * @internal param $property
     */
    public function setOption($key, $value)
    {
        if (!empty($key)) {
            $this->config[$key] = $value;
        }
    }

    /**
     * @param $property
     * @param string $default
     * @return mixed
     */
    public function getOption($property, $default = '')
    {
        return isset($this->config[$property]) ? $this->config[$property] : $default;
    }

    /**
     * @return array
     */
    public function getOptions()
    {
        return $this->config;
    }

    /**
     * Default values for AdminTools settings.
     * Keep in sync with _build/data/transport.settings.php.
     *
     * @return array
     */
    public function getFeatureDefaults()
    {
        return array(
            'admintools_favorites_icon' => '',
            'admintools_check_elements_permissions' => true,
            'admintools_remember_system_settings' => true,
            'admintools_enable_elements_log' => true,
            'admintools_enable_favorite_elements' => true,
            'admintools_clear_only_resource_cache' => false,
            'admintools_hide_component_description' => false,
            'admintools_email_authorization' => false,
            'admintools_authorization_ttl' => 600,
            'admintools_loginform_resource' => '',
            'admintools_enable_notes' => true,
            'admintools_template_resource_relationship' => true,
            'admintools_animate_menu' => true,
            'admintools_alternative_permissions' => true,
            'admintools_plugins_events' => true,
            'admintools_theme' => 'default',
            'admintools_modx_tree_position' => 'left',
            'admintools_custom_css' => '',
            'admintools_custom_js' => '',
            'admintools_package_actions' => '',
            'admintools_only_current_context_user' => false,
            'admintools_show_lockmenu' => true,
            'admintools_lock_timeout' => 0,
            'admintools_unlock_code' => '',
            'admintools_messages' => true,
            'admintools_rememberme' => false,
        );
    }

    /**
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getSetting($key, $default = null)
    {
        $defaults = $this->getFeatureDefaults();
        if ($default === null && array_key_exists($key, $defaults)) {
            $default = $defaults[$key];
        }
        return $this->modx->getOption($key, null, $default);
    }

    /**
     * @param string $feature
     * @return bool
     */
    public function isFeatureEnabled($feature)
    {
        $map = array(
            'favorite_elements' => 'admintools_enable_favorite_elements',
            'elements_log' => 'admintools_enable_elements_log',
            'notes' => 'admintools_enable_notes',
            'alternative_permissions' => 'admintools_alternative_permissions',
            'plugins_events' => 'admintools_plugins_events',
            'remember_system_settings' => 'admintools_remember_system_settings',
            'template_resource_relationship' => 'admintools_template_resource_relationship',
            'clear_only_resource_cache' => 'admintools_clear_only_resource_cache',
            'lockmenu' => 'admintools_show_lockmenu',
            'email_authorization' => 'admintools_email_authorization',
        );
        $key = isset($map[$feature]) ? $map[$feature] : $feature;
        return (bool)$this->getSetting($key, false);
    }

    /**
     * Validate a URL/path for custom CSS/JS injection.
     *
     * Only relative paths and http(s) URLs are allowed; dangerous schemes
     * (javascript:, data:, vbscript:) and path traversal are rejected.
     *
     * @param string $url
     * @return bool
     */
    public function isSafeCustomAssetUrl($url)
    {
        $url = trim((string)$url);
        if ($url === '') {
            return false;
        }
        // Decode entities before traversal check to catch %2e%2e etc.
        $decoded = rawurldecode($url);
        $normalized = str_replace('\\', '/', $decoded);
        if (strpos($normalized, '..') !== false) {
            return false;
        }
        // Prevent breaking out of HTML attributes in raw MODX output.
        if (strpbrk($url, '"\'<>') !== false) {
            return false;
        }
        $scheme = '';
        if (preg_match('#^([a-z][a-z0-9+.-]*):#i', $url, $m)) {
            $scheme = strtolower($m[1]);
        }
        if ($scheme !== '' && !in_array($scheme, array('http', 'https'), true)) {
            return false;
        }
        return true;
    }

    public function canUseManagerController()
    {
        return isset($this->modx->controller) && is_object($this->modx->controller)
            && method_exists($this->modx->controller, 'addLexiconTopic')
            && method_exists($this->modx->controller, 'addCss')
            && method_exists($this->modx->controller, 'addJavascript')
            && method_exists($this->modx->controller, 'addLastJavascript')
            && method_exists($this->modx->controller, 'addHtml');
    }

    /**
     * Feature-capability guard for ExtJS manager integrations.
     *
     * @return bool
     */
    public function hasManagerExtApi()
    {
        if (!$this->canUseManagerController()) {
            return false;
        }
        if (class_exists('MODX\\Revolution\\modX') && !class_exists('MODX\\Revolution\\modManagerController')) {
            return false;
        }
        return true;
    }

    /**
     * @return bool
     */
    public function isSudo()
    {
        return !empty($this->modx->user) && (bool)$this->modx->user->get('sudo');
    }

    /**
     * Enforce server-side access for AdminTools processors.
     *
     * @param object $processor
     * @param string $feature
     * @param string|array $permissions
     * @return bool|string
     */
    public function checkProcessorAccess($processor, $feature, $permissions = array())
    {
        if (!$this->modx->user || !$this->modx->user->isAuthenticated('mgr')) {
            return $this->modx->lexicon('permission_denied');
        }
        if ($feature !== '' && !$this->isFeatureEnabled($feature)) {
            return $this->modx->lexicon('permission_denied');
        }
        foreach ((array)$permissions as $permission) {
            if ($permission && !$this->modx->hasPermission($permission)) {
                return $this->modx->lexicon('permission_denied');
            }
        }
        return true;
    }

    public function getFromProfile($key)
    {
        if ($this->modx->user->isAuthenticated('mgr')) {
            $profile = $this->modx->user->getOne('Profile');
            $fields = $profile->get('extended');

            if (isset($fields[$key])) {
                return $fields[$key];
            }

            return null;
        }

        return null;
    }

    /**
     * @param array $data
     * @param string $key
     */
    public function saveToProfile($data, $key)
    {
        if ($this->modx->user->isAuthenticated('mgr')) {
            $profile = $this->modx->user->getOne('Profile');
            $fields = $profile->get('extended');

            $fields[$key] = $data;
            $profile->set('extended', $fields);
            if (!$profile->save()) {
                $this->modx->log($this->modx::LOG_LEVEL_ERROR, '[' . __METHOD__ . '] Could not save extended fields = ' . print_r($fields, 1));
            }
        }
    }

    /**
     * @param array $object
     * @deprecated
     */
    public function updateElementLog(array $object)
    {
        $type = explode('/', $object['action']);
        $elementData = [
            'type' => $type[1],
            'eid' => $object['id'],
            'name' => $type[1] === 'template' ? $object['templatename'] : $object['name'],
            'editedon' => date('Y-m-d H:i:s'),
            'user' => $this->modx->user->get('username'),
        ];
        $key = $elementData['type'] . '-' . $elementData['eid'];
        $data[$key] = $elementData;
        $elements = $this->getFromCache('element_log', 'elementlog/');
        if (is_array($elements)) {
            if (isset($elements[$key])) {
                unset($elements[$key]);
            }
            $elements = array_merge($data, $elements);
        } else {
            $elements = $data;
        }
        $this->saveToCache($elements, 'element_log', 'elementlog/');
    }

    /**
     * @deprecated
     * @return mixed
     */
    public function getElementLog()
    {
        return $this->getFromCache('element_log', 'elementlog/');
    }

    /**
     * @param modResource $resource
     */
    public function clearResourceCache(&$resource)
    {
//        $resource->clearCache();
        $resource->_contextKey = $resource->context_key;
        /** @var object $cache */
        $cache = $this->modx->cacheManager->getCacheProvider($this->modx->getOption('cache_resource_key', null, 'resource'));
        $key = $resource->getCacheKey();
        $cache->delete($key, ['deleteTop' => true]);
        $cache->delete($key);

        $this->modx->_clearResourceCache = true;
        if (class_exists('atCacheManager')) {
            $this->modx->cacheManager = new atCacheManager($this->modx);
        } else {
            $this->modx->log($this->modx::LOG_LEVEL_ERROR, '[AdminTools] atCacheManager class is not available, skipping selective resource cache handler');
        }
    }

    /**
     * @param array $data
     * @return string|null
     */
    public function sendLoginLink($data)
    {
        $this->loginDataValidate($data);

        $c = admintools_query($this->modx, 'modUser');
        $c->select(['modUser.*', 'Profile.email', 'Profile.fullname']);
        $c->innerJoin(admintools_class('modUserProfile'), 'Profile');
        $c->where([
            'modUser.username' => $data['userdata'],
            'OR:Profile.email:=' => $data['userdata'],
        ]);
        $c->where([
            'modUser.active' => 1,
            'Profile.blocked' => 0,
        ]);
        $message = '';
        /** @var modUser $user */
        $user = $this->modx->getObject(admintools_class('modUser'), $c);
        if ($user) {
            $this->modx->user = $user;
            if (!$this->modx->hasPermission('frames')) {
                $message = $this->modx->lexicon('admintools_user_not_found');
                $this->modx->user = null;
                $this->modx->user = $this->modx->getUser();
                return $message;
            }
            $token = $this->getToken();
            if ($this->getLoginUser($user->id)) {
                return $this->modx->lexicon('admintools_link_already_sent');
            }

            $this->addLoginState($user->id, $token);
            $args = ['a' => 'login', 'token' => $token];
            $url = $this->modx->makeUrl($this->modx->resource->id, '', $args, 'full');
            $options['email_body'] = $this->modx->lexicon('admintools_authorization_email_body', ['url' => $url]);
            $this->sendEmail($user->get('email'), $options);
        } else {
            $message = $this->modx->lexicon('admintools_user_not_found');
        }
        return $message;
    }

    protected function getLoginUser($uid)
    {
        $cacheManager = $this->modx->getCacheManager();
        return $cacheManager->get($uid, ['cache_key' => 'admintools/login']);
    }

    /**
     * @param int $uid
     * @param string $token
     */
    public function addLoginState($uid, $token)
    {
        $ttl = (int)$this->getSetting('admintools_authorization_ttl', 600);
        $key = $this->getUserLoginKey();
        /*$this->modx->registry->user->subscribe('/admintools/login/');
        $this->modx->registry->user->send('/admintools/login/', [
            $token => [
                'key' => $key,
                'uid' => $user->get('id'),
            ],
        ], ['ttl' => $ttl]);*/
        $payload = [
            'key' => $key,
            'uid' => $uid,
        ];
        $cacheManager = $this->modx->getCacheManager();
        return  $cacheManager->set($token, $payload, $ttl, ['cache_key' => 'admintools/login']) &&
                $cacheManager->set($uid, $token, $ttl, ['cache_key' => 'admintools/login']);
    }

    /**
     * @param string $token
     * @return false|mixed
     */
    public function getLoginState($token)
    {
        /*$message = [];
        if ($this->modx->getService('registry', 'registry.modRegistry')) {
            $registry = $this->modx->registry->getRegister('user', 'registry.modDbRegister');
//            $registry->connect();
            $registry->subscribe('/admintools/login/' . $token);
            $message = $registry->read(['remove_read' => $delete, 'poll_limit' => 1]);
            if ($delete) {
                return true;
            }
        }*/
        return $this->modx->getCacheManager()->get($token, ['cache_key' => 'admintools/login']);
    }

    /**
     * @param string $token
     * @param int $uid
     * @return bool
     */
    public function deleteLoginState($token, $uid)
    {
        $cacheManager = $this->modx->getCacheManager();

        return  $cacheManager->delete($token, ['cache_key' => 'admintools/login']) &&
                $cacheManager->delete($uid, ['cache_key' => 'admintools/login']);
    }

    protected function loginDataValidate(array $data = [])
    {
        if (empty($data['action']) || $data['action'] !== 'login') {
            throw new InvalidArgumentException('Access is denied');
        }
        if (empty($data['userdata'])) {
            throw new InvalidArgumentException($this->modx->lexicon('admintools_enter_username_or_email'));
        }
    }
    /**
     * Sends email with authorization link
     *
     * @param $email
     * @param array $options
     *
     * @return string|bool
     */
    public function sendEmail($email, array $options = [])
    {
        /** @var modPHPMailer $mail */
        $mailClass = admintools_mail_service_class();
        $modMailClass = admintools_modmail_class();

        $mail = $this->modx->getService('mail', $mailClass);
        if (!is_object($mail) || !method_exists($mail, 'set')) {
            $this->modx->log($this->modx::LOG_LEVEL_ERROR, '[AdminTools] Could not load mail service (' . $mailClass . ').');
            return false;
        }

        $mail->set($modMailClass::MAIL_SUBJECT, $this->modx->getOption('email_subject', $options, $this->modx->lexicon('admintools_authorization_email_subject')));
        $mail->set($modMailClass::MAIL_BODY, $this->modx->getOption('email_body', $options, ''));
        $mail->set($modMailClass::MAIL_SENDER, $this->modx->getOption('email_from', $options, $this->modx->getOption('emailsender'), true));
        $mail->set($modMailClass::MAIL_FROM, $this->modx->getOption('email_from', $options, $this->modx->getOption('emailsender'), true));
        $mail->set($modMailClass::MAIL_FROM_NAME, $this->modx->getOption('email_from_name', $options, $this->modx->getOption('site_name'), true));

        $mail->address('to', $email);
        $mail->address('reply-to', $this->modx->getOption('email_from', $options, $this->modx->getOption('emailsender'), true));
        $mail->setHTML(true);

        $response = !$mail->send()
            ? (is_object($mail->mailer ?? null) ? $mail->mailer->errorInfo : 'mail send failed')
            : true;
        $mail->reset();

        return $response;
    }

    /**
     * @param int $uid User id
     * @param string $token
     * @return string|null
     */
    public function loginUser($uid, $token)
    {
        $error_message = '';
        /** @var modUser $user */
        if ($user = $this->modx->getObject(admintools_class('modUser'), ['id' => $uid])) {
            $data['username'] = $user->get('username');
            $data['password'] = 'password';
            $data['login_context'] = 'mgr';
            $data['addContexts'] = [];
            $data['rememberme'] = (int)$this->getSetting('admintools_rememberme', 0);
        } else {
            return 'Error when try to login.';
        }
        $query = admintools_query($this->modx, 'modPlugin', [
            'name' => 'AdminTools',
        ]);
        $query->select('id');
        $id = $this->modx->getValue($query->prepare());
        if (empty($id)) {
            return $this->modx->lexicon('admintools_plugin_not_found');
        }
        $this->modx->eventMap['OnManagerPageBeforeRender'][$id] = $id;
        $this->modx->eventMap['OnManagerAuthentication'][$id] = $id;
        $this->modx->setOption('admintools_user_can_login', true);
        /** @var object|mixed $response */
        $response = $this->modx->runProcessor('security/login', $data);
        if (is_object($response) && method_exists($response, 'isError') && !$response->isError()) {
            $this->deleteLoginState($token, $uid);
            $this->modx->sendRedirect($this->getManagerUrl());
        } else {
            $errors = (is_object($response) && method_exists($response, 'getAllErrors')) ? $response->getAllErrors() : array();
            $error_message = !empty($errors) ? implode("\n", $errors) : 'An unexpected login response';
        }

        return $error_message;
    }

    /**
     * @param int $rid Resource id
     * @return bool
     */
    public function hasPermissions($rid = 0)
    {
        //TODO-sergant  Make a map file?
        if ($rid === 0) {
            $rid = $this->modx->resource->get('id');
        }
        $user = $this->modx->user;
        $userId = $this->modx->user->get('id');
        $q = $this->modx->newQuery('adminToolsPermissions');
        $q->setClassAlias('Permissions');
//        $q->leftJoin(admintools_class('modUserProfile'),'User', 'Permissions.principal = User.internalKey AND Permissions.principal_type = "usr"');
        $q->leftJoin(admintools_class('modUserGroup'), 'Group', 'Permissions.principal = Group.id AND Permissions.principal_type = "grp"');
        $q->select('Permissions.*, Group.name as groupname');
        $q->where([
            'Permissions.rid' => $rid,
        ]);
        $q->sortby('Permissions.weight', 'ASC');
        $q->sortby('Permissions.priority', 'ASC');
        $tstart = microtime(true);
        if ($q->prepare() && $q->stmt->execute()) {
            $this->modx->queryTime += microtime(true) - $tstart;
            $this->modx->executedQueries++;
            $permissions = $q->stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        $allow = true;
        if (!empty($permissions)) {
            foreach ($permissions as $permission) {
                switch ($permission['principal_type']) {
                    case 'all':
                        $allow = (bool)$permission['status'];
                        break;
                    case 'gst':
                        if ($userId === 0) {
                            $allow = (bool)$permission['status'];
                        }
                        break;
                    case 'grp':
                        if ($userId && $user->isMember($permission['groupname'])) {
                            $allow = (bool)$permission['status'];
                        }
                        break;
                    case 'usr':
                        if ($userId === (int)$permission['principal']) {
                            $allow = (bool)$permission['status'];
                        }
                        break;
                }
            }
        }
        return $allow;
    }

    /**
     * @param string $uri
     * @return bool
     */
    public function createResourceCache($uri = '/')
    {
        try {
            $siteUrl = (string)$this->modx->getOption('site_url');
            $url = $this->buildCacheWarmupUrl($siteUrl, (string)$uri);
            if ($url === '') {
                $this->logCacheWarmupError($url, 'empty site_url/uri');
                return false;
            }

            $result = $this->requestUrl($url, 'POST', array(), 10);
            if (!empty($result['success'])) {
                return true;
            }
            $this->logCacheWarmupError($url, $result['message'] ?? 'unknown error');
        } catch (Throwable $e) {
            $this->logCacheWarmupError(isset($url) ? $url : '', $e->getMessage());
        } catch (Exception $e) { // @phpstan-ignore-line
            $this->logCacheWarmupError(isset($url) ? $url : '', $e->getMessage());
        }

        return false;
    }

    /**
     * @param string $url
     * @param string $method
     * @param array $options
     * @param int $timeout
     * @return array{success:bool,code:int,message:string}
     */
    protected function requestUrl($url, $method = 'POST', array $options = array(), $timeout = 10)
    {
        $method = strtoupper((string)$method);
        $timeout = (int)$timeout > 0 ? (int)$timeout : 10;

        // MODX 3: HTTP service (when available)
        if (isset($this->modx->services) && is_object($this->modx->services) && method_exists($this->modx->services, 'has')) {
            foreach (array('http', 'http_client', 'client') as $serviceName) {
                try {
                    if ($this->modx->services->has($serviceName)) {
                        $client = $this->modx->services->get($serviceName);
                        $result = $this->requestViaModx3HttpClient($client, $url, $method, $options, $timeout);
                        if (is_array($result)) {
                            return $result;
                        }
                    }
                } catch (Throwable $e) {
                    // try next transport
                } catch (Exception $e) { // @phpstan-ignore-line
                    // try next transport
                }
            }
        }

        // MODX 2: legacy rest client
        try {
            $client = $this->modx->getService('rest.modRestCurlClient');
            if (is_object($client) && method_exists($client, 'request')) {
                $parts = $this->splitUrlForRestClient($url);
                $response = $client->request($parts['host'], $parts['path'], $method, $options['params'] ?? array());
                $code = 0;
                if (is_object($response) && isset($response->responseInfo['http_code'])) {
                    $code = (int)$response->responseInfo['http_code'];
                } elseif (is_array($response) && isset($response['code'])) {
                    $code = (int)$response['code'];
                }
                $ok = $code >= 200 && $code < 400;
                return array(
                    'success' => $ok,
                    'code' => $code,
                    'message' => $ok ? 'OK' : ('HTTP status ' . $code),
                );
            }
        } catch (Throwable $e) {
            // fallback below
        } catch (Exception $e) { // @phpstan-ignore-line
            // fallback below
        }

        if (function_exists('curl_init')) {
            return $this->requestViaCurl($url, $method, $options, $timeout);
        }

        return $this->requestViaStream($url, $method, $options, $timeout);
    }

    /**
     * @param mixed $client
     * @param string $url
     * @param string $method
     * @param array $options
     * @param int $timeout
     * @return array|null
     */
    protected function requestViaModx3HttpClient($client, $url, $method, array $options, $timeout)
    {
        if (!is_object($client)) {
            return null;
        }

        // Guzzle-like client
        if (method_exists($client, 'request')) {
            $response = $client->request($method, $url, array_merge(array(
                'timeout' => $timeout,
                'http_errors' => false,
            ), $options));
            $code = is_object($response) && method_exists($response, 'getStatusCode') ? (int)$response->getStatusCode() : 0;
            $ok = $code >= 200 && $code < 400;
            return array('success' => $ok, 'code' => $code, 'message' => $ok ? 'OK' : ('HTTP status ' . $code));
        }

        // Simple fetch-like API
        if (method_exists($client, 'fetch')) {
            $response = $client->fetch($url, array('method' => $method, 'timeout' => $timeout) + $options);
            $code = is_array($response) && isset($response['code']) ? (int)$response['code'] : 0;
            $ok = $code >= 200 && $code < 400;
            return array('success' => $ok, 'code' => $code, 'message' => $ok ? 'OK' : ('HTTP status ' . $code));
        }

        return null;
    }

    /**
     * @param string $url
     * @param string $method
     * @param array $options
     * @param int $timeout
     * @return array{success:bool,code:int,message:string}
     */
    protected function requestViaCurl($url, $method, array $options, $timeout)
    {
        $ch = curl_init();
        if ($ch === false) {
            return array('success' => false, 'code' => 0, 'message' => 'curl_init failed');
        }
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(5, $timeout));
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_NOBODY, $method === 'HEAD');
        curl_setopt($ch, CURLOPT_USERAGENT, 'AdminTools cache warmup');
        if (!empty($options['headers']) && is_array($options['headers'])) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $options['headers']);
        }
        $body = curl_exec($ch);
        $error = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $error !== '') {
            return array('success' => false, 'code' => $code, 'message' => $error !== '' ? $error : 'curl request failed');
        }
        $ok = $code >= 200 && $code < 400;
        return array('success' => $ok, 'code' => $code, 'message' => $ok ? 'OK' : ('HTTP status ' . $code));
    }

    /**
     * @param string $url
     * @param string $method
     * @param array $options
     * @param int $timeout
     * @return array{success:bool,code:int,message:string}
     */
    protected function requestViaStream($url, $method, array $options, $timeout)
    {
        $headers = "User-Agent: AdminTools cache warmup\r\n";
        if (!empty($options['headers']) && is_array($options['headers'])) {
            $headers .= implode("\r\n", $options['headers']) . "\r\n";
        }
        $context = stream_context_create(array(
            'http' => array(
                'method' => $method,
                'timeout' => $timeout,
                'ignore_errors' => true,
                'header' => $headers,
            ),
        ));
        $result = @file_get_contents($url, false, $context);
        $code = 0;
        $responseHeaders = array();
        if (function_exists('http_get_last_response_headers')) {
            $responseHeaders = (array)http_get_last_response_headers();
        } else {
            $legacyHeaderVar = 'http_response_header';
            if (isset($$legacyHeaderVar) && is_array($$legacyHeaderVar)) {
                $responseHeaders = $$legacyHeaderVar;
            }
        }
        if (isset($responseHeaders[0]) && preg_match('/\s(\d{3})\s/', (string)$responseHeaders[0], $m)) {
            $code = (int)$m[1];
        }
        if ($result === false && $code === 0) {
            $error = error_get_last();
            return array('success' => false, 'code' => 0, 'message' => $error['message'] ?? 'HTTP request failed');
        }
        $ok = $code >= 200 && $code < 400;
        return array('success' => $ok, 'code' => $code, 'message' => $ok ? 'OK' : ('HTTP status ' . $code));
    }

    /**
     * @param string $siteUrl
     * @param string $uri
     * @return string
     */
    protected function buildCacheWarmupUrl($siteUrl, $uri)
    {
        $siteUrl = trim($siteUrl);
        if ($siteUrl === '') {
            return '';
        }
        $parts = parse_url($siteUrl);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }
        $base = $parts['scheme'] . '://' . $parts['host'];
        if (!empty($parts['port'])) {
            $base .= ':' . $parts['port'];
        }
        $basePath = isset($parts['path']) ? rtrim($parts['path'], '/') : '';
        $uri = '/' . ltrim($uri, '/');
        return $base . $basePath . $uri;
    }

    /**
     * @param string $url
     * @return array{host:string,path:string}
     */
    protected function splitUrlForRestClient($url)
    {
        $parts = parse_url($url);
        $host = '';
        $path = '/';
        if (is_array($parts)) {
            if (!empty($parts['scheme']) && !empty($parts['host'])) {
                $host = $parts['scheme'] . '://' . $parts['host'];
                if (!empty($parts['port'])) {
                    $host .= ':' . $parts['port'];
                }
            }
            $path = ($parts['path'] ?? '/') ?: '/';
            if (!empty($parts['query'])) {
                $path .= '?' . $parts['query'];
            }
        }
        return array('host' => $host, 'path' => $path);
    }

    /**
     * @param string $url
     * @param string $reason
     * @return void
     */
    protected function logCacheWarmupError($url, $reason)
    {
        $level = $this->modx::LOG_LEVEL_WARN;
        $this->modx->log($level, '[AdminTools] Resource cache warmup failed for ' . $url . ': ' . $reason);
    }

    /**
     * @return bool
     */
    public function isLocked()
    {
        return !empty($_SESSION['admintools']['locked']);
    }

    /**
     * @param string $unlockCode
     * @return bool
     */
    public function unlock($unlockCode)
    {
        if (!empty($unlockCode)) {
            $_SESSION['admintools']['locked'] = empty($this->config['unlockCode'])
                ? !$this->modx->user->passwordMatches($unlockCode)
                : $this->config['unlockCode'] !== $unlockCode;
        }
        return !$_SESSION['admintools']['locked'];
    }

    public function getInputPlaceholder()
    {
        return empty($this->config['unlockCode']) ? $this->modx->lexicon('admintools_enter_password') : $this->modx->lexicon('admintools_enter_unlockcode');
    }

    /**
     * @return string
     */
    public function getManagerUrl()
    {
        $url = $this->modx->getOption('manager_url', null, MODX_MANAGER_URL);

        return $this->modx->getOption('url_scheme', null, MODX_URL_SCHEME) . $this->modx->getOption('http_host', null, MODX_HTTP_HOST) . rtrim($url, '/');
    }

    /**
     * @return string
     */
    public function getUserLoginKey()
    {
        return md5($_SERVER['REMOTE_ADDR'] . '/' . $_SERVER['HTTP_USER_AGENT']);
    }

    /**
     *
     * @param int $length Token length
     * @return string
     */
    public function getToken($length = 16)
    {
        if(!isset($length) || (int)$length <= 8 ){
            $length = 16;
        }
        if (function_exists('random_bytes')) {
            return bin2hex(random_bytes($length));
        }
        do {
            $bytes = openssl_random_pseudo_bytes(32, $innerStrong);
        } while(!$bytes || !$innerStrong);

        return bin2hex($bytes);
    }
}

require_once __DIR__ . '/atcachemanager.class.php';