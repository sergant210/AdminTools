<?php
/**
 * Static guard against legacy MODX 2 API usage.
 *
 * Usage:
 *   php tests/guard/legacy_api_guard.php
 *   php tests/guard/legacy_api_guard.php --strict
 *   php tests/guard/legacy_api_guard.php --allowlist=tests/guard/allowlist.json
 */

declare(strict_types=1);

$root = realpath(dirname(__DIR__, 2));
if ($root === false) {
    fwrite(STDERR, "Cannot resolve project root\n");
    exit(2);
}

$args = $argv;
array_shift($args);
$strict = in_array('--strict', $args, true);
$allowlistPath = $root . '/tests/guard/allowlist.json';
foreach ($args as $arg) {
    if (strpos($arg, '--allowlist=') === 0) {
        $allowlistPath = substr($arg, strlen('--allowlist='));
        if ($allowlistPath !== '' && $allowlistPath[0] !== '/') {
            $allowlistPath = $root . '/' . $allowlistPath;
        }
    }
}

$allowlist = [];
$allowlistUsed = [];
if (!$strict) {
    if (!is_file($allowlistPath)) {
        fwrite(STDERR, "Allowlist not found: {$allowlistPath}\nRun with --strict to scan without allowlist.\n");
        exit(2);
    }
    $data = json_decode((string)file_get_contents($allowlistPath), true);
    if (!is_array($data)) {
        fwrite(STDERR, "Invalid allowlist JSON: {$allowlistPath}\n");
        exit(2);
    }
    $entries = isset($data['entries']) && is_array($data['entries']) ? $data['entries'] : $data;
    foreach ($entries as $i => $entry) {
        if (!is_array($entry)) {
            fwrite(STDERR, "Invalid allowlist entry at index {$i}: must be object\n");
            exit(2);
        }
        $rule = trim((string)($entry['rule'] ?? ''));
        $file = trim((string)($entry['file'] ?? ''));
        $contains = (string)($entry['contains'] ?? '');
        $issue = trim((string)($entry['issue'] ?? ''));
        $note = trim((string)($entry['note'] ?? ''));
        if ($rule === '' || $file === '' || trim($contains) === '' || $issue === '' || $note === '') {
            fwrite(STDERR, "Invalid allowlist entry at index {$i}: rule, file, contains, issue, note are required\n");
            exit(2);
        }
        $allowlist[] = [
            'rule' => $rule,
            'file' => normalizePath($file),
            'contains' => $contains,
            'issue' => $issue,
            'note' => $note,
        ];
        $allowlistUsed[] = false;
    }
}

$rules = [
    [
        'name' => 'legacy-model-require',
        'description' => 'Legacy MODX 2 model/core path reference via MODX_CORE_PATH . \'model/modx/...\' (removed in MODX 3)',
        'pattern' => '/MODX_CORE_PATH\s*\.\s*\'model\/modx\//',
        'filePatterns' => ['*.php'],
        'scan' => ['core', '_build'],
        'exclude' => [
            'core/components/admintools/services/atcachemanager.class.php', // compat layer fallback (issue #39)
            '_build/includes/bootstrap.php', // build compat bootstrap (issue #41)
        ],
    ],
    [
        'name' => 'legacy-short-class-api',
        'description' => 'Legacy short MODX 2/xPDO class/API names in extends/instanceof/new/type hints/getService/newObject-style calls (use compat layer or namespaced classes)',
        'pattern' => '/\b(?:extends|instanceof|new)\s+(?:modX|modProcessor|modObject(?:Create|Update|Remove|Get|GetList|Processor)?Processor|modSystemEvent|modCacheManager|modAction|modRestCurlClient|xPDO)\b|\b(?:modX|modProcessor|modObject(?:Create|Update|Remove|Get|GetList|Processor)?Processor|modSystemEvent|modCacheManager|modAction|modRestCurlClient|xPDO)\s+\$[A-Za-z_]|getService\(\s*[\'\"]rest\.modRestCurlClient[\'\"]\s*\)|(?:newObject|getObject|loadClass|setClassAlias)\(\s*[\'\"](?:modAction|modX|modProcessor|modSystemEvent|modCacheManager|modRestCurlClient)[\'\"]\s*\)/',
        'filePatterns' => ['*.php'],
        'scan' => ['core', '_build'],
        'exclude' => [
            'core/components/admintools/services/atcachemanager.class.php', // compat layer (issue #39)
            '_build/includes/bootstrap.php', // build compat bootstrap (issue #41)
        ],
    ],
    [
        'name' => 'xpdo-schema-version-1.1',
        'description' => 'xPDO schema uses legacy version="1.1" (MODX 3 packaging expects version="3.0")',
        'pattern' => '/\bversion="1\.1"/',
        'filePatterns' => ['*.xml'],
        'scan' => ['core/components/admintools/model/schema'],
        'exclude' => [],
    ],
    [
        'name' => 'xpdo-schema-myisam',
        'description' => 'xPDO schema/map uses MyISAM engine (deprecated for MODX 3 / MySQL 8+ defaults)',
        'pattern' => '/\bMyISAM\b/i',
        'filePatterns' => ['*.xml', '*.php'],
        'scan' => ['core/components/admintools/model'],
        'exclude' => [],
    ],
];

$violations = [];
foreach ($rules as $rule) {
    $files = collectFiles($root, $rule['scan'], $rule['filePatterns'], $rule['exclude']);
    foreach ($files as $file) {
        $lines = @file($file);
        if (!is_array($lines)) {
            continue;
        }
        $rel = normalizePath(substr($file, strlen($root) + 1));
        foreach ($lines as $index => $line) {
            if (!preg_match($rule['pattern'], $line)) {
                continue;
            }
            $lineNo = $index + 1;
            $text = rtrim($line, "\r\n");
            if (isAllowlisted($allowlist, $allowlistUsed, $rule['name'], $rel, $text)) {
                continue;
            }
            $violations[] = [
                'rule' => $rule['name'],
                'file' => $rel,
                'line' => $lineNo,
                'text' => trim($text),
            ];
        }
    }
}

$unusedAllowlist = [];
foreach ($allowlist as $i => $entry) {
    if (empty($allowlistUsed[$i])) {
        $unusedAllowlist[] = $entry;
    }
}

if (!empty($violations) || !empty($unusedAllowlist)) {
    if (!empty($violations)) {
        fwrite(STDERR, "Legacy MODX API guard FAILED (" . count($violations) . " violation(s))\n");
        foreach ($violations as $v) {
            fwrite(STDERR, "- [{$v['rule']}] {$v['file']}:{$v['line']}: {$v['text']}\n");
        }
    }
    if (!empty($unusedAllowlist)) {
        fwrite(STDERR, "Unused allowlist entries (" . count($unusedAllowlist) . "): remove fixed debt entries\n");
        foreach ($unusedAllowlist as $entry) {
            fwrite(STDERR, "- [{$entry['rule']}] {$entry['file']}: {$entry['contains']}\n");
        }
    }
    fwrite(STDERR, "\nIf this is known migration debt, add a specific allowlist entry in tests/guard/allowlist.json with issue reference.\n");
    fwrite(STDERR, "Run with --strict to ignore allowlist and show full debt.\n");
    exit(1);
}

echo "Legacy MODX API guard OK\n";
echo "Rules: " . count($rules) . ", scanned files: " . count(scannedFilesForSummary($root, $rules)) . ", allowlist: " . ($strict ? 'disabled (--strict)' : (basename($allowlistPath) . ' (' . count($allowlist) . ' entries)')) . "\n";
exit(0);

function collectFiles(string $root, array $dirs, array $filePatterns, array $exclude): array
{
    $result = [];
    foreach ($dirs as $dir) {
        $path = $root . '/' . $dir;
        if (is_file($path)) {
            $files = [$path];
        } elseif (is_dir($path)) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
            $files = [];
            foreach ($iterator as $item) {
                /** @var SplFileInfo $item */
                if (!$item->isFile()) {
                    continue;
                }
                $files[] = $item->getPathname();
            }
        } else {
            continue;
        }
        foreach ($files as $file) {
            $rel = normalizePath(substr($file, strlen($root) + 1));
            if (isExcluded($rel, $exclude)) {
                continue;
            }
            if (!matchesAnyPattern(basename($file), $filePatterns)) {
                continue;
            }
            $result[$file] = $file;
        }
    }
    ksort($result);
    return array_values($result);
}

function isExcluded(string $rel, array $exclude): bool
{
    foreach ($exclude as $item) {
        $item = normalizePath($item);
        if ($item === '') {
            continue;
        }
        if ($rel === $item || strpos($rel, rtrim($item, '/') . '/') === 0) {
            return true;
        }
    }
    return false;
}

function matchesAnyPattern(string $basename, array $patterns): bool
{
    foreach ($patterns as $pattern) {
        if (fnmatch($pattern, $basename)) {
            return true;
        }
    }
    return false;
}

function normalizePath(string $path): string
{
    return str_replace('\\', '/', $path);
}

function isAllowlisted(array $allowlist, array &$allowlistUsed, string $rule, string $file, string $line): bool
{
    $trimmed = trim($line);
    foreach ($allowlist as $i => $entry) {
        if ($entry['rule'] !== $rule) {
            continue;
        }
        if ($entry['file'] !== $file) {
            continue;
        }
        $contains = trim((string)$entry['contains']);
        if ($contains !== '' && ($trimmed === $contains || strpos($line, $entry['contains']) !== false)) {
            $allowlistUsed[$i] = true;
            return true;
        }
    }
    return false;
}

function scannedFilesForSummary(string $root, array $rules): array
{
    $files = [];
    foreach ($rules as $rule) {
        foreach (collectFiles($root, $rule['scan'], $rule['filePatterns'], $rule['exclude']) as $file) {
            $files[$file] = true;
        }
    }
    ksort($files);
    return array_keys($files);
}
