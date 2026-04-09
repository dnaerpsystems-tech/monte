<?php
/**********************************************************************
 * Material Request Report
 * Report 801 - Material Requests Listing
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

$page_security = 'SA_MATERIALREQUEST_VIEW';
$path_to_root = "..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/purchasing/includes/db/material_request_db.inc");

//----------------------------------------------------------------------------------------------------

print_material_requests_report();

//----------------------------------------------------------------------------------------------------

function get_material_requests_for_report($from_date, $to_date, $from_loc, $to_loc, $status, $priority)
{
    $from = date2sql($from_date);
    $to = date2sql($to_date);

    $sql = "SELECT mr.request_id, mr.reference, mr.request_date, mr.required_date,
            mr.from_loc, mr.to_loc, mr.priority, mr.status, mr.memo_,
            lf.location_name as from_loc_name,
            lt.location_name as to_loc_name,
            u.real_name as requested_by_name,
            ua.real_name as approved_by_name,
            mr.approved_date,
            (SELECT COUNT(*) FROM ".TB_PREF."material_request_details
             WHERE request_id = mr.request_id) as item_count,
            (SELECT COALESCE(SUM(quantity_requested), 0) FROM ".TB_PREF."material_request_details
             WHERE request_id = mr.request_id) as total_qty_requested,
            (SELECT COALESCE(SUM(quantity_transferred), 0) FROM ".TB_PREF."material_request_details
             WHERE request_id = mr.request_id) as total_qty_transferred,
            (SELECT COALESCE(SUM(quantity_ordered), 0) FROM ".TB_PREF."material_request_details
             WHERE request_id = mr.request_id) as total_qty_ordered,
            (SELECT COALESCE(SUM(quantity_requested - quantity_transferred - quantity_ordered), 0)
             FROM ".TB_PREF."material_request_details
             WHERE request_id = mr.request_id) as total_qty_remaining
            FROM ".TB_PREF."material_request mr
            LEFT JOIN ".TB_PREF."locations lf ON mr.from_loc = lf.loc_code
            LEFT JOIN ".TB_PREF."locations lt ON mr.to_loc = lt.loc_code
            LEFT JOIN ".TB_PREF."users u ON mr.requested_by = u.id
            LEFT JOIN ".TB_PREF."users ua ON mr.approved_by = ua.id
            WHERE mr.request_date >= ".db_escape($from)."
            AND mr.request_date <= ".db_escape($to);

    if (!empty($from_loc)) {
        $sql .= " AND mr.from_loc = ".db_escape($from_loc);
    }
    if (!empty($to_loc)) {
        $sql .= " AND mr.to_loc = ".db_escape($to_loc);
    }
    if ($status >= 0) {
        $sql .= " AND mr.status = ".db_escape($status);
    }
    if ($priority > 0) {
        $sql .= " AND mr.priority = ".db_escape($priority);
    }

    $sql .= " ORDER BY mr.request_date DESC, mr.reference";

    return db_query($sql, "Could not get material requests for report");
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

function print_material_requests_report()
{
    global $path_to_root;

    $from_date = $_POST['PARAM_0'];
    $to_date = $_POST['PARAM_1'];
    $from_loc = $_POST['PARAM_2'];
    $to_loc = $_POST['PARAM_3'];
    $status = $_POST['PARAM_4'];
    $priority = $_POST['PARAM_5'];
    $comments = $_POST['PARAM_6'];
    $orientation = $_POST['PARAM_7'];
    $destination = $_POST['PARAM_8'];

    if ($destination)
        include_once($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $orientation = ($orientation ? 'L' : 'P');

    // Build filter descriptions
    $from_loc_name = $from_loc ? get_location_name($from_loc) : _("All");
    $to_loc_name = $to_loc ? get_location_name($to_loc) : _("All");
    $status_name = ($status >= 0) ? get_status_name($status) : _("All");
    $priority_name = ($priority > 0) ? get_priority_name($priority) : _("All");

    $params = array(
        0 => $comments,
        1 => array('text' => _('Period'), 'from' => $from_date, 'to' => $to_date),
        2 => array('text' => _('From Location'), 'from' => $from_loc_name, 'to' => ''),
        3 => array('text' => _('To Location'), 'from' => $to_loc_name, 'to' => ''),
        4 => array('text' => _('Status'), 'from' => $status_name, 'to' => ''),
        5 => array('text' => _('Priority'), 'from' => $priority_name, 'to' => '')
    );

    $cols = array(0, 60, 100, 170, 240, 300, 350, 400, 450, 500, 550, 595);

    $headers = array(
        _('Reference'),
        _('Date'),
        _('From Location'),
        _('To Location'),
        _('Requested By'),
        _('Items'),
        _('Qty Req'),
        _('Qty Done'),
        _('Priority'),
        _('Status')
    );

    $aligns = array('left', 'left', 'left', 'left', 'left', 'right', 'right', 'right', 'center', 'center');

    $rep = new FrontReport(_('Material Requests Report'), "MaterialRequestsReport", user_pagesize(), 9, $orientation);

    if ($orientation == 'L')
        recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

    $result = get_material_requests_for_report($from_date, $to_date, $from_loc, $to_loc, $status, $priority);

    $total_requests = 0;
    $total_items = 0;
    $total_qty_requested = 0;
    $total_qty_done = 0;

    while ($row = db_fetch($result)) {
        $total_requests++;
        $total_items += $row['item_count'];
        $total_qty_requested += $row['total_qty_requested'];
        $qty_done = $row['total_qty_transferred'] + $row['total_qty_ordered'];
        $total_qty_done += $qty_done;

        $rep->TextCol(0, 1, $row['reference']);
        $rep->TextCol(1, 2, sql2date($row['request_date']));
        $rep->TextCol(2, 3, $row['from_loc_name']);
        $rep->TextCol(3, 4, $row['to_loc_name']);
        $rep->TextCol(4, 5, $row['requested_by_name']);
        $rep->AmountCol(5, 6, $row['item_count'], 0);
        $rep->AmountCol(6, 7, $row['total_qty_requested'], 2);
        $rep->AmountCol(7, 8, $qty_done, 2);
        $rep->TextCol(8, 9, get_priority_name($row['priority']));
        $rep->TextCol(9, 10, get_status_name($row['status']));

        $rep->NewLine();

        if ($rep->row < $rep->bottomMargin + $rep->lineHeight) {
            $rep->Line($rep->row - 2);
            $rep->NewPage();
        }
    }

    // Summary
    $rep->Line($rep->row - 4);
    $rep->NewLine(2);

    $rep->Font('bold');
    $rep->TextCol(0, 4, _("TOTALS:"));
    $rep->TextCol(4, 5, sprintf(_("%d requests"), $total_requests));
    $rep->AmountCol(5, 6, $total_items, 0);
    $rep->AmountCol(6, 7, $total_qty_requested, 2);
    $rep->AmountCol(7, 8, $total_qty_done, 2);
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
