<?php
/*=======================================================\
|                                                        |
|                                                        |
|   Tác giả: Anh Phương                                  |
|   Website:                                             |
|                                                        |
|                                                        |
\=======================================================*/

//echo '<link href="' . $path_to_root . '/themes/default/libraries/bootstrap-iso.css" rel="stylesheet" type="text/css">';

class show_notification
{

    function add_notifications()
    {
        global $path_to_root;
        $today = date2sql(Today());
        $project_counts = $hrm_counts = $po_counts = 0;
        if ($this->check_module('Projects'))
            $project_counts = $this->get_project_notifications_count();
        if ($this->check_module('FrontHrm'))
            $hrm_counts = $this->get_hrm_notifications_count();
        if ($this->check_module('po_approval'))
            $po_counts = $this->get_po_notifications_count();

        $mr_counts = $this->get_mr_notifications_count();

        $total_count = (is_array($project_counts) ? $project_counts['total_count'] : 0)
            + (is_array($hrm_counts) ? $hrm_counts['total_count'] : 0)
            + (is_array($po_counts) ? $po_counts['total_count'] : 0)
            + $mr_counts['total_count'];

        echo "<li class='dropdown dropdown-notification nav-item'>
            <a class='nav-link nav-link-label' href='javascript:void(0);' data-toggle='dropdown'>
            <i class='ficon bx bx-bell bx-tada bx-flip-horizontal'></i>
            <span class='badge badge-pill badge-danger badge-up'>" . $total_count . "</span></a>\n";
        echo "<ul class='dropdown-menu dropdown-menu-media dropdown-menu-right'>\n";


        if ($total_count) {
            echo "<li class='dropdown-menu-header'>\n";
            echo "<div class='dropdown-header px-1 py-75 d-flex justify-content-between'>";
            echo " <span class='notification-title'>" . _('All Notifications') . "</span>
                <span class='text-bold-400 cursor-pointer'><span class='text-bold-400 cursor-pointer'></span></div>\n";

            echo "</li>\n";
            echo "<div class='scrollable-container media-list ps ps--active-y'>\n";

        }

        if ($this->check_module('Projects'))
            $this->add_project_notifications($project_counts['counts'], $project_counts['status']);
        if ($this->check_module('FrontHrm'))
            $this->add_hrm_notifications($hrm_counts['counts'], $hrm_counts['status']);
        if ($this->check_module('po_approval'))
            $this->add_po_notifications($po_counts['counts'], $po_counts['status']);
        $this->add_mr_notifications($mr_counts['counts'], $mr_counts['status']);


        if ($total_count == 0) {
            echo "<li class='dropdown-menu-header'>\n";
            echo "<div class='dropdown-header px-1 py-75 d-flex justify-content-between'>";
            echo "<span class='notification-title'>" . _('No New Notifications') . "</span></div></li>";
        }

        if ($total_count) {
            echo '</div>';
            echo "<li class='dropdown-menu-footer'>
                <a href=' " . $path_to_root . "/themes/default/all_notifications.php' class='dropdown-item p-50 text-primary justify-content-center' >Read all notifications</a></li>\n";
        }


        echo "</ul>\n";
        echo "</li>\n";
    }

    public function check_module($name)
    {
        global $installed_extensions;
        $installed = false;
        if (isset($installed_extensions) && !empty($installed_extensions)) {
            foreach ($installed_extensions as $ext) {
                $hook_class = 'hooks_' . $ext['package'];
                if ($ext['active'] && class_exists($hook_class) && $name == $ext['package']) {
                    $installed = true;
                    break;
                }
            }
        }
        return $installed;
    }

    function get_project_notifications_count()
    {
        global $path_to_root;
        $today = date2sql(Today());
        $est_count = 0;
        $est_rej_count = 0;
        $mr_rej_count = 0;
        $po_rej_count = 0;
        $prop_rej_count = 0;
        $tr_rej_count = 0;
        $ins_rej_count = 0;
        $item_is_rej_count = 0;
        $bcr_rej_count = 0;


        $cat_est_rej_count = 0;
        $est_status = array();
        $sql = "select count(*) from " . TB_PREF . "project_estimates e ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
        $sql .= " where rejected_by>0 AND
         user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id AND e.project_id=prj.project_id 
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);

        $result = db_query($sql, "could not get estimate_details");
        if (db_num_rows($result)) {
            $est_rej_count += db_fetch($result)[0];
        }
        $sql = "select count(*) from " . TB_PREF . "project_material_requests e ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
        $sql .= " where rejected_by>0 AND
         user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id AND e.project_id=prj.project_id 
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $result = db_query($sql, "could not get mr details");
        if (db_num_rows($result)) {
            $mr_rej_count += db_fetch($result)[0];
        }
        $sql = "select count(*) from " . TB_PREF . "project_purch_orders e";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
        $sql .= " where rejected_by>0 AND
         user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id AND e.project_id=prj.project_id 
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $result = db_query($sql, "could not get po details");
        if (db_num_rows($result)) {
            $po_rej_count += db_fetch($result)[0];
        }
        $sql = "select count(*) from " . TB_PREF . "project_sales_orders e";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
        $sql .= " where rejected_by>0 AND
         user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id AND e.project_id=prj.project_id 
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $result = db_query($sql, "could not get prop details");
        if (db_num_rows($result)) {
            $prop_rej_count += db_fetch($result)[0];
        }
        $sql = "select count(*) from " . TB_PREF . "project_transfer e ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
        $sql .= " where rejected_by>0 AND
         user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id AND e.project_id=prj.project_id 
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $result = db_query($sql, "could not get transfer details");
        if (db_num_rows($result)) {
            $tr_rej_count += db_fetch($result)[0];
        }
        $sql = "select count(*) from " . TB_PREF . "project_cat_estimates e  ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
        $sql .= " where rejected_by>0 AND
         user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id AND e.project_id=prj.project_id 
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $result = db_query($sql, "could not get category wise estimate_details");
        if (db_num_rows($result)) {
            $cat_est_rej_count += db_fetch($result)[0];
        }
        $sql = "select count(*) from " . TB_PREF . "project_debtor_trans e ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
        $sql .= " where rejected_by>0 AND
         user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id AND e.project_id=prj.project_id 
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $result = db_query($sql, "could not get inspections_details");
        if (db_num_rows($result)) {
            $ins_rej_count += db_fetch($result)[0];
        }
        $sql = "select count(*) from " . TB_PREF . "project_item_adjustment e ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
        $sql .= " where rejected_by>0 AND
         user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id AND e.project_id=prj.project_id 
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $result = db_query($sql, "could not get item issue details");
        if (db_num_rows($result)) {
            $item_is_rej_count += db_fetch($result)[0];
        }
        $sql = "select count(*) from " . TB_PREF . "project_budget_change_requests e ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
        $sql .= " where rejected_by>0 AND
         user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id AND e.project_id=prj.project_id 
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $result = db_query($sql, "could not get bcr details");
        if (db_num_rows($result)) {
            $bcr_rej_count += db_fetch($result)[0];
        }
        $cat_bcr_rej_count = 0;
        $sql = "select count(*) from " . TB_PREF . "project_category_bcr e ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
        $sql .= " where rejected_by>0 AND
         user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id AND e.project_id=prj.project_id 
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $result = db_query($sql, "could not get bcr details");
        if (db_num_rows($result)) {
            $cat_bcr_rej_count += db_fetch($result)[0];
        }
        $cmp_rej_count = 0;
        $sql = "select count(*) from " . TB_PREF . "item_comparison e ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
        $sql .= " where rejected_by>0 AND
         user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id AND e.project_id=prj.project_id 
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $result = db_query($sql, "could not get item issue details");
        if (db_num_rows($result)) {
            $cmp_rej_count += db_fetch($result)[0];
        }

        $ccr_rej_count = 0;
        $sql = "select count(*) from " . TB_PREF . "project_contract e ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
        $sql .= " where rejected_by > 0 AND
         user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id AND e.project_id = prj.project_id
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);

        $result = db_query($sql, "could not get estimate_details");
        if (db_num_rows($result)) {
            $ccr_rej_count += db_fetch($result)[0];
        }

        $pba_rej_count = 0;
        $sql = "select count(*) from " . TB_PREF . "project_pre_budgets e ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
        $sql .= " where rejected_by > 0 AND
         user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id AND e.project_id = prj.project_id
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);

        $result = db_query($sql, "could not get estimate_details");
        if (db_num_rows($result)) {
            $pba_rej_count += db_fetch($result)[0];
        }

        if ($_SESSION['wa_current_user']->can_access('SA_APRVESTM_L1')) {
            $sql = "select count(*) from " . TB_PREF . "project_estimates e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " ," . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=0 and approved=0 and rejected_by=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);

            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($est_status, 0);
                $est_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVESTM_L2')) {
            $sql = "select count(*) from " . TB_PREF . "project_estimates e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " ," . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=1 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);

            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($est_status, 1);
                $est_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVESTM_L3')) {
            $sql = "select count(*) from " . TB_PREF . "project_estimates e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " ," . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=2 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);

            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($est_status, 2);
                $est_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVESTM_L4')) {
            $sql = "select count(*) from " . TB_PREF . "project_estimates e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " ," . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=3 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);

            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($est_status, 3);
                $est_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVESTM_L5')) {
            $sql = "select count(*) from " . TB_PREF . "project_estimates e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=4 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);

            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($est_status, 4);
                $est_count += db_fetch($result)[0];
            }
        }
        $cat_est_count = 0;
        $cat_est_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_APRVCESTM_L1')) {
            $sql = "select count(*) from " . TB_PREF . "project_cat_estimates e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=0 and approved=0 and rejected_by=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);

            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($cat_est_status, 0);
                $cat_est_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVCESTM_L2')) {
            $sql = "select count(*) from " . TB_PREF . "project_cat_estimates e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=1 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($cat_est_status, 1);
                $cat_est_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVCESTM_L3')) {
            $sql = "select count(*) from " . TB_PREF . "project_cat_estimates e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=2 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($cat_est_status, 2);
                $cat_est_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVCESTM_L4')) {
            $sql = "select count(*) from " . TB_PREF . "project_cat_estimates e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=3 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($cat_est_status, 3);
                $cat_est_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVCESTM_L5')) {
            $sql = "select count(*) from " . TB_PREF . "project_cat_estimates e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=4 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($cat_est_status, 4);
                $cat_est_count += db_fetch($result)[0];
            }
        }
        $prop_count = 0;
        $prop_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_APRVPRPSL_L1')) {
            $sql = "select count(*) from " . TB_PREF . "project_sales_orders e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=0 and trans_type=" . ST_SALESQUOTE . " and approved=0 and rejected_by=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($prop_status, 0);
                $prop_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVPRPSL_L2')) {
            $sql = "select count(*) from " . TB_PREF . "project_sales_orders e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=1 and trans_type=" . ST_SALESQUOTE . " and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($prop_status, 1);
                $prop_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVPRPSL_L3')) {
            $sql = "select count(*) from " . TB_PREF . "project_sales_orders e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=2 and trans_type=" . ST_SALESQUOTE . " and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($prop_status, 2);
                $prop_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVPRPSL_L4')) {
            $sql = "select count(*) from " . TB_PREF . "project_sales_orders e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=3 and trans_type=" . ST_SALESQUOTE . " and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($prop_status, 3);
                $prop_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVPRPSL_L5')) {
            $sql = "select count(*) from " . TB_PREF . "project_sales_orders e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=4 and trans_type=" . ST_SALESQUOTE . " and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($prop_status, 4);
                $prop_count += db_fetch($result)[0];
            }
        }
        $mr_count = 0;
        $mr_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_APRVMR_L1')) {
            $sql = "select count(*) from " . TB_PREF . "project_material_requests e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=0 and approved=0 and rejected_by=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($mr_status, 0);
                $mr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVMR_L2')) {
            $sql = "select count(*) from " . TB_PREF . "project_material_requests e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=1 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($mr_status, 1);
                $mr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVMR_L3')) {
            $sql = "select count(*) from " . TB_PREF . "project_material_requests e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=2 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($mr_status, 2);
                $mr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVMR_L4')) {
            $sql = "select count(*) from " . TB_PREF . "project_material_requests e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=3 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($mr_status, 3);
                $mr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRVMR_L5')) {
            $sql = "select count(*) from " . TB_PREF . "project_material_requests e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=4 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($mr_status, 4);
                $mr_count += db_fetch($result)[0];
            }
        }

        $bcr_count = 0;
        $bcr_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_BCR_L1')) {
            $sql = "select count(*) from " . TB_PREF . "project_budget_change_requests e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=0 and approved=0 and rejected_by=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($bcr_status, 0);
                $bcr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_BCR_L2')) {
            $sql = "select count(*) from " . TB_PREF . "project_budget_change_requests e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=1 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($bcr_status, 1);
                $bcr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_BCR_L3')) {
            $sql = "select count(*) from " . TB_PREF . "project_budget_change_requests e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=2 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($bcr_status, 2);
                $bcr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_BCR_L4')) {
            $sql = "select count(*) from " . TB_PREF . "project_budget_change_requests e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=3 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($bcr_status, 3);
                $bcr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_BCR_L5')) {
            $sql = "select count(*) from " . TB_PREF . "project_budget_change_requests e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=4 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($bcr_status, 4);
                $bcr_count += db_fetch($result)[0];
            }
        }

        $po_count = 0;
        $po_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_PO_L1')) {
            $sql = "select count(*) from " . TB_PREF . "project_purch_orders e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=0 and approved=0 and rejected_by=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($po_status, 0);
                $po_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_PO_L2')) {
            $sql = "select count(*) from " . TB_PREF . "project_purch_orders e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=1 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($po_status, 1);
                $po_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_PO_L3')) {
            $sql = "select count(*) from " . TB_PREF . "project_purch_orders e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=2 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($po_status, 2);
                $po_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_PO_L4')) {
            $sql = "select count(*) from " . TB_PREF . "project_purch_orders e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=3 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($po_status, 3);
                $po_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_PO_L5')) {
            $sql = "select count(*) from " . TB_PREF . "project_purch_orders e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=4 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($po_status, 4);
                $po_count += db_fetch($result)[0];
            }
        }

        $tr_count = 0;
        $tr_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_TR_L1')) {
            $sql = "select count(*) from " . TB_PREF . "project_transfer e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=0 and approved=0  and rejected_by=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get transfer details");
            if (db_num_rows($result)) {
                array_push($tr_status, 0);
                $tr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_TR_L2')) {
            $sql = "select count(*) from " . TB_PREF . "project_transfer e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=1 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get transfer details");
            if (db_num_rows($result)) {
                array_push($tr_status, 1);
                $tr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_TR_L3')) {
            $sql = "select count(*) from " . TB_PREF . "project_transfer e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=2 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get transfer details");
            if (db_num_rows($result)) {
                array_push($tr_status, 2);
                $tr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_TR_L4')) {
            $sql = "select count(*) from " . TB_PREF . "project_transfer e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=3 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get transfer details");
            if (db_num_rows($result)) {
                array_push($tr_status, 3);
                $tr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_TR_L5')) {
            $sql = "select count(*) from " . TB_PREF . "project_transfer e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=4 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get transfer details");
            if (db_num_rows($result)) {
                array_push($tr_status, 4);
                $tr_count += db_fetch($result)[0];
            }
        }

        $ins_count = 0;
        $ins_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_SOD_L1')) {
            $sql = "select count(*) from " . TB_PREF . "project_debtor_trans e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=0 and approved=0  and rejected_by=0 AND type=" . ST_CUSTDELIVERY;
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get inspection details");
            if (db_num_rows($result)) {
                array_push($ins_status, 0);
                $ins_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_SOD_L2')) {
            $sql = "select count(*) from " . TB_PREF . "project_debtor_trans e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=1 and approved=0 AND type=" . ST_CUSTDELIVERY;
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get inspection details");
            if (db_num_rows($result)) {
                array_push($ins_status, 1);
                $ins_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_SOD_L3')) {
            $sql = "select count(*) from " . TB_PREF . "project_debtor_trans e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=2 and approved=0 AND type=" . ST_CUSTDELIVERY;
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get inspection details");
            if (db_num_rows($result)) {
                array_push($ins_status, 2);
                $ins_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_SOD_L4')) {
            $sql = "select count(*) from " . TB_PREF . "project_debtor_trans e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=3 and approved=0 AND type=" . ST_CUSTDELIVERY;
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get inspection details");
            if (db_num_rows($result)) {
                array_push($ins_status, 3);
                $ins_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_SOD_L5')) {
            $sql = "select count(*) from " . TB_PREF . "project_debtor_trans e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=4 and approved=0 AND type=" . ST_CUSTDELIVERY;
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get inspection details");
            if (db_num_rows($result)) {
                array_push($ins_status, 4);
                $ins_count += db_fetch($result)[0];
            }
        }

        $item_is_count = 0;
        $item_is_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_IT_ISSUE_L1')) {
            $sql = "select count(*) from " . TB_PREF . "project_item_adjustment e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=0 and approved=0  and rejected_by=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get item issue details");
            if (db_num_rows($result)) {
                array_push($item_is_status, 0);
                $item_is_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_IT_ISSUE_L2')) {
            $sql = "select count(*) from " . TB_PREF . "project_item_adjustment e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=1 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get item issue details");
            if (db_num_rows($result)) {
                array_push($item_is_status, 1);
                $item_is_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_IT_ISSUE_L3')) {
            $sql = "select count(*) from " . TB_PREF . "project_item_adjustment e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=2 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get item issue details");
            if (db_num_rows($result)) {
                array_push($item_is_status, 2);
                $item_is_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_IT_ISSUE_L4')) {
            $sql = "select count(*) from " . TB_PREF . "project_item_adjustment e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=3 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get item issue details");
            if (db_num_rows($result)) {
                array_push($item_is_status, 3);
                $item_is_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_IT_ISSUE_L5')) {
            $sql = "select count(*) from " . TB_PREF . "project_item_adjustment e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=4 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get item issue details");
            if (db_num_rows($result)) {
                array_push($item_is_status, 4);
                $item_is_count += db_fetch($result)[0];
            }
        }

        $cat_bcr_count = 0;
        $cat_bcr_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_BCR_CAT_L1')) {
            $sql = "select count(*) from " . TB_PREF . "project_category_bcr e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=0 and approved=0 and rejected_by=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($cat_bcr_status, 0);
                $cat_bcr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_BCR_CAT_L2')) {
            $sql = "select count(*) from " . TB_PREF . "project_category_bcr e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=1 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($cat_bcr_status, 1);
                $cat_bcr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_BCR_CAT_L3')) {
            $sql = "select count(*) from " . TB_PREF . "project_category_bcr e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=2 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($bcr_status, 2);
                $cat_bcr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_BCR_CAT_L4')) {
            $sql = "select count(*) from " . TB_PREF . "project_category_bcr e";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=3 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($bcr_status, 3);
                $cat_bcr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_BCR_CAT_L5')) {
            $sql = "select count(*) from " . TB_PREF . "project_category_bcr e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=4 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($bcr_status, 4);
                $cat_bcr_count += db_fetch($result)[0];
            }
        }

        $com_count = 0;
        $com_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_COMP_L1')) {
            $sql = "select count(*) from " . TB_PREF . "item_comparison e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=0 and approved=0 and rejected_by=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($com_status, 0);
                $com_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_COMP_L2')) {
            $sql = "select count(*) from " . TB_PREF . "item_comparison e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=1 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($com_status, 1);
                $com_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_COMP_L3')) {
            $sql = "select count(*) from " . TB_PREF . "item_comparison e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=2 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($com_status, 2);
                $com_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_COMP_L4')) {
            $sql = "select count(*) from " . TB_PREF . "item_comparison e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=3 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($com_status, 3);
                $com_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_COMP_L5')) {
            $sql = "select count(*) from " . TB_PREF . "item_comparison e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=4 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($com_status, 4);
                $com_count += db_fetch($result)[0];
            }
        }

        $ccr_count = 0;
        $ccr_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_CCR_L1')) {
            $sql = "select count(*) from " . TB_PREF . "project_contract e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=0 and approved=0 and rejected_by=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($ccr_status, 0);
                $ccr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_CCR_L2')) {
            $sql = "select count(*) from " . TB_PREF . "project_contract e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=1 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($ccr_status, 1);
                $ccr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_CCR_L3')) {
            $sql = "select count(*) from " . TB_PREF . "project_contract e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=2 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($ccr_status, 2);
                $ccr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_CCR_L4')) {
            $sql = "select count(*) from " . TB_PREF . "project_contract e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=3 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($ccr_status, 3);
                $ccr_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_CCR_L5')) {
            $sql = "select count(*) from " . TB_PREF . "project_contract e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=4 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($ccr_status, 4);
                $ccr_count += db_fetch($result)[0];
            }
        }

        $pba_count = 0;
        $pba_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_PRE_BUD_L1')) {
            $sql = "select count(*) from " . TB_PREF . "project_pre_budgets e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=0 and approved=0 and rejected_by=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($pba_status, 0);
                $pba_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_PRE_BUD_L2')) {
            $sql = "select count(*) from " . TB_PREF . "project_pre_budgets e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=1 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($pba_status, 1);
                $pba_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_PRE_BUD_L3')) {
            $sql = "select count(*) from " . TB_PREF . "project_pre_budgets e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=2 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($pba_status, 2);
                $pba_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_PRE_BUD_L4')) {
            $sql = "select count(*) from " . TB_PREF . "project_pre_budgets e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=3 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($pba_status, 3);
                $pba_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_PRE_BUD_L5')) {
            $sql = "select count(*) from " . TB_PREF . "project_pre_budgets e ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " where status=4 and approved=0";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND e.project_id=proj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $result = db_query($sql, "could not get budget change details");
            if (db_num_rows($result)) {
                array_push($pba_status, 4);
                $pba_count += db_fetch($result)[0];
            }
        }

        $total_count = $tr_rej_count + $est_count + $prop_count + $mr_count + $po_count + $tr_count + $est_rej_count +
            $mr_rej_count + $po_rej_count + $prop_rej_count + $ins_count + $cat_est_count + $cat_est_rej_count +
            $ins_rej_count + $item_is_count + $item_is_rej_count + $bcr_rej_count + $bcr_count +
            $cat_bcr_count + $com_count + $cmp_rej_count + $ccr_rej_count + $ccr_count + $pba_rej_count + $pba_count;

        return [
            'total_count' => $total_count,
            'status' => [
                $est_status,
                $cat_est_status,
                $prop_status,
                $mr_status,
                $bcr_status,
                $po_status,
                $tr_status,
                $ins_status,
                $item_is_status,
                $cat_bcr_status,
                $com_status,
                $ccr_status,
                $pba_status
            ],
            'counts' => [
                $tr_rej_count,
                $est_count,
                $prop_count,
                $mr_count,
                $po_count,
                $tr_count,
                $est_rej_count,
                $mr_rej_count,
                $po_rej_count,
                $prop_rej_count,
                $ins_count,
                $cat_est_count,
                $cat_est_rej_count,
                $ins_rej_count,
                $item_is_count,
                $item_is_rej_count,
                $bcr_rej_count,
                $bcr_count,
                $cat_bcr_count,
                $cat_bcr_rej_count,
                $com_count,
                $cmp_rej_count,
                $ccr_rej_count,
                $ccr_count,
                $pba_rej_count,
                $pba_count
            ],
        ];

    }

    function get_hrm_notifications_count()
    {
        global $path_to_root;
        $today = date2sql(Today());
        $emp_req_rej_count = 0;
        $sql = "select count(*) from " . TB_PREF . "employee_request_types e where rejected_by>0 AND entered_by=" . db_escape($_SESSION['wa_current_user']->user);
        $result = db_query($sql, "could not get estimate_details");
        if (db_num_rows($result)) {
            $emp_req_rej_count += db_fetch($result)[0];
        }

        $emp_req_count = 0;
        $emp_req_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_HRM_REQUEST_LEVEL1_ACCESS')) {
            $sql = "select count(*) from " . TB_PREF . "employee_request_types e where status=0 and  rejected_by=0";
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($emp_req_status, 0);
                $emp_req_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_HRM_REQUEST_LEVEL2_ACCESS')) {
            $sql = "select count(*) from " . TB_PREF . "employee_request_types e where status=1";
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($emp_req_status, 1);
                $emp_req_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_HRM_REQUEST_LEVEL3_ACCESS')) {
            $sql = "select count(*) from " . TB_PREF . "employee_request_types e where status=2";
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($emp_req_status, 2);
                $emp_req_count += db_fetch($result)[0];
            }
        }

        $payment_req_rej_count = 0;
        $sql = "select count(DISTINCT ba.batch_id) from " . TB_PREF . "employee_trans e 
        LEFT JOIN " . TB_PREF . "payment_batch_employees ba  ON e.id= ba.emp_trans_id
        where rejected_by>0 AND user=" . db_escape($_SESSION['wa_current_user']->user);
        $result = db_query($sql, "could not get payment_details");
        if (db_num_rows($result)) {
            $payment_req_rej_count += db_fetch($result)[0];
        }

        $payment_req_count = 0;
        $payment_req_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_PAYMENT_L1')) {
            $sql = "select count(DISTINCT ba.batch_id) from " . TB_PREF . "employee_trans e
             LEFT JOIN " . TB_PREF . "payment_batch_employees ba  ON e.id= ba.emp_trans_id
             where status=0 and  rejected_by=0";
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($payment_req_status, 0);
                $payment_req_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_PAYMENT_L2')) {
            $sql = "select count(DISTINCT ba.batch_id) from " . TB_PREF . "employee_trans e
             LEFT JOIN " . TB_PREF . "payment_batch_employees ba  ON e.id= ba.emp_trans_id
              where status=1";
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($payment_req_status, 1);
                $payment_req_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_APRV_PAYMENT_L3')) {
            $sql = "select count(DISTINCT ba.batch_id) from " . TB_PREF . "employee_trans e 
            LEFT JOIN " . TB_PREF . "payment_batch_employees ba  ON e.id= ba.emp_trans_id 
            where status=2";
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($payment_req_status, 2);
                $payment_req_count += db_fetch($result)[0];
            }
        }


        $total_count = $emp_req_rej_count + $emp_req_count + $payment_req_rej_count + $payment_req_count;

        return [
            'total_count' => $total_count,
            'status' => [
                $emp_req_status,
                $payment_req_status
            ],
            'counts' => [
                $emp_req_rej_count,
                $emp_req_count,
                $payment_req_rej_count,
                $payment_req_count
            ],
        ];

    }

    function get_po_notifications_count()
    {
        global $path_to_root;
        $today = date2sql(Today());
        $po_rej_count = 0;
        $sql = "select count(*) from " . TB_PREF . "purch_orders e where rejected_by>0 AND created_by=" . db_escape($_SESSION['wa_current_user']->user);
        $result = db_query($sql, "could not get estimate_details");
        if (db_num_rows($result)) {
            $po_rej_count += db_fetch($result)[0];
        }

        $po_count = 0;
        $po_status = array();
        if ($_SESSION['wa_current_user']->can_access('SA_PO_APPROVAL_LEVEL1')) {
            $sql = "select count(*) from " . TB_PREF . "purch_orders e where status=0 and  rejected_by=0 AND created_by";
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($po_status, 0);
                $po_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_PO_APPROVAL_LEVEL2')) {
            $sql = "select count(*) from " . TB_PREF . "purch_orders e where status=1";
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($po_status, 1);
                $po_count += db_fetch($result)[0];
            }
        }
        if ($_SESSION['wa_current_user']->can_access('SA_PO_APPROVAL_LEVEL3')) {
            $sql = "select count(*) from " . TB_PREF . "purch_orders e where status=2";
            $result = db_query($sql, "could not get sales type");
            if (db_num_rows($result)) {
                array_push($po_status, 2);
                $po_count += db_fetch($result)[0];
            }
        }


        $total_count = $po_count + $po_rej_count;

        return [
            'total_count' => $total_count,
            'status' => [
                $po_status
            ],
            'counts' => [
                $po_count,
                $po_rej_count
            ],
        ];

    }

    function add_project_notifications($count_array, $status_array)
    {
        global $path_to_root;
        $today = date2sql(Today());

        list(
            $tr_rej_count,
            $est_count,
            $prop_count,
            $mr_count,
            $po_count,
            $tr_count,
            $est_rej_count,
            $mr_rej_count,
            $po_rej_count,
            $prop_rej_count,
            $ins_count,
            $cat_est_count,
            $cat_est_rej_count,
            $ins_rej_count,
            $item_is_count,
            $item_is_rej_count,
            $bcr_rej_count,
            $bcr_count,
            $cat_bcr_count,
            $cat_bcr_rej_count,
            $com_count,
            $cmp_rej_count,
            $ccr_rej_count,
            $ccr_count,
            $pba_rej_count,
            $pba_count) = $count_array;

        list($est_status,
            $cat_est_status,
            $prop_status,
            $mr_status,
            $bcr_status,
            $po_status,
            $tr_status,
            $ins_status,
            $item_is_status,
            $cat_bcr_status,
            $com_status,
            $ccr_status,
            $pba_status) = $status_array;

        if ($po_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'> Purchase Order Approvals($po_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";

            $sql = "SELECT  ppo.order_no, s.supp_name, po.total FROM " . TB_PREF . "project_purch_orders ppo,
            " . TB_PREF . "purch_orders po," . TB_PREF . "suppliers s ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " WHERE ppo.order_no = po.order_no AND  s.supplier_id = po.supplier_id 
            AND ppo.status IN (" . implode(',', $po_status) . ") and approved=0 ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND ppo.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY po.ord_date,ppo.status DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a href='$path_to_root/modules/Projects/manage/purchase_order.php?ModifyOrderNumber=" . $myrow['order_no'] . "' class='dropdown_content'>
                 <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>" . $myrow['supp_name'] . " </span>
                           </h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . price_format($myrow['total']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>\n";
        }

        if ($po_rej_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Purchase Order Rejections($po_rej_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";

            $sql = "SELECT  ppo.order_no, s.supp_name, po.total FROM " . TB_PREF . "project_purch_orders ppo," . TB_PREF . "purch_orders po," . TB_PREF . "suppliers s ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
            $sql .= " WHERE ppo.order_no = po.order_no AND  s.supplier_id = po.supplier_id AND ppo.rejected_by>0 AND ppo.user=" . db_escape($_SESSION['wa_current_user']->user);
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id AND ppo.project_id=prj.project_id 
                AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY ppo.rejected_on,ppo.order_no  DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a href='$path_to_root/modules/Projects/manage/purchase_order.php?ModifyOrderNumber=" . $myrow['order_no'] . "' class='dropdown_content'>
                     <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>" . $myrow['supp_name'] . " </span>
                           </h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . price_format($myrow['total']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>\n";

        }

        if ($prop_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Proposal Approvals($prop_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";

            $sql = "SELECT  sorder.order_no, debtor.name,sorder.total FROM " . TB_PREF . "project_sales_orders sorder," . TB_PREF . "debtors_master as debtor ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " WHERE debtor.debtor_no = sorder.debtor_no AND sorder.status IN (" . implode(',', $prop_status) . ") and trans_type=" . ST_SALESQUOTE . " and approved=0 ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND sorder.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY sorder.delivery_date,sorder.status DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a href='$path_to_root/modules/Projects/manage/proposals.php?ModifyQuotationNumber=" . $myrow['order_no'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>" . $myrow['name'] . " </span>
                           </h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . price_format($myrow['total']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";
        }

        if ($prop_rej_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Proposal Rejections($prop_rej_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";

            $sql = "SELECT  sorder.order_no, debtor.name,sorder.total FROM " . TB_PREF . "project_sales_orders sorder," . TB_PREF . "debtors_master as debtor ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " WHERE debtor.debtor_no = sorder.debtor_no AND  sorder.rejected_by>0 AND sorder.user=" . db_escape($_SESSION['wa_current_user']->user);
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND sorder.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY sorder.rejected_on,sorder.order_no   DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a href='$path_to_root/modules/Projects/manage/proposals.php?ModifyQuotationNumber=" . $myrow['order_no'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>" . $myrow['name'] . " </span>
                           </h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . price_format($myrow['total']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";
        }

        if ($ins_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Inspections Approvals($ins_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";

            $sql = "SELECT  sorder.trans_no, debtor.name,sorder.ov_amount FROM " . TB_PREF . "project_debtor_trans sorder," . TB_PREF . "debtors_master as debtor";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " WHERE debtor.debtor_no = sorder.debtor_no AND sorder.status IN (" . implode(',', $ins_status) . ") 
             AND sorder.type=" . ST_CUSTDELIVERY . " and approved=0 ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND sorder.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY sorder.tran_date,sorder.status DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a href='$path_to_root/modules/Projects/manage/project_customer_delivery.php?ModifyDelivery=" . $myrow['trans_no'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>" . $myrow['name'] . " </span>
                           </h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . price_format($myrow['ov_amount']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";
        }

        if ($ins_rej_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Inspections Rejections($ins_rej_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";

            $sql = "SELECT  sorder.trans_no, debtor.name,sorder.ov_amount FROM " . TB_PREF . "project_debtor_trans sorder," . TB_PREF . "debtors_master as debtor ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "projects as proj," . TB_PREF . "project_users pu";
            $sql .= " WHERE debtor.debtor_no = sorder.debtor_no AND  sorder.rejected_by>0 AND sorder.user=" . db_escape($_SESSION['wa_current_user']->user);
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=proj.project_id AND sorder.project_id=proj.project_id 
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY sorder.rejected_on,sorder.trans_no   DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a href='$path_to_root/modules/Projects/manage/project_customer_delivery.php?ModifyDelivery=" . $myrow['trans_no'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>" . $myrow['name'] . " </span>
                           </h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . price_format($myrow['ov_amount']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";
        }

        if ($pba_count) {

            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Pre Approved Budgets Approvals($pba_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";
            $sql = "SELECT  est.id, est.est_date,prj.project_name FROM " . TB_PREF . "project_pre_budgets est," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE est.project_id = prj.project_id AND est.status IN (" . implode(',', $pba_status) . ") 
             and approved=0 ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY est.est_date,est.status DESC LIMIT 3";

            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/pre_budget_entry.php?ModifyPreBudget=" . $myrow['id'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Pre Approved Budget #" . $myrow['id'] . " </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['est_date']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";
        }

        if ($pba_rej_count) {

            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'> Pre Approved Budgets Rejections($pba_rej_count) </span>";
            echo "</li>";

            echo "<li class='media-list ps'>";
            $sql = "SELECT  est.id, est.rejected_on,prj.project_name FROM " . TB_PREF . "project_pre_budgets est," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0 
            AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY est.rejected_on,est.id DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/pre_budget_entry.php?ModifyPreBudget=" . $myrow['id'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Pre Approved Budget #" . $myrow['id'] . " </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['rejected_on']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }

        if ($est_count) {

            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Budgets Approvals($est_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";
            $sql = "SELECT  est.est_id, est.est_date,prj.project_name FROM " . TB_PREF . "project_estimates est," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE est.project_id = prj.project_id AND est.status IN (" . implode(',', $est_status) . ") 
             and approved=0 ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY est.est_date,est.status DESC LIMIT 3";

            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/estimates.php?ModifyEst=" . $myrow['est_id'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Budget #" . $myrow['est_id'] . " </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['est_date']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";
        }

        if ($est_rej_count) {

            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'> Budgets Rejections($est_rej_count) </span>";
            echo "</li>";

            echo "<li class='media-list ps'>";
            $sql = "SELECT  est.est_id, est.rejected_on,prj.project_name FROM " . TB_PREF . "project_estimates est," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0 
            AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY est.rejected_on,est.est_id DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/estimates.php?ModifyEst=" . $myrow['est_id'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Budget #" . $myrow['est_id'] . " </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['rejected_on']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }

        if ($cat_est_count) {

            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Category Wise Budgets Approvals($cat_est_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";
            $sql = "SELECT  est.est_id, est.est_date,prj.project_name FROM " . TB_PREF . "project_cat_estimates est," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE est.project_id = prj.project_id AND est.status IN (" . implode(',', $cat_est_status) . ") and approved=0 ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY est.est_date,est.status DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/cat_estimates.php?ModifyCEst=" . $myrow['est_id'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Category wise Budget #" . $myrow['est_id'] . " </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['est_date']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";
        }

        if ($cat_est_rej_count) {

            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'> Category Wise Budgets Rejections($cat_est_rej_count) </span>";
            echo "</li>";

            echo "<li class='media-list ps'>";
            $sql = "SELECT  est.est_id, est.rejected_on,prj.project_name FROM " . TB_PREF . "project_cat_estimates est," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0 AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY est.rejected_on,est.est_id DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/cat_estimates.php?ModifyCEst=" . $myrow['est_id'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Category wise Budgets #" . $myrow['est_id'] . " </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['rejected_on']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }

        if ($bcr_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Budget Change Request Approvals($bcr_count)</span>";
            echo "</li>";

            echo "<li class='media-list ps'>";
            $sql = "SELECT  mr.request_id, mr.date_,prj.project_name ,mr.bcr_type FROM " . TB_PREF . "project_budget_change_requests mr," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE mr.project_id = prj.project_id AND mr.status IN (" . implode(',', $bcr_status) . ") and approved=0 ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY mr.date_,mr.status DESC LIMIT 3";

            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/budget_change_request.php?ModifyBCR=" . $myrow['request_id'] . "&Cat=" . $myrow['bcr_type'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Budget Change Request #" . $myrow['request_id'] . "  </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['date_']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }

        if ($bcr_rej_count) {

            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'> Budget Change Rejections($bcr_rej_count) </span>";
            echo "</li>";

            echo "<li class='media-list ps'>";
            $sql = "SELECT  est.request_id, est.rejected_on,est.bcr_type,prj.project_name FROM " . TB_PREF . "project_budget_change_requests est," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0 AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY est.rejected_on,est.request_id DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/budget_change_request.php?ModifyBCR=" . $myrow['request_id'] . "&Cat=" . $myrow['bcr_type'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Budget Change #" . $myrow['request_id'] . " </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['rejected_on']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }


        if ($cat_bcr_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Category wise BCR Approvals($cat_bcr_count)</span>";
            echo "</li>";

            echo "<li class='media-list ps'>";
            $sql = "SELECT  mr.request_id, mr.date_,prj.project_name ,mr.bcr_type FROM " . TB_PREF . "project_category_bcr mr," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE mr.project_id = prj.project_id AND mr.status IN (" . implode(',', $cat_bcr_status) . ") and approved=0 ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY mr.date_,mr.status DESC LIMIT 3";

            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/category_budget_change_request.php?ModifyCatBCR=" . $myrow['request_id'] . "&Cat=" . $myrow['bcr_type'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Category wise BCR #" . $myrow['request_id'] . "  </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['date_']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }

        if ($cat_bcr_rej_count) {

            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'> Category wise BCR Rejections($cat_bcr_rej_count) </span>";
            echo "</li>";

            echo "<li class='media-list ps'>";
            $sql = "SELECT  est.request_id, est.rejected_on,est.bcr_type,prj.project_name FROM " . TB_PREF . "project_category_bcr est," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0 AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY est.rejected_on,est.request_id DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/category_budget_change_request.php?ModifyCatBCR=" . $myrow['request_id'] . "&Cat=" . $myrow['bcr_type'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Category wise BCR #" . $myrow['request_id'] . " </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['rejected_on']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }

        if ($com_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Item Comparison Approvals($com_count)</span>";
            echo "</li>";

            echo "<li class='media-list ps'>";
            $sql = "SELECT  mr.cmp_id, CONCAT(sm.stock_id,'-',sm.description) AS item,prj.project_name  FROM " . TB_PREF . "item_comparison mr," . TB_PREF . "projects prj," . TB_PREF . "stock_master sm ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE mr.project_id = prj.project_id AND sm.stock_id=mr.stock_id AND mr.status IN (" . implode(',', $com_status) . ") and approved=0 ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY mr.status DESC LIMIT 3";

            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/comparison.php?ModifyCMP=" . $myrow['cmp_id'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Item Comparison #" . $myrow['cmp_id'] . "  </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . ($myrow['item']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }

        if ($cmp_rej_count) {

            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'> Item Comparison Rejections($cmp_rej_count) </span>";
            echo "</li>";

            echo "<li class='media-list ps'>";
            $sql = "SELECT  est.cmp_id, est.rejected_on,prj.project_name FROM " . TB_PREF . "item_comparison est," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0 AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
                 AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY est.rejected_on,est.cmp_id DESC LIMIT 3 ";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/comparison.php?ModifyCMP=" . $myrow['cmp_id'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Item Comparison #" . $myrow['cmp_id'] . " </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['rejected_on']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }

        if ($mr_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Material Request Approvals($mr_count)</span>";
            echo "</li>";

            echo "<li class='media-list ps'>";
            $sql = "SELECT  mr.request_id, mr.date_,prj.project_name ,mr.mr_type FROM " . TB_PREF . "project_material_requests mr," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE mr.project_id = prj.project_id AND mr.status IN (" . implode(',', $mr_status) . ") and approved=0 ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY mr.date_,mr.status DESC LIMIT 3";

            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/material_request.php?ModifyMR=" . $myrow['request_id'] . "&Cat=" . $myrow['mr_type'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Material Request #" . $myrow['request_id'] . "  </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['date_']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }

        if ($mr_rej_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Material Request Rejections($mr_rej_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";

            $sql = "SELECT  mr.request_id, mr.rejected_on,mr.mr_type,prj.project_name FROM " . TB_PREF . "project_material_requests mr," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE mr.project_id = prj.project_id AND mr.rejected_by>0 AND mr.user=" . db_escape($_SESSION['wa_current_user']->user);
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
                 AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY mr.rejected_on,mr.request_id DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a href='$path_to_root/modules/Projects/manage/material_request.php?ModifyMR=" . $myrow['request_id'] . "&Cat=" . $myrow['mr_type'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Material Request #" . $myrow['request_id'] . "  </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['rejected_on']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }

        if ($tr_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Material Transfer Approvals($tr_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";
            $sql = "SELECT  tr.id, tr.tran_date,prj.project_name FROM " . TB_PREF . "project_transfer tr," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE tr.project_id = prj.project_id AND tr.status IN (" . implode(',', $tr_status) . ") and approved=0 ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY tr.tran_date,tr.status DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a href='$path_to_root/modules/Projects/manage/project_transfers.php?ModifyTransfer=" . $myrow['id'] . "' class='dropdown_content'>
                       <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Transfer Request #" . $myrow['id'] . " </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['tran_date']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }

        if ($tr_rej_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Material Transfer Rejections($tr_rej_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";
            $sql = "SELECT  tr.id, tr.rejected_on,prj.project_name FROM " . TB_PREF . "project_transfer tr," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE tr.project_id = prj.project_id AND tr.rejected_by>0 AND tr.user=" . db_escape($_SESSION['wa_current_user']->user);
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
                AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY tr.rejected_on,tr.id DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<li><a href='$path_to_root/modules/Projects/manage/project_transfers.php?ModifyTransfer=" . $myrow['id'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Transfer Request #" . $myrow['id'] . " </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['rejected_on']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }

        if ($item_is_count) {

            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Item Issue Approvals($item_is_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";
            $sql = "SELECT  est.id, est.tran_date,prj.project_name FROM " . TB_PREF . "project_item_adjustment est," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE est.project_id = prj.project_id AND est.status IN (" . implode(',', $item_is_status) . ") and approved=0 ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY est.tran_date,est.status DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/project_stock_adjustments.php?ModifyIssue=" . $myrow['id'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Item Issue #" . $myrow['id'] . " </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['tran_date']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";
        }

        if ($item_is_rej_count) {

            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'> Item Issue Rejections($item_is_rej_count) </span>";
            echo "</li>";

            echo "<li class='media-list ps'>";
            $sql = "SELECT  est.id, est.rejected_on,prj.project_name FROM " . TB_PREF . "project_item_adjustment est," . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0 AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id  
                 AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY est.rejected_on,est.adj_no DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/project_stock_adjustments.php?ModifyIssue=" . $myrow['id'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Item Issue #" . $myrow['id'] . " </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['rejected_on']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }

        if ($ccr_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Contract Change Request Approvals($ccr_count)</span>";
            echo "</li>";

            echo "<li class='media-list ps'>";
            $sql = "SELECT  mr.contract_no, prj.project_name,mr.ord_date,mr.project_id
                    FROM " . TB_PREF . "project_contract mr," . TB_PREF . "projects prj";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE mr.project_id = prj.project_id
            AND mr.status IN (" . implode(',', $ccr_status) . ") and approved=0 ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY mr.ord_date,mr.status DESC LIMIT 3";

            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/contract_change_request.php?ModifyCCR=" . $myrow['contract_no'] . "&prj_no=" . $myrow['project_id'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Contract Change Request #" . $myrow['contract_no'] . "  </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['ord_date']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }

        if ($ccr_rej_count) {

            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Contract Change Request Rejections($ccr_rej_count) </span>";
            echo "</li>";

            echo "<li class='media-list ps'>";
            $sql = "SELECT  est.contract_no, prj.project_name,est.project_id, est.rejected_on FROM " . TB_PREF . "project_contract est,
            " . TB_PREF . "projects prj ";
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " , " . TB_PREF . "project_users pu";
            $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0
            AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
            if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
                $sql .= " AND pu.project_id=prj.project_id
                 AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
            $sql .= " ORDER BY est.rejected_on,est.contract_no DESC LIMIT 3 ";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a  href='$path_to_root/modules/Projects/manage/contract_change_request.php?ModifyCCR=" . $myrow['contract_no'] . "&prj_no=" . $myrow['project_id'] . "' class='dropdown_content'>
                        <div class='media d-flex align-items-center'>
                        <div class='media-body'>
                          <h6 class='media-heading'><span class='text-bold-500'>Contract Change Request #" . $myrow['contract_no'] . " </span> for " . $myrow['project_name'] . "</h6></div>
                        <div class='media-right pl-0'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . sql2date($myrow['rejected_on']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>";

        }


    }

    function add_hrm_notifications($count_array, $status_array)
    {
        global $path_to_root;
        $today = date2sql(Today());

        list(
            $emp_req_rej_count,
            $emp_req_count,
            $payment_req_rej_count,
            $payment_req_count
            ) = $count_array;

        list($emp_req_status, $payment_req_status) = $status_array;

        if ($emp_req_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'> Employee Request Approvals ($emp_req_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";

            $sql = "SELECT  CONCAT(emp.emp_first_name, ' ', emp.emp_last_name) AS name, IF(request_type=0,'Advance Payment','Leave') as mtype,ppo.id
                    FROM " . TB_PREF . "employee_request_types ppo," . TB_PREF . "employee emp WHERE  emp.emp_id = ppo.emp_id 
                    AND ppo.status IN (" . implode(',', $emp_req_status) . ")";
            $sql .= " ORDER BY ppo.request_date,ppo.status DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a href='$path_to_root/modules/FrontHrm/manage/employee_requests.php?ModifyLR=" . $myrow['id'] . "' class='dropdown_content'>
                 <div class='media d-flex align-items-center'>
                        <div class='media-body'  style='width: 80%'>
                          <h6 class='media-heading'><span class='text-bold-500'>" . $myrow['name'] . " </span>
                           </h6></div>
                        <div class='media-right pl-0'  style='width: 20%'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . $myrow['mtype'] . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>\n";
        }

        if ($emp_req_rej_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Employee Request Rejections ($emp_req_rej_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";

            $sql = "SELECT  CONCAT(emp.emp_first_name, ' ', emp.emp_last_name) AS name, IF(request_type=0,'Advance Payment','Leave') as mtype,ppo.id
                    FROM " . TB_PREF . "employee_request_types ppo," . TB_PREF . "employee emp WHERE  emp.emp_id = ppo.emp_id 
                    AND ppo.rejected_by>0 AND ppo.entered_by=" . db_escape($_SESSION['wa_current_user']->user);
            $sql .= " ORDER BY ppo.rejected_on,ppo.request_date  DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a href='$path_to_root/modules/FrontHrm/manage/employee_requests.php?ModifyLR=" . $myrow['id'] . "' class='dropdown_content'>
                     <div class='media d-flex align-items-center'>
                        <div class='media-body'  style='width: 80%'>
                          <h6 class='media-heading'><span class='text-bold-500'>" . $myrow['name'] . " </span>
                           </h6></div>
                        <div class='media-right pl-0'  style='width: 20%'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . $myrow['mtype'] . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>\n";

        }

        if ($payment_req_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'> Payment Request Approvals ($payment_req_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";

            $sql = "SELECT  bnk.bank_account_name AS name,SUM(trans.pay_amount) as amnt,trans.id,trans.pay_date
                    FROM " . TB_PREF . "employee_trans trans
                    LEFT JOIN " . TB_PREF . "payment_batch_employees ba  ON trans.id= ba.emp_trans_id
                    LEFT JOIN " . TB_PREF . "bank_accounts bnk  ON bnk.id= trans.bank_act
                    WHERE  trans.status IN (" . implode(',', $payment_req_status) . ")  and  rejected_by=0";
            $sql .= "  GROUP BY ba.batch_id ORDER BY trans.pay_date,trans.status DESC LIMIT 3 ";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a href='$path_to_root/modules/FrontHrm/manage/approve_payment_batch.php?ApproveBatchPayment=" . $myrow['id'] . "' class='dropdown_content'>
                 <div class='media d-flex align-items-center'>
                        <div class='media-body' style='width: 80%'>
                          <h6 class='media-heading'><span class='text-bold-500'>" . $myrow['name'] . "(" . sql2date($myrow['pay_date']) . ") </span>
                           </h6></div>
                        <div class='media-right pl-0'  style='width: 20%'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . price_format($myrow['amnt']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>\n";
        }

        if ($payment_req_rej_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Payment Rejections ($payment_req_rej_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";

            $sql = "SELECT  bnk.bank_account_name AS name,SUM(trans.pay_amount) as amnt,trans.id,trans.pay_date
                    FROM " . TB_PREF . "employee_trans trans
                    LEFT JOIN " . TB_PREF . "payment_batch_employees ba  ON trans.id= ba.emp_trans_id
                    LEFT JOIN " . TB_PREF . "bank_accounts bnk  ON bnk.id= trans.bank_act
                    WHERE   trans.rejected_by>0 AND trans.user=" . db_escape($_SESSION['wa_current_user']->user);
            $sql .= "  GROUP BY ba.batch_id ORDER BY trans.rejected_on,trans.pay_date  DESC LIMIT 3 ";

            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a href='$path_to_root/modules/FrontHrm/manage/approve_payment_batch.php?ApproveBatchPayment=" . $myrow['id'] . "' class='dropdown_content'>
                     <div class='media d-flex align-items-center'>
                        <div class='media-body'  style='width: 80%'>
                          <h6 class='media-heading'><span class='text-bold-500'>" . $myrow['name'] . "(" . sql2date($myrow['pay_date']) . ") </span>
                           </h6></div>
                        <div class='media-right pl-0'  style='width: 20%'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . price_format($myrow['amnt']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>\n";

        }

    }

    // -----------------------------------------------------------------------
    // Material Request notifications (built-in, no module check required)
    // -----------------------------------------------------------------------

    function get_mr_notifications_count()
    {
        $user_id = $_SESSION['wa_current_user']->user;
        $role_id = $_SESSION['wa_current_user']->access;

        // Rejections: MRs rejected that were submitted by the current user
        $rej_count = 0;
        $sql = "SELECT COUNT(*) FROM " . TB_PREF . "material_request
                WHERE status = 6 AND requested_by = " . db_escape($user_id);
        $result = db_query($sql, "could not get MR rejection count");
        if (db_num_rows($result))
            $rej_count = (int)db_fetch($result)[0];

        // Pending approvals: submitted MRs, only shown if current role can approve
        $pending_count = 0;
        $can_approve = false;
        $sql = "SELECT COUNT(*) FROM " . TB_PREF . "approval_rules
                WHERE role_id = " . db_escape($role_id) . " AND trans_type = 106";
        $result = db_query($sql, "could not check MR approval rules");
        if (db_num_rows($result) && (int)db_fetch($result)[0] > 0) {
            $can_approve = true;
            $sql = "SELECT COUNT(*) FROM " . TB_PREF . "material_request WHERE status = 1";
            $result = db_query($sql, "could not get MR pending count");
            if (db_num_rows($result))
                $pending_count = (int)db_fetch($result)[0];
        }

        return [
            'total_count' => $pending_count + $rej_count,
            'counts'      => [$pending_count, $rej_count],
            'status'      => [$can_approve],
        ];
    }

    function add_mr_notifications($count_array, $status_array)
    {
        global $path_to_root;

        list($pending_count, $rej_count) = $count_array;
        list($can_approve) = $status_array;

        if ($pending_count && $can_approve) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>"
                . _('Material Request Approvals') . " ($pending_count)</span></li>";
            echo "<li class='media-list ps'>";

            $sql = "SELECT mr.request_id, mr.reference, mr.priority,
                    lt.location_name as to_loc_name, u.real_name as requested_by_name
                    FROM " . TB_PREF . "material_request mr
                    LEFT JOIN " . TB_PREF . "locations lt ON mr.to_loc = lt.loc_code
                    LEFT JOIN " . TB_PREF . "users u ON mr.requested_by = u.id
                    WHERE mr.status = 1
                    ORDER BY mr.priority DESC, mr.request_date ASC LIMIT 3";
            $result = db_query($sql);
            while ($row = db_fetch($result)) {
                $pri_color = $row['priority'] == 3 ? '#dc3545' : ($row['priority'] == 2 ? '#fd7e14' : '#28a745');
                $pri_label = $row['priority'] == 3 ? _('Critical') : ($row['priority'] == 2 ? _('Urgent') : _('Normal'));
                echo "<a href='$path_to_root/purchasing/inquiry/material_request_inquiry.php' class='dropdown_content'>
                    <div class='media d-flex align-items-center'>
                        <div class='media-body' style='width:80%'>
                            <h6 class='media-heading'><span class='text-bold-500'>" . htmlspecialchars($row['reference']) . "</span></h6>
                            <p class='notification-text mb-0'>" . htmlspecialchars($row['requested_by_name']) . " &rarr; " . htmlspecialchars($row['to_loc_name']) . "</p>
                        </div>
                        <div class='media-right pl-0' style='width:20%'>
                            <div class='row border-left text-center'>
                                <div class='col-12 px-50 py-75'>
                                    <small style='color:" . $pri_color . ";font-weight:bold;'>" . $pri_label . "</small>
                                </div>
                            </div>
                        </div>
                    </div></a>";
            }
            echo "</li>\n";
        }

        if ($rej_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>"
                . _('Material Request Rejections') . " ($rej_count)</span></li>";
            echo "<li class='media-list ps'>";

            $user_id = $_SESSION['wa_current_user']->user;
            $sql = "SELECT mr.request_id, mr.reference, mr.rejection_reason,
                    lt.location_name as to_loc_name
                    FROM " . TB_PREF . "material_request mr
                    LEFT JOIN " . TB_PREF . "locations lt ON mr.to_loc = lt.loc_code
                    WHERE mr.status = 6 AND mr.requested_by = " . db_escape($user_id) . "
                    ORDER BY mr.rejected_date DESC LIMIT 3";
            $result = db_query($sql);
            while ($row = db_fetch($result)) {
                $reason = htmlspecialchars(substr($row['rejection_reason'] ?? '', 0, 60));
                echo "<a href='$path_to_root/purchasing/inquiry/material_request_inquiry.php' class='dropdown_content'>
                    <div class='media d-flex align-items-center'>
                        <div class='media-body' style='width:100%'>
                            <h6 class='media-heading'><span class='text-bold-500'>" . htmlspecialchars($row['reference']) . "</span></h6>
                            <p class='notification-text mb-0' style='color:#dc3545;font-size:11px;'>" . $reason . "</p>
                        </div>
                    </div></a>";
            }
            echo "</li>\n";
        }
    }

    function add_po_notifications($count_array, $status_array)
    {

        global $path_to_root;
        $today = date2sql(Today());

        list($po_count, $po_rej_count) = $count_array;

        list($po_status) = $status_array;

        if ($po_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'> Purchase Order Approvals ($po_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";

            $sql = "SELECT  po.order_no, s.supp_name, po.total FROM " . TB_PREF . "purch_orders po,
            " . TB_PREF . "suppliers s  WHERE  s.supplier_id = po.supplier_id
                    AND created_on AND po.status IN (" . implode(',', $po_status) . ")";
            $sql .= " ORDER BY po.ord_date,po.status DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a href='$path_to_root/modules/po_approval/po_entry_items.php?ModifyOrderNumber=" . $myrow['order_no'] . "' class='dropdown_content'>
                 <div class='media d-flex align-items-center'>
                        <div class='media-body'  style='width: 80%'>
                          <h6 class='media-heading'><span class='text-bold-500'>" . $myrow['supp_name'] . " </span>
                           </h6></div>
                        <div class='media-right pl-0'  style='width: 20%'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . price_format($myrow['total']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>\n";
        }

        if ($po_rej_count) {
            echo "<li class='dropdown-menu-footer'>";
            echo "<span class='dropdown-item p-50 text-primary justify-content-left border-bottom'>Purchase Order Rejections ($po_rej_count)</span>";
            echo "</li>";
            echo "<li class='media-list ps'>";

            $sql = "SELECT po.order_no, s.supp_name, po.total FROM " . TB_PREF . "purch_orders po,
            " . TB_PREF . "suppliers s  WHERE  s.supplier_id = po.supplier_id 
                    AND po.rejected_by>0 AND po.created_by=" . db_escape($_SESSION['wa_current_user']->user);
            $sql .= " ORDER BY po.rejected_on,po.ord_date  DESC LIMIT 3";
            $result = db_query($sql);
            while ($myrow = db_fetch($result)) {
                echo "<a href='$path_to_root/modules/po_approval/po_entry_items.php?ModifyOrderNumber=" . $myrow['order_no'] . "' class='dropdown_content'>
                     <div class='media d-flex align-items-center'>
                        <div class='media-body'  style='width: 80%'>
                          <h6 class='media-heading'><span class='text-bold-500'>" . $myrow['supp_name'] . " </span>
                           </h6></div>
                        <div class='media-right pl-0'  style='width: 20%'>
                        <div class='row border-left text-center'>
                        <div class='class=col-12 px-50 py-75'>
                          <h6 class='media-heading text-bold-500 mx-50'>" . price_format($myrow['total']) . "</h6></div></div>
                        </div>
                      </div></a>";
            }
            echo "</li>\n";

        }

    }

}
