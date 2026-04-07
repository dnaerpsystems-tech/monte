<?php

$page_security = 'SA_APPROVAL';
$path_to_root = "..";
include_once($path_to_root . '/includes/session.inc');

include_once($path_to_root . '/includes/ui.inc');
include_once($path_to_root . "/includes/db/approval_db.inc");
global $SysPrefs;
$js = '';
if ($SysPrefs->use_popup_windows)
	$js .= get_js_open_window(900, 500);
if (user_use_date_picker())
	$js .= get_js_date_picker();

//--------------------------------------------------------------------------

function view_customer_invoice($trans_id, $trans_type) {
    $trans = get_transaction($trans_id);
    $trans_obj = (array)mb_unserialize(html_entity_decode($trans['transaction']));
    $branch = get_cust_branch($trans_obj['customer_id'], $trans_obj['Branch']);
    $p_term = get_payment_terms($trans_obj['payment']);
    $items = (array)$trans_obj['line_items'];
    $user_id = get_user($trans['user_id'])['user_id'];

    if($trans_type == ST_SALESINVOICE)
        $heading = _('SALES INVOICE');
    elseif($trans_type == ST_CUSTDELIVERY)
        $heading = _('DISPATCH NOTE');
    elseif($trans_type == ST_CUSTCREDIT)
        $heading = _('CREDIT NOTE');
    elseif($trans_type == ST_SALESQUOTE)
        $heading = _('SALES QUOTE');
    elseif($trans_type == ST_SALESORDER)
        $heading = _('SALES ORDER');
    display_heading($heading);
    start_table(TABLESTYLE, "width='80%'");
    start_row();
    label_cells(_('Customer:'), $trans_obj['customer_name'], "class='tableheader2'");
    label_cells(_('Payment:'), $trans_obj['payment_terms']['terms'], "class='tableheader2'");
    label_cells(_('Creator:'), $user_id, "class='tableheader2'");
    end_row();

    start_row();
    label_cells(_('Branch:'), $branch['br_name'], "class='tableheader2'");
    label_cells(_('Price:'), $trans_obj['sales_type_name'], "class='tableheader2'");
    label_cells(_('Created:'), sql2date($trans['created_date']), "class='tableheader2'");
    end_row();
    end_table(1);

    display_heading2(_('Items'));
    start_table(TABLESTYLE2, "width='80%'");
    table_header(array(_('Item'), _('Quantity'), _('Unit'), _('Price'), _('Discount %'), _('Total')));

    $total = 0;
    $k = 0;
    foreach ($trans_obj['line_items'] as $key => $line_item) {
	    $item = (array)$line_item;
	    $line_total = ($item['quantity'] * $item['price']) * (1 - $item['discount_percent']);

	    alt_table_row_color($k);
        label_cell($item['stock_id'].' - '.$item['item_description']);
        label_cell($item['quantity'], "align='right'");
        label_cell($item['units']);
        amount_cell($item['price']);
        amount_cell(($item['discount_percent'] * 100));
        amount_cell($line_total);
        end_row();
        $total += $line_total;
    }

    start_row();
    label_cell(_('Total'), "colspan='5' align='right'");
    amount_cell($total);
    end_row();

    end_table(1);
}

function view_customer_payment($trans_id) {
	global $systypes_array;

	$trans = get_transaction($trans_id);
    $trans_obj = (array)mb_unserialize(html_entity_decode($trans['transaction']));
    $customer_name = get_customer_name($trans_obj['person_id']);
    $bank_name = get_bank_account($trans_obj['to_bank'])['bank_account_name'];
    $items = $trans_obj['allocs'];
    $user_id = get_user($trans['user_id'])['user_id'];

    display_heading(_('Customer Payment'));
    start_table(TABLESTYLE, "width='80%'");
    start_row();
    label_cells(_('From Customer'), $customer_name, "class='tableheader2'");
    label_cells(_('Creator:'), $user_id, "class='tableheader2'");
    label_cells(_('Created:'), sql2date($trans['created_date']), "class='tableheader2'");
    end_row();

    start_row();
    label_cells(_('Customer Currency'), $trans_obj['person_curr'], "class='tableheader2'");
    label_cells(_('Amount'), price_format($trans_obj['amt']), "class='tableheader2'");
    label_cells(_('Discount'), price_format($trans_obj['discount']), "class='tableheader2'");
    end_row();

    start_row();
    label_cells(_('Into Bank Account'), $bank_name, "class='tableheader2'");
    label_cells(_('Bank Amount'), price_format($trans_obj['bank_amt']), "class='tableheader2'");
    label_cells(_('Payment Type'), _('Transfer'), "class='tableheader2'");
    end_row();
    end_table(1);

    display_heading2(_('Allocations'));
    start_table(TABLESTYLE2, "width='80%'");
    table_header(array(_('Type'), _('Number'), _('Date'), _('Total Amount'), _('Left to Allocate'), _('This Allocation')));

    $total = 0;
    $k = 0;
    foreach ($items as $key => $line_item) {
	    $item = (array)$line_item;

	    alt_table_row_color($k);
        label_cell($systypes_array[$item['type']]);
        label_cell($item['type_no']);
        label_cell($item['date_']);
        amount_cell($item['amount']);
        amount_cell($item['amount'] - $item['amount_allocated']);
        amount_cell($item['current_allocated']);
        end_row();
        $total += $item['current_allocated'];
    }

    start_row();
    label_cell(_('Total'), "colspan='5' align='right'");
    amount_cell($total);
    end_row();

    end_table(1);
}

function view_supplier_invoice($trans_id) {

	$trans = get_transaction($trans_id);

    $trans_obj = (array)mb_unserialize(html_entity_decode($trans['transaction']));
    //var_dump($trans_obj);
    if(!empty($trans_obj['cash_account']))
        $bank_name = get_bank_account($trans_obj['cash_account'])['bank_account_name'];
    else
        $bank_name = _('Delayed');

    $loc_name = get_item_location($trans_obj['Location'])['location_name'];
    $items = (array)$trans_obj['line_items'];
    $user_id = get_user($trans['user_id'])['user_id'];

    if($trans['trans_type'] == ST_SUPPINVOICE)
        $heading = _('PURCHASE INVOICE');
    elseif($trans['trans_type'] == ST_SUPPRECEIVE)
        $heading = _('Purchase Order Delivery');
    elseif($trans['trans_type'] == ST_PURCHORDER)
        $heading = _('Purchase Order');
    display_heading($heading);
    start_table(TABLESTYLE, "width='80%'");
    start_row();
    label_cells(_('Supplier'), $trans_obj['supplier_name'], "class='tableheader2'");
    label_cells(_("Supplier's Vat"), $trans_obj['supp_vat'], "class='tableheader2'");
    label_cells(_('Deliver Into Location'), $loc_name, "class='tableheader2'");
    label_cells(_('Creator:'), $user_id, "class='tableheader2'");
    end_row();

    start_row();
    label_cells(_("Supplier's Ref"), $trans_obj['supp_ref'], "class='tableheader2'");
    label_cells(_('Payment'), $bank_name, "class='tableheader2'");
    label_cells(_('Created:'), sql2date($trans['created_date']), "class='tableheader2'");
    end_row();
    end_table(1);

    display_heading2(_('Items'));
    start_table(TABLESTYLE2, "width='80%'");
    table_header(array(_('Item'), _('Quantity'), _('Unit'), _('Price'), _('Total')));

    $total = 0;
    $k = 0;
    foreach ($trans_obj['line_items'] as $key => $line_item) {
	    $item = (array)$line_item;
	    $line_total = $item['quantity'] * $item['price'];

	    alt_table_row_color($k);
        label_cell($item['stock_id'].' - '.$item['item_description']);
        label_cell($item['quantity'], "align='right'");
        label_cell($item['units']);
        amount_cell($item['price']);
        amount_cell($line_total);
        end_row();
        $total += $line_total;
    }

    start_row();
    label_cell(_('Total'), "colspan='4' align='right'");
    amount_cell($total);
    end_row();

    end_table(1);
}

function view_supplier_credit($trans_id) {

    $trans = get_transaction($trans_id);
    $trans_obj = (array)mb_unserialize(html_entity_decode($trans['transaction']));

    $user_id = get_user($trans['user_id'])['user_id'];

    $heading = _('Supplier Credit Note');
    display_heading($heading);
    start_table(TABLESTYLE, "width='80%'");
    start_row();
    label_cells(_("Supplier"), $trans_obj['supplier_name'], "class='tableheader2'");
    label_cells(_("Reference"), $trans_obj['reference'], "class='tableheader2'");
    label_cells(_('Creator:'), $user_id, "class='tableheader2'");
    end_row();

    start_row();
    label_cells(_("Supplier's Ref"), $trans_obj['supp_reference'], "class='tableheader2'");
    label_cells(_("Invoice Date"), $trans_obj['tran_date'], "class='tableheader2'");
    label_cells(_('Created:'), sql2date($trans['created_date']), "class='tableheader2'");
    end_row();
    end_table(1);

    display_heading2(_('Items'));
    start_table(TABLESTYLE2, "width='80%'");
    table_header(array(_('Item'), _('Quantity'), _('Unit'), _('Price'), _('Total')));

    $total = 0;
    $k = 0;
    foreach ($trans_obj['grn_items'] as $key => $line_item) {
        $item = (array)$line_item;
        $line_total = $item['this_quantity_inv'] * $item['chg_price'];

        alt_table_row_color($k);
        label_cell($item['item_code'].' - '.$item['item_description']);
        label_cell($item['this_quantity_inv'], "align='right'");
        label_cell($item['units']);
        amount_cell($item['chg_price']);
        amount_cell($line_total);
        end_row();
        $total += $line_total;
    }

    start_row();
    label_cell(_('Total'), "colspan='4' align='right'");
    amount_cell($total);
    end_row();

    end_table(1);
}

function view_supplier_payment($trans_id) {
	global $systypes_array;

	$trans = get_transaction($trans_id);
    $trans_obj = (array)mb_unserialize(html_entity_decode($trans['transaction']));
    $supplier_name = get_supplier_name($trans_obj['person_id']);
    $bank_name = get_bank_account($trans_obj['from_bank'])['bank_account_name'];
    $items = $trans_obj['allocs'];
    $user_id = get_user($trans['user_id'])['user_id'];

    display_heading(_('Supplier Payment'));
    start_table(TABLESTYLE, "width='80%'");
    start_row();
    label_cells(_('To Supplier'), $supplier_name, "class='tableheader2'");
    label_cells(_('Creator:'), $user_id, "class='tableheader2'");
    label_cells(_('Created:'), sql2date($trans['created_date']), "class='tableheader2'");
    end_row();

    start_row();
    label_cells(_('Supplier Currency'), $trans_obj['person_curr'], "class='tableheader2'");
    label_cells(_('Amount'), price_format($trans_obj['amt']), "class='tableheader2'");
    label_cells(_('Discount'), price_format($trans_obj['discount']), "class='tableheader2'");
    end_row();

    start_row();
    label_cells(_('From Bank Account'), $bank_name, "class='tableheader2'");
    label_cells(_('Bank Amount'), price_format($trans_obj['bank_amt']), "class='tableheader2'");
    label_cells(_('Payment Type'), _('Transfer'), "class='tableheader2'");
    end_row();
    end_table(1);

    display_heading2(_('Allocations'));
    start_table(TABLESTYLE2, "width='80%'");
    table_header(array(_('Type'), _('Number'), _('Date'), _('Total Amount'), _('Left to Allocate'), _('This Allocation')));

    $total = 0;
    $k = 0;
    foreach ($items as $key => $line_item) {
	    $item = (array)$line_item;

	    alt_table_row_color($k);
        label_cell($systypes_array[$item['type']]);
        label_cell($item['type_no']);
        label_cell(Today());
        amount_cell($item['amount']);
        amount_cell($item['amount'] - $item['amount_allocated']);
        amount_cell($item['current_allocated']);
        end_row();
        $total += $item['current_allocated'];
    }

    start_row();
    label_cell(_('Total'), "colspan='5' align='right'");
    amount_cell($total);
    end_row();

    end_table(1);
}

function view_bank_trans($trans_id) {
    global $systypes_array, $payment_person_types;

	$trans = get_transaction($trans_id);
	$trans_obj = (array)mb_unserialize(html_entity_decode($trans['transaction']));

    // var_dump($trans_obj);

	if($trans['trans_type'] == ST_BANKPAYMENT) {
		$heading = _('Bank Payment');

        if($trans_obj['PayType'] == PT_SUPPLIER)
		    $person_name = get_supplier_name($trans_obj['person_id']);
        elseif($trans_obj['PayType'] == PT_CUSTOMER)
            $person_name = get_customer_name($trans_obj['person_id']);
        else
            $person_name = $payment_person_types[$trans_obj['PayType']];
		$person_label = _('Pay To');
		$bank_label = _('From Bank Account');
	}
	elseif($trans['trans_type'] == ST_BANKDEPOSIT) {
		$heading = _('Bank Deposit');
		if($trans_obj['PayType'] == PT_SUPPLIER)
            $person_name = get_supplier_name($trans_obj['person_id']);
        elseif($trans_obj['PayType'] == PT_CUSTOMER)
            $person_name = get_customer_name($trans_obj['person_id']);
        else
            $person_name = $payment_person_types[$trans_obj['PayType']];
		$person_label = _('From');
		$bank_label = _('To Bank Account');
	}
	else {
        $heading = _('Bank Transaction');
		$person_name = '';
		$person_label = '';
		$bank_label = _('Bank Account');
	}
    $bank_name = get_bank_account($trans_obj['bank_account'])['bank_account_name'];

    $items = $trans_obj['gl_items'];
    $total = 0;
    foreach ($items as $key => $item) {
    	$item = (array)$item;
    	$total += abs($item['amount']);
    }
    $user_id = get_user($trans['user_id'])['user_id'];

    display_heading($heading);
    start_table(TABLESTYLE, "width='80%'");
    start_row();
    label_cells($person_label, $person_name, "class='tableheader2'");
    label_cells(_('Creator:'), $user_id, "class='tableheader2'");
    label_cells(_('Created:'), sql2date($trans['created_date']), "class='tableheader2'");
    end_row();

    start_row();
    label_cells($bank_label, $bank_name, "class='tableheader2'");
    label_cells(_('Amount'), number_format2($total, user_price_dec()), "class='tableheader2'");
    label_cells(_('Payment Type'), _('Transfer'), "class='tableheader2'");
    end_row();

    end_table(1);

    display_heading2(_('Items for this Payment'));
    start_table(TABLESTYLE2, "width='80%'");
    $dim = get_company_pref('use_dimension');
    if ($dim == 2)
        $th = array(_("Account Code"), _("Account Description"), _("Dimension")." 1", _("Dimension")." 2",
            _("Amount"), _("Memo"));
    elseif ($dim == 1)
        $th = array(_("Account Code"), _("Account Description"), _("Dimension"),
            _("Amount"), _("Memo"));
    else
        $th = array(_("Account Code"), _("Account Description"),
            _("Amount"), _("Memo"));
	table_header($th);

    $total = 0;
    $k = 0;
    foreach ($items as $key => $line_item) {
	    $item = (array)$line_item;

	    alt_table_row_color($k);
        label_cell($item['code_id']);
        label_cell(get_gl_account_name($item['code_id']));
        if ($dim >= 1)
            label_cell(get_dimension_string($item['dimension_id'], true));
        if ($dim > 1)
            label_cell(get_dimension_string($item['dimension2_id'], true));
        amount_cell(abs($item['amount']));
        label_cell($item['reference']);
        end_row();
        $total += abs($item['amount']);
    }

    label_row(_("Total"), number_format2($total, user_price_dec()),"colspan=".(2+$dim)." align=right", "align=right");

    end_table(1);
}

function view_journal($trans_id) {
	global $systypes_array, $Refs;

    $trans = get_transaction($trans_id);
	$trans_obj = (array)mb_unserialize(html_entity_decode($trans['transaction']));
	$trans_name = $systypes_array[$_GET['Type']];
	$user_id = get_user($trans['user_id'])['user_id'];
	$ref = $Refs->get_next(ST_JOURNAL, null, Today());

    display_heading(_('GL Journal Draft #').$trans_id);
    start_table(TABLESTYLE, "width='95%'");
    $th = array(_("GL Transaction Details"), _("Reference"), _("Document Date"), _("Event Date"), _("Transaction Date"), _("Journal #"));
    table_header($th);
    start_row();
    label_cell($trans_name._(' Draft')." #".$trans_id);
    label_cell($ref, "align='center'");
	if(@$trans_obj['supp_reference'])
	    label_cell($trans_obj["supp_reference"], "align='center'");
	label_cell(sql2date($trans_obj["doc_date"]), "align='center'");
	label_cell(sql2date($trans_obj["event_date"]), "align='center'");
	label_cell(sql2date($trans_obj["tran_date"]), "align='center'");

	label_cell( get_journal_number(ST_JOURNAL, $ref), "align='center'");
	end_row();

	start_row();
	label_cells(_('Entered By'), $user_id.'&nbsp;'.'('.sql2date($trans['created_date']).')', "class='tableheader2'", "colspan='3'");
	label_cells(_('Source document'), $trans_obj["source_ref"], "class='tableheader2'");
	end_row();
	start_row();
	label_cell($trans_obj["memo_"], "colspan=".count($th));
	end_row();
    end_table(1);

    $dim = get_company_pref('use_dimension');

    if ($dim == 2)
	    $th = array(_("Journal Date"), _("Account Code"), _("Account Name"), _("Dimension")." 1", _("Dimension")." 2", _("Debit"), _("Credit"), _("Memo"));
    elseif ($dim == 1)
	    $th = array(_("Journal Date"), _("Account Code"), _("Account Name"), _("Dimension"), _("Debit"), _("Credit"), _("Memo"));
    else
	    $th = array(_("Journal Date"), _("Account Code"), _("Account Name"), _("Debit"), _("Credit"), _("Memo"));

    $k = 0; //row colour counter
    $credit = $debit = 0;
    start_table(TABLESTYLE, "width='95%'");
	table_header($th);
    foreach ($trans_obj['gl_items'] as $key => $item) {
    	$myrow = (array)$item;

    	if ($myrow['amount'] == 0) continue;
		alt_table_row_color($k);
		label_cell($trans_obj["tran_date"]);
        label_cell($myrow['code_id']);
	    label_cell($myrow['description']);
	    if ($dim >= 1)
		    label_cell(get_dimension_string($myrow['dimension_id'], true));
	    if ($dim > 1)
		    label_cell(get_dimension_string($myrow['dimension2_id'], true));

	    display_debit_or_credit_cells($myrow['amount']);
	    label_cell($myrow['reference']);
	    end_row();
	    if ($myrow['amount'] > 0 )
    	    $debit += $myrow['amount'];
        else
    	    $credit += $myrow['amount'];
    }
    start_row("class='inquirybg' style='font-weight:bold'");
    label_cell(_("Total"), "colspan=3");
    if ($dim >= 1)
        label_cell('');
    if ($dim > 1)
        label_cell('');
    amount_cell($debit);
    amount_cell(-$credit);
    label_cell('');
    end_row();
	end_table(1);
}

function view_bank_transfer($trans_id) {
    global $bank_transfer_types;

    $trans = get_transaction($trans_id);
    $trans_obj = (array)mb_unserialize(html_entity_decode($trans['transaction']));
    $from_bank = get_bank_account($trans_obj['from_bank']);
    $to_bank = get_bank_account($trans_obj['to_bank']);

    $company_currency = get_company_currency();

    $show_currencies = false;
    $show_both_amounts = false;

    if (($from_bank['bank_curr_code'] != $company_currency) || ($to_bank['bank_curr_code'] != $company_currency))
        $show_currencies = true;

    if ($from_bank['bank_curr_code'] != $to_bank['bank_curr_code']) {
        $show_currencies = true;
        $show_both_amounts = true;
    }
    // var_dump($trans_obj);

    display_heading(_('Funds Transfer Draft #').$trans_id);
    start_table(TABLESTYLE, "width='80%'");
    start_row();

    label_cells(_("From Bank Account"), $from_bank['bank_account_name'], "class='tableheader2'");
    if ($show_currencies)
        label_cells(_("Currency"), $from_bank['bank_curr_code'], "class='tableheader2'");
    label_cells(_("Amount"), number_format2(-$trans_obj['amount'], user_price_dec()), "class='tableheader2'", "align=right");
    if ($show_currencies) {
        end_row();
        start_row();
    }
    label_cells(_("To Bank Account"), $to_bank['bank_account_name'], "class='tableheader2'");
    if ($show_currencies)
        label_cells(_("Currency"), $to_bank['bank_curr_code'], "class='tableheader2'");
    if ($show_both_amounts)
        label_cells(_("Amount"), number_format2($to_bank['amount'], user_price_dec()), "class='tableheader2'", "align=right");
    end_row();
    start_row();
    label_cells(_("Date"), $trans_obj['trans_date'], "class='tableheader2'");
    label_cells(_("Transfer Type"), $bank_transfer_types[$from_bank['account_type']], "class='tableheader2'");
    label_cells(_("Reference"), 'auto', "class='tableheader2'");
    end_row();
    // comments_display_row(ST_BANKTRANSFER, $trans_no);

    end_table(1);
}

function view_stock_transfer($trans_id) {
    global $Refs;

    $trans = get_transaction($trans_id);
    $trans_obj = (array)mb_unserialize(html_entity_decode($trans['transaction']));
    $from_loc = get_item_location($trans_obj['from_loc']);
    $to_loc = get_item_location($trans_obj['to_loc']);

    display_heading(_('Location Transfer Draft').' #'.$trans_id);
    start_table(TABLESTYLE, "width='80%'");
    start_row();
    label_cells(_('Reference'), $Refs->get_next(ST_LOCTRANSFER, null, Today()), "class='tableheader2'");
    label_cells(_('Date:'), $trans_obj['tran_date'], "class='tableheader2'");
    end_row();

    start_row();
    label_cells(_('From Location:'), $from_loc['location_name'], "class='tableheader2'");
    label_cells(_('To Location:'), $to_loc['location_name'], "class='tableheader2'");
    end_row();

    end_table(1);

    start_table(TABLESTYLE2, "width='80%'");

    $th = array(_("Item Code"), _("Description"), _("Quantity"), _("Units"));
    table_header($th);

    $total = 0;
    $k = 0;
    foreach ($trans_obj['line_items'] as $key => $line_item) {
        $item = (array)$line_item;

        alt_table_row_color($k);
        label_cell($item['stock_id']);
        label_cell($item['item_description']);
        qty_cell(abs($item['quantity']));
        label_cell($item['units']);
        end_row();
    }

    end_table(1);
}

function view_adjustment($trans_id) {
    global $Refs;

    $trans = get_transaction($trans_id);
    $trans_obj = (array)mb_unserialize(html_entity_decode($trans['transaction']));
    $from_loc = get_item_location($trans_obj['from_loc']);

    display_heading(_('Inventory Adjustment Draft').' #'.$trans_id);
    start_table(TABLESTYLE, "width='80%'");

    start_row();
    label_cells(_('At Location:'), $from_loc['location_name'], "class='tableheader2'");
    label_cells(_('Reference'), $Refs->get_next(ST_INVADJUST, null, Today()), "class='tableheader2'");
    label_cells(_('Date:'), $trans_obj['tran_date'], "class='tableheader2'");
    end_row();

    end_table(1);

    start_table(TABLESTYLE2, "width='80%'");

    $th = array(_("Item Code"), _("Description"), _("Quantity"), _("Units"), _('Unit Cost'));
    table_header($th);

    $total = 0;
    $k = 0;
    foreach ($trans_obj['line_items'] as $key => $line_item) {
        $item = (array)$line_item;

        alt_table_row_color($k);
        label_cell($item['stock_id']);
        label_cell($item['item_description']);
        qty_cell(abs($item['quantity']));
        label_cell($item['units']);
        amount_cell($item['standard_cost']);
        end_row();
    }

    end_table(1);
}

function view_workorder($trans_id) {
    global $systypes_array, $wo_types_array, $Refs, $path_to_root;

    include_once($path_to_root . "/manufacturing/includes/manufacturing_ui.inc");

    $trans = get_transaction($trans_id);
    $trans_obj = (array)mb_unserialize(html_entity_decode($trans['transaction']));

    // var_dump($trans_obj);

    if($trans['trans_type'] == ST_MANURECEIVE || $trans['trans_type'] == ST_MANUISSUE) {
        $order_id = $trans_obj['order_id'];
        $myrow = get_work_order($order_id);

        display_heading($systypes_array[ST_WORKORDER] . " # " . $order_id);
        display_wo_details($order_id, true);

        echo "<center>";
        br(1);

        display_heading2(_("Work Order Requirements"));
        display_wo_requirements($order_id, $myrow["units_reqd"]);
        if ($myrow["type"] == WO_ADVANCED)
        {
            echo "<br><table cellspacing=7><tr valign=top><td>";
            display_heading2(_("Issues"));
            display_wo_issues($order_id);
            echo "</td><td>";
            display_heading2(_("Productions"));
            display_wo_productions($order_id);
            echo "</td><td>";
            display_heading2(_("Additional Costs"));
            display_wo_payments($order_id);
            echo "</td></tr></table>";
        }
        else
        {
            echo "<br><table cellspacing=7><tr valign=top><td>";
            display_heading2(_("Additional Costs"));
            display_wo_payments($order_id);
            echo "</td></tr></table>";
        }
    }
    else {
        display_heading(_('Work Order Draft').' #'.$trans_id);

        start_table(TABLESTYLE, "width='80%'");

        $th = array(_("#"), _("Reference"), _("Type"), _("Manufactured Item"), _("Into Location"), _("Date"), _("Required By"), _("Quantity Required"));
        table_header($th);
        start_row();
        label_cell('');
        label_cell('');
        label_cell($wo_types_array[$trans_obj["type"]]);
        $itm = get_item($trans_obj["stock_id"]);
        $loc = get_item_location($trans_obj['StockLocation']);
        view_stock_status_cell($trans_obj["stock_id"], $itm['description']);
        label_cell($loc["location_name"]);
        label_cell($trans_obj["date_"]);
        label_cell($trans_obj["RequDate"]);
        $dec = get_qty_dec($trans_obj["stock_id"]);
        qty_cell($trans_obj["quantity"], false, $dec);
        end_row();

        end_table();
    }
}

//--------------------------------------------------------------------------

$trans_type = isset($_GET['Type']) ? $_GET['Type'] : $_POST['trans_type'];
$trans_id = isset($_GET['ID']) ? $_GET['ID'] : $_POST['trans_id'];

page(_($help_context = 'Transactions Details'), true, false, '', $js);

display_heading(_('DRAFT'));
br();

switch ($trans_type) {
	case ST_SALESINVOICE:
    case ST_CUSTDELIVERY:
    case ST_CUSTCREDIT:
    case ST_SALESQUOTE:
    case ST_SALESORDER:
		view_customer_invoice($trans_id, $trans_type);
		break;
	case ST_CUSTPAYMENT:
	    view_customer_payment($trans_id);
	    break;
	case ST_SUPPINVOICE:
    case ST_SUPPRECEIVE:
    case ST_PURCHORDER:
	    view_supplier_invoice($trans_id);
	    break;
    case ST_SUPPCREDIT:
        view_supplier_credit($trans_id);
        break;
	case ST_SUPPAYMENT:
	    view_supplier_payment($trans_id);
	    break;
	case ST_BANKPAYMENT:
	case ST_BANKDEPOSIT:
		view_bank_trans($trans_id);
		break;
    case ST_BANKTRANSFER:
        view_bank_transfer($trans_id);
        break;
	case ST_JOURNAL:
		view_journal($trans_id);
		break;
    case ST_LOCTRANSFER:
        view_stock_transfer($trans_id);
        break;
    case ST_INVADJUST:
        view_adjustment($trans_id);
        break;
    case ST_WORKORDER:
    case ST_MANUISSUE:
    case ST_MANURECEIVE:
        view_workorder($trans_id);
        break;
	default:
		break;
}
echo "<center>";
show_attachments(ST_DRAFT,$trans_id);
echo "</center>";
// var_dump($_SESSION['approval']);
hidden('trans_id', @$_GET['ID']);
hidden('trans_type', @$_GET['Type']);
show_approval_history($trans_id);
end_page();
