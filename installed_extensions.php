<?php

/* List of installed additional extensions. If extensions are added to the list manually
	make sure they have unique and so far never used extension_ids as a keys,
	and $next_extension_id is also updated. More about format of this file yo will find in 
	SERP extension system documentation.
*/

$next_extension_id = 12; // unique id for next installed extension

$installed_extensions = array (
  0 => 
  array (
    'package' => 'hrm',
    'name' => 'hrm',
    'version' => '2.4.0-3',
    'available' => '',
    'type' => 'extension',
    'path' => 'modules/hrm',
    'active' => false,
  ),
  2 => 
  array (
    'package' => 'costed_bill_of_item_report',
    'name' => 'costed_bill_of_item_report',
    'version' => '-',
    'available' => '',
    'type' => 'extension',
    'path' => 'modules/costed_bill_of_item_report',
    'active' => false,
  ),
  3 => 
  array (
    'package' => 'dim_wise_cust_dur_report',
    'name' => 'dim_wise_cust_dur_report',
    'version' => '-',
    'available' => '',
    'type' => 'extension',
    'path' => 'modules/dim_wise_cust_dur_report',
    'active' => false,
  ),
  4 => 
  array (
    'package' => 'import_inventory_adjustments',
    'name' => 'import_inventory_adjustments',
    'version' => '-',
    'available' => '',
    'type' => 'extension',
    'path' => 'modules/import_inventory_adjustments',
    'active' => false,
  ),
  5 => 
  array (
    'package' => 'inventory_location_transfer_report',
    'name' => 'inventory_location_transfer_report',
    'version' => '-',
    'available' => '',
    'type' => 'extension',
    'path' => 'modules/inventory_location_transfer_report',
    'active' => false,
  ),
  7 => 
  array (
    'package' => 'memb_purchase_order',
    'name' => 'memb_purchase_order',
    'version' => '-',
    'available' => '',
    'type' => 'extension',
    'path' => 'modules/memb_purchase_order',
    'active' => false,
  ),
  8 => 
  array (
    'package' => 'pos_Item_wise_profit_analysis',
    'name' => 'pos_Item_wise_profit_analysis',
    'version' => '-',
    'available' => '',
    'type' => 'extension',
    'path' => 'modules/pos_Item_wise_profit_analysis',
    'active' => false,
  ),
  9 => 
  array (
    'package' => 'rep_annual_expense_breakdown_withstand',
    'name' => 'rep_annual_expense_breakdown_withstand',
    'version' => '-',
    'available' => '',
    'type' => 'extension',
    'path' => 'modules/rep_annual_expense_breakdown_withstand',
    'active' => false,
  ),
  10 => 
  array (
    'package' => 'rep_cash_flow_statement',
    'name' => 'rep_cash_flow_statement',
    'version' => '-',
    'available' => '',
    'type' => 'extension',
    'path' => 'modules/rep_cash_flow_statement',
    'active' => false,
  ),
  11 => 
  array (
    'package' => 'top_sold_items_report',
    'name' => 'top_sold_items_report',
    'version' => '-',
    'available' => '',
    'type' => 'extension',
    'path' => 'modules/top_sold_items_report',
    'active' => false,
  ),
);
