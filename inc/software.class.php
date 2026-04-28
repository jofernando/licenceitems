<?php

class PluginLicenceitemsSoftware extends CommonGLPI
{

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        if ($item->getType() === 'Software') {
            return sprintf(
                '<span class="d-flex align-items-center">
                    <i class="ti ti-license me-2"></i>
                    Licenças - Itens Afetados
                </span>'
            );
        }

        return '';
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
        echo "<h2>Licenças - Itens Afetados</h2>";

        $licenses = $DB->request([
            'SELECT' => [
                'id',
                'name'
            ],
            'FROM' => 'glpi_softwarelicenses',
            'WHERE' => [
                'softwares_id' => $software_id
            ],
            'ORDER' => [
                'name ASC'
            ]
        ]);

        if (count($licenses) < 1) {
            echo "<table class='tab_cadre_fixe'>";
            echo "<tr><th>Nenhuma licença encontrada</th></tr>";
            echo "</table>";
            echo "</div>";
            return;
        }

        foreach ($licenses as $row) {

            echo "<br><br>";
            echo "<table class='tab_cadre_fixe'>";
            echo "<tr>";
            echo "<th style='font-size:16px'>";
            echo htmlspecialchars($row['name']);
            echo "</th>";
            echo "</tr>";
            echo "</table>";

            $license = new SoftwareLicense();

            if ($license->getFromDB((int)$row['id'])) {

                // AQUI está a solução correta:
                Item_SoftwareLicense::showForLicense($license);
            }
        }

        echo "</div>";
    }
}
