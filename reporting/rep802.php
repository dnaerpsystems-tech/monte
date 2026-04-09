<?php
/**********************************************************************
 * Pending Material Requests Report
 * Report 802 - Outstanding Material Requests
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

$page_security = 'SA_MATERIALREQUEST_VIEW';
$path_to_root = "..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/purchasing/includes/db/material_request_db.inc");

//----------------------------------------------------------------------------------------------------

print_pending_material_requests_report();

//----------------------------------------------------------------------------------------------------

function get_pending_material_requests_for_report($as_of_date, $to_loc, $priority, $show_items)
{
    $as_of = date2sql($as_of_date);

    $sql = "SELECT mr.request_id, mr.reference, mr.request_date, mr.required_date,
            mr.from_loc, mr.to_loc, mr.priority, mr.status, mr.memo_,
            lf.location_name as from_loc_name,
            lt.location_name as to_loc_name,
            u.real_name as requested_by_name,
            DATEDIFF(".db_escape($as_of).", mr.request_date) as days_pending,
            (SELECT COUNT(*) FROM ".TB_PREF."material_request_details
             WHERE request_id = mr.request_id
             AND (quantity_requested - quantity_transferred - quantity_ordered) > 0) as items_pending,
            (SELECT COALESCE(SUM(quantity_requested - quantity_transferred - quantity_ordered), 0)
             FROM ".TB_PREF."material_request_details
             WHERE request_id = mr.request_id
             AND (quantity_requested - quantity_transferred - quantity_ordered) > 0) as qty_pending
            FROM ".TB_PREF."material_request mr
            LEFT JOIN ".TB_PREF."locations lf ON mr.from_loc = lf.loc_code
            LEFT JOIN ".TB_PREF."locations lt ON mr.to_loc = lt.loc_code
            LEFT JOIN ".TB_PREF."users u ON mr.requested_by = u.id
            WHERE mr.request_date <= ".db_escape($as_of)."
            AND mr.status IN (1, 2, 3, 4)";  // Submitted, Pending Approval, Approved, Partially Fulfilled

    if (!empty($to_loc)) {
        $sql .= " AND mr.to_loc = ".db_escape($to_loc);
    }
    if ($priority > 0) {
        $sql .= " AND mr.priority = ".db_escape($priority);
    }

    // Only include requests with remaining items
    $sql .= " HAVING qty_pending > 0";

    $sql .= " ORDER BY mr.priority DESC, mr.required_date, mr.request_date";

    return db_query($sql, "Could not get pending material requests for report");
}

function get_pending_items_for_request($request_id)
{
    $sql = "SELECT mrd.*,
            sm.description as item_description,
            (mrd.quantity_requested - mrd.quantity_transferred - mrd.quantity_ordered) as qty_remaining
            FROM ".TB_PREF."material_request_details mrd
            LEFT JOIN ".TB_PREF."stock_master sm ON mrd.stock_id = sm.stock_id
            WHERE mrd.request_id = ".db_escape($request_id)."
            AND (mrd.quantity_requested - mrd.quantity_transferred - mrd.quantity_ordered) > 0
            ORDER BY mrd.detail_id";

    return db_query($sql, "Could not get pending items");
}

function get_status_name($status)
{
    $statuses = array(
        0 => _("Draft"),
        1 => _("Submitted"),
        2 => _("Pending Approval"),
        3 => _("Approved"),
        4 => _("Partially Fulfilled"),
        5 => _("Completed"),
        6 => _("Rejected")
    );
    return isset($statuses[$status]) ? $statuses[$status] : _("Unknown");
}

function get_priority_name($priority)
{
    $priorities = array(
        1 => _("Normal"),
        2 => _("Urgent"),
        3 => _("Critical")
    );
    return isset($priorities[$priority]) ? $priorities[$priority] : _("Unknown");
}

//----------------------------------------------------------------------------------------------------

function print_pending_material_requests_report()
{
    global $path_to_root;

    $as_of_date = $_POST['PARAM_0'];
    $to_loc = $_POST['PARAM_1'];
    $priority = $_POST['PARAM_2'];
    $show_items = $_POST['PARAM_3'];
    $comments = $_POST['PARAM_4'];
    $orientation = $_POST['PARAM_5'];
    $destination = $_POST['PARAM_6'];

    if ($destination)
        include_once($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $orientation = ($orientation ? 'L' : 'P');
    $show_items = !$show_items; // Checkbox is inverted (0 = show, 1 = hide)

    // Build filter descriptions
    $to_loc_name = $to_loc ? get_location_name($to_loc) : _("All");
    $priority_name = ($priority > 0) ? get_priority_name($priority) : _("All");

    $params = array(
        0 => $comments,
        1 => array('text' => _('As of Date'), 'from' => $as_of_date, 'to' => ''),
        2 => array('text' => _('Destination'), 'from' => $to_loc_name, 'to' => ''),
        3 => array('text' => _('Priority'), 'from' => $priority_name, 'to' => '')
    );

    if ($show_items) {
        $cols = array(0, 80, 200, 280, 340, 400, 460, 520, 595);
        $headers = array(
            _('Item Code'),
            _('Description'),
            _('Requested'),
            _('Transferred'),
            _('Ordered'),
            _('Remaining'),
            _('Unit')
        );
        $aligns = array('left', 'left', 'right', 'right', 'right', 'right', 'center');
    } else {
        $cols = array(0, 60, 100, 170, 240, 310, 370, 420, 470, 520, 595);
        $headers = array(
            _('Reference'),
            _('Date'),
            _('Required'),
            _('From'),
            _('To'),
            _('Requested By'),
            _('Days'),
            _('Items'),
            _('Qty Pending'),
            _('Priority')
        );
        $aligns = array('left', 'left', 'left', 'left', 'left', 'left', 'right', 'right', 'right', 'center');
    }

    $rep = new FrontReport(_('Pending Material Requests'), "PendingMaterialRequests", user_pagesize(), 9, $orientation);

    if ($orientation == 'L')
        recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

    $result = get_pending_material_requests_for_report($as_of_date, $to_loc, $priority, $show_items);

    $total_requests = 0;
    $total_items_pending = 0;
    $total_qty_pending = 0;

    while ($row = db_fetch($result)) {
        $total_requests++;
        $total_items_pending += $row['items_pending'];
        $total_qty_pending += $row['qty_pending'];

        if ($show_items) {
            // Print request header
            $rep->Font('bold');
            $rep->TextCol(0, 2, $row['reference'] . " - " . sql2date($row['request_date']));
            $rep->TextCol(2, 4, _("From: ") . $row['from_loc_name']);
            $rep->TextCol(4, 6, _("To: ") . $row['to_loc_name']);
            $rep->TextCol(6, 7, get_priority_name($row['priority']));
            $rep->Font();
            $rep->NewLine();

            if ($row['required_date']) {
                $rep->TextCol(0, 2, _("Required: ") . sql2date($row['required_date']));
                $rep->TextCol(2, 4, _("Requested by: ") . $row['requested_by_name']);
                $rep->TextCol(4, 6, _("Status: ") . get_status_name($row['status']));
                $rep->TextCol(6, 7, sprintf(_("%d days"), $row['days_pending']));
                $rep->NewLine();
            }

            // Print column headers for items
            $rep->Line($rep->row);
            $rep->NewLine();

            // Print pending items
            $items = get_pending_items_for_request($row['request_id']);
            while ($item = db_fetch($items)) {
                $rep->TextCol(0, 1, $item['stock_id']);
                $rep->TextCol(1, 2, $item['item_description'] ? $item['item_description'] : $item['description']);
                $rep->AmountCol(2, 3, $item['quantity_requested'], 2);
                $rep->AmountCol(3, 4, $item['quantity_transferred'], 2);
                $rep->AmountCol(4, 5, $item['quantity_ordered'], 2);
                $rep->AmountCol(5, 6, $item['qty_remaining'], 2);
                $rep->TextCol(6, 7, $item['unit']);
                $rep->NewLine();
            }

            $rep->Line($rep->row);
            $rep->NewLine(2);

        } else {
            // Summary view
            $rep->TextCol(0, 1, $row['reference']);
            $rep->TextCol(1, 2, sql2date($row['request_date']));
            $rep->TextCol(2, 3, $row['required_date'] ? sql2date($row['required_date']) : "-");
            $rep->TextCol(3, 4, $row['from_loc_name']);
            $rep->TextCol(4, 5, $row['to_loc_name']);
            $rep->TextCol(5, 6, $row['requested_by_name']);
            $rep->AmountCol(6, 7, $row['days_pending'], 0);
            $rep->AmountCol(7, 8, $row['items_pending'], 0);
            $rep->AmountCol(8, 9, $row['qty_pending'], 2);
            $rep->TextCol(9, 10, get_priority_name($row['priority']));
            $rep->NewLine();
        }

        if ($rep->row < $rep->bottomMargin + $rep->lineHeight * 4) {
            $rep->Line($rep->row - 2);
            $rep->NewPage();
        }
    }

    // Summary
    $rep->Line($rep->row - 4);
    $rep->NewLine(2);

    $rep->Font('bold');
    $rep->TextCol(0, 5, _("SUMMARY:"));
    $rep->NewLine();
    $rep->TextCol(0, 3, sprintf(_("Total Pending Requests: %d"), $total_requests));
    $rep->TextCol(3, 6, sprintf(_("Total Pending Items: %d"), $total_items_pending));
    $rep->TextCol(6, 8, sprintf(_("Total Pending Qty: %s"), number_format2($total_qty_pending, 2)));
    $rep->Font();

    $rep->End();
}

if (!function_exists('get_location_name')) {
function get_location_name($loc_code)
{
    $sql = "SELECT location_name FROM ".TB_PREF."locations WHERE loc_code = ".db_escape($loc_code);
    $result = db_query($sql);
    $row = db_fetch($result);
    return $row ? $row['location_name'] : $loc_code;
}
}
