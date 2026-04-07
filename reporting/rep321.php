<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_SUPPLIERANALYTIC';
$path_to_root = "..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/banking.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_category_db.inc");

print_inventory_purchase();

function print_inventory_purchase()
{
    global $path_to_root;

    $kit = $_POST['PARAM_0'] ?? '';
    $destination = $_POST['PARAM_1'] ?? '';

    include_once($path_to_root . "/reporting/includes/excel_report.inc");

    $dec = user_price_dec();
    $kits = get_item_kits($kit);

    $cols = [0, 60, 180, 230, 275, 400, 420, 465, 520];

    $headers = [
        _('ITEM CODE'), _('ITEM NAME'), _('USED PER PORTION (KG/LTR/PCS)'), _('UNIT'),
        _('WASTAGE (KG/LTR/PCS)'), _('USED PER PORTION W/ WASTAGE'), _('KG/PC/ITEM Price'), _('Cost Price')
    ];

    $aligns = ['left', 'left', 'right', 'center', 'right', 'right', 'right', 'right'];

    $rep = new FrontReport(_('Menu Items and Costs'), "MenuItemsCostReport", user_pagesize(), 9, 'L');
    $rep->Font();
    $rep->Info(null, $cols, $headers, $aligns);
    $rep->NewPage();

    foreach ($kits as $kit) {
        $menu_name = $kit['name'];
        $menu_code = $kit['code'];
        $menu_category = $kit['category'];

        // Print Menu Header
        $rep->TextCol(0, 2, $menu_code . "  MENU NAME: " . $menu_name);
        $rep->TextCol(2, 4, "MENU CATEGORY NO.: " . $menu_category);
        $rep->NewLine(2);

        // Print Column Headers
        $rep->Font('bold');
        $rep->TextCol(0, 1, _("ITEM CODE"));
        $rep->TextCol(1, 2, _("ITEM NAME"));
        $rep->TextCol(2, 3, _("USED PER PORTION"));
        $rep->TextCol(3, 4, _("UNIT"));
        $rep->TextCol(4, 5, _("WASTAGE"));
        $rep->TextCol(5, 6, _("USED W/ WASTAGE"));
        $rep->TextCol(6, 7, _("KG/PC/ITEM Price"));
        $rep->TextCol(7, 8, _("Cost Price"));
        $rep->Font('');
        $rep->NewLine();

        // Fetch Ingredients and Group by Item Name
        $ingredients = get_kit_ingredients($kit['code']);
        $total_cost = 0;
        $grouped_items = [];

        foreach ($ingredients as $ingredient) {
            $name = $ingredient['item_name'];

            if (!isset($grouped_items[$name])) {
                $grouped_items[$name] = [
                    'item_code' => $ingredient['item_code'],
                    'unit' => $ingredient['unit'],
                    'used_per_portion' => 0,
                    'wastage' => 0,
                    'used_with_wastage' => 0,
                    'unit_price' => $ingredient['unit_price'],
                    'cost_price' => 0
                ];
            }

            // Aggregate Values
            $grouped_items[$name]['used_per_portion'] += $ingredient['used_per_portion'];
            $grouped_items[$name]['wastage'] += $ingredient['wastage'];
            $grouped_items[$name]['used_with_wastage'] += $ingredient['used_with_wastage'];
            $grouped_items[$name]['cost_price'] += $ingredient['cost_price'];
        }

        // Print Grouped Items
        foreach ($grouped_items as $item) {
            $rep->TextCol(0, 1, $item['item_code']);
            $rep->TextCol(1, 2, $name);
            $rep->AmountCol(2, 3, $item['used_per_portion'], $dec);
            $rep->TextCol(3, 4, $item['unit']);
            $rep->AmountCol(4, 5, $item['wastage'], $dec);
            $rep->AmountCol(5, 6, $item['used_with_wastage'], $dec);
            $rep->AmountCol(6, 7, $item['unit_price'], $dec);
            $rep->AmountCol(7, 8, $item['cost_price'], $dec);
            $rep->NewLine();

            $total_cost += $item['cost_price'];
        }

        // Print Total Cost for Menu Item
        $rep->Font('bold');
        $rep->TextCol(0, 6, _("Total"));
        $rep->AmountCol(7, 8, $total_cost, $dec);
        $rep->Font('');
        $rep->NewLine(2);
    }

    $rep->End();
}



function get_item_kits($kit)
{
    $sql = "SELECT DISTINCT item_code AS code, description AS name, category_id AS category 
            FROM " . TB_PREF . "item_codes";

    if (!empty($kit)) {
        $sql .= " WHERE item_code = " . db_escape($kit) . " 
                  OR category_id = (SELECT category_id FROM " . TB_PREF . "item_codes WHERE item_code = " . db_escape($kit) . ")";
    }

    $result = db_query($sql, "No kits found for the given item.");
    $items = [];

    while ($row = db_fetch_assoc($result)) {
        $items[] = [
            'code' => $row['code'],
            'name' => $row['name'],
            'category' => $row['category']
        ];
    }
    return $items;
}


function get_kit_ingredients($kit_code)
{
    if (empty($kit_code)) {
        return [];
    }

    $sql = "SELECT 
                ic.item_code, 
                sm.description AS item_name, 
                sm.units AS unit, 
                SUM(sm.material_cost) AS unit_price, 
                SUM(p.price) AS price, 
                SUM(0) AS wastage, 
                SUM(0) AS used_with_wastage, 
                SUM(0) AS used_per_portion, 
                SUM(sm.material_cost) AS cost_price
            FROM " . TB_PREF . "item_codes ic 
            LEFT JOIN " . TB_PREF . "stock_master sm ON ic.stock_id = sm.stock_id 
            LEFT JOIN " . TB_PREF . "prices p ON ic.stock_id = p.stock_id
            WHERE ic.stock_id = " . db_escape($kit_code) . "
            GROUP BY sm.description, sm.units";

    $result = db_query($sql, "No ingredients found for this kit.");
    $ingredients = [];

    while ($row = db_fetch_assoc($result)) {
        $ingredients[] = [
            'item_code' => $row['item_code'],
            'item_name' => $row['item_name'],
            'used_per_portion' => $row['used_per_portion'],
            'unit' => $row['unit'],
            'wastage' => $row['wastage'],
            'used_with_wastage' => $row['used_with_wastage'],
            'unit_price' => $row['unit_price'],
            'cost_price' => $row['cost_price']
        ];
    }

    return $ingredients;
}


