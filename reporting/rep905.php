<?php
/**********************************************************************
 * Petty Cash Management Module - Audit Trail Report
 * Report 905: Petty Cash Audit Trail
 * Copyright (C) Monterose ERP System
 ***********************************************************************/
$page_security = 'SA_PETTYCASH_REPORT';
$path_to_root = "..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/gl/pettycash/includes/db/pettycash_db.inc");

//----------------------------------------------------------------------------------------------------

print_audit_trail_report();

function get_audit_trail_data($from_date, $to_date, $trans_type = 0, $loc_code = '', $user_id = 0)
{
    $from_sql = date2sql($from_date);
    $to_sql = date2sql($to_date);

    $sql = "SELECT
                h.history_id,
                h.trans_type,
                h.trans_id,
                h.action,
                h.action_date,
                h.comments,
                h.ip_address,
                u.real_name as action_by_name,
                CASE h.trans_type
                    WHEN 1 THEN i.reference
                    WHEN 2 THEN e.reference
                END as reference,
                CASE h.trans_type
                    WHEN 1 THEN i.amount
                    WHEN 2 THEN (e.total_amount + e.total_tax)
                END as amount,
                CASE h.trans_type
                    WHEN 1 THEN i.loc_code
                    WHEN 2 THEN e.loc_code
                END as loc_code,
                l.location_name
            FROM ".TB_PREF."petty_cash_history h
            LEFT JOIN ".TB_PREF."users u ON h.action_by = u.id
            LEFT JOIN ".TB_PREF."petty_cash_issuance i ON h.trans_type = 1 AND h.trans_id = i.issuance_id
            LEFT JOIN ".TB_PREF."petty_cash_expense e ON h.trans_type = 2 AND h.trans_id = e.expense_id
            LEFT JOIN ".TB_PREF."locations l ON l.loc_code = COALESCE(i.loc_code, e.loc_code)
            WHERE DATE(h.action_date) >= '$from_sql'
            AND DATE(h.action_date) <= '$to_sql'";

    if ($trans_type > 0) {
        $sql .= " AND h.trans_type = ".db_escape($trans_type);
    }
    if (!empty($loc_code)) {
        $sql .= " AND (i.loc_code = ".db_escape($loc_code)." OR e.loc_code = ".db_escape($loc_code).")";
    }
    if ($user_id > 0) {
        $sql .= " AND h.action_by = ".db_escape($user_id);
    }

    $sql .= " ORDER BY h.action_date DESC, h.history_id DESC";

    return db_query($sql, "Could not get audit trail data");
}

function get_trans_type_name($trans_type)
{
    switch ($trans_type) {
        case 1: return _('Issuance');
        case 2: return _('Expense');
        default: return _('Unknown');
    }
}

//----------------------------------------------------------------------------------------------------

function print_audit_trail_report()
{
    global $path_to_root;

    $from_date = $_POST['PARAM_0'];
    $to_date = $_POST['PARAM_1'];
    $trans_type_input = $_POST['PARAM_2'];
    $loc_code = $_POST['PARAM_3'];
    $user_id = $_POST['PARAM_4'];
    $comments = $_POST['PARAM_5'];
    $orientation = $_POST['PARAM_6'];
    $destination = $_POST['PARAM_7'];

    // Parse transaction type: 0=All, 1=Issuance, 2=Expense
    $trans_type = 0;
    if (is_numeric($trans_type_input)) {
        $trans_type = intval($trans_type_input);
        if ($trans_type < 0 || $trans_type > 2) $trans_type = 0;
    }

    if ($destination)
        include_once($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $orientation = ($orientation ? 'L' : 'P');
    $dec = user_price_dec();

    // Get user name for params
    $user_name = _('All');
    if ($user_id > 0) {
        $sql = "SELECT real_name FROM ".TB_PREF."users WHERE id = ".db_escape($user_id);
        $result = db_query($sql, "");
        $row = db_fetch($result);
        if ($row) $user_name = $row['real_name'];
    }

    $type_name = _('All');
    if ($trans_type == 1) $type_name = _('Issuance');
    if ($trans_type == 2) $type_name = _('Expense');

    $params = array(0 => $comments,
                    1 => array('text' => _('Period'), 'from' => $from_date, 'to' => $to_date),
                    2 => array('text' => _('Type'), 'from' => $type_name, 'to' => ''),
                    3 => array('text' => _('Branch'), 'from' => ($loc_code ? $loc_code : _('All')), 'to' => ''),
                    4 => array('text' => _('User'), 'from' => $user_name, 'to' => ''));

    $cols = array(0, 90, 140, 200, 270, 330, 400, 520);
    $headers = array(_('Date/Time'), _('Type'), _('Reference'), _('Branch'), _('Action'), _('User'), _('Comments'));
    $aligns = array('left', 'left', 'left', 'left', 'left', 'left', 'left');

    $rep = new FrontReport(_('Petty Cash Audit Trail'), "PettyCashAuditTrail", user_pagesize(), 9, $orientation);

    if ($orientation == 'L')
        recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

    $result = get_audit_trail_data($from_date, $to_date, $trans_type, $loc_code, $user_id);

    $count = 0;

    while ($row = db_fetch($result)) {
        $rep->TextCol(0, 1, sql2date($row['action_date']) . ' ' . date('H:i', strtotime($row['action_date'])));
        $rep->TextCol(1, 2, get_trans_type_name($row['trans_type']));
        $rep->TextCol(2, 3, $row['reference']);
        $rep->TextCol(3, 4, $row['location_name']);
        $rep->TextCol(4, 5, ucfirst($row['action']));
        $rep->TextCol(5, 6, $row['action_by_name']);

        // Truncate comments if too long
        $comment = $row['comments'];
        if (strlen($comment) > 30) {
            $comment = substr($comment, 0, 27) . '...';
        }
        $rep->TextCol(6, 7, $comment);
        $rep->NewLine();

        $count++;
    }

    if ($count == 0) {
        $rep->TextCol(0, 7, _('No audit trail records found for the selected criteria.'));
        $rep->NewLine();
    }

    $rep->Line($rep->row - 2);
    $rep->NewLine();
    $rep->Font('bold');
    $rep->TextCol(0, 7, sprintf(_('Total Records: %d'), $count));
    $rep->Font();

    $rep->End();
}
