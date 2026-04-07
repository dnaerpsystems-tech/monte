<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_ZATCA_SETUP';
$path_to_root = "..";
include_once($path_to_root . "/includes/session.inc");

page(_($help_context = "Zatca Onboarding and Setup"));

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");

include_once($path_to_root . "/admin/db/zatca_db.inc");


//-------------------------------------------------------------------------------------------------
function zatca_title($txt)
{
    global $path_to_root;

    $page = @$_POST['Page'] ? $_POST['Page'] : 1;

    display_heading(
        $page == 6 ? $txt : sprintf(_('Step %d: %s'), $page, $txt));
    br();
}

function can_process($new)
{

    if (strlen($_POST['user_id']) < 4) {
        display_error(_("The user login entered must be at least 4 characters long."));
        set_focus('user_id');
        return false;
    }

    if (!$new && ($_POST['password'] != "")) {
        if (strlen($_POST['password']) < 4) {
            display_error(_("The password entered must be at least 4 characters long."));
            set_focus('password');
            return false;
        }

        if (strstr($_POST['password'], $_POST['user_id']) != false) {
            display_error(_("The password cannot contain the user login."));
            set_focus('password');
            return false;
        }
    }

    return true;
}


function display_csr_page()
{
    div_start('csr');
    start_table(TABLESTYLE);
    $th = array(_("Description"), _("Value"), "Status");
    table_header($th);
    $k = 0; //row colour counter
    $inv_types = [
        '1100' => 'Both (Standard and Simplified)',
        '1000' => 'Standard Invoice Only',
        '0100' => 'Simplified Invoice Only',
    ];
    $zatca_modes = [
        'ASN1:PRINTABLESTRING:ZATCA-Code-Signing' => 'Production',
        'ASN1:PRINTABLESTRING:PREZATCACode-Signing' => 'Simulation',
    ];
    $csr_req = [
        'Company Name' => get_company_pref('coy_name'),
        'Organization' => get_company_pref('organization'),
        'Organization Unit' => get_company_pref('organization_unit'),
        'Address' => get_company_pref('postal_address'),
        'Email' => get_company_pref('email'),
        'Vat Number' => get_company_pref('gst_no'),
        'Serial Number' => get_company_pref('serial_number'),
        'Country Code' => get_company_pref('country_code'),
        'Business Category' => get_company_pref('business_category'),
        'Invoice Type' => $inv_types[get_company_pref('invoice_type')],
        'Zatca Mode' => $zatca_modes[get_company_pref('invoice_template')],
        'Ready for CSR' => get_company_pref('coy_name'),
    ];
    $csr_ready = true;
    foreach ($csr_req as $key => $value) {
        alt_table_row_color($k);
        if ($key == 'Ready for CSR') {
            label_cell("<b>" . _($key) . "</b>");
            $color = $csr_ready ? 'green' : 'red';
            label_cell("<span style='color:$color'>" . ($csr_ready ? _('Yes') : '<b>' . _("No") . '</b>') . '</span>', 'colspan=2');
        } else {
            $stat = isset($value) && !empty($value);
            if ($csr_ready)
                $csr_ready = $stat;
            $color = $stat ? 'green' : 'red';
            label_cell("<b>" . _($key) . "</b>");
            label_cell(_($value));
            label_cell("<span style='color:$color'>" . ($stat ? _('Ok') : '<b>' . _("Check Company Preferences") . '</b>') . '</span>');
        }
        end_row();
    }
    end_table(1);
//-------------------------------------------------------------------------------------------------

    if ($csr_ready) {
        $compath = $_SERVER['DOCUMENT_ROOT'] . "/company/" . user_company() . "/";
        if (file_exists($compath . "taxpayerCSRbase64Encoded.txt")) {
            submit_center_first('Skip', _("Skip This Step"), false, 'default process');
            submit_center_last('GenerateCSR', _("Generate CSR"), false, 'default process');
        } else {
            submit_center('GenerateCSR', _("Generate CSR"), true, false, 'default process');
        }

    }
    div_end();
}

function display_pcsid_page()
{
    div_start('csid');
    start_table(TABLESTYLE2,'width=70%');

    label_row(_("CSR Request ID :"),get_company_pref('csid_request_id'));
    label_row(_("CSID :"),chunk_split(get_company_pref('csid_crt'), 15));

    end_table(1);
    if (get_company_pref('pcsid_crt') != '') {
        submit_center_first('back', _('<< Back'), false, 'default');
        submit('Skip', _("Skip This Step"), true, false, 'default process');
        submit_center_last('GeneratePCSID', _("Get Production CSID from Zatca"), false, 'default process');
    } else {
        submit_center_first('back', _('<< Back'), false, 'default');
        submit_center_last('GeneratePCSID', _("Get Production CSID from Zatca"), false, 'default process');
    }

    div_end();

}

function display_csid_page()
{
    div_start('csid');
    start_table(TABLESTYLE2);
    if (!isset($_POST['csr_otp']))
        $_POST['csr_otp'] = get_company_pref('csr_otp');
    if (!isset($_POST['csr_pwd']))
        $_POST['csr_pwd'] = get_company_pref('csr_pwd');
    text_row_ex(_("OTP") . ":", 'csr_otp', 25);
    text_row_ex(_("Password") . ":", 'csr_pwd', 25);
    end_table(1);

    if (get_company_pref('csid_request_id') != '') {
        submit_center_first('back', _('<< Back'), false, 'default');
        submit('Skip', _("Skip This Step"), true, false, 'default process');
        submit_center_last('GenerateCSID', _("Get CSID from Zatca"), false, 'default process');
    } else {
        submit_center_first('back', _('<< Back'), false, 'default');
        submit_center_last('GenerateCSID', _("Get CSID from Zatca"), false, 'default process');
    }

    div_end();
}

if (!@$_POST['Page'])
    $_POST['Page'] = 1; // set to start page

if (isset($_POST['Skip'])) {
    global $Ajax;
    $_POST['Page']++;
    $Ajax->activate('_page_body');
}

if (isset($_POST['back']) && (@$_POST['Page'] > 1)) {
    global $Ajax;
    $_POST['Page']--;
    $Ajax->activate('_page_body');
}

if (isset($_POST['GenerateCSR'])) {
    global $Ajax;
    $compath = $_SERVER['DOCUMENT_ROOT'] . "/company/" . user_company() . "/";

    if (file_exists($compath . "privatekey.pem"))
        unlink($compath . "privatekey.pem");
    exec("openssl ecparam -name secp256k1 -genkey -noout -out " . $compath . "privatekey.pem");
    if (!file_exists($compath . "privatekey.pem")) {
        display_error(_('Private Key Generation Failed. Please contact System Administrator'));
        return;
    }

    if (file_exists($compath . "publickey.pem"))
        unlink($compath . "publickey.pem");
    exec("openssl ec -in " . $compath . "privatekey.pem -pubout -conv_form compressed -out " . $compath . "publickey.pem");
    if (!file_exists($compath . "publickey.pem")) {
        display_error(_('Public Key Generation Failed. Please contact System Administrator'));
        return;
    }

    if (file_exists($compath . "publickey.bin"))
        unlink($compath . "publickey.bin");
    exec("openssl base64 -d -in " . $compath . "publickey.pem -out " . $compath . "publickey.bin");
    if (!file_exists($compath . "publickey.bin")) {
        display_error(_('Public Key Generation Failed. Please contact System Administrator'));
        return;
    }

    if (file_exists($compath . "taxpayer.csr"))
        unlink($compath . "taxpayer.csr");
    exec("openssl req -new -sha256 -key " . $compath . "privatekey.pem -extensions v3_req -config " . $compath . "csr_config.txt -out " . $compath . "taxpayer.csr");
    if (!file_exists($compath . "taxpayer.csr")) {
        display_error(_('CSR Generation Failed. Please check your company details.'));
        return;
    }

    if (file_exists($compath . "taxpayerCSRbase64Encoded.txt"))
        unlink($compath . "taxpayerCSRbase64Encoded.txt");
    exec("openssl base64 -in " . $compath . "taxpayer.csr -out " . $compath . "taxpayerCSRbase64Encoded.txt");
    if (!file_exists($compath . "taxpayerCSRbase64Encoded.txt")) {
        display_error(_('CSR Generation Failed. Please check your company details.'));
        return;
    }
    $_POST['Page'] = 2;
    $Ajax->activate('_page_body');
}

if (isset($_POST['GenerateCSID'])) {
    global $Ajax;
    $compath = $_SERVER['DOCUMENT_ROOT'] . "/company/" . user_company() . "/";
    $error = false;
    if (!file_exists($compath . "taxpayerCSRbase64Encoded.txt")) {
        display_error(_('CSR does not exist. Please contact System Administrator'));
        $error = true;
        return;
    }
    if (strlen($_POST['csr_otp']) == 0) {
        display_error(_('Please enter the OTP to continue'));
        set_focus('csr_otp');
        $error = true;
        return;
    }
    if (strlen(get_company_pref('zatca_csid_api_url')) == 0) {
        display_error(_('Invalid ZATCA API url. Please check company preferences'));
        set_focus('csr_otp');
        $error = true;
        return;
    }
    if (!$error) {
        $csr64 = file_get_contents($compath . "taxpayerCSRbase64Encoded.txt");
        $CSRbase64Encoded = str_replace(array("\r", "\n"), '', $csr64);
        $otp = get_post('csr_otp');
        $sign_csr = CallZatcaAPI('POST', get_company_pref('zatca_csid_api_url'), json_encode(array('csr' => $CSRbase64Encoded)), array(
            'Accept-Version:V2',
            'Content-Type:application/json',
            'OTP:' . $otp,
            'Accept:application/json'
        ));
        $resp = json_decode($sign_csr);
        if (isset($resp->requestID) && $resp->requestID > 1) {
            update_company_prefs(array(
                'csid_crt' => $resp->binarySecurityToken,
                'csid_secret' => $resp->secret,
                'csid_request_id' => $resp->requestID,
                'csr_otp' => get_post('csr_otp'),
                'csr_pwd' => get_post('csr_pwd'),
            ));
            $_POST['Page'] = 3;
            $Ajax->activate('_page_body');
        } else {
            if (isset($resp->message) && $resp->message != '') {
                display_error(_($resp->message));
            } else {
                display_error(_('Unknown error from zatca. Please contact System Administrator'));
            }
        }
    }
}

if (isset($_POST['GeneratePCSID'])) {
    global $Ajax;

    $error = false;
    if (strlen(get_company_pref('csid_request_id')) == 0) {
        display_error(_('Invalid CSID , Please start the setup from begining'));
        $error = true;
        return;
    }
    if (strlen(get_company_pref('zatca_prod_csid_api_url')) == 0) {
        display_error(_('Invalid ZATCA API url. Please check company preferences'));
       $error = true;
        return;
    }
    if (!$error) {
        $csid_req = get_company_pref('csid_request_id');
        $csid_secret = get_company_pref('csid_secret');
        $csid_crt = get_company_pref('csid_crt');
        $prod_csr = CallZatcaAPI('POST', get_company_pref('zatca_prod_csid_api_url'), json_encode(array('compliance_request_id' => $csid_req)), array(
            'Accept-Version:V2',
            'Content-Type:application/json',
            'Authorization: Basic '. base64_encode($csid_crt.":".$csid_secret),
            'Accept:application/json'
        ));
        $resp = json_decode($prod_csr);
        if (isset($resp->requestID) && $resp->requestID > 1) {
            update_company_prefs(array(
                'pcsid_crt' => $resp->binarySecurityToken,
                'pcsid_secret' => $resp->secret,
                'pcsid_request_id' => $resp->requestID
            ));
            $_POST['Page'] = 4;
            $Ajax->activate('_page_body');
        } else {
            if (isset($resp->message) && $resp->message != '') {
                display_error(_($resp->message));
            } else {
                display_error(_('Unknown error from zatca. Please contact System Administrator'));
            }
        }
    }
}


//-------------------------------------------------------------------------------------------------


start_form();
switch (@$_POST['Page']) {
    default:
    case '1':
        zatca_title(_('Generate CSR'));
        display_csr_page();
        break;
    case '2':
        zatca_title(_('Obtain Compliance CSID From Zatca'));
        display_csid_page();
        set_focus('csr_otp');
        break;
    case '3':
        zatca_title(_('Obtain Production CSID From Zatca'));
        display_pcsid_page();
        break;
    case '4':
        zatca_title(_('Zatca Onboarding setup finished successfully'));
        hyperlink_no_params($path_to_root.'/index.php', _('Click here to start.'));
        break;
}

hidden('Page');
end_form(2);
end_page(false, false, true);
