<?php

namespace AdminTools\Model\mysql;

use xPDO\xPDO;

class adminToolsPermissions extends \AdminTools\Model\adminToolsPermissions
{

    public static $metaMap = array (
        'package' => 'AdminTools\\Model',
        'version' => '3.0',
        'table' => 'admintools_permissions',
        'extends' => 'xPDO\\Om\\xPDOSimpleObject',
        'tableMeta' =>
        array (
            'engine' => 'InnoDB',
        ),
        'fields' =>
        array (
            'rid' => NULL,
            'principal' => NULL,
            'principal_type' => NULL,
            'priority' => 1,
            'weight' => NULL,
            'status' => 1,
        ),
        'fieldMeta' =>
        array (
            'rid' =>
            array (
                'dbtype' => 'int',
                'precision' => '10',
                'attributes' => 'unsigned',
                'phptype' => 'integer',
                'null' => false,
            ),
            'principal' =>
            array (
                'dbtype' => 'int',
                'precision' => '10',
                'attributes' => 'unsigned',
                'phptype' => 'integer',
                'null' => false,
            ),
            'principal_type' =>
            array (
                'dbtype' => 'varchar',
                'precision' => '5',
                'phptype' => 'string',
                'null' => false,
            ),
            'priority' =>
            array (
                'dbtype' => 'int',
                'precision' => '10',
                'attributes' => 'unsigned',
                'phptype' => 'integer',
                'null' => false,
                'default' => 1,
            ),
            'weight' =>
            array (
                'dbtype' => 'int',
                'precision' => '3',
                'attributes' => 'unsigned',
                'phptype' => 'integer',
                'null' => false,
            ),
            'status' =>
            array (
                'dbtype' => 'int',
                'precision' => '1',
                'attributes' => 'unsigned',
                'phptype' => 'boolean',
                'null' => false,
                'default' => 1,
            ),
        ),
        'indexes' =>
        array (
            'rid' =>
            array (
                'alias' => 'rid',
                'primary' => false,
                'unique' => false,
                'type' => 'BTREE',
                'columns' =>
                array (
                    'rid' =>
                    array (
                        'length' => '',
                        'collation' => 'A',
                        'null' => false,
                    ),
                ),
            ),
            'principal' =>
            array (
                'alias' => 'principal',
                'primary' => false,
                'unique' => false,
                'type' => 'BTREE',
                'columns' =>
                array (
                    'principal' =>
                    array (
                        'length' => '',
                        'collation' => 'A',
                        'null' => false,
                    ),
                ),
            ),
            'principal_type' =>
            array (
                'alias' => 'principal_type',
                'primary' => false,
                'unique' => false,
                'type' => 'BTREE',
                'columns' =>
                array (
                    'principal_type' =>
                    array (
                        'length' => '',
                        'collation' => 'A',
                        'null' => false,
                    ),
                ),
            ),
        ),
        'aggregates' =>
        array (
            'Resource' =>
            array (
                'class' => 'MODX\\Revolution\\modResource',
                'local' => 'rid',
                'foreign' => 'id',
                'cardinality' => 'one',
                'owner' => 'foreign',
            ),
        ),
    );

}
