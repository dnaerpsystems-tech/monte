<?php
///**********************************************************************
// * Copyright (C) MembTech.
// ***********************************************************************/
$page_security = 'SA_PRODUCTION_PLAN';

include_once($path_to_root . "/manufacturing/includes/manufacturing_db.inc");

print_productionplan();

function get_production_plan($trans_id)
{
    $sql = "SELECT pr.*,l.location_name
    		
			FROM " . TB_PREF . "production_plan pr
			,"
        . TB_PREF . "locations l
		WHERE 	l.loc_code=pr.loc
		AND pr.trans_id=" . db_escape($trans_id) . "
		GROUP BY pr.trans_id";
    $result = db_query($sql, "The production could not be retrieved");
    return db_fetch($result);
}

function getTransactions($trans_no)
{

    $sql = "SELECT prd.*, item.description, item.units  FROM
        " . TB_PREF . "production_plan_details prd,
         " . TB_PREF . "stock_master item
			WHERE prd.stock_id = item.stock_id AND prd.plan_id=" . db_escape($trans_no) . "ORDER BY plan_id";
    return db_query($sql, "Could not get data");

}

function print_productionplan()
{
    global $path_to_root;
    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $comments = $_POST['PARAM_2'];
    $orientation = $_POST['PARAM_3'];

    include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $orientation = ($orientation ? 'L' : 'P');
    if (!$from || !$to) return;


    $from = min($from, $to);
    $to = max($from, $to);

    $cols = array(4,100, 250,350, 400, 450, 550);
    $aligns = array('left', 'left', 'left','right', 'right');
    $params = array(0 => $comments,);
    if ($orientation == 'L')
        recalculate_cols($cols);
    $rep = new FrontReport(_('Production Plan'), "ProdcutionPlan", user_pagesize(), 9, $orientation);

    for ($i = $from; $i <= $to; $i++) {
        $myrow = get_production_plan($i);
        $rep->Font();
        $rep->Info($params, $cols, null, $aligns);
        $rep->SetCommonData($myrow, null, null, null, null, array());
        $rep->SetHeaderType('PrHeader');
        $rep->NewPage();
        $summary_start_row = $rep->bottomMargin + (15 * $rep->lineHeight);
        $res = getTransactions($i);
        while ($trans = db_fetch($res)) {
            $rep->TextCol(0, 1, $trans['stock_id']);
            $old_row1 = $rep->row;
            $rep->TextColLines(1, 2, $trans['description'], -1);
            $new_row1 = $rep->row;
            $rep->row = $old_row1;
            $old_row = $rep->row;
            $rep->TextColLines(2, 3, $trans['memo_']);
            $new_row = $rep->row;
            $rep->row = $old_row;
            $rep->TextCol(3, 4, $trans['sales_order_id'], -1);
            $dec = get_qty_dec($trans['stock_id']);
            $rep->AmountCol(4, 5, $trans['qty'], $dec);
            $rep->NewLine();
            $rep->row = min($new_row1,$new_row);

            if ($rep->row < $summary_start_row)
                $rep->NewPage();
        }

        $rep->Line($rep->row);
    }
    $rep->End();

}
