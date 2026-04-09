<?php
/**********************************************************************
 * Fulfilled vs Pending Items Report
 * Report 804 - Material Request Item Fulfillment Status
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

$page_security = 'SA_MATERIALREQUEST_VIEW';
$path_to_root = "..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/purchasing/includes/db/material_request_db.inc");

//----------------------------------------------------------------------------------------------------

print_fulfilled_vs_pending_report();

//----------------------------------------------------------------------------------------------------

function get_fulfilled_vs_pending_for_report($from_date, $to_date, $to_loc, $status)
{
    $from = date2sql($from_date);
    $to   = date2sql($to_date);

    $sql = "SELECT mr.request_id, mr.reference, mr.request_date, mr.status,
            lt.location_name as to_loc_name,
            u.real_name as requested_by_name,
            mrd.detail_id, mrd.stock_id, mrd.description, mrd.unit,
            mrd.quantity_requested,
            mrd.quantity_transferred,
            mrd.quantity_ordered,
            (mrd.quantity_requested - mrd.quantity_transferred - mrd.quantity_ordered) as quantity_remaining,
            CASE WHEN mrd.quantity_requested > 0
                 THEN ROUND((mrd.quantity_transferred + mrd.quantity_ordered)
                      / mrd.quantity_requested * 100, 1)
                 ELSE 0 END as pct_fulfilled
            FROM ".TB_PREF."material_request mr
            INNER JOIN ".TB_PREF."material_request_details mrd ON mr.request_id = mrd.request_id
            LEFT JOIN ".TB_PREF."locations lt ON mr.to_loc = lt.loc_code
            LEFT JOIN ".TB_PREF."users u ON mr.requested_by = u.id
            WHERE mr.request_date >= ".db_escape($from)."
            AND mr.request_date <= ".db_escape($to);

    if (!empty($to_loc))
        $sql .= " AND mr.to_loc = ".db_escape($to_loc);
    if ($status >= 0)
        $sql .= " AND mr.status = ".db_escape($status);

    $sql .= " ORDER BY mr.reference, mrd.detail_id";

    return db_query($sql, "Could not get fulfilled vs pending data");
}

function fvp_get_status_name($status)
{
    $map = array(
        0 => _("Draft"), 1 => _("Submitted"), 2 => _("Pending Approval"),
        3 => _("Approved"), 4 => _("Partially Fulfilled"),
        5 => _("Completed"), 6 => _("Rejected")
    );
    return isset($map[$status]) ? $map[$status] : _("Unknown");
}

//----------------------------------------------------------------------------------------------------

function print_fulfilled_vs_pending_report()
{
    global $path_to_root;

    $from_date   = $_POST['PARAM_0'];
    $to_date     = $_POST['PARAM_1'];
    $to_loc      = $_POST['PARAM_2'];
    $status      = $_POST['PARAM_3'];
    $comments    = $_POST['PARAM_4'];
    $orientation = $_POST['PARAM_5'];
    $destination = $_POST['PARAM_6'];

    if ($destination)
        include_once($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $orientation = ($orientation ? 'L' : 'P');

    $to_loc_name  = $to_loc     ? get_location_name($to_loc) : _("All");
    $status_name  = $status >= 0 ? fvp_get_status_name($status) : _("All");

    $params = array(
        0 => $comments,
        1 => array('text' => _('Period'),      'from' => $from_date,   'to' => $to_date),
        2 => array('text' => _('To Location'), 'from' => $to_loc_name, 'to' => ''),
        3 => array('text' => _('Status'),      'from' => $status_name, 'to' => '')
    );

    $cols    = array(0, 55, 90, 155, 265, 295, 355, 405, 455, 510, 560, 595);
    $headers = array(
        _('Reference'),
        _('Date'),
        _('To Location'),
        _('Item'),
        _('Unit'),
        _('Qty Req'),
        _('Transferred'),
        _('Ordered'),
        _('Remaining'),
        _('% Done')
    );
    $aligns = array('left','left','left','left','center','right','right','right','right','right');

    $rep = new FrontReport(_('Fulfilled vs Pending Items Report'), "FulfilledVsPendingReport",
                           user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

    $result = get_fulfilled_vs_pending_for_report($from_date, $to_date, $to_loc, $status);

    $grand_requested   = 0;
    $grand_transferred = 0;
    $grand_ordered     = 0;
    $grand_remaining   = 0;
    $last_ref          = null;

    // Sub-totals per request
    $sub_req = $sub_trans = $sub_ord = $sub_rem = 0;

    while ($row = db_fetch($result)) {
        // Print request header when reference changes
        if ($row['reference'] !== $last_ref) {
            if ($last_ref !== null) {
                // Sub-total row
                $rep->Line($rep->row - 2);
                $rep->Font('italic');
                $rep->TextCol(0, 3, sprintf(_("Sub-total for %s"), $last_ref));
                $rep->AmountCol(5, 6, $sub_req,   2);
                $rep->AmountCol(6, 7, $sub_trans,  2);
                $rep->AmountCol(7, 8, $sub_ord,    2);
                $rep->AmountCol(8, 9, $sub_rem,    2);
                $rep->Font();
                $rep->NewLine(2);
                $sub_req = $sub_trans = $sub_ord = $sub_rem = 0;
            }

            $rep->Font('bold');
            $rep->TextCol(0, 1, $row['reference']);
            $rep->TextCol(1, 2, sql2date($row['request_date']));
            $rep->TextCol(2, 3, $row['to_loc_name']);
            $rep->TextCol(3, 9, sprintf(_("Requested by: %s  |  Status: %s"),
                $row['requested_by_name'], fvp_get_status_name($row['status'])));
            $rep->Font();
            $rep->NewLine();
            $last_ref = $row['reference'];
        }

        $sub_req   += $row['quantity_requested'];
        $sub_trans  += $row['quantity_transferred'];
        $sub_ord    += $row['quantity_ordered'];
        $sub_rem    += $row['quantity_remaining'];

        $grand_requested   += $row['quantity_requested'];
        $grand_transferred += $row['quantity_transferred'];
        $grand_ordered     += $row['quantity_ordered'];
        $grand_remaining   += $row['quantity_remaining'];

        // Highlight fully fulfilled items
        if ($row['quantity_remaining'] <= 0)
            $rep->Font('italic');

        $rep->TextCol(0, 3, "    " . $row['stock_id'] . " - " . $row['description']);
        $rep->TextCol(4, 5, $row['unit']);
        $rep->AmountCol(5, 6, $row['quantity_requested'],   2);
        $rep->AmountCol(6, 7, $row['quantity_transferred'],  2);
        $rep->AmountCol(7, 8, $row['quantity_ordered'],      2);
        $rep->AmountCol(8, 9, $row['quantity_remaining'],    2);
        $rep->AmountCol(9, 10, $row['pct_fulfilled'],        1);

        $rep->Font();
        $rep->NewLine();

        if ($rep->row < $rep->bottomMargin + $rep->lineHeight) {
            $rep->Line($rep->row - 2);
            $rep->NewPage();
        }
    }

    // Last sub-total
    if ($last_ref !== null) {
        $rep->Line($rep->row - 2);
        $rep->Font('italic');
        $rep->TextCol(0, 3, sprintf(_("Sub-total for %s"), $last_ref));
        $rep->AmountCol(5, 6, $sub_req,   2);
        $rep->AmountCol(6, 7, $sub_trans,  2);
        $rep->AmountCol(7, 8, $sub_ord,    2);
        $rep->AmountCol(8, 9, $sub_rem,    2);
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
    if ($grand_requested > 0) {
        $overall_pct = round(($grand_transferred + $grand_ordered) / $grand_requested * 100, 1);
        $rep->AmountCol(9, 10, $overall_pct, 1);
    }
    $rep->Font();

    $rep->End();
}
