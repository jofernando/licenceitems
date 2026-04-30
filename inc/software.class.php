<?php

class PluginLicenceitemsSoftware extends CommonGLPI
{
    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        if ($item->getType() !== 'Software') {
            return '';
        }

        return sprintf(
            '<span class="d-flex align-items-center">'
            . '<i class="ti ti-shield-check me-2"></i>'
            . '%s'
            . '</span>',
            htmlescape('Compliance de Instalação')
        );
    }

    public static function displayTabContentForItem(
        CommonGLPI $item,
        $tabnum = 1,
        $withtemplate = 0
    ) {
        if ($item->getType() === 'Software') {
            self::showForSoftware($item);
        }

        return true;
    }

    public static function showForSoftware(Software $software)
    {
        global $DB;

        $software_id = (int)$software->fields['id'];

        echo "<div class='center'>";
        echo "<h2>Compliance de Instalação</h2>";

        $licencas = $DB->request([
            'SELECT' => ['id', 'name'],
            'FROM'   => 'glpi_softwarelicenses',
            'WHERE'  => ['softwares_id' => $software_id],
        ]);

        $installations = self::instalacoes($software_id);
        $affected_items = [];

        foreach ($licencas as $licenca) {
            $iterator = self::itens_afetados($licenca['id']);

            foreach ($iterator as $row) {
                $row['license_id']   = $licenca['id'];
                $row['license_name'] = $licenca['name'];
                $affected_items[] = $row;
            }
        }

        self::tabela($installations, $affected_items);

        echo "</div>";
    }

    public static function instalacoes($searchID, $crit = 'softwares_id')
    {
        global $CFG_GLPI, $DB;

        $item_version_table = Item_SoftwareVersion::getTable(Item_SoftwareVersion::class);

        $queries = [];
        foreach ($CFG_GLPI['software_types'] as $itemtype) {
            $canshowitems[$itemtype] = $itemtype::canView();
            $itemtable = $itemtype::getTable();
            $query = [
                'SELECT' => [
                    $item_version_table . '.*',
                    'glpi_softwareversions.name AS version',
                    'glpi_softwareversions.softwares_id AS sID',
                    'glpi_softwareversions.id AS vID',
                    "{$itemtable}.name AS itemname",
                    "{$itemtable}.id AS iID",
                    new QueryExpression($DB::quoteValue($itemtype), 'item_type'),
                ],
                'FROM'   => $item_version_table,
                'INNER JOIN' => [
                    'glpi_softwareversions' => [
                        'FKEY'   => [
                            $item_version_table     => 'softwareversions_id',
                            'glpi_softwareversions' => 'id',
                        ],
                    ],
                ],
                'LEFT JOIN' => [
                    $itemtable => [
                        'FKEY'   => [
                            $item_version_table  => 'items_id',
                            $itemtable        => 'id', [
                                'AND' => [
                                    $item_version_table . '.itemtype'  => $itemtype,
                                ],
                            ],
                        ],
                    ],
                ],
                'WHERE'     => [
                    "glpi_softwareversions.$crit"                => $searchID,
                    'glpi_items_softwareversions.is_deleted'     => 0,
                ],
            ];
            if ($DB->fieldExists($itemtable, 'serial')) {
                $query['SELECT'][] = $itemtable . '.serial';
            } else {
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), $itemtable . ".serial");
            }
            if ($DB->fieldExists($itemtable, 'otherserial')) {
                $query['SELECT'][] = $itemtable . '.otherserial';
            } else {
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), $itemtable . ".otherserial");
            }
            if ($DB->fieldExists($itemtable, 'users_id')) {
                $query['SELECT'][] = 'glpi_users.name AS username';
                $query['SELECT'][] = 'glpi_users.id AS userid';
                $query['SELECT'][] = 'glpi_users.realname AS userrealname';
                $query['SELECT'][] = 'glpi_users.firstname AS userfirstname';
                $query['LEFT JOIN']['glpi_users'] = [
                    'FKEY'   => [
                        $itemtable     => 'users_id',
                        'glpi_users'   => 'id',
                    ],
                ];
            } else {
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), $itemtable . ".username");
                $query['SELECT'][] = new QueryExpression($DB::quoteValue('-1'), $itemtable . ".userid");
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), $itemtable . ".userrealname");
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), $itemtable . ".userfirstname");
            }
            if ($DB->fieldExists($itemtable, 'entities_id')) {
                $query['SELECT'][] = 'glpi_entities.completename AS entity';
                $query['LEFT JOIN']['glpi_entities'] = [
                    'FKEY'   => [
                        $itemtable     => 'entities_id',
                        'glpi_entities'   => 'id',
                    ],
                ];
                $query['WHERE'] += getEntitiesRestrictCriteria($itemtable, '', '', true);
            } else {
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), 'entity');
            }
            if ($DB->fieldExists($itemtable, 'locations_id')) {
                $query['SELECT'][] = 'glpi_locations.completename AS location';
                $query['LEFT JOIN']['glpi_locations'] = [
                    'FKEY'   => [
                        $itemtable     => 'locations_id',
                        'glpi_locations'   => 'id',
                    ],
                ];
            } else {
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), 'location');
            }
            if ($DB->fieldExists($itemtable, 'states_id')) {
                $query['SELECT'][] = 'glpi_states.name AS state';
                $query['LEFT JOIN']['glpi_states'] = [
                    'FKEY'   => [
                        $itemtable     => 'states_id',
                        'glpi_states'   => 'id',
                    ],
                ];
            } else {
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), 'state');
            }
            if ($DB->fieldExists($itemtable, 'groups_id')) {
                $query['SELECT'][] = 'glpi_groups.name AS groupe';
                $query['LEFT JOIN']['glpi_groups'] = [
                    'FKEY'   => [
                        $itemtable     => 'groups_id',
                        'glpi_groups'   => 'id',
                    ],
                ];
            } else {
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), 'groupe');
            }
            if ($DB->fieldExists($itemtable, 'is_deleted')) {
                $query['WHERE']["{$itemtable}.is_deleted"] = 0;
            }
            if ($DB->fieldExists($itemtable, 'is_template')) {
                $query['WHERE']["{$itemtable}.is_template"] = 0;
            }
            $queries[] = $query;
        }
        $union = new QueryUnion($queries, true);
        $criteria = [
            'SELECT' => [],
            'FROM'   => $union,
            'LIMIT'  => $_SESSION['glpilist_limit'],
        ];
        $iterator = $DB->request($criteria);

        return $iterator;
    }

    /*
    * Get items affected by a software license
    * @param int $searchID Software License ID
    */
    public static function itens_afetados(int $searchID) {
        global $CFG_GLPI, $DB;


        $item_license_table = Item_SoftwareLicense::getTable(Item_SoftwareLicense::class);

        $queries = [];
        foreach ($CFG_GLPI['software_types'] as $itemtype) {
            $canshowitems[$itemtype] = $itemtype::canView();
            $itemtable = $itemtype::getTable();
            $query = [
                'SELECT' => [
                    $item_license_table . '.*',
                    'glpi_softwarelicenses.name AS license',
                    'glpi_softwarelicenses.id AS vID',
                    'glpi_softwarelicenses.softwares_id AS softid',
                    "{$itemtable}.name AS itemname",
                    "{$itemtable}.id AS iID",
                    new QueryExpression($DB::quoteValue($itemtype), 'item_type'),
                ],
                'FROM'   => $item_license_table,
                'INNER JOIN' => [
                    'glpi_softwarelicenses' => [
                        'FKEY'   => [
                            $item_license_table     => 'softwarelicenses_id',
                            'glpi_softwarelicenses' => 'id',
                        ],
                    ],
                ],
                'LEFT JOIN' => [
                    $itemtable => [
                        'FKEY'   => [
                            $item_license_table     => 'items_id',
                            $itemtable              => 'id',
                        ],
                        'AND' => [
                            $item_license_table . '.itemtype'  => $itemtype,
                        ],
                    ],
                ],
                'WHERE'     => [
                    'glpi_softwarelicenses.id'                   => $searchID,
                    'glpi_items_softwarelicenses.is_deleted'     => 0,
                ],
            ];
            if ($DB->fieldExists($itemtable, 'serial')) {
                $query['SELECT'][] = $itemtable . '.serial';
            } else {
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), $itemtable . ".serial");
            }
            if ($DB->fieldExists($itemtable, 'otherserial')) {
                $query['SELECT'][] = $itemtable . '.otherserial';
            } else {
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), $itemtable . ".otherserial");
            }
            if ($DB->fieldExists($itemtable, 'users_id')) {
                $query['SELECT'][] = 'glpi_users.name AS username';
                $query['SELECT'][] = 'glpi_users.id AS userid';
                $query['SELECT'][] = 'glpi_users.realname AS userrealname';
                $query['SELECT'][] = 'glpi_users.firstname AS userfirstname';
                $query['LEFT JOIN']['glpi_users'] = [
                    'FKEY'   => [
                        $itemtable     => 'users_id',
                        'glpi_users'   => 'id',
                    ],
                ];
            } else {
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), $itemtable . ".username");
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), $itemtable . ".userid");
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), $itemtable . ".userrealname");
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), $itemtable . ".userfirstname");
            }
            $entity_fkey  = Entity::getForeignKeyField();
            $entity_table = Entity::getTable();
            if ($DB->fieldExists($itemtable, $entity_fkey)) {
                $query['SELECT'][] = sprintf('%s.completename AS entity', $entity_table);
                $query['LEFT JOIN'][$entity_table] = [
                    'FKEY'   => [
                        $itemtable    => $entity_fkey,
                        $entity_table => 'id',
                    ],
                ];
                $query['WHERE'] += getEntitiesRestrictCriteria($itemtable, '', '', true);
            } else {
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), 'entity');
            }
            $location_fkey  = Location::getForeignKeyField();
            $location_table = Location::getTable();
            if ($DB->fieldExists($itemtable, $location_fkey)) {
                $query['SELECT'][] = sprintf('%s.completename AS location', $location_table);
                $query['LEFT JOIN'][$location_table] = [
                    'FKEY'   => [
                        $itemtable      => $location_fkey,
                        $location_table => 'id',
                    ],
                ];
            } else {
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), 'location');
            }
            $state_fkey  = State::getForeignKeyField();
            $state_table = State::getTable();
            if ($DB->fieldExists($itemtable, $state_fkey)) {
                $query['SELECT'][] = sprintf('%s.name AS state', $state_table);
                $query['LEFT JOIN'][$state_table] = [
                    'FKEY'   => [
                        $itemtable   => $state_fkey,
                        $state_table => 'id',
                    ],
                ];
            } else {
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), 'state');
            }
            $group_fkey  = Group::getForeignKeyField();
            $group_table = Group::getTable();
            if ($DB->fieldExists($itemtable, $group_fkey)) {
                $query['SELECT'][] = sprintf('%s.name AS groupe', $group_table);
                $query['LEFT JOIN'][$group_table] = [
                    'FKEY'   => [
                        $itemtable    => $group_fkey,
                        $group_table  => 'id',
                    ],
                ];
            } else {
                $query['SELECT'][] = new QueryExpression($DB::quoteValue(''), 'groupe');
            }
            if ($DB->fieldExists($itemtable, 'is_deleted')) {
                $query['WHERE']["{$itemtable}.is_deleted"] = 0;
            }
            if ($DB->fieldExists($itemtable, 'is_template')) {
                $query['WHERE']["{$itemtable}.is_template"] = 0;
            }
            $queries[] = $query;
        }

        // Add SoftwareLicense_User
        $license_users_table = SoftwareLicense_User::getTable();
        $users_table = User::getTable();
        $entity_table = Entity::getTable();
        $location_table = Location::getTable();

        $user_query = [
            'SELECT' => [
                "$license_users_table.id",
                "$license_users_table.users_id AS items_id",
                new QueryExpression($DB::quoteValue(User::class), 'itemtype'),
                "$license_users_table.softwarelicenses_id",
                new QueryExpression($DB::quoteValue(0), 'id_deleted'),
                new QueryExpression($DB::quoteValue(0), 'is_dynamic'),
                'glpi_softwarelicenses.name AS license',
                'glpi_softwarelicenses.id AS vID',
                'glpi_softwarelicenses.softwares_id AS softid',
                User::getFriendlyNameFields('itemname'),
                "$users_table.id AS iID",
                new QueryExpression($DB::quoteValue(User::class), 'item_type'),
                new QueryExpression($DB::quoteValue(''), "serial"),
                new QueryExpression($DB::quoteValue(''), "otherserial"),
                new QueryExpression($DB::quoteValue(''), "username"),
                new QueryExpression($DB::quoteValue(-1), "userid"),
                new QueryExpression($DB::quoteValue(''), "userrealname"),
                new QueryExpression($DB::quoteValue(''), "userfirstname"),
                new QueryExpression($DB::quoteValue(''), "entity"),
                Location::getFriendlyNameFields('location'),
                new QueryExpression($DB::quoteValue(''), "state"),
                new QueryExpression($DB::quoteValue(''), "group"),
            ],
            'FROM' => $users_table,
            'LEFT JOIN' => [
                $license_users_table => [
                    'FKEY' => [
                        $users_table         => 'id',
                        $license_users_table => 'users_id',
                    ],
                ],
                $entity_table => [
                    'FKEY' => [
                        $users_table  => 'entities_id',
                        $entity_table => 'id',
                    ],
                ],
                $location_table => [
                    'FKEY' => [
                        $users_table      => Location::getForeignKeyField(),
                        $location_table   => 'id',
                    ],
                ],
            ],
            'INNER JOIN' => [
                'glpi_softwarelicenses' => [
                    'FKEY' => [
                        $license_users_table     => 'softwarelicenses_id',
                        'glpi_softwarelicenses' => 'id',
                    ],
                ],
            ],
            'WHERE' => [
                'glpi_softwarelicenses.id' => $searchID,
                'glpi_users.is_deleted'    => 0,
            ],
            'ORDER' => "$users_table.name",
        ];

        $queries[] = $user_query;

        $union = new QueryUnion($queries, true);
        $criteria = [
            'SELECT' => [],
            'FROM'   => $union,
            'LIMIT'  => $_SESSION['glpilist_limit'],
        ];
        $iterator = $DB->request($criteria);

        return $iterator;
    }

    public static function tabela($installations, $affected_items)
    {
        /*
        =========================================================
        1. Indexar instalações por usuário
        =========================================================
        */

        $installed_by_user = [];

        foreach ($installations as $row) {

            $install_user_id = (int)($row['userid'] ?? 0);

            if ($install_user_id <= 0) {
                continue;
            }

            if (!isset($installed_by_user[$install_user_id])) {
                $installed_by_user[$install_user_id] = [];
            }

            $installed_by_user[$install_user_id][] = [
                'itemtype' => $row['itemtype'] ?? '',
                'itemname' => $row['itemname'] ?? '',
                'itemid'   => $row['iID'] ?? 0,
                'userid'   => $install_user_id,
                'username' => $row['username'] ?? ''
            ];
        }


        /*
        =========================================================
        2. Montar tabela final
        =========================================================
        */

        echo "<table class='tab_cadre_fixehov'>";
        echo "<tr>";
        echo "<th>Licença</th>";
        echo "<th>Tipo do item</th>";
        echo "<th>Nome</th>";
        echo "<th>Usuário</th>";
        echo "<th>Possui instalação?</th>";
        echo "<th>Ativo com software instalado</th>";
        echo "</tr>";

        foreach ($affected_items as $row) {

            $license_name = $row['license_name'] ?? '';
            $item_type = $row['itemtype'] ?? '';
            $item_name = $row['itemname'] ?? '';
            $username  = $row['username'] ?? '';
            $user_id   = (int)($row['userid'] ?? 0);

            /*
            =========================================================
            Regra especial:
            quando itemtype = User
            userid vem como -1
            e o ID real do usuário está em iID
            =========================================================
            */

            if ($item_type === 'User' && $user_id <= 0) {
                $user_id = (int)($row['iID'] ?? 0);

                if (empty($username)) {
                    $username = $item_name;
                }
            }

            if ($user_id <= 0) {
                $username = 'Sem usuário vinculado';
            }

            /*
            =========================================================
            Verificar instalação
            =========================================================
            */

            $has_installation = 'Não';
            $installed_assets = '-';

            if (
                $user_id > 0 &&
                isset($installed_by_user[$user_id])
            ) {
                $has_installation = 'Sim';

                $names = [];

                foreach ($installed_by_user[$user_id] as $install) {
                    $names[] = $install['itemname'];
                }

                $installed_assets = implode(', ', array_unique($names));
            }

            echo "<tr>";

            echo "<td><a href='" . htmlescape(SoftwareLicense::getFormURLWithID($row['license_id'])) . "'>$license_name</a></td>";
            echo "<td>" . htmlescape($item_type) . "</td>";
            echo "<td><a href='" . htmlescape($item_type::getFormURLWithID($row['iID'])) . "'>$item_name</a></td>";
            echo "<td>";
                if ($item_type != 'User' && $user_id > 0) {
                    echo formatUserLink(
                        $row['userid'],
                        $row['username'],
                        $row['userrealname'],
                        $row['userfirstname'],
                    );
                } else {
                    echo "<a href='" . htmlescape($item_type::getFormURLWithID($row['iID'])) . "'>$item_name</a>";
                }
            echo "</td>";
            echo "<td><strong>" . htmlescape($has_installation) . "</strong></td>";
            echo "<td>";
                foreach ($installed_by_user[$user_id] as $install) {
                    echo "<a href='" . htmlescape($install['itemtype']::getFormURLWithID($install['itemid'])) . "'>" . htmlescape($install['itemname']) . "</a><br>";
                }
            echo "</td>";

            echo "</tr>";
        }

        echo "</table>";
    }
}
