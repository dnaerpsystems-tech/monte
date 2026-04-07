<?php
/**********************************************************************
 * Material Request Module - Processing Page
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

$page_security = 'SA_MATERIALREQUEST_PROCESS';
$path_to_root = "..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/ui/items_cart.inc");
include_once($path_to_root . "/includes/db/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_transfer_db.inc");
include_once($path_to_root . "/inventory/includes/material_request_ui.inc");
include_once($path_to_root . "/inventory/includes/material_request_notification.inc");
include_once($path_to_root . "/purchasing/includes/db/po_db.inc");
include_once($path_to_root . "/purchasing/includes/db/suppliers_db.inc");
include_once($path_to_root . "/purchasing/includes/po_class.inc");
include_once($path_to_root . "/inventory/includes/db/items_db.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();

//-----------------------------------------------------------------------------------------------
// Validate request_id parameter
//-----------------------------------------------------------------------------------------------

if (!isset($_GET['request_id']) && !isset($_POST['request_id'])) {
    display_error(_("No Material Request specified."));
    display_footer_exit();
}

$request_id = isset($_GET['request_id']) ? $_GET['request_id'] : $_POST['request_id'];
$request = get_material_request($request_id);

if (!$request) {
    display_error(_("Material Request not found."));
    display_footer_exit();
}

// Only approved or partially fulfilled requests can be processed
if ($request['status'] != 3 && $request['status'] != 4) {
    display_error(_("Only approved or partially fulfilled Material Requests can be processed."));
    display_footer_exit();
}

$_SESSION['page_title'] = sprintf(_("Process Material Request: %s"), $request['reference']);

page($_SESSION['page_title'], false, false, "", $js);

//-----------------------------------------------------------------------------------------------
// Handle form submissions
//-----------------------------------------------------------------------------------------------

// Process Transfer
if (isset($_POST['CreateTransfer'])) {
    $detail_id = $_POST['detail_id'];
    $from_loc = $_POST['transfer_from_loc'];
    $transfer_qty = input_num('transfer_qty', 0);

    $input_error = 0;

    if (empty($from_loc)) {
        display_error(_("Please select a source location."));
        $input_error = 1;
    }

    if ($transfer_qty <= 0) {
        display_error(_("Transfer quantity must be greater than zero."));
        $input_error = 1;
    }

    if ($input_error == 0) {
        $detail = get_material_request_detail($detail_id);
        $remaining = $detail['quantity_remaining'];

        if ($transfer_qty > $remaining) {
            display_error(_("Cannot transfer more than remaining quantity."));
            $input_error = 1;
        }

        // Check stock availability
        $available = get_qoh_on_date($detail['stock_id'], $from_loc);
        if ($transfer_qty > $available) {
            display_error(sprintf(_("Insufficient stock at source location. Available: %s"),
                number_format2($available, get_qty_dec($detail['stock_id']))));
            $input_error = 1;
        }
    }

    if ($input_error == 0) {
        // Create the transfer
        $transfer_id = create_transfer_from_material_request($request_id, $detail_id, $from_loc, $transfer_qty);

        if ($transfer_id) {
            display_notification(sprintf(_("Transfer #%d created successfully."), $transfer_id));
            // Refresh request data
            $request = get_material_request($request_id);
        } else {
            display_error(_("Failed to create transfer."));
        }
    }
}

// Process Purchase Order
if (isset($_POST['CreatePO'])) {
    $detail_id = $_POST['detail_id'];
    $supplier_id = $_POST['po_supplier'];
    $po_qty = input_num('po_qty', 0);

    $input_error = 0;

    if (empty($supplier_id)) {
        display_error(_("Please select a supplier."));
        $input_error = 1;
    }

    if ($po_qty <= 0) {
        display_error(_("Order quantity must be greater than zero."));
        $input_error = 1;
    }

    if ($input_error == 0) {
        $detail = get_material_request_detail($detail_id);
        $remaining = $detail['quantity_remaining'];

        if ($po_qty > $remaining) {
            display_error(_("Cannot order more than remaining quantity."));
            $input_error = 1;
        }
    }

    if ($input_error == 0) {
        // Create the PO
        $po_no = create_po_from_material_request($request_id, $detail_id, $supplier_id, $po_qty);

        if ($po_no) {
            display_notification(sprintf(_("Purchase Order #%d created successfully."), $po_no));
            // Refresh request data
            $request = get_material_request($request_id);
        } else {
            display_error(_("Failed to create Purchase Order."));
        }
    }
}

//-----------------------------------------------------------------------------------------------
// Helper functions
//-----------------------------------------------------------------------------------------------

function create_transfer_from_material_request($request_id, $detail_id, $from_loc, $quantity)
{
    global $Refs;

    $request = get_material_request($request_id);
    $detail = get_material_request_detail($detail_id);

    // Create transfer items array
    $items = array();

    // Get standard cost from stock_master
    $stock_item = get_item($detail['stock_id']);
    $std_cost = $stock_item ? $stock_item['material_cost'] : 0;

    // Use line_item constructor (stock_id, qty, standard_cost, description)
    $item = new line_item($detail['stock_id'], $quantity, $std_cost, $detail['description']);
    $items[] = $item;

    // Generate reference
    $ref = $Refs->get_next(ST_LOCTRANSFER, null, Today());
    $memo = sprintf(_("From Material Request %s"), $request['reference']);

    // Create the transfer
    $transfer_no = add_stock_transfer($items, $from_loc, $request['to_loc'], Today(), $ref, $memo);

    if ($transfer_no) {
        // Log processing
        add_material_request_processing($request_id, $detail_id, ST_LOCTRANSFER,
            $transfer_no, $from_loc, null, $quantity);

        // Update detail quantities
        update_material_request_detail_transferred($detail_id, $quantity);

        // Update status
        update_material_request_status($request_id);

        // Add history
        add_material_request_history($request_id, 'transferred', '',
            json_encode(array(
                'transfer_no' => $transfer_no,
                'from_loc' => $from_loc,
                'stock_id' => $detail['stock_id'],
                'quantity' => $quantity
            )));

        // Send notification
        send_material_request_notification($request_id, 'transfer_created');

        return $transfer_no;
    }

    return false;
}

function create_po_from_material_request($request_id, $detail_id, $supplier_id, $quantity)
{
    global $Refs;

    $request = get_material_request($request_id);
    $detail = get_material_request_detail($detail_id);

    // Get supplier details
    $supplier = get_supplier($supplier_id);
    if (!$supplier) {
        display_error(_("Supplier not found."));
        return false;
    }

    // Get item purchasing data
    $sql = "SELECT * FROM ".TB_PREF."purch_data
            WHERE stock_id = ".db_escape($detail['stock_id'])."
            AND supplier_id = ".db_escape($supplier_id);
    $result = db_query($sql);
    $purch_data = db_fetch($result);

    // Get item info
    $item_info = get_item($detail['stock_id']);

    // Determine price
    $price = 0;
    if ($purch_data) {
        $price = $purch_data['price'];
    }

    // Create PO object
    $po = new purch_order();
    $po->trans_type = ST_PURCHORDER;
    $po->order_no = 0;

    // Set supplier info
    $po->set_supplier($supplier_id, $supplier['supp_name'], $supplier['curr_code'],
        $supplier['tax_group_id'], $supplier['tax_included']);

    $po->Comments = sprintf(_("From Material Request %s"), $request['reference']);
    $po->orig_order_date = Today();
    $po->reference = $Refs->get_next(ST_PURCHORDER, null, Today());
    $po->supp_ref = '';
    $po->Location = $request['to_loc'];
    $po->delivery_address = '';
    $po->prep_amount = 0;
    $po->tax_included = $supplier['tax_included'];

    // Add line item
    $po->add_to_order(
        count($po->line_items),
        $detail['stock_id'],
        $quantity,
        $item_info['description'],
        $price,
        $detail['unit'] ? $detail['unit'] : $item_info['units'],
        Today(), // Required date
        0, // qty_received
        0  // qty_inv
    );

    // Save PO
    $po_no = add_po($po);

    if ($po_no) {
        // Log processing
        add_material_request_processing($request_id, $detail_id, ST_PURCHORDER,
            $po_no, null, $supplier_id, $quantity);

        // Update detail quantities
        update_material_request_detail_ordered($detail_id, $quantity);

        // Update status
        update_material_request_status($request_id);

        // Add history
        add_material_request_history($request_id, 'ordered', '',
            json_encode(array(
                'po_no' => $po_no,
                'supplier_id' => $supplier_id,
                'supplier_name' => $supplier['supp_name'],
                'stock_id' => $detail['stock_id'],
                'quantity' => $quantity
            )));

        // Send notification
        send_material_request_notification($request_id, 'po_created');

        return $po_no;
    }

    return false;
}

function get_stock_availability_for_item($stock_id, $exclude_loc = '')
{
    $sql = "SELECT l.loc_code, l.location_name,
            COALESCE(sm.qty, 0) as qty_on_hand
            FROM ".TB_PREF."locations l
            LEFT JOIN (
                SELECT loc_code, SUM(qty) as qty
                FROM ".TB_PREF."stock_moves
                WHERE stock_id = ".db_escape($stock_id)."
                GROUP BY loc_code
            ) sm ON l.loc_code = sm.loc_code
            WHERE l.inactive = 0";

    if (!empty($exclude_loc)) {
        $sql .= " AND l.loc_code != ".db_escape($exclude_loc);
    }

    $sql .= " ORDER BY l.location_name";

    return db_query($sql, "Could not get stock availability");
}

function get_suppliers_for_item($stock_id)
{
    $sql = "SELECT s.supplier_id, s.supp_name, pd.price, pd.suppliers_uom
            FROM ".TB_PREF."suppliers s
            LEFT JOIN ".TB_PREF."purch_data pd ON s.supplier_id = pd.supplier_id
                AND pd.stock_id = ".db_escape($stock_id)."
            WHERE s.inactive = 0
            ORDER BY pd.price IS NULL, pd.price ASC, s.supp_name";

    return db_query($sql, "Could not get suppliers");
}

//-----------------------------------------------------------------------------------------------
// Display the processing page
//-----------------------------------------------------------------------------------------------

start_form();

hidden('request_id', $request_id);

// Request header information
echo "<div class='card' style='margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;'>";

start_table(TABLESTYLE2, "width='100%'");

$th = array(_("Reference"), _("Status"), _("From Location"), _("To Location"),
            _("Request Date"), _("Required Date"), _("Priority"), _("Requested By"));
table_header($th);

start_row();
label_cell("<strong>" . $request['reference'] . "</strong>");
label_cell(display_status_badge($request['status']));
label_cell($request['from_loc_name']);
label_cell($request['to_loc_name']);
label_cell(sql2date($request['request_date']));
label_cell($request['required_date'] ? sql2date($request['required_date']) : "-");
label_cell(display_priority_badge($request['priority']));
label_cell($request['requested_by_name']);
end_row();

end_table();

if (!empty($request['memo_'])) {
    echo "<p><strong>"._("Memo:")."</strong> " . htmlspecialchars($request['memo_']) . "</p>";
}

echo "</div>";

// Items to process
echo "<h3>" . _("Items to Process") . "</h3>";

$details = get_material_request_details($request_id);
$items_array = array();
while ($row = db_fetch($details)) {
    $items_array[] = $row;
}

if (count($items_array) == 0) {
    display_note(_("No items found."));
} else {
    foreach ($items_array as $idx => $detail) {
        $remaining = $detail['quantity_remaining'];
        $is_complete = ($remaining <= 0);

        echo "<div class='card' style='margin-bottom: 20px; padding: 15px; border: 1px solid "
             . ($is_complete ? "#28a745" : "#ffc107") . "; border-radius: 8px; background: "
             . ($is_complete ? "#e8f5e9" : "#fff8e1") . ";'>";

        // Item header
        echo "<div style='display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;'>";
        echo "<h4 style='margin: 0;'>" . $detail['stock_id'] . " - " . $detail['description'] . "</h4>";
        if ($is_complete) {
            echo "<span style='background: #28a745; color: white; padding: 5px 10px; border-radius: 4px;'>"
                 . _("Completed") . "</span>";
        }
        echo "</div>";

        // Quantity summary
        start_table(TABLESTYLE2, "width='100%'");
        $th = array(_("Requested"), _("Transferred"), _("Ordered"), _("Remaining"));
        table_header($th);

        start_row();
        amount_cell($detail['quantity_requested']);
        amount_cell($detail['quantity_transferred']);
        amount_cell($detail['quantity_ordered']);

        if ($remaining > 0) {
            label_cell("<span style='color: #f44336; font-weight: bold;'>"
                      . number_format2($remaining, get_qty_dec($detail['stock_id'])) . "</span>",
                      "align='right'");
        } else {
            label_cell("<span style='color: #28a745;'>0.00</span>", "align='right'");
        }
        end_row();
        end_table();

        // Show processing options only if not complete
        if (!$is_complete) {
            echo "<hr style='margin: 15px 0;'>";

            // Option 1: Create Transfer
            echo "<div style='background: #e3f2fd; padding: 10px; border-radius: 4px; margin-bottom: 10px;'>";
            echo "<h5 style='margin: 0 0 10px 0;'>" . _("Option 1: Create Inventory Transfer") . "</h5>";

            // Stock availability table
            $stock_avail = get_stock_availability_for_item($detail['stock_id'], $request['to_loc']);
            $has_stock = false;

            start_table(TABLESTYLE, "width='100%'");
            $th = array(_("Location"), _("Available Qty"), _("Transfer Qty"), _("Action"));
            table_header($th);

            while ($loc = db_fetch($stock_avail)) {
                if ($loc['qty_on_hand'] > 0) {
                    $has_stock = true;
                    start_row();
                    label_cell($loc['location_name']);
                    amount_cell($loc['qty_on_hand']);

                    // Transfer quantity input
                    echo "<td align='center'>";
                    echo "<input type='number' name='transfer_qty_" . $detail['detail_id'] . "_" . $loc['loc_code']
                         . "' value='" . min($loc['qty_on_hand'], $remaining)
                         . "' step='0.01' min='0' max='" . min($loc['qty_on_hand'], $remaining)
                         . "' style='width: 100px; text-align: right;'>";
                    echo "</td>";

                    // Action button
                    echo "<td align='center'>";
                    echo "<button type='submit' name='CreateTransfer' value='1' class='btn btn-primary btn-sm' "
                         . "onclick='setTransferDetails(" . $detail['detail_id'] . ", \"" . $loc['loc_code']
                         . "\", document.getElementsByName(\"transfer_qty_" . $detail['detail_id'] . "_"
                         . $loc['loc_code'] . "\")[0].value);'>"
                         . _("Create Transfer") . "</button>";
                    echo "</td>";
                    end_row();
                }
            }

            if (!$has_stock) {
                label_row(_("No stock available in other locations"), "", "colspan='4' style='text-align: center; color: #999;'");
            }

            end_table();
            echo "</div>";

            // Option 2: Create Purchase Order
            echo "<div style='background: #fff3e0; padding: 10px; border-radius: 4px;'>";
            echo "<h5 style='margin: 0 0 10px 0;'>" . _("Option 2: Create Purchase Order") . "</h5>";

            start_table(TABLESTYLE, "width='100%'");
            start_row();

            // Supplier dropdown
            echo "<td>" . _("Supplier:") . "</td>";
            echo "<td>";
            echo "<select name='po_supplier_" . $detail['detail_id'] . "' class='combo' style='width: 250px;'>";
            echo "<option value=''>" . _("Select Supplier") . "</option>";

            $suppliers = get_suppliers_for_item($detail['stock_id']);
            while ($supp = db_fetch($suppliers)) {
                $price_info = $supp['price'] ? " - " . price_format($supp['price']) : "";
                echo "<option value='" . $supp['supplier_id'] . "'>"
                     . $supp['supp_name'] . $price_info . "</option>";
            }
            echo "</select>";
            echo "</td>";

            // Quantity
            echo "<td>" . _("Quantity:") . "</td>";
            echo "<td>";
            echo "<input type='number' name='po_qty_" . $detail['detail_id']
                 . "' value='" . $remaining . "' step='0.01' min='0' max='" . $remaining
                 . "' style='width: 100px; text-align: right;'>";
            echo "</td>";

            // Action button
            echo "<td>";
            echo "<button type='submit' name='CreatePO' value='1' class='btn btn-warning btn-sm' "
                 . "onclick='setPODetails(" . $detail['detail_id'] . ", "
                 . "document.getElementsByName(\"po_supplier_" . $detail['detail_id'] . "\")[0].value, "
                 . "document.getElementsByName(\"po_qty_" . $detail['detail_id'] . "\")[0].value);'>"
                 . _("Create PO") . "</button>";
            echo "</td>";

            end_row();
            end_table();
            echo "</div>";
        }

        echo "</div>";
    }
}

// Hidden fields for form submission
echo "<input type='hidden' name='detail_id' id='detail_id' value=''>";
echo "<input type='hidden' name='transfer_from_loc' id='transfer_from_loc' value=''>";
echo "<input type='hidden' name='transfer_qty' id='transfer_qty' value=''>";
echo "<input type='hidden' name='po_supplier' id='po_supplier' value=''>";
echo "<input type='hidden' name='po_qty' id='po_qty' value=''>";

// Processing History
echo "<h3 style='margin-top: 30px;'>" . _("Processing History") . "</h3>";

$processing = get_material_request_processing($request_id);
$proc_count = 0;

start_table(TABLESTYLE, "width='100%'");
$th = array(_("Date"), _("Type"), _("Reference"), _("Item"), _("Qty"), _("From/Supplier"), _("Processed By"));
table_header($th);

while ($proc = db_fetch($processing)) {
    $proc_count++;
    start_row();

    label_cell(sql2date($proc['processed_date']));

    if ($proc['trans_type'] == ST_LOCTRANSFER) {
        label_cell("<span style='background: #2196f3; color: white; padding: 2px 8px; border-radius: 3px;'>"
                  . _("Transfer") . "</span>");
        label_cell(get_trans_view_str(ST_LOCTRANSFER, $proc['trans_no'], "TR-" . $proc['trans_no']));
    } else {
        label_cell("<span style='background: #ff9800; color: white; padding: 2px 8px; border-radius: 3px;'>"
                  . _("PO") . "</span>");
        label_cell(get_trans_view_str(ST_PURCHORDER, $proc['trans_no'], "PO-" . $proc['trans_no']));
    }

    label_cell($proc['stock_id'] . " - " . $proc['description']);
    amount_cell($proc['quantity']);

    if ($proc['trans_type'] == ST_LOCTRANSFER) {
        label_cell($proc['from_loc_name']);
    } else {
        label_cell($proc['supplier_name']);
    }

    label_cell($proc['processed_by_name']);

    end_row();
}

if ($proc_count == 0) {
    label_row(_("No processing history yet."), "", "colspan='7' style='text-align: center; color: #999;'");
}

end_table();

end_form();

// JavaScript for form handling
?>
<script>
function setTransferDetails(detailId, fromLoc, qty) {
    document.getElementById('detail_id').value = detailId;
    document.getElementById('transfer_from_loc').value = fromLoc;
    document.getElementById('transfer_qty').value = qty;
}

function setPODetails(detailId, supplierId, qty) {
    if (!supplierId) {
        alert('<?php echo _("Please select a supplier."); ?>');
        return false;
    }
    document.getElementById('detail_id').value = detailId;
    document.getElementById('po_supplier').value = supplierId;
    document.getElementById('po_qty').value = qty;
}
</script>
<?php

// Back button
br();
hyperlink_params("$path_to_root/inventory/inquiry/material_request_inquiry.php",
    _("Back to Material Request Inquiry"), "");

end_page();
