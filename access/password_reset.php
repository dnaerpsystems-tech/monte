<?php
/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/
if (!isset($path_to_root) || isset($_GET['path_to_root']) || isset($_POST['path_to_root']))
    die(_("Restricted access"));
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/page/header.inc");

$js = "<script language='JavaScript' type='text/javascript'>
function defaultCompany()
{
	document.forms[0].company_login_name.options[" . user_company() . "].selected = true;
}
</script>";
add_js_file('login.js');

if (!isset($def_coy))
    $def_coy = 0;
$def_theme = "default";


$title = $SysPrefs->app_title . " " . $version . " - " . _("Password reset");
$encoding = isset($_SESSION['language']->encoding) ? $_SESSION['language']->encoding : "iso-8859-1";
$rtl = isset($_SESSION['language']->dir) ? $_SESSION['language']->dir : "ltr";
$onload = "onload='defaultCompany()'";

echo "<!DOCTYPE html>\n";
echo "<html dir='$rtl'>\n";
echo "<head>\n";
echo "    <title>$title</title>\n";
echo "    <meta http-equiv='Content-type' content='text/html; charset=$encoding' >\n";
echo "    <meta name='viewport' content='width=device-width, initial-scale=1'>\n";
echo "\n";
echo "    <link href='$path_to_root/themes/default/images/favicon.ico' rel='icon' type='image/x-icon' />\n";
echo "\n";
echo "<!-- BEGIN: Vendor CSS-->\n";
echo "<link rel='stylesheet' type='text/css' href='$path_to_root/themes/default/assets/css/bs5.css'>\n";
echo "<link rel='stylesheet' type='text/css' href='$path_to_root/themes/default/assets/css/login.css'>\n";
echo "<!-- END: Vendor CSS-->\n";
echo "    <meta name='robots' content='noindex, follow'>\n";

send_scripts();
echo $js;

echo "</head>\n";

echo "<body id='loginscreen' $onload>\n";

$action = @$_SESSION['timeout']['uri'];


echo "<section class='h-100'>\n";
echo "    <div class='container h-100'>\n";
echo "        <div class='row justify-content-sm-center h-100'>\n";
echo "            <div class='col-xxl-4 col-xl-5 col-lg-5 col-md-7 col-sm-9'>\n";
echo "                <div class='text-center my-5'>\n";
echo "                    <img src='$path_to_root/themes/$def_theme/images/logo_solutionerp.png' alt='SolutionERP' width='200' onload='fixPNG(this)' border='0' >\n";
echo "                </div>\n";
echo "                <div class='card shadow-lg'>\n";
echo "                    <div class='card-body p-5'>\n";
echo "                        <h2 class='fs-4 card-title fw-bold mb-3 text-center'>Password Reset</h2>\n";
echo "                        <form method='post' action='$action' name='resetform' class='needs-validation' novalidate='' autocomplete='off'>\n";
echo "<input type='hidden' id=ui_mode name='ui_mode' value='" . !fallback_mode() . "' >\n";
echo "                            <div class='mb-3'>\n";
echo "                                <label class='mb-2 text-muted' for='email'>Email Address</label>\n";
echo "                                <input id='email' type='email' class='form-control' name='email_entry_field' placeholder='Enter email...' value='' required autofocus>\n";
echo "                                <div class='invalid-feedback'>\n";
echo "                                   email is required\n";
echo "                                </div>\n";
echo "                            </div>\n";
echo "\n";

$coy = user_company();
if (!isset($coy))
    $coy = $def_coy;
if (!@$SysPrefs->text_company_selection) {

    echo "                            <div class='mb-3'>\n";
    echo "                                <div class='mb-2 w-100'>\n";
    echo "                                    <label class='text-muted' for='password'>Company</label>\n";
    echo "                                </div>\n";
    echo "                                <select name='company_login_name' class='form-control'> \n";
    for ($i = 0; $i < count($db_connections); $i++) {
        echo "                                  <option value=$i " . ($i == $coy ? 'selected' : '') . ">" . $db_connections[$i]["name"] . "</option>";
    }
    echo "                                </select>\n";
    echo "                                <div class='invalid-feedback'>\n";
    echo "                                    Select company\n";
    echo "                                </div>\n";
    echo "                            </div>\n";
    echo "\n";

} else {

    echo "                            <div class='mb-3'>\n";
    echo "                                <label class='mb-2 text-muted' for='company'>Company</label>\n";
    echo "                                <input id='company' type='text' class='form-control' name='company_login_nickname' placeholder='Enter Company Name...' value='' required>\n";
    echo "                                <div class='invalid-feedback'>\n";
    echo "                                   Company name is required\n";
    echo "                                </div>\n";
    echo "                            </div>\n";
    echo "\n";
}

echo "                            <div class='d-flex align-items-center'>\n";
echo "<input class='btn btn-primary ms-auto  glow' type='submit' value='&nbsp;&nbsp;" . _("Send password -->") . "&nbsp;&nbsp;' name='SubmitReset'
		 onclick='set_fullmode();'>\n";
echo "                            </div>\n";

echo "                        </form>\n";
echo "                    </div>\n";
echo "                    <div class='card-footer py-3 border-0'>\n";
echo "                        <div class='text-center'>\n";
echo "                            \n";
echo "                        </div>\n";
echo "                    </div>\n";
echo "                </div>\n";
echo "                <div class='text-center mt-5 text-muted'>\n";
echo "                    Copyright &copy; 2010-2021 &mdash; SolutionERP\n";
echo "                </div>\n";
echo "            </div>\n";
echo "        </div>\n";
echo "    </div>\n";
echo "</section>\n";

$Ajax->addScript(true, "if (document.forms.length) document.forms[0].password.focus();");

echo "<script language='JavaScript' type='text/javascript'>
    //<![CDATA[
            <!--
            document.forms[0].user_name_entry_field.select();
            document.forms[0].user_name_entry_field.focus();
            //-->
    //]]>
    </script>";
div_end();


echo "<script src='$path_to_root/themes/$def_theme/assets/js/login.js'></script>\n";
echo "\n";

echo "</body></html>\n";

