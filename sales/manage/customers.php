<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_CUSTOMER';
$path_to_root = "../..";

include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");
$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(900, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();

page(_($help_context = "Customers"), @$_REQUEST['popup'], false, "", $js);

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/banking.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/ui/contacts_view.inc");
include_once($path_to_root . "/includes/ui/attachment.inc");

if (isset($_GET['debtor_no'])) {
    $_POST['customer_id'] = $_GET['debtor_no'];
}

$selected_id = get_post('customer_id', '');
//--------------------------------------------------------------------------------------------

function can_process($selected_id = false)
{
    if (strlen($_POST['CustName']) == 0) {
        display_error(_("The customer name cannot be empty."));
        set_focus('CustName');
        return false;
    }

    if (strlen($_POST['cust_ref']) == 0) {
        display_error(_("The customer short name cannot be empty."));
        set_focus('cust_ref');
        return false;
    }
    if (!$selected_id && get_company_pref('enable_zatca') && get_post('default_invoice_type') == 1 && get_company_pref('zatca_phase') == 1 && strlen($_POST['street_name']) == 0) {
        display_error(_("The customer's street name cannot be empty."));
        set_focus('street_name');
        return false;
    }
    if (!$selected_id && get_company_pref('enable_zatca') && get_post('default_invoice_type') == 1 && get_company_pref('zatca_phase') == 1 && strlen($_POST['building_number']) == 0) {
        display_error(_("The customer's building number cannot be empty."));
        set_focus('building_number');
        return false;
    }
    if (!$selected_id && get_company_pref('enable_zatca') && get_post('default_invoice_type') == 1 && get_company_pref('zatca_phase') == 1 && strlen($_POST['plot_number']) == 0) {
        display_error(_("The customer's plot number cannot be empty."));
        set_focus('plot_number');
        return false;
    }
    if (!$selected_id && get_company_pref('enable_zatca') && get_post('default_invoice_type') == 1 && get_company_pref('zatca_phase') == 1 && strlen($_POST['district']) == 0) {
        display_error(_("The customer's district cannot be empty."));
        set_focus('district');
        return false;
    }
    if (!$selected_id && get_company_pref('enable_zatca') && get_post('default_invoice_type') == 1 && get_company_pref('zatca_phase') == 1 && strlen($_POST['city_name']) == 0) {
        display_error(_("The customer's city name cannot be empty."));
        set_focus('city_name');
        return false;
    }
    if (!$selected_id && get_company_pref('enable_zatca') && get_post('default_invoice_type') == 1 && get_company_pref('zatca_phase') == 1 && strlen($_POST['postal_code']) == 0) {
        display_error(_("The customer's postal code cannot be empty."));
        set_focus('postal_code');
        return false;
    }
    if (strlen($_POST['country_code']) == 0) {
        display_error(_("The customer's country code cannot be empty."));
        set_focus('country_code');
        return false;
    }

    if (strlen($_POST['cr_no']) == 0) {
        display_error(_("The CR No cannot be empty."));
        set_focus('cr_no');
        return false;
    }
    if (strlen($_POST['tax_id']) == 0) {
        display_error(_("The GST No cannot be empty."));
        set_focus('tax_id');
        return false;
    }
    if (!check_num('credit_limit', 0)) {
        display_error(_("The credit limit must be numeric and not less than zero."));
        set_focus('credit_limit');
        return false;
    }

    if (!check_num('pymt_discount', 0, 100)) {
        display_error(_("The payment discount must be numeric and is expected to be less than 100% and greater than or equal to 0."));
        set_focus('pymt_discount');
        return false;
    }

    if (!check_num('discount', 0, 100)) {
        display_error(_("The discount percentage must be numeric and is expected to be less than 100% and greater than or equal to 0."));
        set_focus('discount');
        return false;
    }

    return true;
}

//--------------------------------------------------------------------------------------------

function handle_submit(&$selected_id)
{
    global $path_to_root, $Ajax, $SysPrefs;

    if (!can_process($selected_id))
        return;

    if ($selected_id) {
        update_customer($_POST['customer_id'], $_POST['CustName'], $_POST['cust_ref'], $_POST['address'],
            $_POST['tax_id'], $_POST['curr_code'], $_POST['dimension_id'], $_POST['dimension2_id'],
            $_POST['credit_status'], $_POST['payment_terms'], input_num('discount') / 100, input_num('pymt_discount') / 100,
            input_num('credit_limit'), $_POST['sales_type'], $_POST['notes'], $_POST['start_date'], $_POST['end_date'], $_POST['cr_no'], $_POST['default_invoice_type'], $_POST['f_name']);

        update_record_status($_POST['customer_id'], $_POST['inactive'],
            'debtors_master', 'debtor_no');

        $Ajax->activate('customer_id'); // in case of status change
        display_notification(_("Customer has been updated."));
    } else {    //it is a new customer

        if (get_company_pref('enable_zatca')) {
            $street_name = trim($_POST['street_name'] ?? '');
            $building_number = trim($_POST['building_number'] ?? '');
            $plot_number = trim($_POST['plot_number'] ?? '');
            $district = trim($_POST['district'] ?? '');
            $city_name = trim($_POST['city_name'] ?? '');
            $postal_code = trim($_POST['postal_code'] ?? '');
            $country_code = trim($_POST['country_code'] ?? '');

            // Build the address string with new lines
            $address_parts = array_filter([
                $street_name,
                $building_number,
                $plot_number,
                $district,
                $city_name,
                $postal_code,
                $country_code
            ]);

            $formatted_address = implode("\n", $address_parts);
            $_POST['address'] = $formatted_address;
        }
        begin_transaction();
        add_customer($_POST['CustName'], $_POST['cust_ref'], $_POST['address'],
            $_POST['tax_id'], $_POST['curr_code'], $_POST['dimension_id'], $_POST['dimension2_id'],
            $_POST['credit_status'], $_POST['payment_terms'], input_num('discount') / 100, input_num('pymt_discount') / 100,
            input_num('credit_limit'), $_POST['sales_type'], $_POST['notes'], $_POST['start_date'], $_POST['end_date'], $_POST['cr_no'], $_POST['default_invoice_type'], $_POST['f_name']);

        $selected_id = $_POST['customer_id'] = db_insert_id();

        if (isset($SysPrefs->auto_create_branch) && $SysPrefs->auto_create_branch == 1) {
            add_branch($selected_id, $_POST['CustName'], $_POST['cust_ref'],
                $_POST['address'], $_POST['salesman'], $_POST['area'], $_POST['tax_group_id'], '',
                get_company_pref('default_sales_discount_act'), get_company_pref('debtors_act'), get_company_pref('default_prompt_payment_act'),
                $_POST['location'], $_POST['address'], 0, $_POST['ship_via'], $_POST['notes'], $_POST['bank_account'],
                $_POST['street_name'], $_POST['building_number'], $_POST['plot_number'], $_POST['district'], $_POST['city_name'], $_POST['postal_code'], $_POST['country_code'],
                $_POST['f_street_name'], $_POST['f_district'], $_POST['f_city_name']);

            $selected_branch = db_insert_id();

            add_crm_person($_POST['cust_ref'], $_POST['CustName'], '', $_POST['address'],
                $_POST['phone'], $_POST['phone2'], $_POST['fax'], $_POST['email'], '', '');

            $pers_id = db_insert_id();
            add_crm_contact('cust_branch', 'general', $selected_branch, $pers_id);

            add_crm_contact('customer', 'general', $selected_id, $pers_id);
        }
        commit_transaction();

        display_notification(_("A new customer has been added."));

        if (isset($SysPrefs->auto_create_branch) && $SysPrefs->auto_create_branch == 1)
            display_notification(_("A default Branch has been automatically created, please check default Branch values by using link below."));

        $Ajax->activate('_page_body');
    }
}

//--------------------------------------------------------------------------------------------

if (isset($_POST['submit'])) {
    handle_submit($selected_id);
}
//--------------------------------------------------------------------------------------------

if (isset($_POST['delete'])) {

    $cancel_delete = 0;

    // PREVENT DELETES IF DEPENDENT RECORDS IN 'debtor_trans'

    if (key_in_foreign_table($selected_id, 'debtor_trans', 'debtor_no')) {
        $cancel_delete = 1;
        display_error(_("This customer cannot be deleted because there are transactions that refer to it."));
    } else {
        if (key_in_foreign_table($selected_id, 'sales_orders', 'debtor_no')) {
            $cancel_delete = 1;
            display_error(_("Cannot delete the customer record because orders have been created against it."));
        } else {
            if (key_in_foreign_table($selected_id, 'cust_branch', 'debtor_no')) {
                $cancel_delete = 1;
                display_error(_("Cannot delete this customer because there are branch records set up against it."));
                //echo "<br> There are " . $myrow[0] . " branch records relating to this customer";
            }
        }
    }

    if ($cancel_delete == 0) {    //ie not cancelled the delete as a result of above tests

        delete_customer($selected_id);

        display_notification(_("Selected customer has been deleted."));
        unset($_POST['customer_id']);
        $selected_id = '';
        $Ajax->activate('_page_body');
    } //end if Delete Customer
}

function customer_settings($selected_id)
{
    global $SysPrefs, $path_to_root, $page_nested;
    if (!$selected_id) {
        if (list_updated('customer_id') || !isset($_POST['CustName'])) {
            $_POST['CustName'] = $_POST['cust_ref'] = $_POST['address'] = $_POST['tax_id'] = $_POST['cr_no'] = '';
            $_POST['street_name'] = $_POST['building_number'] = $_POST['plot_number'] = $_POST['district'] = $_POST['city_name'] = $_POST['postal_code'] = $_POST['country_code'] = '';
            $_POST['f_street_name'] = $_POST['f_district'] = $_POST['f_city_name'] = $_POST['f_name'] = '';
            $_POST['dimension_id'] = 0;
            $_POST['dimension2_id'] = 0;
            $_POST['default_invoice_type'] = 0;
            $_POST['sales_type'] = -1;
            $_POST['curr_code'] = get_company_currency();
            $_POST['credit_status'] = -1;
            $_POST['payment_terms'] = $_POST['notes'] = '';

            $_POST['discount'] = $_POST['pymt_discount'] = percent_format(0);
            $_POST['credit_limit'] = price_format($SysPrefs->default_credit_limit());
            $_POST['start_date'] = begin_month(Today());
            $_POST['end_date'] = end_month(Today());
        }
    } else {
        $myrow = get_customer($selected_id);

        $_POST['CustName'] = $myrow["name"];
        $_POST['f_name'] = $myrow["f_name"];
        $_POST['cust_ref'] = $myrow["debtor_ref"];
        $_POST['address'] = $myrow["address"];
        $_POST['tax_id'] = $myrow["tax_id"];
        $_POST['cr_no'] = $myrow["cr_no"];
        $_POST['dimension_id'] = $myrow["dimension_id"];
        $_POST['dimension2_id'] = $myrow["dimension2_id"];
        $_POST['sales_type'] = $myrow["sales_type"];
        $_POST['curr_code'] = $myrow["curr_code"];
        $_POST['credit_status'] = $myrow["credit_status"];
        $_POST['payment_terms'] = $myrow["payment_terms"];
        $_POST['discount'] = percent_format($myrow["discount"] * 100);
        $_POST['pymt_discount'] = percent_format($myrow["pymt_discount"] * 100);
        $_POST['credit_limit'] = price_format($myrow["credit_limit"]);
        $_POST['notes'] = $myrow["notes"];
        $_POST['inactive'] = $myrow["inactive"];
        $_POST['default_invoice_type'] = $myrow["default_invoice_type"];
        $_POST['start_date'] = sql2date($myrow["start_date"]);
        $_POST['end_date'] = sql2date($myrow["end_date"]);
    }

    start_outer_table(TABLESTYLE2);
    table_section(1);
    table_section_title(_("Name and Address"));
    if (get_company_pref('enable_zatca'))
        text_row(_("Legal Name:"), 'CustName', $_POST['CustName'], 40, 80);
    else
        text_row(_("Customer Name:"), 'CustName', $_POST['CustName'], 40, 80);
    text_row(_("Customer Name (Foreign):"), 'f_name', $_POST['f_name'], 40, 80);

    text_row(_("Customer Short Name:"), 'cust_ref', null, 30, 30);

    if (get_company_pref('enable_zatca') && get_post('default_invoice_type') == 1) {
        if (!$selected_id) {
            text_row(_("Street Name:"), 'street_name', null, 40, 200);
            text_row(_("Street Name (Foreign):"), 'f_street_name', null, 40, 200);
            text_row(_("Building Number:"), 'building_number', null, 40, 40);
            text_row(_("Plot Number:"), 'plot_number', null, 40, 40);
            text_row(_("District Name:"), 'district', null, 40, 127);
            text_row(_("District Name (Foreign):"), 'f_district', null, 40, 127);
            text_row(_("City Name:"), 'city_name', null, 40, 127);
            text_row(_("City Name (Foreign):"), 'f_city_name', null, 40, 127);
            text_row(_("Postal Code:"), 'postal_code', null, 40, 40);
        } else {
            textarea_row(_("Address:"), 'address', $_POST['address'], 35, 5);
            hidden('street_name', '');
            hidden('f_street_name', '');
            hidden('building_number', '');
            hidden('plot_number', '');
            hidden('district', '');
            hidden('f_district', '');
            hidden('city_name', '');
            hidden('f_city_name', '');
            hidden('postal_code', '');
        }

        hidden('address', '');
    } else {
        textarea_row(_("Address:"), 'address', $_POST['address'], 35, 5);
        hidden('street_name', '');
        hidden('f_street_name', '');
        hidden('building_number', '');
        hidden('plot_number', '');
        hidden('district', '');
        hidden('f_district', '');
        hidden('city_name', '');
        hidden('f_city_name', '');
        hidden('postal_code', '');
    }
    text_row(_("Country Code:"), 'country_code', null, 40, 40);
    text_row(_("GSTNo:"), 'tax_id', null, 40, 40);
    text_row(_("CR No:"), 'cr_no', null, 40, 40);


    if (!$selected_id || is_new_customer($selected_id) || (!key_in_foreign_table($selected_id, 'debtor_trans', 'debtor_no') &&
            !key_in_foreign_table($selected_id, 'sales_orders', 'debtor_no'))) {
        currencies_list_row(_("Customer's Currency:"), 'curr_code', $_POST['curr_code']);
    } else {
        label_row(_("Customer's Currency:"), $_POST['curr_code']);
        hidden('curr_code', $_POST['curr_code']);
    }
    sales_types_list_row(_("Sales Type/Price List:"), 'sales_type', $_POST['sales_type']);
    date_row(("Price list Start Date:"), 'start_date', $_POST['start_date']);
    date_row(("Price list End Date:"), 'end_date', $_POST['end_date']);
    if ($selected_id)
        record_status_list_row(_("Customer status:"), 'inactive');
    elseif (isset($SysPrefs->auto_create_branch) && $SysPrefs->auto_create_branch == 1) {
        table_section_title(_("Branch"));
        text_row(_("Phone:"), 'phone', null, 32, 30);
        text_row(_("Secondary Phone Number:"), 'phone2', null, 32, 30);
        text_row(_("Fax Number:"), 'fax', null, 32, 30);
        email_row(_("E-mail:"), 'email', null, 35, 55);
        text_row(_("Bank Account Number:"), 'bank_account', null, 30, 60);
        sales_persons_list_row(_("Sales Person:"), 'salesman', null);
    }
    table_section(2);

    table_section_title(_("Sales"));
    if (get_company_pref('enable_zatca'))
        zatca_invoice_type_list_row(_("Default Invoice Type:"), 'default_invoice_type', null);
    else
        hidden('default_invoice_type', 0);

    percent_row(_("Discount Percent:"), 'discount', $_POST['discount']);
    percent_row(_("Prompt Payment Discount Percent:"), 'pymt_discount', $_POST['pymt_discount']);
    amount_row(_("Credit Limit:"), 'credit_limit', $_POST['credit_limit']);

    payment_terms_list_row(_("Payment Terms:"), 'payment_terms', $_POST['payment_terms']);
    credit_status_list_row(_("Credit Status:"), 'credit_status', $_POST['credit_status']);
    $dim = get_company_pref('use_dimension');
    if ($dim >= 1)
        dimensions_list_row(_("Dimension") . " 1:", 'dimension_id', $_POST['dimension_id'], true, " ", false, 1);
    if ($dim > 1)
        dimensions_list_row(_("Dimension") . " 2:", 'dimension2_id', $_POST['dimension2_id'], true, " ", false, 2);
    if ($dim < 1)
        hidden('dimension_id', 0);
    if ($dim < 2)
        hidden('dimension2_id', 0);

    if ($selected_id) {
        start_row();
        echo '<td class="label">' . _('Customer branches') . ':</td>';
        hyperlink_params_td($path_to_root . "/sales/manage/customer_branches.php",
            '<b>' . ($page_nested ? _("Select or &Add") : _("&Add or Edit ")) . '</b>',
            "debtor_no=" . $selected_id . ($page_nested ? '&popup=1' : ''));
        end_row();
    }

    textarea_row(_("General Notes:"), 'notes', null, 35, 5);
    if (!$selected_id && isset($SysPrefs->auto_create_branch) && $SysPrefs->auto_create_branch == 1) {
        table_section_title(_("Branch"));
        locations_list_row(_("Default Inventory Location:"), 'location');
        shippers_list_row(_("Default Shipping Company:"), 'ship_via');
        sales_areas_list_row(_("Sales Area:"), 'area', null);
        tax_groups_list_row(_("Tax Group:"), 'tax_group_id', null);
    }
    end_outer_table(1);

    div_start('controls');
    if (@$_REQUEST['popup']) hidden('popup', 1);
    if (!$selected_id) {
        submit_center('submit', _("Add New Customer"), true, '', false);
    } else {
        submit_center_first('submit', _("Update Customer"),
            _('Update customer data'), $page_nested ? true : false);
        submit_return('select', $selected_id, _("Select this customer and return to document entry."));
        submit_center_last('delete', _("Delete Customer"),
            _('Delete customer data if have been never used'), true);
    }
    div_end();
}

//--------------------------------------------------------------------------------------------

check_db_has_sales_types(_("There are no sales types defined. Please define at least one sales type before adding a customer."));

start_form(true);

if (db_has_customers()) {
    start_table(TABLESTYLE_NOBORDER);
    start_row();
    customer_list_cells(_("Select a customer: "), 'customer_id', null,
        _('New customer'), true, check_value('show_inactive'));
    check_cells(_("Show inactive:"), 'show_inactive', null, true);
    end_row();
    end_table();

    if (get_post('_show_inactive_update')) {
        $Ajax->activate('customer_id');
        set_focus('customer_id');
    }
} else {
    hidden('customer_id');
}

//if (!$selected_id || list_updated('customer_id'))
if (!$selected_id)
    unset($_POST['_tabs_sel']); // force settings tab for new customer

tabbed_content_start('tabs', array(
    'settings' => array(_('&General settings'), $selected_id),
    'contacts' => array(_('&Contacts'), $selected_id),
    'transactions' => array(_('&Transactions'), (user_check_access('SA_SALESTRANSVIEW') ? $selected_id : null)),
    'orders' => array(_('Sales &Orders'), (user_check_access('SA_SALESTRANSVIEW') ? $selected_id : null)),
    'attachments' => array(_('Attachments'), (user_check_access('SA_ATTACHDOCUMENT') ? $selected_id : null)),
));

switch (get_post('_tabs_sel')) {
    default:
    case 'settings':
        customer_settings($selected_id);
        break;
    case 'contacts':
        $contacts = new contacts('contacts', $selected_id, 'customer');
        $contacts->show();
        break;
    case 'transactions':
        $_GET['customer_id'] = $selected_id;
        include_once($path_to_root . "/sales/inquiry/customer_inquiry.php");
        break;
    case 'orders':
        $_GET['customer_id'] = $selected_id;
        include_once($path_to_root . "/sales/inquiry/sales_orders_view.php");
        break;
    case 'attachments':
        $_GET['trans_no'] = $selected_id;
        $_GET['type_no'] = ST_CUSTOMER;
        $attachments = new attachments('attachment', $selected_id, 'customers');
        $attachments->show();
}
br();
tabbed_content_end();

end_form();
end_page(@$_REQUEST['popup']);

