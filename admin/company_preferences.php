<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_SETUPCOMPANY';
$path_to_root = "..";
include($path_to_root . "/sales/includes/cart_class.inc");
include($path_to_root . "/includes/session.inc");

page(_($help_context = "Company Setup"));

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");

include_once($path_to_root . "/admin/db/company_db.inc");
include_once($path_to_root . "/reporting/includes/tcpdf.php");
//-------------------------------------------------------------------------------------------------

if (isset($_POST['update']) && $_POST['update'] != "") {
    $input_error = 0;

    if (!check_num('login_tout', 10)) {
        display_error(_("Login timeout must be positive number not less than 10."));
        set_focus('login_tout');
        $input_error = 1;
    }
    if (strlen($_POST['coy_name']) == 0) {
        $input_error = 1;
        display_error(_("The company name must be entered."));
        set_focus('coy_name');
    }
    if (!check_num('tax_prd', 1)) {
        display_error(_("Tax Periods must be positive number."));
        set_focus('tax_prd');
        $input_error = 1;
    }
    if (!check_num('tax_last', 1)) {
        display_error(_("Tax Last Periods must be positive number."));
        set_focus('tax_last');
        $input_error = 1;
    }
    if (!check_num('round_to', 1)) {
        display_error(_("Round Calculated field must be a positive number."));
        set_focus('round_to');
        $input_error = 1;
    }
    if (!check_num('max_days_in_docs', 1)) {
        display_error(_("Max day range in Documents must be a positive number."));
        set_focus('max_days_in_docs');
        $input_error = 1;
    }
    if ($_POST['add_pct'] != "" && !is_numeric($_POST['add_pct'])) {
        display_error(_("Add Price from Std Cost field must be number."));
        set_focus('add_pct');
        $input_error = 1;
    }
    if (check_value('enable_zatca') && strlen($_POST['coy_no']) == 0) {
        $input_error = 1;
        display_error(_("The company registration number cannot be empty."));
        set_focus('coy_no');
    }
    if (check_value('enable_zatca') && input_num('zatca_phase') == 1 && strlen($_POST['street_name']) == 0) {
        $input_error = 1;
        display_error(_("The company street name cannot be empty."));
        set_focus('street_name');
    }
    if (check_value('enable_zatca') && input_num('zatca_phase') == 1 && strlen($_POST['building_number']) == 0) {
        $input_error = 1;
        display_error(_("The company building number cannot be empty."));
        set_focus('building_number');
    }
    if (check_value('enable_zatca') && input_num('zatca_phase') == 1 && strlen($_POST['plot_number']) == 0) {
        $input_error = 1;
        display_error(_("The company plot number cannot be empty."));
        set_focus('plot_number');
    }
    if (check_value('enable_zatca') && input_num('zatca_phase') == 1 && strlen($_POST['district']) == 0) {
        $input_error = 1;
        display_error(_("The company district cannot be empty."));
        set_focus('district');
    }
    if (check_value('enable_zatca') && input_num('zatca_phase') == 1 && strlen($_POST['city_name']) == 0) {
        $input_error = 1;
        display_error(_("The company city name cannot be empty."));
        set_focus('city_name');
    }
    if (check_value('enable_zatca') && input_num('zatca_phase') == 1 && strlen($_POST['postal_code']) == 0) {
        $input_error = 1;
        display_error(_("The company postal code cannot be empty."));
        set_focus('postal_code');
    }
    if (check_value('enable_zatca') && input_num('zatca_phase') == 1 && strlen($_POST['country_code']) == 0) {
        $input_error = 1;
        display_error(_("The company country code cannot be empty."));
        set_focus('country_code');
    }
    if (isset($_FILES['pic']) && $_FILES['pic']['name'] != '') {
        if ($_FILES['pic']['error'] == UPLOAD_ERR_INI_SIZE) {
            display_error(_('The file size is over the maximum allowed.'));
            $input_error = 1;
        } elseif ($_FILES['pic']['error'] > 0) {
            display_error(_('Error uploading logo file.'));
            $input_error = 1;
        }
        $result = $_FILES['pic']['error'];
        $filename = company_path() . "/images";
        if (!file_exists($filename)) {
            mkdir($filename);
        }
        $filename .= "/" . clean_file_name($_FILES['pic']['name']);

        //But check for the worst
        if (!in_array(substr($filename, -4), array('.jpg', '.JPG', '.png', '.PNG'))) {
            display_error(_('Only jpg and png files are supported - a file extension of .jpg or .png is expected'));
            $input_error = 1;
        } elseif ($_FILES['pic']['size'] > ($SysPrefs->max_image_size * 1024)) { //File Size Check
            display_error(_('The file size is over the maximum allowed. The maximum size allowed in KB is') . ' ' . $SysPrefs->max_image_size);
            $input_error = 1;
        } elseif ($_FILES['pic']['type'] == "text/plain") {  //File type Check
            display_error(_('Only graphics files can be uploaded'));
            $input_error = 1;
        } elseif (file_exists($filename)) {
            $result = unlink($filename);
            if (!$result) {
                display_error(_('The existing image could not be removed'));
                $input_error = 1;
            }
        }

        if ($input_error != 1) {
            $result = move_uploaded_file($_FILES['pic']['tmp_name'], $filename);
            $_POST['coy_logo'] = clean_file_name($_FILES['pic']['name']);
            if (!$result) {
                display_error(_('Error uploading logo file'));
                $input_error = 1;
            } else {
                $msg = check_image_file($filename);
                if ($msg) {
                    display_error($msg);
                    unlink($filename);
                    $input_error = 1;
                }
            }
        }
    }
    if (check_value('del_coy_logo')) {
        $filename = company_path() . "/images/" . clean_file_name($_POST['coy_logo']);
        if (file_exists($filename)) {
            $result = unlink($filename);
            if (!$result) {
                display_error(_('The existing image could not be removed'));
                $input_error = 1;
            }
        }
        $_POST['coy_logo'] = "";
    }
    if ($_POST['add_pct'] == "")
        $_POST['add_pct'] = -1;
    if ($_POST['round_to'] <= 0)
        $_POST['round_to'] = 1;
    if ($input_error != 1) {
        update_company_prefs(
            get_post(array('coy_name', 'coy_no', 'gst_no', 'tax_prd', 'tax_last',
                'postal_address', 'phone', 'fax', 'email', 'coy_logo', 'domicile',
                'use_dimension', 'curr_default', 'f_year', 'shortname_name_in_list',
                'no_item_list' => 0, 'no_customer_list' => 0, 'no_supplier_list' => 0,
                'base_sales', 'ref_no_auto_increase' => 0, 'dim_on_recurrent_invoice' => 0, 'long_description_invoice' => 0, 'max_days_in_docs' => 180, 'company_logo_on_views' => 0,
                'time_zone' => 0, 'company_logo_report' => 0, 'barcodes_on_stock' => 0, 'print_dialog_direct' => 0, 'enable_zatca' => 0, 'zatca_otp', 'invoice_template',
                'add_pct', 'round_to', 'login_tout', 'auto_curr_reval', 'bcc_email', 'alternative_tax_include_on_docs',
                'business_category', 'company_name_arabic', 'organization', 'organization_unit', 'country_code',
                'serial_number', 'invoice_type', 'suppress_tax_rates', 'use_manufacturing', 'use_fixed_assets',
                'use_cusomer_default_invLoc', 'mandatory_dime_1', 'mandatory_dime_2', 'street_name',
                'building_number', 'plot_number', 'district', 'city_name', 'postal_code', 'country_code',
                'f_coy_name', 'f_street_name', 'f_district', 'f_city_name', 'zatca_phase', 'zatca_tax_scheme', 'zatca_api_key')),
        );

        $_SESSION['wa_current_user']->timeout = $_POST['login_tout'];
        display_notification_centered(_("Company setup has been updated."));
        set_focus('coy_name');
        $Ajax->activate('_page_body');
    }
} /* end of if submit */


if (isset($_POST['updatezatca']) && $_POST['updatezatca'] != "") {
    if (get_company_pref('enable_zatca') && get_company_pref('zatca_phase') == 1) {
        $zatca_api = new ZatcaInvoiceAPI();
        $x_api_key = get_company_pref('zatca_api_key');
        $zatca_mode = "sandbox";
        if (get_company_pref('invoice_template') == '1')
            $zatca_mode = "production";
        if (get_company_pref('invoice_template') == '2')
            $zatca_mode = "simulation";
        $data = [
            "config_data" => [
                "business_name" => get_company_pref('organization'),
                "email" => get_company_pref('email'),
                "registered_address" => get_company_pref('postal_address'),
                "business_category" => get_company_pref('business_category'),
                "otp" => get_company_pref('zatca_otp'),
                "invoice_type_code" => get_company_pref('invoice_type'),
            ],
            "mode" => $zatca_mode,
            "seller_info" => [
                "sellerId" => get_company_pref('coy_no'),
                "sellerSchemeId" => get_company_pref('zatca_tax_scheme'),
                "sellerStreetName" => get_company_pref('street_name'),
                "sellerBuildingNumber" => get_company_pref('building_number'),
                "sellerPlotId" => get_company_pref('plot_number'),
                "sellerCitySubdivisionName" => get_company_pref('district'),
                "sellerCityName" => get_company_pref('city_name'),
                "sellerPostalZone" => get_company_pref('postal_code'),
                "sellerCountrySubentity" => get_company_pref('city_name'),
                "sellerCountryShortCode" => get_company_pref('country_code'),
                "sellerVatRegisteration" => get_company_pref('gst_no'),
            ],
        ];
        if (!get_company_pref('zatca_business_id')) {
            $resp = $zatca_api->businessToAPI('https://zatca.solutionsystem.co/api/v1/businesses/create', array("x-api-key: $x_api_key"), $data);
            $decoded_resp = json_decode($resp);

            if (isset($decoded_resp->data) && isset($decoded_resp->data->business_id) && $decoded_resp->data->business_id > 0) {
                set_company_pref("zatca_business_id", 'zatca', 'int', '11', $decoded_resp->data->business_id);
                display_notification_centered(_("Company Onboarded for zatca successfully"));
            } else {
                if (isset($decoded_resp->error) && !empty($decoded_resp->error)) {
                    display_error(_("Unable to update zatca solution - Error Message - ") . $decoded_resp->error);
                } else {
                    display_error(_("Unable to update zatca solution - Some Error happened "));
                }
            }
        } else {
            $resp = $zatca_api->businessToAPI('https://zatca.solutionsystem.co/api/v1/businesses/edit/' . get_company_pref('zatca_business_id'), array("x-api-key: $x_api_key"), $data, 'PUT');
            $decoded_resp = json_decode($resp);
            if (isset($decoded_resp->error) && !empty($decoded_resp->error)) {
                display_error(_("Unable to update zatca solution - Error Message - ") . $decoded_resp->error);
            }
            if (isset($decoded_resp->data) && isset($decoded_resp->data->business_id) && $decoded_resp->data->business_id > 0) {
                set_company_pref("zatca_business_id", 'zatca', 'int', '11', $decoded_resp->data->business_id);
                display_notification_centered(_("Company Onboarded for zatca successfully"));
            } else {
                if (isset($decoded_resp->error) && !empty($decoded_resp->error)) {
                    display_error(_("Unable to update zatca solution - Error Message - ") . $decoded_resp->error);
                } else {
                    display_error(_("Unable to update zatca solution - Some Error happened "));
                }
            }
        }
    }
    $Ajax->activate('_page_body');
}

function generate_serial_no()
{
    $egs = [];
    $egs[] = "BTC";
    for ($i = 1; $i <= 2; $i++) {

        $seed = str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ');

        shuffle($seed);

        $randKeys = array_rand($seed, 3);

        $chars = '';

        foreach ($randKeys as $key) {

            $chars .= $seed[$key];
        }

        $egs[] = "{$i}-{$chars}";
    }

    return implode('|', $egs);
}

start_form(true);

$myrow = get_company_prefs();

$_POST['coy_name'] = $myrow["coy_name"];
$_POST['gst_no'] = $myrow["gst_no"];
$_POST['tax_prd'] = $myrow["tax_prd"];
$_POST['tax_last'] = $myrow["tax_last"];
$_POST['coy_no'] = $myrow["coy_no"];
$_POST['postal_address'] = $myrow["postal_address"];
$_POST['phone'] = $myrow["phone"];
$_POST['fax'] = $myrow["fax"];
$_POST['email'] = $myrow["email"];
$_POST['coy_logo'] = $myrow["coy_logo"];
$_POST['domicile'] = $myrow["domicile"];
if (!isset($_POST['use_dimension']))
    $_POST['use_dimension'] = $myrow["use_dimension"];
$_POST['base_sales'] = $myrow["base_sales"];
if (!isset($myrow["shortname_name_in_list"])) {
    set_company_pref("shortname_name_in_list", "setup.company", "tinyint", 1, '0');
    $myrow["shortname_name_in_list"] = get_company_pref("shortname_name_in_list");
}
$_POST['shortname_name_in_list'] = $myrow["shortname_name_in_list"];
$_POST['no_item_list'] = $myrow["no_item_list"];
$_POST['no_customer_list'] = $myrow["no_customer_list"];
$_POST['no_supplier_list'] = $myrow["no_supplier_list"];
$_POST['curr_default'] = $myrow["curr_default"];
$_POST['f_year'] = $myrow["f_year"];
$_POST['time_zone'] = $myrow["time_zone"];
$_POST['mandatory_dime_1'] = $myrow["mandatory_dime_1"];
$_POST['mandatory_dime_2'] = $myrow["mandatory_dime_2"];

if (!isset($myrow["max_days_in_docs"])) {
    set_company_pref("max_days_in_docs", "setup.company", "smallint", 5, '180');
    $myrow["max_days_in_docs"] = get_company_pref("max_days_in_docs");
}
$_POST['max_days_in_docs'] = $myrow["max_days_in_docs"];
if (!isset($myrow["company_logo_report"])) {
    set_company_pref("company_logo_report", "setup.company", "tinyint", 1, '0');
    $myrow["company_logo_report"] = get_company_pref("company_logo_report");
}
$_POST['company_logo_report'] = $myrow["company_logo_report"];
if (!isset($myrow["ref_no_auto_increase"])) {
    set_company_pref("ref_no_auto_increase", "setup.company", "tinyint", 1, '0');
    $myrow["ref_no_auto_increase"] = get_company_pref("ref_no_auto_increase");
}
$_POST['ref_no_auto_increase'] = $myrow["ref_no_auto_increase"];
if (!isset($myrow["barcodes_on_stock"])) {
    set_company_pref("barcodes_on_stock", "setup.company", "tinyint", 1, '0');
    $myrow["barcodes_on_stock"] = get_company_pref("barcodes_on_stock");
}
$_POST['barcodes_on_stock'] = $myrow["barcodes_on_stock"];
if (!isset($myrow["print_dialog_direct"])) {
    set_company_pref("print_dialog_direct", "setup.company", "tinyint", 1, '0');
    $myrow["print_dialog_direct"] = get_company_pref("print_dialog_direct");
}
$_POST['print_dialog_direct'] = $myrow["print_dialog_direct"];
if (!isset($myrow["dim_on_recurrent_invoice"])) {
    set_company_pref("dim_on_recurrent_invoice", "setup.company", "tinyint", 1, '0');
    $myrow["dim_on_recurrent_invoice"] = get_company_pref("dim_on_recurrent_invoice");
}
$_POST['dim_on_recurrent_invoice'] = $myrow["dim_on_recurrent_invoice"];
if (!isset($myrow["long_description_invoice"])) {
    set_company_pref("long_description_invoice", "setup.company", "tinyint", 1, '0');
    $myrow["long_description_invoice"] = get_company_pref("long_description_invoice");
}
$_POST['long_description_invoice'] = $myrow["long_description_invoice"];
if (!isset($myrow["company_logo_on_views"])) {
    set_company_pref("company_logo_on_views", "setup.company", "tinyint", 1, '0');
    $myrow["company_logo_on_views"] = get_company_pref("company_logo_on_views");
}
if (!isset($myrow['use_cusomer_default_invLoc'])) {
    set_company_pref("use_cusomer_default_invLoc", "setup.company", "tinyint", 1, '0');
    $myrow["use_cusomer_default_invLoc"] = get_company_pref("use_cusomer_default_invLoc");
}
if (!isset($myrow['zatca_phase'])) {
    set_company_pref("zatca_phase", "setup.company", "tinyint", 1, '0');
    $myrow["zatca_phase"] = get_company_pref("zatca_phase");
}

$_POST['company_logo_on_views'] = $myrow["company_logo_on_views"];
$_POST['version_id'] = $myrow["version_id"];
$_POST['add_pct'] = $myrow['add_pct'];
$_POST['login_tout'] = $myrow['login_tout'];
if ($_POST['add_pct'] == -1)
    $_POST['add_pct'] = "";
$_POST['round_to'] = $myrow['round_to'];
$_POST['auto_curr_reval'] = $myrow['auto_curr_reval'];
$_POST['del_coy_logo'] = 0;
$_POST['bcc_email'] = $myrow["bcc_email"];
$_POST['alternative_tax_include_on_docs'] = $myrow["alternative_tax_include_on_docs"];
$_POST['suppress_tax_rates'] = $myrow["suppress_tax_rates"];
$_POST['use_manufacturing'] = $myrow["use_manufacturing"];
$_POST['use_fixed_assets'] = $myrow["use_fixed_assets"];
$_POST['use_cusomer_default_invLoc'] = $myrow["use_cusomer_default_invLoc"];

$_POST['business_category'] = $myrow["business_category"];
$_POST['organization'] = $myrow["organization"];
$_POST['organization_unit'] = $myrow["organization_unit"];
$_POST['serial_number'] = $myrow["serial_number"];
$_POST['invoice_type'] = $myrow["invoice_type"];
$_POST['invoice_template'] = $myrow["invoice_template"];
$_POST['enable_zatca'] = $myrow["enable_zatca"];
$_POST['zatca_otp'] = $myrow["zatca_otp"];
$_POST['street_name'] = $myrow["street_name"];
$_POST['building_number'] = $myrow["building_number"];
$_POST['plot_number'] = $myrow["plot_number"];
$_POST['district'] = $myrow["district"];
$_POST['city_name'] = $myrow["city_name"];
$_POST['postal_code'] = $myrow["postal_code"];
$_POST['country_code'] = $myrow["country_code"];
$_POST['f_coy_name'] = $myrow["f_coy_name"];
$_POST['f_street_name'] = $myrow["f_street_name"];
$_POST['f_district'] = $myrow["f_district"];
$_POST['f_city_name'] = $myrow["f_city_name"];
$_POST['zatca_phase'] = $myrow["zatca_phase"];
$_POST['zatca_tax_scheme'] = $myrow["zatca_tax_scheme"];
$_POST['zatca_api_key'] = $myrow["zatca_api_key"];


start_outer_table(TABLESTYLE2);

table_section(1);
table_section_title(_("General settings"));

text_row_ex(_("Name (to appear on reports):"), 'coy_name', 50, 50);
textarea_row(_("Address:"), 'postal_address', $_POST['postal_address'], 34, 5);
text_row_ex(_("Domicile:"), 'domicile', 25, 55);


text_row_ex(_("Phone Number:"), 'phone', 25, 55);
text_row_ex(_("Fax Number:"), 'fax', 25);
email_row_ex(_("Email Address:"), 'email', 50, 55);

email_row_ex(_("BCC Address for all outgoing mails:"), 'bcc_email', 50, 55);

text_row_ex(_("Company Registration Number:"), 'coy_no', 25);
text_row_ex(_("Vat No:"), 'gst_no', 25);
currencies_list_row(_("Home Currency:"), 'curr_default', $_POST['curr_default']);

label_row(_("Company Logo:"), $_POST['coy_logo']);
file_row(_("New Company Logo (.jpg)") . ":", 'pic', 'pic');
check_row(_("Delete Company Logo:"), 'del_coy_logo', $_POST['del_coy_logo']);

table_section_title(_("Zatca Settings"));

check_row(_("Enable Zatca"), 'enable_zatca', $_POST['enable_zatca']);
text_row_ex(_("Zatca API Key"), 'zatca_api_key', 50, 200);
yesno_list_row(_("Zatca Phase"), 'zatca_phase', null, _("Phase 2"), _("Phase 1"));
text_row_ex(_("Legal Name:"), 'organization', 50, 50);
text_row_ex(_("Legal Name (Foreign):"), 'f_coy_name', 50, 50);
text_row_ex(_("Organization Unit:"), 'organization_unit', 50, 50);
zatca_scheme_list_row(_("Scheme"), 'zatca_tax_scheme');
text_row(_("Street Name:"), 'street_name', null, 40, 200);
text_row(_("Street Name (Foreign):"), 'f_street_name', null, 40, 200);
text_row(_("Building Number:"), 'building_number', null, 40, 40);
text_row(_("Plot Number:"), 'plot_number', null, 40, 40);
text_row(_("District Name:"), 'district', null, 40, 127);
text_row(_("District Name (Foreign):"), 'f_district', null, 40, 127);
text_row(_("City Name:"), 'city_name', null, 40, 127);
text_row(_("City Name (Foreign):"), 'f_city_name', null, 40, 127);
text_row(_("Postal Code:"), 'postal_code', null, 40, 40);
text_row(_("Country Code:"), 'country_code', null, 40, 40);
$tmpCodeID = null;
$post_label = '<button class="btn btn-primary btn-sm ajaxsubmit" style="line-height: 0.5;" type="submit" aspect=\'default\'  name="generateSerial"  id="generateSerial" value="Generate Serial No"> ' . _("Generate") . ' </button>';
if (isset($_POST['generateSerial'])) {
    $tmpCodeID = generate_serial_no();
    $_POST['serial_number'] = $tmpCodeID;
    $Ajax->activate('serial_number');
}
text_row(_("Serial Number:"), 'serial_number', $tmpCodeID, 21, 20, null, "", $post_label);
password_row(_("OTP :"), 'zatca_otp', $_POST['zatca_otp']);
text_row_ex(_("Business Category:"), 'business_category', 50, 50);
invoice_type_list_row(_("Invoice Type:"), 'invoice_type');
zatca_template_list_row(_("API Mode:"), 'invoice_template');


table_section(2);
table_section_title(_("General Settings"));
check_row(_("Time Zone on Reports"), 'time_zone', $_POST['time_zone']);
check_row(_("Company Logo on Reports"), 'company_logo_report', $_POST['company_logo_report']);
check_row(_("Use Barcodes on Stocks"), 'barcodes_on_stock', $_POST['barcodes_on_stock']);
check_row(_("Auto Increase of Document References"), 'ref_no_auto_increase', $_POST['ref_no_auto_increase']);
check_row(_("Use Dimensions on Recurrent Invoices"), 'dim_on_recurrent_invoice', $_POST['dim_on_recurrent_invoice']);
check_row(_("Use Long Descriptions on Invoices"), 'long_description_invoice', $_POST['long_description_invoice']);
check_row(_("Company Logo on Views"), 'company_logo_on_views', $_POST['company_logo_on_views']);
label_row(_("Database Scheme Version"), $_POST['version_id']);


table_section_title(_("General Ledger Settings"));
fiscalyears_list_row(_("Fiscal Year:"), 'f_year', $_POST['f_year']);
text_row_ex(_("Tax Periods:"), 'tax_prd', 10, 10, '', null, null, _('Months.'));
text_row_ex(_("Tax Last Period:"), 'tax_last', 10, 10, '', null, null, _('Months back.'));
check_row(_("Put alternative Tax Include on Docs"), 'alternative_tax_include_on_docs', null);
check_row(_("Suppress Tax Rates on Docs"), 'suppress_tax_rates', null);
check_row(_("Automatic Revaluation Currency Accounts"), 'auto_curr_reval', $_POST['auto_curr_reval']);

table_section_title(_("Sales Pricing"));
sales_types_list_row(_("Base for auto price calculations:"), 'base_sales', $_POST['base_sales'], false,
    _('No base price list'));
text_row_ex(_("Add Price from Std Cost:"), 'add_pct', 10, 10, '', null, null, "%");
$curr = get_currency($_POST['curr_default']);
text_row_ex(_("Round calculated prices to nearest:"), 'round_to', 10, 10, '', null, null, $curr['hundreds_name']);
label_row("", "&nbsp;");


table_section_title(_("Optional Modules"));
check_row(_("Manufacturing"), 'use_manufacturing', null);
check_row(_("Fixed Assets"), 'use_fixed_assets', null);
check_row(_("Use Customer Branch Default Inventory Location"), 'use_cusomer_default_invLoc', null);
number_list_row(_("Use Dimensions:"), 'use_dimension', null, 0, 2, false, true, true);
if (list_updated('use_dimension')) {
    $Ajax->activate('_page_body');
}

if ($_POST['use_dimension'] > 0)
    check_row(_("Mandatory Use Dimension 1"), 'mandatory_dime_1', isset($_POST['mandatory_dime_1']) ? $_POST['mandatory_dime_1'] : '');
else
    hidden('mandatory_dime_1', 0);
if ($_POST['use_dimension'] > 1)
    check_row(_("Mandatory Use Dimension 2"), 'mandatory_dime_2', isset($_POST['mandatory_dime_2']) ? $_POST['mandatory_dime_2'] : '');
else
    hidden('mandatory_dime_2', 0);
table_section_title(_("User Interface Options"));
check_row(_("Short Name and Name in List"), 'shortname_name_in_list', $_POST['shortname_name_in_list']);
check_row(_("Open Print Dialog Direct on Reports"), 'print_dialog_direct', null);
check_row(_("Search Item List"), 'no_item_list', null);
check_row(_("Search Customer List"), 'no_customer_list', null);
check_row(_("Search Supplier List"), 'no_supplier_list', null);
text_row_ex(_("Login Timeout:"), 'login_tout', 10, 10, '', null, null, _('seconds'));
text_row_ex(_("Max day range in documents"), 'max_days_in_docs', 10, 10, '', null, null, _('days.'));

end_outer_table(1);

hidden('coy_logo', $_POST['coy_logo']);
if (get_company_pref('enable_zatca') && get_company_pref('zatca_phase') == 1) {
    submit_center_first('update', _("Update Settings"), '', 'default');
    submit_center_last('updatezatca', _("Onboard Zatca"), '', 'default process');
} else {
    submit_center('update', _("Update"), true, '', 'default');
}


end_form(2);
//-------------------------------------------------------------------------------------------------

end_page();

