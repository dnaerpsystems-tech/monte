<?php
/**********************************************************************
 * Item-wise Requisition History Report
 * Report 805 - Requisition history grouped by stock item
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

$page_security = 'SA_MATERIALREQUEST_VIEW';
$path_to_root = "..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/purchasing/includes/db/material_request_db.inc");

//----------------------------------------------------------------------------------------------------

print_itemwise_requisition_history();

//----------------------------------------------------------------------------------------------------

function get_itemwise_requisition_history($from_date, $to_date, $stock_id, $to_loc, $status)
{
    $from = date2sql($from_date);
    $to   = date2sql($to_date);

    $sql = "SELECT mrd.stock_id, mrd.description, mrd.unit,
            mr.request_id, mr.reference, mr.request_date, mr.required_date,
            mr.priority, mr.status,
            lt.location_name as to_loc_name,
            u.real_name as requested_by_name,
            mrd.quantity_requested,
            mrd.quantity_transferred,
            mrd.quantity_ordered,
            (mrd.quantity_requested - mrd.quantity_transferred - mrd.quantity_ordered) as quantity_remaining
            FROM ".TB_PREF."material_request_details mrd
            INNER JOIN ".TB_PREF."material_request mr ON mrd.request_id = mr.request_id
            LEFT JOIN ".TB_PREF."locations lt ON mr.to_loc = lt.loc_code
            LEFT JOIN ".TB_PREF."users u ON mr.requested_by = u.id
            WHERE mr.request_date >= ".db_escape($from)."
            AND mr.request_date <= ".db_escape($to);

    if (!empty($stock_id))
        $sql .= " AND mrd.stock_id = ".db_escape($stock_id);
    if (!empty($to_loc))
        $sql .= " AND mr.to_loc = ".db_escape($to_loc);
    if ($status >= 0)
        $sql .= " AND mr.status = ".db_escape($status);

    $sql .= " ORDER BY mrd.stock_id, mr.request_date DESC, mr.reference";

    return db_query($sql, "Could not get item-wise requisition history");
}

function irh_get_status_name($status)
{
    $map = array(
        0 => _("Draft"), 1 => _("Submitted"), 2 => _("Pend. Approval"),
        3 => _("Approved"), 4 => _("Part. Fulfilled"),
        5 => _("Completed"), 6 => _("Rejected")
    );
    return isset($map[$status]) ? $map[$status] : _("Unknown");
}

function irh_get_priority_name($priority)
{
    $map = array(1 => _("Normal"), 2 => _("Urgent"), 3 => _("Critical"));
    return isset($map[$priority]) ? $map[$priority] : '-';
}

//----------------------------------------------------------------------------------------------------

function print_itemwise_requisition_history()
{
    global $path_to_root;

    $from_date   = $_POST['PARAM_0'];
    $to_date     = $_POST['PARAM_1'];
    $stock_id    = $_POST['PARAM_2'];
    $to_loc      = $_POST['PARAM_3'];
    $status      = $_POST['PARAM_4'];
    $comments    = $_POST['PARAM_5'];
    $orientation = $_POST['PARAM_6'];
    $destination = $_POST['PARAM_7'];

    if ($destination)
        include_once($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $orientation = ($orientation ? 'L' : 'P');

    $to_loc_name  = $to_loc     ? get_location_name($to_loc) : _("All");
    $status_name  = $status >= 0 ? irh_get_status_name($status) : _("All");
    $item_name    = !empty($stock_id) ? $stock_id : _("All");

    $params = array(
        0 => $comments,
        1 => array('text' => _('Period'),      'from' => $from_date,   'to' => $to_date),
        2 => array('text' => _('Item'),        'from' => $item_name,   'to' => ''),
        3 => array('text' => _('To Location'), 'from' => $to_loc_name, 'to' => ''),
        4 => array('text' => _('Status'),      'from' => $status_name, 'to' => '')
    );

    $cols    = array(0, 55, 95, 160, 230, 270, 325, 375, 425, 470, 530, 595);
    $headers = array(
        _('Reference'),
        _('Date'),
        _('To Location'),
        _('Requested By'),
        _('Unit'),
        _('Qty Req'),
        _('Transferred'),
        _('Ordered'),
        _('Remaining'),
        _('Status'),
    );
    $aligns = array('left','left','left','left','center','right','right','right','right','center');

    $rep = new FrontReport(_('Item-wise Requisition History'), "ItemwiseRequisitionHistory",
                           user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

    $result = get_itemwise_requisition_history($from_date, $to_date, $stock_id, $to_loc, $status);

    $grand_requested   = 0;
    $grand_transferred = 0;
    $grand_ordered     = 0;
    $grand_remaining   = 0;
    $last_stock_id     = null;
    $item_count        = 0;

    // Item sub-totals
    $item_req = $item_trans = $item_ord = $item_rem = 0;

    while ($row = db_fetch($result)) {
        // Print item header when stock_id changes
        if ($row['stock_id'] !== $last_stock_id) {
            if ($last_stock_id !== null) {
                // Item sub-total
                $rep->Line($rep->row - 2);
                $rep->Font('italic');
                $rep->TextCol(0, 5, sprintf(_("Sub-total for %s (%d requests)"),
                    $last_stock_id, $item_count));
                $rep->AmountCol(5, 6, $item_req,   2);
                $rep->AmountCol(6, 7, $item_trans,  2);
                $rep->AmountCol(7, 8, $item_ord,    2);
                $rep->AmountCol(8, 9, $item_rem,    2);
                $rep->Font();
                $rep->NewLine(2);
                $item_req = $item_trans = $item_ord = $item_rem = 0;
                $item_count = 0;
            }

            $rep->Font('bold');
            $rep->TextCol(0, 10, $row['stock_id'] . " — " . $row['description']);
            $rep->Font();
            $rep->NewLine();
            $last_stock_id = $row['stock_id'];
        }

        $item_count++;
        $item_req   += $row['quantity_requested'];
        $item_trans  += $row['quantity_transferred'];
        $item_ord    += $row['quantity_ordered'];
        $item_rem    += $row['quantity_remaining'];

        $grand_requested   += $row['quantity_requested'];
        $grand_transferred += $row['quantity_transferred'];
        $grand_ordered     += $row['quantity_ordered'];
        $grand_remaining   += $row['quantity_remaining'];

        if ($row['status'] == 5) $rep->Font('italic'); // Completed - muted

        $rep->TextCol(0, 1, "  " . $row['reference']);
        $rep->TextCol(1, 2, sql2date($row['request_date']));
        $rep->TextCol(2, 3, $row['to_loc_name']);
        $rep->TextCol(3, 4, $row['requested_by_name']);
        $rep->TextCol(4, 5, $row['unit']);
        $rep->AmountCol(5, 6, $row['quantity_requested'],   2);
        $rep->AmountCol(6, 7, $row['quantity_transferred'],  2);
        $rep->AmountCol(7, 8, $row['quantity_ordered'],      2);
        $rep->AmountCol(8, 9, $row['quantity_remaining'],    2);
        $rep->TextCol(9, 10, irh_get_status_name($row['status']));

        $rep->Font();
        $rep->NewLine();

        if ($rep->row < $rep->bottomMargin + $rep->lineHeight) {
            $rep->Line($rep->row - 2);
            $rep->NewPage();
        }
    }

    // Last item sub-total
    if ($last_stock_id !== null) {
        $rep->Line($rep->row - 2);
        $rep->Font('italic');
        $rep->TextCol(0, 5, sprintf(_("Sub-total for %s (%d requests)"),
            $last_stock_id, $item_count));
        $rep->AmountCol(5, 6, $item_req,   2);
        $rep->AmountCol(6, 7, $item_trans,  2);
        $rep->AmountCol(7, 8, $item_ord,    2);
        $rep->AmountCol(8, 9, $item_rem,    2);
        $rep->Font();
        $rep->NewLine(2);
    }

    // Grand total
    $rep->Line($rep->row - 4);
    $rep->NewLine();
    $rep->Font('bold');
    $rep->TextCol(0, 5, _("GRAND TOTALS:"));
    $rep->AmountCol(5, 6, $grand_requested,   2);
    $rep->AmountCol(6, 7, $grand_transferred,  2);
    $rep->AmountCol(7, 8, $grand_ordered,      2);
    $rep->AmountCol(8, 9, $grand_remaining,    2);
    $rep->Font();

    $rep->End();
}
