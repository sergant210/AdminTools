<?php

/**
 * AdminTools smoke test for MODX 2/3.
 *
 * Usage:
 *   php tests/smoke/run.php --modx=/path/to/modx --url=http://127.0.0.1:8080 \
 *     --package=/path/to/admintools.transport.zip [--upgrade-from=/path/to/old.transport.zip] \
 *     --user=admin --password=AdminAdmin1
 *
 * Exit code: 0 on success, 1 on any failure.
 */

declare(strict_types=1);

$opts = getopt('', ['modx:', 'url:', 'package:', 'upgrade-from::', 'user:', 'password:', 'alias-off', 'help']);
if (isset($opts['help']) || empty($opts['modx']) || empty($opts['url']) || empty($opts['package'])) {
    fwrite(STDERR, "Usage: php tests/smoke/run.php --modx=PATH --url=URL --package=FILE [--upgrade-from=FILE] [--alias-off] --user=USER --password=PASS\n");
    exit(2);
}
$aliasOff = isset($opts['alias-off']);

$modxBase = rtrim((string)$opts['modx'], '/') . '/';
$baseUrl = rtrim((string)$opts['url'], '/');
$packageFile = (string)$opts['package'];
$upgradeFrom = isset($opts['upgrade-from']) ? (string)$opts['upgrade-from'] : '';
$username = (string)($opts['user'] ?? 'admin');
$password = (string)($opts['password'] ?? 'AdminAdmin1');

$failures = [];
$checks = 0;

function ok(string $name, bool $cond, string $details = ''): void {
    global $failures, $checks;
    $checks++;
    if ($cond) {
        echo "[PASS] {$name}\n";
        return;
    }
    $failures[] = $name . ($details ? ': ' . $details : '');
    echo "[FAIL] {$name}" . ($details ? " ({$details})" : '') . "\n";
}

function containsAny(string $haystack, array $needles): array {
    $found = [];
    foreach ($needles as $needle) {
        if ($needle !== '' && stripos($haystack, $needle) !== false) {
            $found[] = $needle;
        }
    }
    return $found;
}

function readLog(string $path): string {
    if (!is_file($path)) {
        return '';
    }
    $data = file_get_contents($path);
    return is_string($data) ? $data : '';
}

function logSlice(string $path, int $offset): string {
    clearstatcache(true, $path);
    if (!is_file($path)) {
        return '';
    }
    $size = filesize($path);
    if ($size === false || $size <= $offset) {
        return '';
    }
    $fp = fopen($path, 'rb');
    if ($fp === false) {
        return '';
    }
    fseek($fp, $offset);
    $data = stream_get_contents($fp);
    fclose($fp);
    return is_string($data) ? $data : '';
}

function httpRequest(string $url, string $method = 'GET', array $data = [], array $headers = [], string $cookieFile = ''): array {
    $ch = curl_init($url);
    $payload = $data ? http_build_query($data) : '';
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_HEADER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_USERAGENT => 'AdminToolsSmoke/1.0',
    ]);
    if ($cookieFile !== '') {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    }
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $rawStr = is_string($raw) ? $raw : '';
    $respHeaders = substr($rawStr, 0, $headerSize);
    $body = substr($rawStr, $headerSize);
    return ['code' => $code, 'headers' => $respHeaders, 'body' => $body, 'error' => $err, 'url' => $url];
}

function findManagerUrl(string $baseUrl, string $modxBase): string {
    $candidates = ['manager/', 'adm/', 'backend/'];
    foreach ($candidates as $candidate) {
        if (is_dir($modxBase . $candidate)) {
            return rtrim($baseUrl, '/') . '/' . $candidate;
        }
    }
    return rtrim($baseUrl, '/') . '/manager/';
}

function ensurePackageInCore(string $packageFile, string $modxBase): string {
    if (!is_file($packageFile)) {
        throw new RuntimeException('Package file not found: ' . $packageFile);
    }
    $packagesDir = $modxBase . 'core/packages/';
    if (!is_dir($packagesDir) && !mkdir($packagesDir, 0777, true) && !is_dir($packagesDir)) {
        throw new RuntimeException('Cannot create packages dir: ' . $packagesDir);
    }
    $target = $packagesDir . basename($packageFile);
    if (realpath($packageFile) !== realpath($target)) {
        if (!copy($packageFile, $target)) {
            throw new RuntimeException('Cannot copy package to ' . $target);
        }
    }
    return basename($target);
}

function patchAliasOffConfig(string $modxBase): array {
    $patched = [];
    $configCore = $modxBase . 'config.core.php';
    $corePath = $modxBase . 'core/';
    $configKey = defined('MODX_CONFIG_KEY') ? MODX_CONFIG_KEY : 'config';
    if (is_file($configCore)) {
        $contents = file_get_contents($configCore);
        if (is_string($contents)) {
            if (preg_match("/define\\('MODX_CORE_PATH'\\s*,\\s*'([^']+)'\\);/", $contents, $m)) {
                $corePath = $m[1];
            }
            if (preg_match("/define\\('MODX_CONFIG_KEY'\\s*,\\s*'([^']+)'\\);/", $contents, $m)) {
                $configKey = $m[1];
            }
        }
    }
    $paths = [
        $corePath . 'config/' . $configKey . '.inc.php',
        $modxBase . 'config.core.php',
    ];
    foreach (array_unique($paths) as $path) {
        if (!is_file($path) || !is_writable($path)) continue;
        $contents = file_get_contents($path);
        if (!is_string($contents) || strpos($contents, '<?php') !== 0) continue;
        if (strpos($contents, 'load_deprecated_global_class_aliases') !== false) {
            $patched[] = $path . ' (already set)';
            continue;
        }
        $line = "\n" . '$config_options = isset($config_options) && is_array($config_options) ? $config_options : array();' . "\n" . '$config_options["load_deprecated_global_class_aliases"] = false;' . "\n";
        file_put_contents($path, '<?php' . $line . substr($contents, 5));
        $patched[] = $path;
    }
    return $patched;
}

function modxBootstrap(string $modxBase, bool $aliasOff = false): array {
    $config = $modxBase . 'config.core.php';
    if (!is_file($config)) {
        throw new RuntimeException('config.core.php not found in ' . $modxBase);
    }
    $aliasOffPatched = [];
    if ($aliasOff) {
        $aliasOffPatched = patchAliasOffConfig($modxBase);
    }
    require_once $config;
    if (!defined('MODX_CORE_PATH')) {
        throw new RuntimeException('MODX_CORE_PATH is not defined after config.core.php');
    }
    $modx2 = MODX_CORE_PATH . 'model/modx/modx.class.php';
    $modx3 = MODX_CORE_PATH . 'vendor/autoload.php';
    if (is_file($modx3) && !is_file($modx2)) {
        require_once $modx3;
        if (!class_exists('MODX\\Revolution\\modX')) {
            throw new RuntimeException('MODX 3 modX class not found');
        }
        $modx = new \MODX\Revolution\modX();
        $version = 3;
    } else {
        if (!is_file($modx2)) {
            // MODX 3 may still have model path in some builds; try vendor
            if (is_file($modx3)) {
                require_once $modx3;
            }
        }
        if (is_file($modx2)) {
            require_once $modx2;
            $modx = new modX();
            $version = 2;
        } elseif (class_exists('MODX\\Revolution\\modX')) {
            $modx = new \MODX\Revolution\modX();
            $version = 3;
        } else {
            throw new RuntimeException('Cannot bootstrap MODX: no modx.class.php and no MODX\\Revolution\\modX');
        }
    }
    $modx->initialize('mgr');
    $modx->getService('error', $version === 3 ? 'MODX\\Revolution\\Error\\modError' : 'error.modError');
    $modx->setLogLevel($version === 3 ? \xPDO\xPDO::LOG_LEVEL_INFO : xPDO::LOG_LEVEL_INFO);
    $modx->setLogTarget('ECHO');
    return [$modx, $version];
}

function parseSignature(string $signature): array {
    $sig = str_replace('.transport.zip', '', $signature);
    $parts = explode('-', $sig);
    $name = array_shift($parts) ?? $sig;
    $version = array_shift($parts) ?? '0.0.0';
    $release = implode('-', $parts);
    $v = explode('.', $version);
    return [
        'signature' => $sig,
        'package_name' => $name,
        'version_major' => (int)($v[0] ?? 0),
        'version_minor' => (int)($v[1] ?? 0),
        'version_patch' => (int)($v[2] ?? 0),
        'release' => $release,
        'release_index' => '',
    ];
}

function installPackageCli($modx, int $version, string $modxBase, string $packageFile): array {
    $fileName = ensurePackageInCore($packageFile, $modxBase);
    $meta = parseSignature($fileName);
    $signature = $meta['signature'];
    $packageClass = $version === 3 ? 'MODX\\Revolution\\Transport\\modTransportPackage' : 'transport.modTransportPackage';

    // Remove existing package with same signature for determinism.
    $existing = $modx->getObject($packageClass, ['signature' => $signature]);
    if ($existing) {
        $existing->remove();
    }

    $package = $modx->newObject($packageClass);
    if (!$package) {
        return [false, 'Could not create package object'];
    }
    $package->set('signature', $signature);
    $package->fromArray([
        'created' => date('Y-m-d H:i:s'),
        'updated' => null,
        'state' => 1,
        'workspace' => 1,
        'provider' => 0,
        'disabled' => false,
        'source' => $fileName,
        'manifest' => null,
        'attributes' => null,
        'package_name' => $meta['package_name'],
        'metadata' => null,
        'version_major' => $meta['version_major'],
        'version_minor' => $meta['version_minor'],
        'version_patch' => $meta['version_patch'],
        'release' => $meta['release'],
        'release_index' => $meta['release_index'],
    ]);
    if (!$package->save()) {
        return [false, 'Could not save package'];
    }

    $installed = $package->install();
    if ($installed && method_exists($modx, 'getCacheManager')) {
        $cm = $modx->getCacheManager();
        if ($cm && method_exists($cm, 'refresh')) {
            $cm->refresh();
        }
    }
    return [$installed ? true : false, $installed ? 'installed' : 'install() returned false'];
}

try {
    [$modx, $major] = modxBootstrap($modxBase, $aliasOff);
    ok('MODX bootstrap', true, 'major=' . $major . ($aliasOff ? ' alias-off=1' : ''));
    if ($aliasOff) {
        $aliasConfig = $modx->getOption('load_deprecated_global_class_aliases');
        $aliasOffOk = ($major >= 3) ? ($aliasConfig === false || $aliasConfig === '0' || $aliasConfig === 0) : true;
        ok('Alias-off config active for MODX 3', $aliasOffOk, 'major=' . $major . ' config_value=' . var_export($aliasConfig, true));
    }

    $cachePath = MODX_CORE_PATH . 'cache/';
    if (class_exists('xPDO\\xPDO')) {
        $cachePath = (string)$modx->getOption(\xPDO\xPDO::OPT_CACHE_PATH, null, $cachePath);
    } elseif (defined('xPDO::OPT_CACHE_PATH')) {
        $cachePath = (string)$modx->getOption(constant('xPDO::OPT_CACHE_PATH'), null, $cachePath);
    }
    $logPath = rtrim($cachePath, '/') . '/logs/error.log';
    if (!is_file($logPath)) {
        $logPath = MODX_CORE_PATH . 'cache/logs/error.log';
    }
    $logOffset = is_file($logPath) ? (int)filesize($logPath) : 0;

    if ($upgradeFrom !== '') {
        [$upOk, $upMsg] = installPackageCli($modx, $major, $modxBase, $upgradeFrom);
        ok('Install previous package (upgrade baseline)', $upOk, $upMsg);
    }

    [$instOk, $instMsg] = installPackageCli($modx, $major, $modxBase, $packageFile);
    ok('Install current package', $instOk, $instMsg);

    $newLog = logSlice($logPath, $logOffset);
        $bad = [];
    foreach (preg_split('/\R/', $newLog) as $line) {
        $l = (string)$line;
        if ($l === '') continue;
        $isFatal = containsAny($l, ['Fatal error', 'PHP Fatal', 'Uncaught Error', 'modcachemanager.class.php']);
        $isAdmTools = stripos($l, 'admintools') !== false || stripos($l, 'modcachemanager.class.php') !== false || stripos($l, "modNamespace") !== false || stripos($l, 'modSystemSetting') !== false;
        $isBadLevel = containsAny($l, ['PHP Warning', 'PHP Deprecated', 'Deprecated']);
        if ($isFatal || ($isAdmTools && $isBadLevel)) {
            $bad[] = trim($l);
        }
    }
    ok('No fatal/AdminTools bootstrap errors in MODX log during install', count($bad) === 0, implode(' | ', array_slice($bad, 0, 5)));

    // basic service boot
    $servicePath = MODX_CORE_PATH . 'components/admintools/services/admintools.class.php';
    ok('AdminTools service file exists', is_file($servicePath), $servicePath);
    if (is_file($servicePath)) {
        require_once $servicePath;
        $svc = new AdminTools($modx);
        ok('AdminTools service instantiates', $svc instanceof AdminTools);
    }
} catch (Throwable $e) {
    ok('Smoke bootstrap/install', false, $e->getMessage());
    echo "FATAL: " . $e->getMessage() . "\n";
    echo "\nChecks: {$checks}, Failures: " . count($failures) . "\n";
    exit(1);
}

// HTTP checks
$managerUrl = findManagerUrl($baseUrl, $modxBase);
$cookieFile = tempnam(sys_get_temp_dir(), 'at-smoke-');
$login = httpRequest($managerUrl, 'GET', [], [], $cookieFile);
ok('Manager page reachable', $login['code'] >= 200 && $login['code'] < 500 && $login['error'] === '', 'code=' . $login['code'] . ' err=' . $login['error']);

// Login via in-process processor (deterministic) and also probe HTTP endpoint.
$loginResp = $modx->runProcessor('security/login', [
    'username' => $username,
    'password' => $password,
    'login_context' => 'mgr',
    'rememberme' => 0,
]);
$loginSuccess = is_object($loginResp) && method_exists($loginResp, 'isError') ? !$loginResp->isError() : false;
ok('Manager login processor succeeds', $loginSuccess, is_object($loginResp) && method_exists($loginResp, 'getMessage') ? (string)$loginResp->getMessage() : 'no response');

$loginUrl = rtrim($baseUrl, '/') . '/connectors/security/login.php';
$loginPost = httpRequest($loginUrl, 'POST', [
    'username' => $username,
    'password' => $password,
    'login_context' => 'mgr',
    'rememberme' => 0,
], [], $cookieFile);
ok('Manager login HTTP endpoint responds', $loginPost['code'] >= 200 && $loginPost['code'] < 500, 'code=' . $loginPost['code'] . ' err=' . $loginPost['error']);

$managerHome = httpRequest($managerUrl, 'GET', [], [], $cookieFile);
$managerBad = containsAny($managerHome['body'], ['Fatal error', 'Parse error', 'modcachemanager.class.php']);
$managerLogBad = [];
foreach (preg_split('/\R/', logSlice($logPath, $logOffset)) as $line) {
    $l = (string)$line;
    if ($l === '') continue;
    $isFatal = containsAny($l, ['Fatal error', 'Uncaught Error', 'modcachemanager.class.php']);
    $isAdmTools = stripos($l, 'admintools') !== false || stripos($l, 'modcachemanager.class.php') !== false;
    $isBadLevel = containsAny($l, ['PHP Warning', 'PHP Deprecated', 'Deprecated']);
    if ($isFatal || ($isAdmTools && $isBadLevel)) {
        $managerLogBad[] = trim($l);
    }
}
ok('Manager home has no fatal markers', $managerHome['code'] >= 200 && $managerHome['code'] < 500 && count($managerBad) === 0, 'code=' . $managerHome['code'] . ' markers=' . implode(',', $managerBad));
ok('No fatal/AdminTools warning markers in MODX log after manager load', count($managerLogBad) === 0, implode(' | ', array_slice($managerLogBad, 0, 5)));

if (!$loginSuccess) {
    echo "Login failed; skipping connector smoke checks.\n";
    echo "\nChecks: {$checks}, Failures: " . count($failures) . "\n";
    exit(1);
}

// connector processors via HTTP; auth via token from in-process login.
$token = '';
try {
    $token = (string)$modx->user->getUserToken('mgr');
} catch (Throwable $e) {
    $token = '';
}
$connector = rtrim($baseUrl, '/') . '/assets/components/admintools/connector.php';
$smokePluginName = 'smoke_test_plugin_' . time();

// Unauthorized connector request must be denied (issue #46).
$unauthCookieFile = tempnam(sys_get_temp_dir(), 'at-smoke-unauth-');
$before = is_file($logPath) ? (int)filesize($logPath) : 0;
$unauthResp = httpRequest($connector . '?' . http_build_query(['action' => 'mgr/notes/getlist', 'start' => 0, 'limit' => 1]), 'GET', [], [], $unauthCookieFile);
$unauthBody = (string)$unauthResp['body'];
$unauthJson = json_decode($unauthBody, true);
$unauthHttpDenied = in_array((int)$unauthResp['code'], [301, 302, 401, 403], true);
$unauthLooksLikeLogin = stripos($unauthBody, 'modx-login') !== false || stripos($unauthBody, 'manager/login') !== false;
$unauthMessage = is_array($unauthJson) ? (string)($unauthJson['message'] ?? '') : '';
$unauthJsonDenied = is_array($unauthJson)
    && empty($unauthJson['success'])
    && ($unauthHttpDenied || stripos($unauthMessage, 'denied') !== false || stripos($unauthMessage, 'access') !== false || stripos($unauthMessage, 'доступ') !== false || stripos($unauthMessage, 'permission') !== false);
$unauthNoData = !(is_array($unauthJson) && !empty($unauthJson['success']) && isset($unauthJson['results']));
$unauthDenied = $unauthNoData && ($unauthJsonDenied || $unauthHttpDenied || $unauthLooksLikeLogin);
$unauthBadLog = [];
foreach (preg_split('/\R/', logSlice($logPath, $before)) as $line) {
    $l = (string)$line;
    if ($l === '') continue;
    $isFatal = containsAny($l, ['Fatal error', 'Uncaught Error', 'modcachemanager.class.php']);
    $isAdmTools = stripos($l, 'admintools') !== false || stripos($l, 'modcachemanager.class.php') !== false;
    $isBadLevel = containsAny($l, ['PHP Warning', 'PHP Deprecated', 'Deprecated']);
    if ($isFatal || ($isAdmTools && $isBadLevel)) $unauthBadLog[] = trim($l);
}
@unlink($unauthCookieFile);
ok('Connector unauthorized request is denied', $unauthResp['error'] === '' && $unauthDenied && count($unauthBadLog) === 0, 'code=' . $unauthResp['code'] . ' body=' . substr(trim($unauthBody), 0, 160) . ' log=' . implode(' | ', array_slice($unauthBadLog, 0, 2)));
$checksList = [
    // notes
    ['mgr/notes/getlist', 'GET', ['start' => 0, 'limit' => 20], true],
    ['mgr/notes/get', 'GET', ['id' => 0], false],
    ['mgr/notes/add', 'POST', ['title' => 'smoke', 'text' => 'smoke', 'private' => 0], false],
    ['mgr/notes/update', 'POST', ['id' => 0, 'title' => 'smoke', 'text' => 'smoke'], false],
    ['mgr/notes/updatetext', 'POST', ['id' => 0, 'text' => 'smoke'], false],
    ['mgr/notes/export', 'GET', [], false],
    ['mgr/notes/download', 'GET', [], false],
    ['mgr/notes/remove', 'POST', ['id' => 0], false],
    ['mgr/notes/upload', 'POST', ['content' => ''], false],
    // favorites
    ['mgr/favorites/savestate', 'POST', ['type' => 'template', 'state' => 0], true],
    ['mgr/favorites/add', 'POST', ['type' => 'template', 'id' => 0], false],
    ['mgr/favorites/remove', 'POST', ['type' => 'template', 'id' => 0], false],
    // permissions
    ['mgr/permissions/getlist', 'GET', ['start' => 0, 'limit' => 20], true],
    ['mgr/permissions/get', 'GET', ['id' => 0], false],
    ['mgr/permissions/getprincipals', 'GET', ['type' => 'user', 'query' => ''], true],
    ['mgr/permissions/add', 'POST', ['principal' => 0, 'principal_type' => 'usr', 'rid' => 0, 'status' => 1], false],
    ['mgr/permissions/update', 'POST', ['id' => 0, 'status' => 1], false],
    ['mgr/permissions/remove', 'POST', ['id' => 0], false],
    // elements / logs
    ['mgr/element/getnodes', 'GET', ['id' => 'root'], false],
    ['mgr/element/sort', 'POST', ['data' => '[]'], false],
    ['mgr/element/remove', 'POST', ['id' => 0, 'type' => 'template'], false],
    ['mgr/lastedited/getlist', 'GET', ['start' => 0, 'limit' => 20], true],
    ['mgr/lastedited/verify', 'GET', ['classKey' => 'modTemplate', 'id' => 0], false],
    // resources / settings
    ['mgr/resources/getlist', 'GET', ['start' => 0, 'limit' => 20, 'template' => 0], false],
    ['mgr/systemsettings/savestate', 'POST', ['namespace' => 'core', 'area' => ''], false],
    // system
    ['mgr/system/lock', 'POST', [], true],
    ['mgr/system/unlock', 'POST', ['admintools_action' => 'unlock', 'unlock_code' => $password], true],
    // plugins
    ['mgr/plugins/getlist', 'GET', ['start' => 0, 'limit' => 20], true],
    ['mgr/plugins/getevents', 'GET', ['start' => 0, 'limit' => 20], true],
    ['mgr/plugins/getplugins', 'GET', ['start' => 0, 'limit' => 20], true],
    ['mgr/plugins/bind', 'POST', ['event' => '', 'plugin' => 0], false],
    ['mgr/plugins/unbind', 'POST', ['event' => '', 'plugin' => 0], false],
    ['mgr/plugins/create', 'POST', ['name' => $smokePluginName, 'category' => 0, 'description' => 'AdminTools smoke test plugin'], true],
    ['mgr/plugins/updatefromgrid', 'POST', ['data' => '{}'], false],
];
foreach ($checksList as [$action, $method, $params, $expectSuccess]) {
    $before = is_file($logPath) ? (int)filesize($logPath) : 0;
    $params['action'] = $action;
    $params['HTTP_MODAUTH'] = $token;
    $url = $connector . '?' . http_build_query(['action' => $action, 'HTTP_MODAUTH' => $token]);
    $resp = strtoupper($method) === 'POST'
        ? httpRequest($url, 'POST', $params, [], $cookieFile)
        : httpRequest($connector . '?' . http_build_query($params), 'GET', [], [], $cookieFile);
    $body = (string)$resp['body'];
    $json = json_decode($body, true);
    $isJson = is_array($json);
    $success = $isJson && !empty($json['success']);
    $fatal = containsAny($body, ['Fatal error', 'Parse error', 'modcachemanager.class.php', 'Uncaught Error', 'Call to undefined', 'Cannot declare class']);
    $badLog = [];
    foreach (preg_split('/\R/', logSlice($logPath, $before)) as $line) {
        $l = (string)$line;
        if ($l === '') continue;
        $isFatal = containsAny($l, ['Fatal error', 'Uncaught Error', 'modcachemanager.class.php']);
        $isAdmTools = stripos($l, 'admintools') !== false || stripos($l, 'modcachemanager.class.php') !== false;
        $isBadLevel = containsAny($l, ['PHP Warning', 'PHP Deprecated', 'Deprecated']);
        if ($isFatal || ($isAdmTools && $isBadLevel)) $badLog[] = trim($l);
    }
    $ok = $resp['error'] === '' && count($fatal) === 0 && $isJson && count($badLog) === 0;
    if ($expectSuccess) {
        $ok = $ok && $success;
    }
    ok("Connector {$action} returns JSON without fatal", $ok, 'code=' . $resp['code'] . ' success=' . ($success ? '1' : '0') . ' fatal=' . implode(',', array_map('strval', $fatal)) . ' log=' . implode(' | ', array_slice(array_map('strval', $badLog), 0, 2)) . ' body=' . substr(trim($body), 0, 120));
}

// Feature flag must deny processor access (issue #61).
if (isset($modx) && is_object($modx) && $token !== '') {
    $flagKey = 'admintools_enable_notes';
    $flagClass = function_exists('admintools_class') ? admintools_class('modSystemSetting') : 'modSystemSetting';
    $flagSetting = $modx->getObject($flagClass, ['key' => $flagKey]);
    if ($flagSetting) {
        $oldFlag = $flagSetting->get('value');
        $callNotes = function () use ($connector, $token, $cookieFile) {
            $url = $connector . '?' . http_build_query(['action' => 'mgr/notes/getlist', 'HTTP_MODAUTH' => $token, 'start' => 0, 'limit' => 5]);
            $resp = httpRequest($url, 'GET', [], [], $cookieFile);
            $json = json_decode((string)$resp['body'], true);
            return is_array($json) ? $json : null;
        };
        try {
            $flagSetting->set('value', '0');
            $flagSetting->save();
            $modx->getCacheManager()->refresh();
            $deniedJson = $callNotes();
            $denied = is_array($deniedJson) && empty($deniedJson['success']);
        } finally {
            $flagSetting->set('value', $oldFlag);
            $flagSetting->save();
            $modx->getCacheManager()->refresh();
        }
        $allowedJson = $callNotes();
        $wasEnabled = (int)$oldFlag === 1;
        $restored = is_array($allowedJson) && (!empty($allowedJson['success']) === $wasEnabled);
        ok('Disabled feature flag denies processor access (issue #61)', $denied && $restored, 'denied=' . ($denied ? '1' : '0') . ' restored=' . ($restored ? '1' : '0'));
    }
}

// createResourceCache() must not fatal on unavailable host (issue #44).
if (isset($modx) && is_object($modx)) {
    try {
        $corePath = $modx->getOption('admintools_core_path', null, $modx->getOption('core_path') . 'components/admintools/');
        $service = $modx->getService('admintools', 'AdminTools', $corePath . 'services/');
        $ok = is_object($service) && method_exists($service, 'createResourceCache');
        $result = null;
        $thrown = '';
        $before = is_file($logPath) ? (int)filesize($logPath) : 0;
        if ($ok) {
            $originalSiteUrl = $modx->getOption('site_url');
            $modx->setOption('site_url', 'http://127.0.0.1:9/');
            try {
                $result = $service->createResourceCache('/smoke-cache-warmup');
            } catch (Throwable $e) {
                $thrown = $e->getMessage();
            } catch (Exception $e) {
                $thrown = $e->getMessage();
            }
            $modx->setOption('site_url', $originalSiteUrl);
        }
        $badLog = [];
        foreach (preg_split('/\R/', logSlice($logPath, $before)) as $line) {
            $l = (string)$line;
            if ($l === '') continue;
            if (containsAny($l, ['Fatal error', 'Uncaught Error', 'modcachemanager.class.php'])) $badLog[] = trim($l);
        }
        ok('createResourceCache() handles unavailable URL without fatal', $ok && $thrown === '' && $result === false && count($badLog) === 0, 'service=' . ($ok ? '1' : '0') . ' result=' . var_export($result, true) . ' thrown=' . $thrown . ' log=' . implode(' | ', array_slice($badLog, 0, 2)));

        // Positive path: reachable site URL should warm cache without fatal.
        $positiveResult = null;
        $positiveThrown = '';
        $positiveBefore = is_file($logPath) ? (int)filesize($logPath) : 0;
        if ($ok) {
            $originalSiteUrl = $modx->getOption('site_url');
            $positiveUrl = isset($baseUrl) && is_string($baseUrl) && $baseUrl !== '' ? rtrim($baseUrl, '/') . '/' : $originalSiteUrl;
            $modx->setOption('site_url', $positiveUrl);
            try {
                $positiveResult = $service->createResourceCache('/');
            } catch (Throwable $e) {
                $positiveThrown = $e->getMessage();
            } catch (Exception $e) {
                $positiveThrown = $e->getMessage();
            }
            $modx->setOption('site_url', $originalSiteUrl);
        }
        $positiveBadLog = [];
        foreach (preg_split('/\R/', logSlice($logPath, $positiveBefore)) as $line) {
            $l = (string)$line;
            if ($l === '') continue;
            if (containsAny($l, ['Fatal error', 'Uncaught Error', 'modcachemanager.class.php'])) $positiveBadLog[] = trim($l);
        }
        ok('createResourceCache() returns success for reachable site URL', $ok && $positiveThrown === '' && $positiveResult === true && count($positiveBadLog) === 0, 'service=' . ($ok ? '1' : '0') . ' result=' . var_export($positiveResult, true) . ' thrown=' . $positiveThrown . ' log=' . implode(' | ', array_slice($positiveBadLog, 0, 2)));
    } catch (Throwable $e) {
        ok('createResourceCache() handles unavailable URL without fatal', false, $e->getMessage());
    }
}

// In-process alias-off/runtime checks (issue #42 / MODX 3 compat).
if (isset($modx) && is_object($modx)) {
    try {
        $processorChecks = [
            ['mgr/notes/getlist', ['start' => 0, 'limit' => 20]],
            ['mgr/favorites/savestate', ['type' => 'template', 'state' => 0]],
            ['mgr/permissions/getlist', ['start' => 0, 'limit' => 20]],
            ['mgr/permissions/getprincipals', ['type' => 'user', 'query' => '']],
            ['mgr/element/getnodes', ['id' => 'root']],
            ['mgr/lastedited/getlist', ['start' => 0, 'limit' => 20]],
            ['mgr/resources/getlist', ['start' => 0, 'limit' => 20, 'template' => 0]],
            ['mgr/plugins/getlist', ['start' => 0, 'limit' => 20]],
            ['mgr/plugins/getevents', ['start' => 0, 'limit' => 20]],
            ['mgr/plugins/getplugins', ['start' => 0, 'limit' => 20]],
        ];
        foreach ($processorChecks as [$action, $props]) {
            $before = is_file($logPath) ? (int)filesize($logPath) : 0;
            $resp = $modx->runProcessor($action, $props, ['processors_path' => $modx->getOption('admintools_core_path', null, $modx->getOption('core_path') . 'components/admintools/') . 'processors/']);
            $isResp = is_object($resp) && method_exists($resp, 'isError');
            $badLog = [];
            foreach (preg_split('/\R/', logSlice($logPath, $before)) as $line) {
                $l = (string)$line;
                if ($l === '') continue;
                if (containsAny($l, ['Fatal error', 'Uncaught Error', 'Class "mod', 'Class \'mod'])) $badLog[] = trim($l);
            }
            ok("In-process processor {$action} runs without fatal/class-alias error", $isResp && count($badLog) === 0, 'response=' . ($isResp ? ($resp->isError() ? 'error' : 'ok') : 'none') . ' log=' . implode(' | ', array_slice($badLog, 0, 2)));
        }

        // Manager UI smoke (issue #63): pages/assets load without fatal markers.
        $managerBase = rtrim($managerUrl, '/');
        $assets = [
            '/assets/components/admintools/js/mgr/elementlog.js',
            '/assets/components/admintools/js/mgr/templates.js',
            '/assets/components/admintools/js/mgr/notes.js',
            '/assets/components/admintools/css/mgr/main.css',
        ];
        foreach ($assets as $asset) {
            $resp = httpRequest(rtrim($baseUrl, '/') . $asset, 'GET', [], [], $cookieFile);
            $body = (string)$resp['body'];
            $fatal = containsAny($body, ['Fatal error', 'Parse error', 'Uncaught Error']);
            $okAsset = $resp['error'] === '' && $resp['code'] >= 200 && $resp['code'] < 400 && count($fatal) === 0 && trim($body) !== '';
            ok("AdminTools asset reachable {$asset}", $okAsset, 'code=' . $resp['code'] . ' err=' . $resp['error']);
        }

        $templateId = 0;
        $templateClass = class_exists('MODX\\Revolution\\modTemplate') ? 'MODX\\Revolution\\modTemplate' : 'modTemplate';
        $templateObj = $modx->getObject($templateClass, []);
        if ($templateObj) {
            $templateId = (int)$templateObj->get('id');
        }
        $pages = [
            $managerBase . '?a=system/event',
        ];
        if ($templateId > 0) {
            $pages[] = $managerBase . '?a=element/template/update&id=' . $templateId;
        }
        foreach ($pages as $pageUrl) {
            $before = is_file($logPath) ? (int)filesize($logPath) : 0;
            $resp = httpRequest($pageUrl, 'GET', [], [], $cookieFile);
            $body = (string)$resp['body'];
            $fatal = containsAny($body, ['Fatal error', 'Parse error', 'Uncaught Error', 'Cannot declare class']);
            $badLog = [];
            foreach (preg_split('/\R/', logSlice($logPath, $before)) as $line) {
                $l = (string)$line;
                if ($l === '') continue;
                if ((stripos($l, 'admintools') !== false || stripos($l, 'AdminTools') !== false) && containsAny($l, ['Fatal error', 'Uncaught Error', 'PHP Warning', 'PHP Deprecated', 'Deprecated'])) {
                    $badLog[] = trim($l);
                }
            }
            ok("Manager page loads without AdminTools fatal {$pageUrl}", $resp['error'] === '' && $resp['code'] >= 200 && $resp['code'] < 500 && count($fatal) === 0 && count($badLog) === 0, 'code=' . $resp['code'] . ' fatal=' . implode(',', $fatal) . ' log=' . implode(' | ', array_slice($badLog, 0, 2)));
        }

        // Plugin events smoke (AdminTools plugin should be installed and active).
        $pluginClass = class_exists('MODX\\Revolution\\modPlugin') ? 'MODX\\Revolution\\modPlugin' : 'modPlugin';
        $pluginEventClass = class_exists('MODX\\Revolution\\modPluginEvent') ? 'MODX\\Revolution\\modPluginEvent' : 'modPluginEvent';
        $adminToolsPlugin = $modx->getObject($pluginClass, ['name' => 'AdminTools']);
        ok('AdminTools plugin exists for event smoke', is_object($adminToolsPlugin));
        if (is_object($adminToolsPlugin)) {
            $events = ['OnManagerPageBeforeRender', 'OnDocFormPrerender', 'OnManagerAuthentication', 'OnManagerLoginFormRender'];
            foreach ($events as $eventName) {
                $before = is_file($logPath) ? (int)filesize($logPath) : 0;
                $thrown = '';
                try {
                    $modx->event = new stdClass();
                    $modx->event->name = $eventName;
                    $modx->event->params = [];
                    if ($eventName === 'OnDocFormPrerender') {
                        $resource = $modx->newObject(class_exists('MODX\\Revolution\\modResource') ? 'MODX\\Revolution\\modResource' : 'modResource');
                        if ($resource) {
                            $resource->set('id', 0);
                            $modx->event->params = ['mode' => 'upd', 'resource' => $resource, 'id' => 0];
                        }
                    }
                    $pluginCode = (string)$adminToolsPlugin->get('plugincode');
                    if ($pluginCode !== '') {
                        // Ensure plugin code can run in isolated scope.
                        $AdminTools = $modx->getService('admintools', 'AdminTools', $modx->getOption('admintools_core_path', null, $modx->getOption('core_path') . 'components/admintools/') . 'services/');
                        $scriptProperties = $modx->event->params;
                        eval('?>' . $pluginCode);
                    }
                } catch (Throwable $e) {
                    $thrown = $e->getMessage();
                } catch (Exception $e) {
                    $thrown = $e->getMessage();
                }
                $badLog = [];
                foreach (preg_split('/\R/', logSlice($logPath, $before)) as $line) {
                    $l = (string)$line;
                    if ($l === '') continue;
                    if (containsAny($l, ['Fatal error', 'Uncaught Error', 'Class "mod', 'Class \'mod'])) $badLog[] = trim($l);
                }
                ok("AdminTools plugin event {$eventName} executes without fatal/class-alias error", $thrown === '' && count($badLog) === 0, 'thrown=' . $thrown . ' log=' . implode(' | ', array_slice($badLog, 0, 2)));
            }
        }
    } catch (Throwable $e) {
        ok('Alias-off runtime smoke checks', false, $e->getMessage());
    }
}

if ($cookieFile && is_file($cookieFile)) {
    @unlink($cookieFile);
}
if (isset($modx) && is_object($modx)) {
    try {
        $pluginClass = class_exists('MODX\\Revolution\\modPlugin')
            ? 'MODX\\Revolution\\modPlugin'
            : 'modPlugin';
        $plugin = $modx->getObject($pluginClass, ['name' => $smokePluginName]);
        if ($plugin) {
            if (!$plugin->remove()) {
                echo "[WARN] Cleanup smoke plugin: could not remove {$smokePluginName}\n";
            } else {
                echo "[INFO] Cleanup smoke plugin: removed {$smokePluginName}\n";
            }
        }
    } catch (Throwable $e) {
        echo "[WARN] Cleanup smoke plugin: " . $e->getMessage() . "\n";
    }
}

if ($cookieFile && is_file($cookieFile)) {
    @unlink($cookieFile);
}

echo "\nChecks: {$checks}, Failures: " . count($failures) . "\n";
if ($failures) {
    echo "Failed checks:\n - " . implode("\n - ", $failures) . "\n";
    exit(1);
}
echo "SMOKE OK\n";
exit(0);
