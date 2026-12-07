<?php

if (!function_exists('installPackage')) {
    function installPackage($packageName, $providerClass, $packageClass) {
        global $modx;

        /** @var object|null $provider */
        $provider = $modx->getObject($providerClass, array('service_url:LIKE' => '%simpledream.ru%', 'OR:service_url:LIKE' => '%modstore.pro%'));
        if (!$provider) {
            $provider = $modx->getObject($providerClass, 1);
        }
        if (!$provider) {
            return array(
                'success' => 0,
                'message' => "Could not find a transport provider for <b>{$packageName}</b>; skipping automatic install.",
            );
        }

        $modx->getVersionData();
        $productVersion = $modx->version['code_name'] . '-' . $modx->version['full_version'];

        $response = $provider->request('package', 'GET', array(
            'supports' => $productVersion,
            'query' => $packageName
        ));

        if (empty($response)) {
            return array(
                'success' => 0,
                'message' => "Could not find <b>{$packageName}</b> in MODX repository",
            );
        }

        $foundPackages = simplexml_load_string($response->response);
        if ($foundPackages === false) {
            return array(
                'success' => 0,
                'message' => "Could not parse provider response for <b>{$packageName}</b>",
            );
        }

        foreach ($foundPackages as $foundPackage) {
            /** @var object $foundPackage */
            if ((string)$foundPackage->name !== $packageName) {
                continue;
            }

            $sig = explode('-', (string)$foundPackage->signature);
            $versionSignature = explode('.', isset($sig[1]) ? $sig[1] : '0.0.0');
            $url = (string)$foundPackage->location;

            if (!downloadPackage($url, $modx->getOption('core_path') . 'packages/' . $foundPackage->signature . '.transport.zip')) {
                return array(
                    'success' => 0,
                    'message' => "Could not download package <b>{$packageName}</b>.",
                );
            }

            /** @var object $package */
            $package = $modx->newObject($packageClass);
            $package->set('signature', (string)$foundPackage->signature);
            $package->fromArray(array(
                'created' => date('Y-m-d h:i:s'),
                'updated' => null,
                'state' => 1,
                'workspace' => 1,
                'provider' => $provider->get('id'),
                'source' => $foundPackage->signature . '.transport.zip',
                'package_name' => $packageName,
                'version_major' => (int)($versionSignature[0] ?? 0),
                'version_minor' => (int)($versionSignature[1] ?? 0),
                'version_patch' => (int)($versionSignature[2] ?? 0),
            ));

            if (!empty($sig[2])) {
                $r = preg_split('/([0-9]+)/', $sig[2], -1, PREG_SPLIT_DELIM_CAPTURE);
                if (is_array($r) && !empty($r)) {
                    $package->set('release', $r[0]);
                    $package->set('release_index', (isset($r[1]) ? $r[1] : '0'));
                } else {
                    $package->set('release', $sig[2]);
                }
            }

            if ($package->save() && $package->install()) {
                return array(
                    'success' => 1,
                    'message' => "<b>{$packageName}</b> was successfully installed",
                );
            }

            return array(
                'success' => 0,
                'message' => "Could not save/install package <b>{$packageName}</b>",
            );
        }

        return array(
            'success' => 0,
            'message' => "Could not find <b>{$packageName}</b> in MODX repository",
        );
    }
}

if (!function_exists('downloadPackage')) {
    function downloadPackage($src, $dst) {
        if (ini_get('allow_url_fopen')) {
            $file = @file_get_contents($src);
        } else {
            if (function_exists('curl_init')) {
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $src);
                curl_setopt($ch, CURLOPT_HEADER, 0);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                curl_setopt($ch, CURLOPT_TIMEOUT, 180);
                $safeMode = @ini_get('safe_mode');
                $openBasedir = @ini_get('open_basedir');
                if (empty($safeMode) && empty($openBasedir)) {
                    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
                }

                $file = curl_exec($ch);
                curl_close($ch);
            } else {
                return false;
            }
        }
        if ($file === false || $file === '') {
            return false;
        }
        if (@file_put_contents($dst, $file) === false) {
            return false;
        }

        return file_exists($dst) && filesize($dst) > 0;
    }
}

$success = false;
$xPDOTransport = class_exists('xPDOTransport') ? 'xPDOTransport' : '\\xPDO\\Transport\\xPDOTransport';
switch (@$options[$xPDOTransport::PACKAGE_ACTION]) {
    case $xPDOTransport::ACTION_INSTALL:
    case $xPDOTransport::ACTION_UPGRADE:
        /** @var object $modx */
        $modx = &$object->xpdo;
        $providerClass = class_exists('MODX\\Revolution\\Transport\\modTransportProvider')
            ? 'MODX\\Revolution\\Transport\\modTransportProvider'
            : 'transport.modTransportProvider';
        $packageClass = class_exists('MODX\\Revolution\\Transport\\modTransportPackage')
            ? 'MODX\\Revolution\\Transport\\modTransportPackage'
            : 'transport.modTransportPackage';

        /* Checking and installing optional packages */
        $packages = array(
            'pdoTools' => '2.1.0-pl',
        );

        foreach ($packages as $package_name => $version) {
            $installed = $modx->getIterator($packageClass, array('package_name' => $package_name));
            $needsInstall = true;
            /** @var object $package */
            foreach ($installed as $package) {
                if (method_exists($package, 'compareVersion')) {
                    if ($package->compareVersion($version, '<=')) {
                        $modx->log($modx::LOG_LEVEL_INFO, "Package <b>{$package_name}</b> is already installed (meets required version {$version}).");
                        continue(2);
                    }
                    // Installed but below required version: try to upgrade.
                    continue;
                }

                if ($package->get('installed')) {
                    $modx->log($modx::LOG_LEVEL_WARN, "Package <b>{$package_name}</b> is installed, but version could not be verified automatically. Please ensure version {$version}+ is installed.");
                    continue(2);
                }
            }

            if (!$needsInstall) {
                continue;
            }

            $modx->log($modx::LOG_LEVEL_INFO, "Trying to install <b>{$package_name}</b> (optional dependency). Please wait...");
            $response = installPackage($package_name, $providerClass, $packageClass);
            $level = !empty($response['success'])
                ? $modx::LOG_LEVEL_INFO
                : $modx::LOG_LEVEL_WARN;
            $message = $response['message'];
            if (empty($response['success'])) {
                $message .= " You can install/upgrade <b>{$package_name}</b> >= {$version} manually if needed.";
            }
            $modx->log($level, $message);
        }

        $success = true;
        break;

    case $xPDOTransport::ACTION_UNINSTALL:
        $success = true;
        break;
}

return $success;
