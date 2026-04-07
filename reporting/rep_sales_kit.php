<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_SALESANALYTIC';
$path_to_root = "..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/banking.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_category_db.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc"); // Ensure sales_db.inc is included

print_inventory_purchase();

function print_inventory_purchase()
{
    global $path_to_root;

    $kit = $_POST['PARAM_0'] ?? '';
    $destination = $_POST['PARAM_1'] ?? '';

    include_once($path_to_root . "/reporting/includes/excel_report.inc");

    $dec = user_price_dec();
    $kits = get_item_kits($kit);

    $cols = [0, 60, 180, 230, 320, 420, 520];

    $headers = [
        _('ITEM CODE'), _('ITEM NAME'), _('USED PER PORTION (KG/LTR/PCS)'), _('UNIT'),
        _('KG/PC/ITEM Price'), _('Cost Price')
    ];

    $aligns = ['left', 'left', 'right', 'center', 'right', 'right'];

    $rep = new FrontReport(_('Menu Items and Costs'), "MenuItemsCostReport", user_pagesize(), 9, 'L');
    $rep->Font();
    $rep->Info(null, $cols, $headers, $aligns);
    $rep->NewPage();

    foreach ($kits as $kit) {
        $menu_name = $kit['name'];
        $menu_code = $kit['code'];
        $menu_category = $kit['category'];

        // Print Menu Header
        $rep->Font('bold');
        $rep->TextCol(0, 2, $menu_code . "  MENU NAME: " . $menu_name);
        $rep->TextCol(2, 4, "MENU CATEGORY NO.: " . $menu_category);
        $rep->Font('');
        $rep->NewLine(2);

        // Fetch Ingredients
        $ingredients = get_kit_ingredients($menu_code);

        if (!empty($ingredients)) {
            // Print Column Headers
            $rep->Font('bold');
            foreach ($headers as $index => $header) {
                $rep->TextCol($index, $index + 1, $header);
            }
            $rep->Font('');
            $rep->NewLine();
            $total_cost = 0;
            foreach ($ingredients as $ingredient) {
//                $unit_cost = $ingredient['unit_cost'];
                $quantity = $ingredient['quantity'];
                $unit_cost= get_kit_costs($ingredient["stock_id"]);
                $cost = $ingredient['quantity'] * $unit_cost;
                $rep->TextCol(0, 1, $ingredient['stock_id']);
                $rep->TextCol(1, 2, $ingredient['comp_name']);
                $rep->TextCol(2, 3, $quantity);
                $rep->TextCol(3, 4, $ingredient['units']);
                $rep->AmountCol(4, 5, $unit_cost, $dec);
                $rep->AmountCol(5, 6, $cost, $dec);
                $rep->NewLine();
                $total_cost += $cost;
            }

            // Print Total Cost
            $rep->Font('bold');
            $rep->TextCol(0, 5, _( "Total"));
            $rep->AmountCol(5, 6, $total_cost, $dec);
            $rep->Font('');
            $rep->NewLine(2);
        }
    }

    $rep->End();
}

function get_kit_ingredients($item_code)
{
    $sql = "SELECT DISTINCT kit.*, item.units, item.material_cost as unit_cost, comp.description as comp_name, kit.quantity
        FROM " . TB_PREF . "item_codes kit,
             " . TB_PREF . "item_codes comp
        LEFT JOIN " . TB_PREF . "stock_master item
        ON item.stock_id = comp.item_code
        WHERE kit.stock_id = comp.item_code
        AND kit.item_code = " . db_escape($item_code);

    $result = db_query($sql, "No ingredients found for this menu.");
    $ingredients = [];

    while ($row = db_fetch_assoc($result)) {
        $ingredients[] = $row;
    }

    return $ingredients;
}
function get_item_kits($kit)
{
    $sql = "SELECT DISTINCT item_code AS code, description AS name, category_id AS category 
            FROM " . TB_PREF . "item_codes";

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
function get_kit_costs($item_code){
    $kit_cost = 0.00;

    //no price for kit found, get total value of all items
    $kit = get_item_kit($item_code);

    while ($item = db_fetch($kit)) {
        if ($item['item_code'] != $item['stock_id']) {
            //foreign/kit code
            $kit_cost += $item['quantity'] * get_kit_costs($item['stock_id']);

        } else {
            if (isset($SysPrefs->use_costed_values) && $SysPrefs->use_costed_values == 1) {
                $kit_cost = get_AverageCost($item['stock_id'], Today());

            } else {

                $kit_cost += $item['quantity'] * get_unit_cost($item['stock_id']);
            }
        }
    }
    return $kit_cost;
}
