<?php

/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/
class renderer
{
    function wa_header()
    {
        page(_($help_context = "Main Menu"), false, true);
    }

    function wa_footer()
    {
        end_page(false, true);
    }


    function menu_header($title, $no_menu, $is_index)
    {
        global $path_to_root, $SysPrefs, $db_connections;

        $logo_path = company_path() . "/images/" . get_company_pref('coy_logo');
        $short_logo_path = $path_to_root . "/themes/default/assets/images/short_logo.png";

        echo "<div  class='mloader' id='ajaxmark' style='visibility:hidden;'>\n";
        echo "    <svg class='circular' viewBox='25 25 50 50'>\n";
        echo "        <circle class='path' cx='50' cy='50' r='20' fill='none' stroke-width='2' stroke-miterlimit='10' />\n";
        echo "    </svg>\n";
        echo "</div>";

//        echo "<div  class='mloader1' id='mloader1' '>\n";
//        echo "    <svg class='circular' viewBox='25 25 50 50'>\n";
//        echo "        <circle class='path' cx='50' cy='50' r='20' fill='none' stroke-width='2' stroke-miterlimit='10' />\n";
//        echo "    </svg>\n";
//        echo "</div>";

        echo "<!-- BEGIN: Header-->\n";
        echo "<div class='header-navbar-shadow'></div>\n";


        if (!$no_menu) {
            $userName = !empty($_SESSION["wa_current_user"]->name) ? $_SESSION["wa_current_user"]->name : _('User');
            $role_name = get_security_role($_SESSION["wa_current_user"]->access)['role'];
            $applications = $_SESSION['App']->applications;
            $local_path_to_root = $path_to_root;
            $sel_app = $_SESSION['sel_app'];
            $theme_path = $path_to_root . '/themes/' . user_theme();


            include_once($theme_path . '/notification.php');
            $noti = new show_notification();
            $module_found = $noti->check_module('Projects') || $noti->check_module('FrontHrm') || $noti->check_module('po_approval');
            $pfound = true; // MR notifications are built-in; bell always visible

            if ($module_found) {
                echo '<script src="https://www.gstatic.com/firebasejs/4.9.1/firebase.js"></script>';
//                echo '<link rel="' . $theme_path . '/libraries/manifest.json" href="' . $theme_path . '/libraries/manifest.json">';
            }


            echo "<nav class='header-navbar main-header-navbar navbar-expand-lg navbar navbar-with-menu fixed-top navbar-light'>\n";
            echo "    <div class='navbar-wrapper'>\n";
            echo "        <div class='navbar-container content'>\n";
            echo "            <div class='navbar-collapse' id='navbar-mobile'>\n";
            echo "                <div class='mr-auto float-left bookmark-wrapper d-flex align-items-center'>\n";
            echo "                    <ul class='nav navbar-nav'>\n";
            echo "                        <li class='nav-item mobile-menu d-xl-none mr-auto'><a class='nav-link nav-menu-main menu-toggle hidden-xs' href='javascript:void(0);'><i class='ficon bx bx-menu'></i></a></li>\n";
            echo "                    </ul>\n";
            echo "                    <ul class='nav navbar-nav bookmark-icons'>\n";
            foreach ($_SESSION['App']->applications as $app) {

                if ($_SESSION['wa_current_user']->check_application_access($app)) {
                    if ($app->id == $sel_app && $app->id == 'orders') {

                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/sales/sales_order_entry.php?NewOrder=Yes' data-toggle='tooltip' data-placement='top' title='Sales Order Entry'><i class='ficon bx bx-border-radius'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/sales/sales_order_entry.php?NewInvoice=0' data-toggle='tooltip' data-placement='top' title='Direct Invoice'><i class='ficon bx bx-receipt'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/sales/customer_payments.php?' data-toggle='tooltip' data-placement='top' title='Customer Payment'><i class='ficon bx bx-credit-card-alt'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/sales/manage/customers.php?' data-toggle='tooltip' data-placement='top' title='Add Customer'><i class='ficon bx bx-plus-circle'></i></a></li>\n";
                        break;
                    } else if ($app->id == $sel_app && $app->id == 'AP') {
                        if ($noti->check_module('po_approval'))
                            echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/modules/po_approval/po_entry_items.php?NewOrder=Yes' data-toggle='tooltip' data-placement='top' title='Purchase Order Entry'><i class='ficon bx bx-purchase-tag'></i></a></li>\n";
                        else
                            echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/purchasing/po_entry_items.php?NewOrder=Yes' data-toggle='tooltip' data-placement='top' title='Purchase Order Entry'><i class='ficon bx bx-purchase-tag'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/purchasing/po_entry_items.php?NewInvoice=Yes' data-toggle='tooltip' data-placement='top' title='Supplier Invoices'><i class='ficon bx bx-receipt'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/purchasing/supplier_payment.php?' data-toggle='tooltip' data-placement='top' title='Supplier Payment'><i class='ficon bx bx-credit-card-alt'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/purchasing/manage/suppliers.php?' data-toggle='tooltip' data-placement='top' title='Add Supplier'><i class='ficon bx bx-plus-circle'></i></a></li>\n";
                        break;
                    } else if ($app->id == $sel_app && $app->id == 'stock') {

                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/inventory/transfers.php?NewTransfer=1' data-toggle='tooltip' data-placement='top' title='Item Location Transfer'><i class='ficon bx bx-transfer '></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/inventory/adjustments.php?NewAdjustment=1' data-toggle='tooltip' data-placement='top' title='Inventory Adjustments'><i class='ficon bx bxl-squarespace'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/inventory/manage/items.php?' data-toggle='tooltip' data-placement='top' title='Add Items'><i class='ficon bx bx-plus-circle'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/inventory/purchasing_data.php?' data-toggle='tooltip' data-placement='top' title='Purchase Pricing'><i class='ficon bx bx-dollar-circle'></i></a></li>\n";
                        break;
                    } else if ($app->id == $sel_app && $app->id == 'manuf') {

                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/manufacturing/work_order_entry.php?' data-toggle='tooltip' data-placement='top' title='Work Order Entry'><i class='ficon bx bxl-wordpress'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/manufacturing/search_work_orders.php?outstanding_only=1' data-toggle='tooltip' data-placement='top' title='Search Work Orders'><i class='ficon bx bx-search-alt'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/manufacturing/manage/bom_edit.php?' data-toggle='tooltip' data-placement='top' title='Bill of Materials'><i class='ficon bx bx-sitemap'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/manufacturing/manage/work_centres.php?' data-toggle='tooltip' data-placement='top' title='Work Centres'><i class='ficon bx bx-buoy'></i></a></li>\n";
                        break;
                    } else if ($app->id == $sel_app && $app->id == 'assets') {

                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/purchasing/po_entry_items.php?NewInvoice=Yes&FixedAsset=1' data-toggle='tooltip' data-placement='top' title='SERP Purchasing'><i class='ficon bx bxs-up-arrow-square  '></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/inventory/adjustments.php?NewAdjustment=1&FixedAsset=1' data-toggle='tooltip' data-placement='top' title='SERP Disposals'><i class='ficon bx bxs-package'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/sales/sales_order_entry.php?NewInvoice=0&FixedAsset=1' data-toggle='tooltip' data-placement='top' title='SERP Sales'><i class='ficon bx bxs-down-arrow-circle'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/inventory/manage/items.php?FixedAsset=1' data-toggle='tooltip' data-placement='top' title='Fixed Assets '><i class='ficon bx bxs-institution'></i></a></li>\n";
                        break;
                    } else if ($app->id == $sel_app && $app->id == 'proj') {

                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/dimensions/dimension_entry.php?' data-toggle='tooltip' data-placement='top' title='Dimension Entry'><i class='ficon bx bx-buildings '></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/dimensions/inquiry/search_dimensions.php?outstanding_only=1' data-toggle='tooltip' data-placement='top' title='Search Dimensions'><i class='ficon bx bx-building'></i></a></li>\n";
//                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/inventory/prices.php?' data-toggle='tooltip' data-placement='top' title='Sales Pricing'><i class='ficon bx bxs-down-arrow-circle'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/admin/tags.php?type=dimension' data-toggle='tooltip' data-placement='top' title='Tags'><i class='ficon bx bx-tag'></i></a></li>\n";
                        break;
                    } else if ($app->id == $sel_app && $app->id == 'GL') {

                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/gl/gl_bank.php?NewPayment=Yes' data-toggle='tooltip' data-placement='top' title='Payments'><i class='ficon bx bx-dollar '></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/gl/gl_bank.php?NewDeposit=Yes' data-toggle='tooltip' data-placement='top' title='Deposits'><i class='ficon bx bx-money'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/gl/gl_journal.php?NewJournal=Yes' data-toggle='tooltip' data-placement='top' title='Journal Entry'><i class='ficon bx bx-book'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/gl/manage/bank_accounts.php?' data-toggle='tooltip' data-placement='top' title='Add Accounts'><i class='ficon bx bxs-book-content'></i></a></li>\n";
                        break;
                    } else if ($app->id == $sel_app && $app->id == 'Projects') {

                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/modules/Projects/inquiry/project_inquiry.php?type=1?' data-toggle='tooltip' data-placement='top' title='Item Wise Estimate'><i class='ficon bx bxs-spreadsheet '></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/modules/Projects/inquiry/out_estimate_inquiry.php?' data-toggle='tooltip' data-placement='top' title='Material Request'><i class='ficon bx bx-git-pull-request'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/modules/Projects/inquiry/out_material_request_inquiry.php?type=18' data-toggle='tooltip' data-placement='top' title='Project Purchase Order'><i class='ficon bx bxs-purchase-tag'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/modules/Projects/manage/projects.php?' data-toggle='tooltip' data-placement='top' title='Add Projects'><i class='ficon bx bxs-file'></i></a></li>\n";
                        break;
                    } else if ($app->id == $sel_app && $app->id == 'FrontHrm') {

                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/modules/FrontHrm/manage/attendance_sheet.php?' data-toggle='tooltip' data-placement='top' title='Add Attendance'><i class='ficon bx bxs-book-content'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/modules/FrontHrm/manage/payslip.php?NewPayslip=Yes' data-toggle='tooltip' data-placement='top' title='Payslip Entry'><i class='ficon bx bxs-receipt'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/modules/FrontHrm/manage/employee_bank_entry.php?NewPayment=Yes' data-toggle='tooltip' data-placement='top' title='Payment Advice'><i class='ficon bx bx-wallet-alt'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/modules/FrontHrm/manage/employee.php?' data-toggle='tooltip' data-placement='top' title='Add Employees'><i class='ficon bx bxs-user'></i></a></li>\n";
                        break;
                    } else if ($app->id == $sel_app && $app->id == 'system') {

                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/admin/company_preferences.php?' data-toggle='tooltip' data-placement='top' title='Company Setup'><i class='ficon bx bx-analyse '></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/admin/security_roles.php?' data-toggle='tooltip' data-placement='top' title='Access Setup'><i class='ficon bx bx-server'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/admin/forms_setup.php?' data-toggle='tooltip' data-placement='top' title='Transaction References'><i class='ficon bx bxs-file'></i></a></li>\n";
                        echo "                        <li class='nav-item d-none d-lg-block'><a class='nav-link' href='$path_to_root/admin/fiscalyears.php?' data-toggle='tooltip' data-placement='top' title='Fiscal Years'><i class='ficon bx bxs-calendar'></i></a></li>\n";
                        break;
                    }
                }
            }

            echo "                    </ul>\n";
            echo "                </div>\n";
            echo "                <ul class='nav navbar-nav float-right'>\n";
            echo "                    <li class='nav-item d-none d-lg-block'><a class='nav-link layout-name' data-layout='dark-layout'><i class='ficon bx bx-adjust'></i></a></li>\n";
            echo "                    <li class='nav-item d-none d-lg-block'><a class='nav-link nav-link-expand'><i class='ficon bx bx-fullscreen'></i></a></li>\n";
            echo "                    <li class='nav-item nav-search'><a class='nav-link nav-link-search'><i class='ficon bx bx-search'></i></a>\n";
            echo "                        <div class='search-input'>\n";
            echo "                            <div class='search-input-icon'><i class='bx bx-search primary'></i></div>\n";
            echo "                            <input class='input' type='text' placeholder='Search...' tabindex='-1' data-search='template-search'>\n";
            echo "                            <div class='search-input-close'><i class='bx bx-x'></i></div>\n";
            echo "                            <ul class='search-list'></ul>\n";
            echo "                        </div>\n";
            echo "                    </li>\n";
            if ($pfound)
                echo $noti->add_notifications();

            echo "                    <li class='dropdown dropdown-user nav-item'><a class='dropdown-toggle nav-link dropdown-user-link' href='javascript:void(0);' data-toggle='dropdown'>\n";
            echo "                        <div class='user-nav d-sm-flex d-none'><span class='user-name'>$userName</span><span class='user-status text-muted'>$role_name</span></div><span><img class='round' src='$path_to_root/themes/default/assets/images/avatar.png' alt='avatar' height='40' width='40'></span>\n";
            echo "                    </a>\n";
            echo "                            <div class='dropdown-menu dropdown-menu-right pb-0'>\n";
            echo "                                <a class='dropdown-item' href='$path_to_root/admin/display_prefs.php?'><i class='bx bx-user mr-50'></i> Preferences </a>\n";
            echo "                                <a class='dropdown-item' href='$path_to_root/admin/change_current_user_password.php?selected_id=" . $_SESSION["wa_current_user"]->username . "'><i class='bx bx-shuffle mr-50'></i> Reset Password</a>\n";
            if ($SysPrefs->help_base_url != null) {
                echo "                                <a class='dropdown-item' target = '_blank' onclick=" . '"' . "openWindow(this.href,this.target); return false;" . '" ' . "href='" . help_url() . "'><i class='bx bx-help-circle mr-50'></i>Support</a>\n";
            }
            echo "                                <div class='dropdown-divider mb-0'></div>\n";
            echo "                                <a class='dropdown-item' href='$local_path_to_root/access/logout.php?'><i class='bx bx-power-off mr-50'></i> Logout</a>\n";
            echo "                            </div>\n";
            echo "                        </li>\n";
            echo "                    </ul>\n";
            echo "                </div>\n";
            echo "            </div>\n";
            echo "        </div>\n";

            echo "</nav>\n";
            echo "<!-- END: Header-->\n";
            echo "\n";

            $sel_application = null;
            $app_icons = array('mpos_r' => 'shoppingcart', 'mpos_b' => 'shoppingcart', 'mpos_s' => 'shoppingcart', 'desktop' => 'shoppingcart', 'desktopv2' => 'shoppingcart', 'orders' => 'shoppingcart-out', 'AP' => 'shoppingcart-in', 'stock' => 'diagram', 'manuf' => 'lab', 'assets' => 'home', 'proj' => 'sort', 'GL' => 'coins', 'FrontHrm' => 'notebook', 'extendedhrm' => 'notebook', 'school' => 'graduation-cap', 'kanban' => 'tasks', 'pos' => 'shoppingcart', 'grm' => 'commenting-o', 'trade_finance' => 'money', 'weigh_bridge' => 'balance-scale', 'additional_fields' => 'plus-square', 'booking' => 'check-square-o', 'hospital' => 'hospital-o', 'Projects' => 'hammer', 'system' => 'gears');

            foreach ($applications as $app) {
                if ($_SESSION['wa_current_user']->check_application_access($app)) {
                    if ($sel_app == $app->id)
                        $sel_application = $app;
                    $acc = access_string($app->name);
                    $ap_title = str_replace(array('<u>', '</u>'), '', $acc[0]);
                    if (!empty($app->hidden_title))
                        $ap_title = $app->hidden_title;
                    //echo "           <li class='nav-item " . ($sel_app == $app->id ? 'active' : '') . " '><a class='nav-link' href='" .$path_to_root . "/index.php?application=" . $app->id . "' title='" . $ap_title . "' $acc[1]><i class='menu-livicon' data-icon='".@$app_icons[$app->id]."'></i><span data-i18n='" . $acc[0] . "'>" . $acc[0] . "</span></a></li>\n";
                }
            }


            echo "\n";
            echo "<!-- BEGIN: Main Menu-->\n";
            echo "<div class='main-menu menu-fixed menu-light menu-accordion menu-shadow' data-scroll-to-active='true'>\n";
            echo "    <div class='navbar-header expanded'>\n";
            echo "        <ul class='nav navbar-nav flex-row'>\n";
            echo "            <li class='nav-item mr-auto'><a class='navbar-brand' href='#'>\n";
            echo "                <img class='logotohide' height='40' width='40' src='$short_logo_path'/>\n";
            echo "                <img class='brand-text mb-0' width='80' src='$logo_path'/>\n";
            echo "            </a></li>\n";
            echo "            <li class='nav-item nav-toggle'><a class='nav-link modern-nav-toggle pr-0' data-toggle='collapse'><i class='bx bx-x d-block d-xl-none font-medium-4 primary'></i><i class='toggle-icon bx bx-disc font-medium-4 d-none d-xl-block primary' data-ticon='bx-disc'></i></a></li>\n";
            echo "        </ul>\n";
            echo "    </div>\n";
            echo "    <div class='shadow-bottom'></div>\n";


            echo "    <div class='main-menu-content'>\n";
            echo "        <ul class='navigation navigation-main' id='main-menu-navigation' data-menu='menu-navigation' data-icon-style='lines'>\n";
            $module_icons = ['notebook', 'pie-chart', 'box-add', 'paper-plane', 'share', 'share', 'share', 'share', 'wrench'];
            $icon_index = 0;
            $sel_app_id = '';
            foreach ($sel_application->modules as $module) {
                $mapps = array();
                foreach ($module->lappfunctions as $appfunction)
                    $mapps[] = $appfunction;
                foreach ($module->rappfunctions as $appfunction)
                    $mapps[] = $appfunction;

                foreach ($mapps as $mapplication) {
                    if (basename($mapplication->link) == basename($_SERVER['REQUEST_URI'])) {
                        $sel_app_id = basename($mapplication->link);
                        break 2;
                    }

                }
            }
            foreach ($sel_application->modules as $module) {
                $mapps = array();
                foreach ($module->lappfunctions as $appfunction)
                    $mapps[] = $appfunction;
                foreach ($module->rappfunctions as $appfunction)
                    $mapps[] = $appfunction;
                if ($icon_index == 0 && $sel_app_id == '')
                    echo "<li class=' nav-item open'><a href='#'><i class='menu-livicon' data-icon='" . $module_icons[$icon_index] . "'></i><span class='menu-title text-truncate' data-i18n='$module->name'>$module->name</span></a>\n";
                else
                    echo "<li class=' nav-item '><a href='#'><i class='menu-livicon' data-icon='" . $module_icons[$icon_index] . "'></i><span class='menu-title text-truncate' data-i18n='$module->name'>$module->name</span></a>\n";

                echo "   <ul class='menu-content'>\n";
                $icon_index++;
                foreach ($mapps as $mapplication) {
                    $icon = $this->get_icon($mapplication->category);
                    $lnk = access_string($mapplication->label);
                    if ($_SESSION["wa_current_user"]->can_access_page($mapplication->access)) {
                        if ($mapplication->label != "") {
                            if (basename($mapplication->link) == basename($_SERVER['REQUEST_URI']))
                                echo "      <li class='active'><a class='d-flex align-items-center' href='$path_to_root/$mapplication->link'><i class='bx bx-right-arrow-alt'></i><span class='menu-item text-truncate' data-i18n='$lnk[0]'>$lnk[0]</span></a></li>\n";
                            else
                                echo "      <li><a class='d-flex align-items-center' href='$path_to_root/$mapplication->link'><i class='bx bx-right-arrow-alt'></i><span class='menu-item text-truncate' data-i18n='$lnk[0]'>$lnk[0]</span></a></li>\n";
                        }
                    } elseif (!$_SESSION["wa_current_user"]->hide_inaccessible_menu_items())
                        echo "<li class='disabled' ><a class='d-flex align-items-center' href='#'><i class='bx bx-right-arrow-alt'></i><span class='menu-item text-truncate' data-i18n='$lnk[0]'>$lnk[0]</span></a></li>\n";
                }
                echo "   </ul>\n";
                echo "</li>\n";
            }


            echo "        </ul>\n";
            echo "    </div>\n";


            echo "</div>\n";
            echo "<!-- END: Main Menu-->\n";
            echo "<!-- BEGIN: Content-->\n";
            echo "<div class='app-content content'>\n";
            echo "   <div class='content-overlay'></div>\n";
            echo "   <div class='content-wrapper'>\n";

            echo "<div class='horiz frontBar-light'>";
            echo "<div id='frontBar'  class='horizontal-menu-container ' >\n";
            echo "       <ul class='horizontal-menu-list' data-icon-style='filled'>\n";
            $sel_application = null;
            $app_icons = array('mpos_r' => 'shoppingcart', 'mpos_b' => 'shoppingcart', 'mpos_s' => 'shoppingcart', 'desktop' => 'shoppingcart', 'desktopv2' => 'shoppingcart', 'orders' => 'shoppingcart-out', 'delivery' => 'truck', 'AP' => 'shoppingcart-in', 'stock' => 'diagram', 'manuf' => 'lab', 'assets' => 'home', 'proj' => 'sort', 'GL' => 'coins', 'FrontHrm' => 'notebook', 'extendedhrm' => 'notebook', 'school' => 'graduation-cap', 'kanban' => 'priority-low', 'pos' => 'shoppingcart', 'grm' => 'commenting-o', 'trade_finance' => 'us-dollar', 'weigh_bridge' => 'balance-scale', 'additional_fields' => 'plus-square', 'booking' => 'check-square-o', 'hospital' => 'hospital-o', 'Projects' => 'hammer', 'system' => 'gears');

            foreach ($applications as $app) {
                if ($_SESSION['wa_current_user']->check_application_access($app)) {
                    if ($sel_app == $app->id)
                        $sel_application = $app;
                    $acc = access_string($app->name);
                    $ap_title = str_replace(array('<u>', '</u>'), '', $acc[0]);
                    if (!empty($app->hidden_title))
                        $ap_title = $app->hidden_title;
                    echo "           <li class='nav-item " . ($sel_app == $app->id ? 'active' : '') . " '><a class='nav-link' href='" . $path_to_root . "/index.php?application=" . $app->id . "' title='" . $ap_title . "' $acc[1]><i class='menu-livicon' data-icon='" . @$app_icons[$app->id] . "'></i><span data-i18n='" . $acc[0] . "'>" . $acc[0] . "</span></a></li>\n";
                }
            }
            echo "       </ul>\n";
            echo "   </div>\n";

            echo "</div>"; //frontBar


            echo "            <div class='content-body'>\n";
            echo "            <section>\n";

        }

        if (!$is_index) {
            echo "            <div class='row m-0'>\n";
            echo "            <div class='col-12'>\n";
            echo "            <div class='card main-card mt-1'>\n";
            if ($title) {
                echo "            <div class='card-header'>\n";
                echo "             <h5 class='content-header-title pr-1 mb-0'>$title</h5>\n";
                echo "            </div>\n";
                echo "            <hr class='hr-1'>\n";
            }
            echo "            <div class='card-body pt-2'>\n";
        }

    }

    function get_icon($category)
    {
        global $path_to_root, $SysPrefs;

        if ($SysPrefs->show_menu_category_icons)
            $img = $category == '' ? 'right.gif' : $category . '.png';
        else
            $img = 'right.gif';
        return "<img src='$path_to_root/themes/" . user_theme() . "/images/$img' style='vertical-align:middle;' border='0'>&nbsp;&nbsp;";
    }

    function menu_footer($no_menu, $is_index)
    {
        global $version, $path_to_root, $Pagehelp, $Ajax, $SysPrefs;

        include_once($path_to_root . "/includes/date_functions.inc");
        if (!$is_index) {
            echo "            </div>\n"; //card-content
            echo "   </div>\n"; //card
            echo "</div>\n";//col-12
            echo "</div>\n";//row
        }
        echo "   </section>\n"; //content-body
        echo "   </div>\n"; //content-body
        echo "   </div>\n"; //content-wrapper
        echo "</div>\n";//app-content content

        if ($no_menu == false) {
            echo "<!-- BEGIN: Footer-->\n";
            echo "<footer class='footer footer-static footer-light'>\n";
            echo "    <p class='clearfix mb-0'><span class='float-left d-inline-block'>" . $SysPrefs->app_title . " " . $version . "</span><span class='float-right d-sm-inline-block d-none'><a class='text-uppercase' href='" . $SysPrefs->power_url . "' target='_blank'>2021 &copy; SolutionERP</a></span>\n";
            echo "        <button class='btn btn-primary btn-icon scroll-top' type='button'><i class='bx bx-up-arrow-alt'></i></button>\n";
            echo "    </p>\n";
            echo "</footer>\n";
            echo "<!-- END: Footer-->\n";
        }
        $pfound = false;


    }

    function display_applications(&$waapp)
    {
        global $path_to_root;


        $selected_app = $waapp->get_selected_application();
        if (!$_SESSION["wa_current_user"]->check_application_access($selected_app))
            return;
        include_once($path_to_root . "/reporting/includes/class.graphic.inc");
        include_once($path_to_root . '/themes/default/dashboard.inc');

        if (isset($_GET['application']))
            dashboard($_GET['application']);
        elseif (isset($_SESSION['wa_current_user']->prefs->startup_tab))
            dashboard($_SESSION['wa_current_user']->prefs->startup_tab);
        else
            dashboard('GL');

//        if (method_exists($selected_app, 'render_index')) {
//            $selected_app->render_index();
//            return;
//        }
    }
}
