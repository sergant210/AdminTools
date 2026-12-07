<?php

if ($object->xpdo) {
    /** @var modX $modx */
    $modx =& $object->xpdo;

    $xPDOTransport = class_exists('xPDOTransport') ? 'xPDOTransport' : '\\xPDO\\Transport\\xPDOTransport';

    switch ($options[$xPDOTransport::PACKAGE_ACTION]) {
        case $xPDOTransport::ACTION_INSTALL:
        case $xPDOTransport::ACTION_UPGRADE:
            $corePath = $modx->getOption('admintools_core_path', null, $modx->getOption('core_path') . 'components/admintools/');
            $modelPath = $corePath . 'model/';
            $isMODX3 = class_exists('MODX\\Revolution\\modX');
            if ($isMODX3) {
                $loaded = $modx->addPackage('AdminTools\\Model', $corePath . 'src/', null, 'AdminTools\\');
                if (!$loaded) {
                    $modx->log($modx::LOG_LEVEL_ERROR, '[AdminTools] Could not load MODX 3 model package, skipping table resolver.');
                    break;
                }
                $aliases = array(
                    'adminNotes' => 'AdminTools\\Model\\adminNotes',
                    'adminToolsPermissions' => 'AdminTools\\Model\\adminToolsPermissions',
                );
                foreach ($aliases as $short => $fqcn) {
                    if (class_exists($fqcn) && !class_exists($short)) {
                        class_alias($fqcn, $short);
                    }
                }
            } else {
                $modx->addPackage('admintools', $modelPath);
            }

            $manager = $modx->getManager();
            $objects = array();
            $schemaFile = $modelPath . 'schema/admintools.mysql.schema.xml';
            if ($isMODX3) {
                $v3SchemaFile = $modelPath . 'schema/admintools.mysql.schema.v3.xml';
                if (!is_file($v3SchemaFile)) {
                    $modx->log($modx::LOG_LEVEL_ERROR, '[AdminTools] MODX 3 schema not found: ' . $v3SchemaFile);
                    break;
                }
                $schemaFile = $v3SchemaFile;
            }
            if (is_file($schemaFile)) {
                $schema = new SimpleXMLElement($schemaFile, 0, true);
                if (isset($schema->object)) {
                    foreach ($schema->object as $obj) {
                        $class = (string)$obj['class'];
                        if ($isMODX3 && strpos($class, '\\') === false) {
                            $class = 'AdminTools\\Model\\' . $class;
                        }
                        $objects[] = $class;
                    }
                }
                unset($schema);
            } else {
                $modx->log(1, "Error of loading xml schema: " . $schemaFile);
            }
            foreach ($objects as $tmp) {
                $table = $modx->getTableName($tmp);
                $sql = "SHOW TABLES LIKE '".trim($table,'`')."'";
                $stmt = $modx->prepare($sql);
                $newTable = true;
                if ($stmt->execute() && $stmt->fetchAll()) {
                    $newTable = false;
                }
                // If the table is just created
                if ($newTable) {
                    $manager->createObjectContainer($tmp);
                } else {
                    // If the table exists
                    // 1. Operate with tables
                    $tableFields = array();
                    $c = $modx->prepare("SHOW COLUMNS IN {$table}");
                    $c->execute();
                    while ($cl = $c->fetch(PDO::FETCH_ASSOC)) {
                        $tableFields[$cl['Field']] = $cl['Field'];
                    }
                    foreach ($modx->getFields($tmp) as $field => $v) {
                        if (in_array($field, $tableFields)) {
                            unset($tableFields[$field]);
                            $manager->alterField($tmp, $field);
                        } else {
                            $manager->addField($tmp, $field);
                        }
                    }
                    foreach ($tableFields as $field) {
                        $manager->removeField($tmp, $field);
                    }
                    // 2. Operate with indexes
                    $indexes = array();
                    $c = $modx->prepare("SHOW INDEX FROM {$modx->getTableName($tmp)}");
                    $c->execute();
                    while ($cl = $c->fetch(PDO::FETCH_ASSOC)) {
                        $indexes[$cl['Key_name']] = $cl['Key_name'];
                    }
                    foreach ($modx->getIndexMeta($tmp) as $name => $meta) {
                        if (in_array($name, $indexes)) {
                            unset($indexes[$name]);
                        } else {
                            $manager->addIndex($tmp, $name);
                        }
                    }
                    foreach ($indexes as $index) {
                        $manager->removeIndex($tmp, $index);
                    }

                    // 3. Migrate legacy MyISAM tables to InnoDB
                    $tableName = $modx->getTableName($tmp);
                    $plainTableName = trim($tableName, '`');
                    $statusStmt = $modx->prepare('SHOW TABLE STATUS LIKE :table');
                    if ($statusStmt && $statusStmt->bindValue(':table', $plainTableName) && $statusStmt->execute()) {
                        $row = $statusStmt->fetch(PDO::FETCH_ASSOC);
                        $engine = is_array($row) && isset($row['Engine']) ? strtoupper((string)$row['Engine']) : '';
                        if ($engine === 'MYISAM') {
                            $altered = $modx->exec('ALTER TABLE ' . $tableName . ' ENGINE=InnoDB');
                            if ($altered !== false) {
                                $modx->log($modx::LOG_LEVEL_INFO, '[AdminTools] Converted table ' . $plainTableName . ' engine MyISAM -> InnoDB');
                            } else {
                                $modx->log($modx::LOG_LEVEL_WARN, '[AdminTools] Could not convert table ' . $plainTableName . ' engine to InnoDB');
                            }
                        }
                    }
                }
            }
            break;

        case $xPDOTransport::ACTION_UNINSTALL:
            break;
    }
}
return true;
