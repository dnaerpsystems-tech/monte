<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
/*
	If no context is set current page/menu screen is selected.
*/
function help_url($context = null)
{

    global $SysPrefs, $help_context;

    $country = $_SESSION['language']->code;
    $clean = 0;

    if ($context != null) {
        $help_page_url = $context;
    } elseif (isset($help_context)) {
        $help_page_url = $help_context;
    } else // main menu
    {
        $app = $_SESSION['sel_app'];
        $help_page_url = $_SESSION['App']->applications[$app]->help_context;
        $clean = 1;
    }

    if (@$SysPrefs->old_style_help)
        $help_page_url = _($help_page_url);

    if ($clean)
        $help_page_url = access_string($help_page_url, true);

    return html_specials_encode(
        $SysPrefs->help_base_url
        . urlencode(strtr(ucwords($help_page_url), array(' ' => '', '/' => '', '&' => 'And')))
        . '&ctxhelp=1&lang=' . $country);
}

function send_css($css = '')
{
    global $css_files;

    css_files_ensure_init();

    foreach ($css_files as $css_file) {
        echo "<link href='$css_file' rel='stylesheet' type='text/css'> \n";
    }
    if ($css) {
        echo "<link href='$css' rel='stylesheet' type='text/css'> \n";
    }
}

function send_scripts()
{
    global $SysPrefs, $path_to_root, $js_static, $js_path, $js_userlib;

    $js = '';
    foreach ($js_static as $jsfile) {
        $cached_name = basename($jsfile);
        $fpath = user_js_cache() . '/' . $cached_name;
        // compress also static files
        if (!file_exists($fpath) || $SysPrefs->go_debug)
            cache_js_file($fpath, file_get_contents($js_path . $jsfile));

        $js .= '<script language="javascript" type="text/javascript" src="' .
            $fpath . '"></script>';
    }
    foreach ($js_userlib as $jsfile) {
        $js .= '<script language="javascript" type="text/javascript" src="' .
            $jsfile . '"></script>';
    }

    echo $js;
}

function page_header($title, $no_menu = false, $is_index = false, $onload = "", $js = "", $css = '')
{
    // titles and screen header
    global $path_to_root, $SysPrefs, $db_connections;

    if (in_ajax() || isset($_POST['REP_ID']))
        return; // just for speed up

    $theme = user_theme();

    if ($SysPrefs->help_base_url != null && $SysPrefs->use_popup_windows && $js == '') {
        if (!function_exists('get_js_open_window')) {
            include_once($path_to_root . '/includes/ui/ui_view.inc');
        }
        add_js_source(get_js_open_window(900, 500));
    }
    if ($js != '')
        add_js_source($js);

    if (!isset($no_menu)) {
        $no_menu = false;
    }
    if (isset($_SESSION["App"]) && is_object($_SESSION["App"]) && isset($_SESSION["App"]->selected_application) &&
        $_SESSION["App"]->selected_application != "")
        $sel_app = $_SESSION["App"]->selected_application;
    elseif (isset($_SESSION["sel_app"]) && $_SESSION["sel_app"] != "")
        $sel_app = $_SESSION["sel_app"];
    else
        $sel_app = user_startup_tab();
    $_SESSION["sel_app"] = $sel_app;

    // When startup tab for current user was set to already
    // removed/inactivated extension module select Sales tab as default.
    if (isset($_SESSION["App"]) && is_object($_SESSION["App"]))
        $_SESSION["App"]->selected_application =
            isset($_SESSION["App"]->applications[$sel_app]) ? $sel_app : 'orders';


    $encoding = $_SESSION['language']->encoding;

    if (!headers_sent()) {
        header("Content-type: text/html; charset=$encoding");
    }
    echo "<!DOCTYPE html>\n";
    echo "<html class='loading'  data-textdirection='" . $_SESSION['language']->dir . "' dir='" . $_SESSION['language']->dir . "' >\n";
    echo "\n";
    echo "<!-- BEGIN: Head-->\n";
    echo "<head>\n";

    echo "<meta http-equiv='Content-Type' content='text/html; charset=$encoding'>\n";
    if (strpos($_SERVER['HTTP_USER_AGENT'], 'Trident/7.0; rv:11.0') != -1) // IE 11 doesn't work with input file type in form.
        echo "<meta http-equiv='X-UA-Compatible' content='IE=edge'>\n";
    echo "<meta name='viewport' content='width=device-width, initial-scale=1.0, user-scalable=0'>\n";
    echo "<meta name='keywords' content='ERP, Enterprise solutions, accounting, best erp, customized erp, web based'>\n";
    echo "<meta name='author' content='solutionerp.co'>\n";

    echo "<title>$title</title>\n";

    echo "<link rel='apple-touch-icon' href='$path_to_root/themes/default/images/favicon-apple.png'>\n";
    echo "<link rel='shortcut icon' type='image/x-icon' href='$path_to_root/themes/default/images/favicon.ico'>\n";

    echo "\n";

    echo "<!-- BEGIN: Font Rule-->\n";
    echo "<link rel='stylesheet' type='text/css' href='$path_to_root/themes/default/assets/fonts/stylesheet.css'>\n";
    echo "<!-- END: Font Rule-->\n";

    echo "\n";

    echo "<!-- BEGIN: Vendor CSS-->\n";
    echo "<link rel='stylesheet' type='text/css' href='$path_to_root/themes/default/assets/vendors/css/vendors.min.css'>\n";
    echo "<!-- END: Vendor CSS-->\n";

    echo "\n";

    echo "<!-- BEGIN: Theme CSS-->\n";
    echo "<link rel='stylesheet' type='text/css' href='$path_to_root/themes/default/assets/css/bootstrap.min.css'>\n";
    echo "<link rel='stylesheet' type='text/css' href='$path_to_root/themes/default/assets/css/bootstrap-extended.min.css'>\n";
    echo "<link rel='stylesheet' type='text/css' href='$path_to_root/themes/default/assets/css/colors.min.css'>\n";
    echo "<link rel='stylesheet' type='text/css' href='$path_to_root/themes/default/assets/css/components.min.css'>\n";
    echo "<link rel='stylesheet' type='text/css' href='$path_to_root/themes/default/assets/css/dark-layout.min.css'>\n";
    echo "<link rel='stylesheet' type='text/css' href='$path_to_root/themes/default/assets/vendors/css/select2/select2.min.css'>\n";
    echo "<link rel='stylesheet' type='text/css' href='$path_to_root/themes/default/assets/vendors/css/daterangepicker.css'>\n";
    echo "<!-- END: Theme CSS-->\n";

    echo "\n";
    echo "<!-- BEGIN: Page CSS-->\n";
    echo "    <link rel='stylesheet' type='text/css' href='$path_to_root/themes/default/assets/css/vertical-menu.min.css'>\n";
    if ($is_index) {
        echo "    <link rel='stylesheet' type='text/css' href='$path_to_root/themes/default/assets/css/apex-charts.css'>\n";
        echo "    <link rel='stylesheet' type='text/css' href='$path_to_root/themes/default/assets/css/dashboard.css'>\n";
    }
    echo "    <!-- END: Page CSS-->\n";
    echo "\n";

    send_css($css);

    send_scripts();

    $page_header_args = func_get_args();
    if (isset($db_connections))    // skip before installation
        hook_invoke_all('pre_header', $page_header_args);


    echo "</head> \n";


    echo "<!-- END: Head-->\n";
    echo "\n";
    echo "<!-- BEGIN: Body-->\n";


    if ($onload == "")
        echo "<body class='vertical-layout vertical-menu-modern 2-columns navbar-sticky footer-static light-layout ' data-open='click' data-menu='vertical-menu-modern' data-layout='light-layout' data-col='2-columns'>";
    else
        echo "<body class='vertical-layout vertical-menu-modern 2-columns navbar-sticky footer-static  light-layout' data-open='click' data-menu='vertical-menu-modern'  data-layout='light-layout' data-col='2-columns' onload=\"$onload\">";

    include_once($path_to_root . "/themes/$theme/renderer.php");
    $rend = new renderer();
    $rend->menu_header($title, $no_menu, $is_index);
    error_box();
}

