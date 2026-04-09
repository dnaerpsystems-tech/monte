<?php
/**********************************************************************
 * Pending Approvals Report
 * Report 803 - Material Requests Awaiting Approval
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

$page_security = 'SA_MATERIALREQUEST_VIEW';
$path_to_root = "..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/purchasing/includes/db/material_request_db.inc");

//----------------------------------------------------------------------------------------------------

print_pending_approvals_report();

//----------------------------------------------------------------------------------------------------

function get_pending_approvals_for_report($from_date, $to_date, $to_loc, $priority)
{
    $from = date2sql($from_date);
    $to   = date2sql($to_date);

    $sql = "SELECT mr.request_id, mr.reference, mr.request_date, mr.required_date,
            mr.to_loc, mr.priority, mr.status, mr.memo_,
            lt.location_name as to_loc_name,
            u.real_name as requested_by_name,
            DATEDIFF(CURDATE(), mr.request_date) as days_pending,
            (SELECT COUNT(*) FROM ".TB_PREF."material_request_details
             WHERE request_id = mr.request_id) as item_count,
            (SELECT COALESCE(SUM(quantity_requested), 0) FROM ".TB_PREF."material_request_details
             WHERE request_id = mr.request_id) as total_qty
            FROM ".TB_PREF."material_request mr
            LEFT JOIN ".TB_PREF."locations lt ON mr.to_loc = lt.loc_code
            LEFT JOIN ".TB_PREF."users u ON mr.requested_by = u.id
            WHERE mr.status IN (1, 2)
            AND mr.request_date >= ".db_escape($from)."
            AND mr.request_date <= ".db_escape($to);

    if (!empty($to_loc))
        $sql .= " AND mr.to_loc = ".db_escape($to_loc);
    if ($priority > 0)
        $sql .= " AND mr.priority = ".db_escape($priority);

    $sql .= " ORDER BY mr.priority DESC, mr.request_date ASC";

    return db_query($sql, "Could not get pending approvals for report");
}

function pa_get_status_name($status)
{
    return $status == 1 ? _("Submitted") : _("Pending Approval");
}

function pa_get_priority_name($priority)
{
    $map = array(1 => _("Normal"), 2 => _("Urgent"), 3 => _("Critical"));
    return isset($map[$priority]) ? $map[$priority] : _("Normal");
}

//----------------------------------------------------------------------------------------------------

function print_pending_approvals_report()
{
    global $path_to_root;

    $from_date  = $_POST['PARAM_0'];
    $to_date    = $_POST['PARAM_1'];
    $to_loc     = $_POST['PARAM_2'];
    $priority   = $_POST['PARAM_3'];
    $comments   = $_POST['PARAM_4'];
    $orientation = $_POST['PARAM_5'];
    $destination = $_POST['PARAM_6'];

    if ($destination)
        include_once($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $orientation = ($orientation ? 'L' : 'P');

    $to_loc_name   = $to_loc   ? get_location_name($to_loc)  : _("All");
    $priority_name = $priority > 0 ? pa_get_priority_name($priority) : _("All");

    $params = array(
        0 => $comments,
        1 => array('text' => _('Period'),      'from' => $from_date,    'to' => $to_date),
        2 => array('text' => _('To Location'), 'from' => $to_loc_name,  'to' => ''),
        3 => array('text' => _('Priority'),    'from' => $priority_name,'to' => '')
    );

    $cols    = array(0, 65, 105, 175, 230, 285, 350, 405, 455, 510, 560, 595);
    $headers = array(
        _('Reference'),
        _('Date'),
        _('To Location'),
        _('Requested By'),
        _('Required Date'),
        _('Items'),
        _('Total Qty'),
        _('Priority'),
        _('Status'),
        _('Days Pending')
    );
    $aligns  = array('left','left','left','left','left','right','right','center','center','right');

    $rep = new FrontReport(_('Pending Approvals Report'), "PendingApprovalsReport",
                           user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

    $result = get_pending_approvals_for_report($from_date, $to_date, $to_loc, $priority);

    $total_requests  = 0;
    $urgent_count    = 0;
    $critical_count  = 0;
    $total_days      = 0;

    while ($row = db_fetch($result)) {
        $total_requests++;
        if ($row['priority'] == 2) $urgent_count++;
        if ($row['priority'] == 3) $critical_count++;
        $total_days += $row['days_pending'];

        // Highlight critical rows
        if ($row['priority'] == 3) {
            $rep->Font('bold');
        }

        $rep->TextCol(0, 1, $row['reference']);
        $rep->TextCol(1, 2, sql2date($row['request_date']));
        $rep->TextCol(2, 3, $row['to_loc_name']);
        $rep->TextCol(3, 4, $row['requested_by_name']);
        $rep->TextCol(4, 5, $row['required_date'] ? sql2date($row['required_date']) : '-');
        $rep->AmountCol(5, 6, $row['item_count'], 0);
        $rep->AmountCol(6, 7, $row['total_qty'], 2);
        $rep->TextCol(7, 8, pa_get_priority_name($row['priority']));
        $rep->TextCol(8, 9, pa_get_status_name($row['status']));
        $rep->AmountCol(9, 10, $row['days_pending'], 0);

        $rep->Font();
        $rep->NewLine();

        if ($rep->row < $rep->bottomMargin + $rep->lineHeight) {
            $rep->Line($rep->row - 2);
            $rep->NewPage();
        }
    }

    $rep->Line($rep->row - 4);
    $rep->NewLine(2);
    $rep->Font('bold');
    $rep->TextCol(0, 4, sprintf(_("Total: %d pending"), $total_requests));
    $rep->TextCol(4, 7, sprintf(_("Urgent: %d  Critical: %d"), $urgent_count, $critical_count));
    if ($total_requests > 0)
        $rep->TextCol(7, 10, sprintf(_("Avg wait: %.0f days"), $total_days / $total_requests));
    $rep->Font();

    $rep->End();
}
