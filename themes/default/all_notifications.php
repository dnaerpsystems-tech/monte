<?php

$page_security = 'SA_OPEN';
$path_to_root = '../..';

include_once($path_to_root . '/includes/session.inc');
include_once($path_to_root . '/includes/ui.inc');
include_once($path_to_root . '/includes/ui/db_pager_view.inc');
include_once($path_to_root . '/includes/db/approval_db.inc');
add_access_extensions();

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
page(_('Read All Notifications'), false, false, "", $js);

function start_noti_table($class = false, $extra = "", $padding = '2', $spacing = '0')
{
    echo "<div class='card  mb-1' style='max-height:270px;'><div class='card-body py-1' style='overflow: auto'>";
    echo "<center><div class='table-responsive' ><table";
    if ($class == TABLESTYLE_NOBORDER)
        echo " class='table table-condensed table-striped tablestyle_noborder'";
    elseif ($class == TABLESTYLE2)
        echo " class='table  table-condensed  table-striped tablestyle2'";
    elseif ($class == TABLESTYLE)
        echo " class='table  table-condensed table-striped tablestyle'";
    if ($extra != "")
        echo " $extra";
    echo "   cellpadding='$padding' cellspacing='$spacing'>\n";
}

function end_noti_table($breaks = 0)
{
    echo "</table></div></center></div></div>\n";
    output_hidden();
    if ($breaks)
        br($breaks);
}

function display_noti_heading($msg)
{
    echo "<center><span class='headingtext text-info'>$msg</span></center>\n";
}

function check_module($name)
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

function project_notifications()
{
    global $path_to_root;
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
    if ($pba_count && $_SESSION['wa_current_user']->can_access('SA_PRE_BUDGET_VIEW')) {
        display_noti_heading(_('Pre Approved Budgets(' . $pba_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Budgets'), _('Budgets Date'), '');

        table_header($th);
        $sql = "SELECT  est.id, est.est_date,prj.project_name FROM " . TB_PREF . "project_pre_budgets est," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE est.project_id = prj.project_id AND est.status IN (" . implode(',', $pba_status) . ")
             and approved=0 ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY est.est_date,est.status DESC ";

        $result = db_query($sql);

        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Pre Approved Budget #' . $myrow['id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['est_date']));

            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/pre_budget_entry.php?ModifyPreBudget=" . $myrow['id'] . "'
            >Edit</a>";
            echo "</td>";

            end_row();
        }

        end_noti_table(2);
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

    if ($pba_rej_count && $_SESSION['wa_current_user']->can_access('SA_PRE_BUDGET_VIEW')) {
        display_noti_heading(_('Pre Approved Budgets Rejected (' . $pba_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Budgets'), _('Budgets Rejected On'), '');

        table_header($th);
        $sql = "SELECT  est.id, est.rejected_on,prj.project_name FROM " . TB_PREF . "project_pre_budgets est," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0
            AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY est.rejected_on,est.id DESC ";
        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Pre Approved Budget #' . $myrow['id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['rejected_on']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/pre_budget_entry.php?ModifyPreBudget=" . $myrow['id'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();

        }
        end_noti_table(2);
    }

    $est_count = 0;
    $est_status = array();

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

    if ($est_count && $_SESSION['wa_current_user']->can_access('SA_ESTMVIEW')) {
        display_noti_heading(_('Item Wise Approved Budgets(' . $est_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Budgets'), _('Budgets Date'), '');

        table_header($th);
        $sql = "SELECT  est.est_id, est.est_date,prj.project_name FROM " . TB_PREF . "project_estimates est," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE est.project_id = prj.project_id AND est.status IN (" . implode(',', $est_status) . ")
             and approved=0 ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY est.est_date,est.status DESC ";

        $result = db_query($sql);

        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Estimate #' . $myrow['est_id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['est_date']));

            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/estimates.php?ModifyEst=" . $myrow['est_id'] . "'
            >Edit</a>";
            echo "</td>";

            end_row();
        }

        end_noti_table(2);
    }

    $est_rej_count = 0;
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


    if ($est_rej_count && $_SESSION['wa_current_user']->can_access('SA_ESTMVIEW')) {
        display_noti_heading(_('Item Wise Rejected Budgets(' . $est_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Budgets'), _('Budgets Rejected On'), '');

        table_header($th);
        $sql = "SELECT  est.est_id, est.rejected_on,prj.project_name FROM " . TB_PREF . "project_estimates est," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0
            AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY est.rejected_on,est.est_id DESC ";
        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Estimate #' . $myrow['est_id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['rejected_on']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/estimates.php?ModifyEst=" . $myrow['est_id'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();

        }
        end_noti_table(2);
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

    if ($cat_est_count && $_SESSION['wa_current_user']->can_access('SA_CAT_ESTMVIEW')) {
        display_noti_heading(_('Category Wise Approved Budgets(' . $cat_est_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Budgets'), _('Budgets Date'), '');

        table_header($th);

        $sql = "SELECT  est.est_id, est.est_date,prj.project_name FROM " . TB_PREF . "project_cat_estimates est," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE est.project_id = prj.project_id AND est.status IN (" . implode(',', $cat_est_status) . ") and approved=0 ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY est.est_date,est.status DESC";
        $result = db_query($sql);

        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Estimate #' . $myrow['est_id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['est_date']));

            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/cat_estimates.php?ModifyCEst=" . $myrow['est_id'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();
        }

        end_noti_table(2);
    }


    $cat_est_rej_count = 0;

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

    if ($cat_est_rej_count && $_SESSION['wa_current_user']->can_access('SA_CAT_ESTMVIEW')) {
        display_noti_heading(_('Item Wise Rejected Budgets(' . $cat_est_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Budgets'), _('Budgets Rejected On'), '');

        table_header($th);
        $sql = "SELECT  est.est_id, est.rejected_on,prj.project_name FROM " . TB_PREF . "project_cat_estimates est," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0 AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY est.rejected_on,est.est_id DESC ";
        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Estimate #' . $myrow['est_id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['rejected_on']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/cat_estimates.php?ModifyCEst=" . $myrow['est_id'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();

        }
        end_noti_table(2);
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

    if ($bcr_count && $_SESSION['wa_current_user']->can_access('SA_BCR_VIEW')) {
        display_noti_heading(_('Budget Change Request  Approvals (' . $bcr_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Budget Change Request Request '), _('Date'), '');

        table_header($th);
        $sql = "SELECT  mr.request_id, mr.date_,prj.project_name ,mr.bcr_type FROM " . TB_PREF . "project_budget_change_requests mr," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE mr.project_id = prj.project_id AND mr.status IN (" . implode(',', $bcr_status) . ") and approved=0 ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY mr.date_,mr.status DESC";


        $result = db_query($sql);

        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Budget Change Request #' . $myrow['request_id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['date_']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/budget_change_request.php?ModifyBCR=" . $myrow['request_id'] . "&Cat=" . $myrow['bcr_type'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();
        }

        end_noti_table(2);
    }

    $bcr_rej_count = 0;
    $sql = "select count(*) from " . TB_PREF . "project_budget_change_requests e ";
    if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
        $sql .= " , " . TB_PREF . "projects as prj," . TB_PREF . "project_users pu";
    $sql .= " where rejected_by>0 AND
         user=" . db_escape($_SESSION['wa_current_user']->user);
    if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
        $sql .= " AND pu.project_id=prj.project_id AND e.project_id=prj.project_id
        AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
    $result = db_query($sql, "could not get item issue details");
    if (db_num_rows($result)) {
        $bcr_rej_count += db_fetch($result)[0];
    }

    if ($bcr_rej_count && $_SESSION['wa_current_user']->can_access('SA_BCR_VIEW')) {
        display_noti_heading(_('Budget Change Request Rejections(' . $bcr_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Budget Change Request'), _('Budget Change Request Rejected On'), '');

        table_header($th);
        $sql = "SELECT  est.request_id, est.rejected_on,est.bcr_type,prj.project_name FROM " . TB_PREF . "project_budget_change_requests est," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0 AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY est.rejected_on,est.request_id DESC";

        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Budget Change Request #' . $myrow['request_id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['rejected_on']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/budget_change_request.php?ModifyBCR=" . $myrow['request_id'] . "&Cat=" . $myrow['bcr_type'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();

        }
        end_noti_table(2);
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

    if ($cat_bcr_count && $_SESSION['wa_current_user']->can_access('SA_BCR_CAT_VIEW')) {
        display_noti_heading(_('Category Wise Budget Change Request  Approvals (' . $cat_bcr_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Category wise BCR '), _('Date'), '');

        table_header($th);
        $sql = "SELECT  mr.request_id, mr.date_,prj.project_name ,mr.bcr_type FROM " . TB_PREF . "project_category_bcr mr," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE mr.project_id = prj.project_id AND mr.status IN (" . implode(',', $cat_bcr_status) . ") and approved=0 ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY mr.date_,mr.status DESC ";

        $result = db_query($sql);

        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Category wise BCR #' . $myrow['request_id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['date_']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/category_budget_change_request.php?ModifyCatBCR=" . $myrow['request_id'] . "&Cat=" . $myrow['bcr_type'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();
        }

        end_noti_table(2);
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
    $result = db_query($sql, "could not get item issue details");
    if (db_num_rows($result)) {
        $cat_bcr_rej_count += db_fetch($result)[0];
    }

    if ($cat_bcr_rej_count && $_SESSION['wa_current_user']->can_access('SA_BCR_CAT_VIEW')) {
        display_noti_heading(_('Category wise BCR Rejections(' . $cat_bcr_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Category wise BCR'), _('Budget Change Request Rejected On'), '');

        table_header($th);
        $sql = "SELECT  est.request_id, est.rejected_on,est.bcr_type,prj.project_name FROM " . TB_PREF . "project_category_bcr est," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0 AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY est.rejected_on,est.request_id DESC ";

        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Category wise BCR #' . $myrow['request_id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['rejected_on']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/category_budget_change_request.php?ModifyCatBCR=" . $myrow['request_id'] . "&Cat=" . $myrow['bcr_type'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();

        }
        end_noti_table(2);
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

    if ($com_count && $_SESSION['wa_current_user']->can_access('SA_COMPARISON_VIEW')) {
        display_noti_heading(_('Item Comparison  Approvals (' . $com_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Item Comparison '), _('Item'), '');

        table_header($th);

        $sql = "SELECT  mr.cmp_id, CONCAT(sm.stock_id,'-',sm.description) AS item,prj.project_name  FROM " . TB_PREF . "item_comparison mr," . TB_PREF . "projects prj," . TB_PREF . "stock_master sm ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE mr.project_id = prj.project_id AND sm.stock_id=mr.stock_id AND mr.status IN (" . implode(',', $com_status) . ") and approved=0 ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY mr.status DESC ";

        $result = db_query($sql);

        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Item Comparison #' . $myrow['cmp_id'] . $myrow['project_name']);
            label_cell($myrow['item']);
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/comparison.php?ModifyCMP=" . $myrow['cmp_id'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();
        }

        end_noti_table(2);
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

    if ($cmp_rej_count && $_SESSION['wa_current_user']->can_access('SA_COMPARISON_VIEW')) {
        display_noti_heading(_('Item Comparison Rejections (' . $cmp_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Item Comparison'), _('Comparison Rejected On'), '');

        table_header($th);
        $sql = "SELECT  est.cmp_id, est.rejected_on,prj.project_name FROM " . TB_PREF . "item_comparison est," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0 AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
                 AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY est.rejected_on,est.cmp_id DESC ";

        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Item Comparison #' . $myrow['cmp_id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['rejected_on']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/comparison.php?ModifyCMP=" . $myrow['cmp_id'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();

        }
        end_noti_table(2);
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

    if ($mr_count && $_SESSION['wa_current_user']->can_access('SA_MRVIEW')) {
        display_noti_heading(_('Material Request  Approvals (' . $mr_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Material Request '), _('Date'), '');

        table_header($th);

        $sql = "SELECT  mr.request_id, mr.date_,prj.project_name ,mr.mr_type FROM " . TB_PREF . "project_material_requests mr," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE mr.project_id = prj.project_id AND mr.status IN (" . implode(',', $mr_status) . ") and approved=0 ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY mr.date_,mr.status DESC ";

        $result = db_query($sql);

        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Material Request #' . $myrow['request_id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['date_']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/material_request.php?ModifyMR=" . $myrow['request_id'] . "&Cat=" . $myrow['mr_type'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();
        }

        end_noti_table(2);
    }


    $mr_rej_count = 0;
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

    if ($mr_rej_count && $_SESSION['wa_current_user']->can_access('SA_MRVIEW')) {
        display_noti_heading(_('Material Request Rejections(' . $mr_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Material Request'), _('Material Request Rejected On'), '');

        table_header($th);
        $sql = "SELECT  mr.request_id, mr.rejected_on,mr.mr_type,prj.project_name FROM " . TB_PREF . "project_material_requests mr," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE mr.project_id = prj.project_id AND mr.rejected_by>0 AND mr.user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
                 AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY mr.rejected_on,mr.request_id DESC ";
        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Material Request #' . $myrow['request_id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['rejected_on']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/material_request.php?ModifyMR=" . $myrow['request_id'] . "&Cat=" . $myrow['mr_type'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();

        }
        end_noti_table(2);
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

    if ($item_is_count && $_SESSION['wa_current_user']->can_access('SA_TRVIEW')) {
        display_noti_heading(_('Item Issue Approvals (' . $item_is_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Item Issue '), _('Date'), '');

        table_header($th);

        $sql = "SELECT  est.id, est.tran_date,prj.project_name FROM " . TB_PREF . "project_item_adjustment est," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE est.project_id = prj.project_id AND est.status IN (" . implode(',', $item_is_status) . ") and approved=0 ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY est.tran_date,est.status DESC";

        $result = db_query($sql);

        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Item Issue #' . $myrow['id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['tran_date']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/project_stock_adjustments.php?ModifyIssue=" . $myrow['id'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();
        }

        end_noti_table(2);
    }

    $item_is_rej_count = 0;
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

    if ($item_is_rej_count && $_SESSION['wa_current_user']->can_access('SA_TRVIEW')) {
        display_noti_heading(_('Item Issue Rejections(' . $item_is_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Item Issue '), _('Item Issue Rejected On'), '');

        table_header($th);
        $sql = "SELECT  est.id, est.rejected_on,prj.project_name FROM " . TB_PREF . "project_item_adjustment est," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE est.project_id = prj.project_id AND est.rejected_by>0 AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
                 AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY est.rejected_on,est.adj_no DESC ";
        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Item Issue #' . $myrow['id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['rejected_on']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/project_stock_adjustments.php?ModifyIssue=" . $myrow['id'] . "'
            >Edit</a>";
            echo "</td>";

            end_row();

        }
        end_noti_table(2);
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

    if ($po_count && $_SESSION['wa_current_user']->can_access('SA_SUPPTRANSVIEW')) {
        display_noti_heading(_('Purchase Order Approvals (' . $po_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Supplier '), _('Project'), _('Total '), '');

        table_header($th);

        $sql = "SELECT  ppo.order_no, s.supp_name, po.total,prj.project_name FROM " . TB_PREF . "project_purch_orders ppo, " . TB_PREF . "projects as prj,
            " . TB_PREF . "purch_orders po," . TB_PREF . "suppliers s ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " ," . TB_PREF . "project_users pu";
        $sql .= " WHERE ppo.order_no = po.order_no AND  s.supplier_id = po.supplier_id AND ppo.project_id=prj.project_id
            AND ppo.status IN (" . implode(',', $po_status) . ") and approved=0 ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY po.ord_date,ppo.status DESC ";
        $result = db_query($sql);

        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell($myrow['supp_name']);
            label_cell($myrow['project_name']);
            label_cell(price_format($myrow['total']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/purchase_order.php?ModifyOrderNumber=" . $myrow['order_no'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();
        }

        end_noti_table(2);
    }

    $po_rej_count = 0;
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

    if ($po_rej_count && $_SESSION['wa_current_user']->can_access('SA_SUPPTRANSVIEW')) {
        display_noti_heading(_('Purchase Order Rejections(' . $po_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Supplier '), _('Project'), _(' Rejected On'), '');

        table_header($th);
        $sql = "SELECT  ppo.order_no, s.supp_name, po.total,po.rejected_on,prj.project_name  FROM " . TB_PREF . "project_purch_orders ppo,
    " . TB_PREF . "purch_orders po," . TB_PREF . "suppliers s," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE ppo.order_no = po.order_no AND
     ppo.project_id=prj.project_id AND s.supplier_id = po.supplier_id AND ppo.rejected_by>0 AND ppo.user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
                AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY ppo.rejected_on,ppo.order_no  DESC ";
        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell($myrow['supp_name']);
            label_cell($myrow['project_name']);
            label_cell(sql2date($myrow['rejected_on']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/purchase_order.php?ModifyOrderNumber=" . $myrow['order_no'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();

        }
        end_noti_table(2);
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


    if ($tr_count && $_SESSION['wa_current_user']->can_access('SA_TRVIEW')) {
        display_noti_heading(_('Material Transfer Approvals (' . $tr_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Transfer Request '), _('Date '), '');

        table_header($th);
        $sql = "SELECT  tr.id, tr.tran_date,prj.project_name FROM " . TB_PREF . "project_transfer tr," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE tr.project_id = prj.project_id AND tr.status IN (" . implode(',', $tr_status) . ") and approved=0 ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY tr.tran_date,tr.status DESC ";

        $result = db_query($sql);

        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Transfer Request #' . $myrow['id'] . 'for' . $myrow['project_name']);
            label_cell(sql2date($myrow['tran_date']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/project_transfers.php?ModifyTransfer=" . $myrow['id'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();
        }

        end_noti_table(2);
    }


    $tr_rej_count = 0;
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


    if ($tr_rej_count && $_SESSION['wa_current_user']->can_access('SA_TRVIEW')) {
        display_noti_heading(_('Material Transfer Rejections(' . $tr_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Transfer Request'), _('Estimate Rejected On'), '');

        table_header($th);
        $sql = "SELECT  tr.id, tr.rejected_on,prj.project_name FROM " . TB_PREF . "project_transfer tr,
    " . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE tr.project_id = prj.project_id AND tr.rejected_by>0
    AND tr.user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
                AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY tr.rejected_on,tr.id DESC";
        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell('Transfer Request #' . $myrow['id'] . $myrow['project_name']);
            label_cell(sql2date($myrow['rejected_on']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/project_transfers.php?ModifyTransfer=" . $myrow['id'] . "'
            >Edit</a>";
            echo "</td>";

            end_row();

        }
        end_noti_table(2);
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


    if ($ins_count && $_SESSION['wa_current_user']->can_access('SA_DELVIEW')) {
        display_noti_heading(_('Inspections Approvals (' . $ins_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Customer '), _('Project'), _('Total '), '');

        table_header($th);
        $sql = "SELECT  sorder.trans_no, debtor.name,sorder.ov_amount,proj.project_name FROM " . TB_PREF . "project_debtor_trans sorder," . TB_PREF . "debtors_master as debtor, " . TB_PREF . "projects as proj";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " ," . TB_PREF . "project_users pu";
        $sql .= " WHERE debtor.debtor_no = sorder.debtor_no AND sorder.project_id=proj.project_id AND sorder.status IN (" . implode(',', $ins_status) . ")
             AND sorder.type=" . ST_CUSTDELIVERY . " and approved=0 ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=proj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY sorder.tran_date,sorder.status DESC";

        $result = db_query($sql);

        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell($myrow['name']);
            label_cell($myrow['project_name']);
            label_cell(price_format($myrow['ov_amount']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/project_customer_delivery.php?ModifyDelivery=" . $myrow['trans_no'] . "'
            >Edit</a>";
            echo "</td>";

            end_row();
        }

        end_noti_table(2);
    }


    $ins_rej_count = 0;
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

    if ($ins_rej_count && $_SESSION['wa_current_user']->can_access('SA_DELVIEW')) {
        display_noti_heading(_('Inspections Rejections(' . $ins_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Customer '), _('Project'), _(' Rejected On'), '');

        table_header($th);
        $sql = "SELECT  sorder.trans_no, debtor.name,sorder.rejected_on ,prj.project_name FROM " . TB_PREF . "project_debtor_trans sorder,
    " . TB_PREF . "debtors_master as debtor," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE debtor.debtor_no = sorder.debtor_no AND sorder.project_id = prj.project_id AND
    sorder.rejected_by>0 AND sorder.user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
                AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= "ORDER BY sorder.rejected_on,sorder.trans_no   DESC ";
        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell($myrow['name']);
            label_cell($myrow['project_name']);
            label_cell(sql2date($myrow['rejected_on']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/project_customer_delivery.php?ModifyDelivery=" . $myrow['trans_no'] . "'
            >Edit</a>";
            echo "</td>";

            end_row();

        }
        end_noti_table(2);
    }

//ccr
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

    if ($ccr_count && $_SESSION['wa_current_user']->can_access('SA_CCR_VIEW')) {
        display_noti_heading(_('Contract Change Request Approvals (' . $ccr_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Customer '), _('Project'), _('Total '), '');

        table_header($th);


        $sql = "SELECT  mr.contract_no,debtor.name,mr.total, prj.project_name,mr.ord_date,mr.project_id
            FROM " . TB_PREF . "project_contract mr," . TB_PREF . "debtors_master debtor," . TB_PREF . "projects prj";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE debtor.debtor_no = mr.debtor_no AND mr.project_id = prj.project_id
            AND mr.status IN (" . implode(',', $ccr_status) . ") and approved=0 ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY mr.ord_date,mr.status ";

        $result = db_query($sql);

        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell($myrow['name']);
            label_cell($myrow['project_name']);
            label_cell(price_format($myrow['total']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/contract_change_request.php?ModifyCCR=" . $myrow['contract_no'] . "&prj_no=" . $myrow['project_id'] . "'
            >Edit</a>";
            echo "</td>";

            end_row();
        }

        end_noti_table(2);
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

    if ($ccr_rej_count && $_SESSION['wa_current_user']->can_access('SA_CCR_VIEW')) {
        display_noti_heading(_('Contract Change Request Rejections(' . $ccr_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Customer '), _('Project'), _(' Rejected On'), '');

        table_header($th);

        $sql = "SELECT  est.contract_no,debtor.name, prj.project_name,est.project_id, est.rejected_on
        FROM " . TB_PREF . "project_contract est," . TB_PREF . "debtors_master as debtor,
            " . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE debtor.debtor_no = est.debtor_no AND est.project_id = prj.project_id AND est.rejected_by>0
            AND est.user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
                 AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY est.rejected_on,est.contract_no DESC ";
        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell($myrow['name']);
            label_cell($myrow['project_name']);
            label_cell(sql2date($myrow['rejected_on']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/contract_change_request.php?ModifyCCR=" . $myrow['contract_no'] . "&prj_no=" . $myrow['project_id'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();

        }
        end_noti_table(2);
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


    if ($prop_count && $_SESSION['wa_current_user']->can_access('SA_PRPSVIEW')) {
        display_noti_heading(_('Proposal Approvals (' . $prop_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Customer '), _('Project'), _('Total '), '');

        table_header($th);

        $sql = "SELECT  sorder.order_no, debtor.name,sorder.total,proj.project_name FROM " . TB_PREF . "project_sales_orders sorder," . TB_PREF . "debtors_master as debtor, " . TB_PREF . "projects as proj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " ," . TB_PREF . "project_users pu";
        $sql .= " WHERE debtor.debtor_no = sorder.debtor_no AND sorder.project_id=proj.project_id AND sorder.status IN (" . implode(',', $prop_status) . ")
            and trans_type=" . ST_SALESQUOTE . " and approved=0 ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=proj.project_id
            AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY sorder.delivery_date,sorder.status DESC";

        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell($myrow['name']);
            label_cell($myrow['project_name']);
            label_cell(price_format($myrow['total']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/proposals.php?ModifyQuotationNumber=" . $myrow['order_no'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();
        }

        end_noti_table(2);
    }


    $prop_rej_count = 0;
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

    if ($prop_rej_count && $_SESSION['wa_current_user']->can_access('SA_PRPSVIEW')) {
        display_noti_heading(_('Proposal Rejections(' . $prop_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Customer '), _('Project'), _(' Rejected On'), '');

        table_header($th);
        $sql = "SELECT  sorder.order_no, debtor.name,sorder.rejected_on,prj.project_name FROM " . TB_PREF . "project_sales_orders sorder,
    " . TB_PREF . "debtors_master as debtor," . TB_PREF . "projects prj ";
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " , " . TB_PREF . "project_users pu";
        $sql .= " WHERE debtor.debtor_no = sorder.debtor_no AND sorddr.project_id=prj.project_id AND
    sorder.rejected_by>0 AND sorder.user=" . db_escape($_SESSION['wa_current_user']->user);
        if (!$_SESSION["wa_current_user"]->can_access('SA_AC_ALL_PRO'))
            $sql .= " AND pu.project_id=prj.project_id
                AND pu.user_id = " . db_escape($_SESSION["wa_current_user"]->username);
        $sql .= " ORDER BY sorder.rejected_on,sorder.order_no   DESC ";
        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell($myrow['name']);
            label_cell($myrow['project_name']);
            label_cell(sql2date($myrow['rejected_on']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/Projects/manage/proposals.php?ModifyQuotationNumber=" . $myrow['order_no'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();

        }
        end_noti_table(2);
    }


}

function hrm_notifications()
{

    global $path_to_root;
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

    if ($emp_req_count && $_SESSION['wa_current_user']->can_access('SA_EMPL_REQUEST')) {
        display_noti_heading(_('Employee Request Approvals (' . $emp_req_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Employee '), _('Request Type'), _('Requested Date '), '');

        table_header($th);

        $sql = "SELECT  CONCAT(emp.emp_first_name, ' ', emp.emp_last_name) AS name, IF(request_type=0,'Advance Payment','Leave') as mtype,ppo.id,ppo.request_date
            FROM " . TB_PREF . "employee_request_types ppo," . TB_PREF . "employee emp WHERE  emp.emp_id = ppo.emp_id
            AND ppo.status IN (" . implode(',', $emp_req_status) . ")";
        $sql .= " ORDER BY ppo.request_date,ppo.status DESC";

        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell($myrow['name']);
            label_cell($myrow['mtype']);
            label_cell(sql2date($myrow['request_date']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/FrontHrm/manage/employee_requests.php?ModifyLR=" . $myrow['id'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();
        }

        end_noti_table(2);
    }


    $emp_req_rej_count = 0;
    $sql = "select count(*) from " . TB_PREF . "employee_request_types e where rejected_by>0 AND entered_by=" . db_escape($_SESSION['wa_current_user']->user);
    $result = db_query($sql, "could not get prop details");
    if (db_num_rows($result)) {
        $emp_req_rej_count += db_fetch($result)[0];
    }

    if ($emp_req_rej_count && $_SESSION['wa_current_user']->can_access('SA_PRPSVIEW')) {
        display_noti_heading(_('Employee Request Rejections(' . $emp_req_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Employee '), _('Request Type'), _(' Rejected On'), '');

        table_header($th);
        $sql = "SELECT  CONCAT(emp.emp_first_name, ' ', emp.emp_last_name) AS name, IF(request_type=0,'Advance Payment','Leave') as mtype,ppo.id,ppo.rejected_on
            FROM " . TB_PREF . "employee_request_types ppo," . TB_PREF . "employee emp WHERE  emp.emp_id = ppo.emp_id
            AND ppo.rejected_by>0 AND ppo.entered_by=" . db_escape($_SESSION['wa_current_user']->user);
        $sql .= " ORDER BY ppo.rejected_on,ppo.id   DESC ";
        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell($myrow['name']);
            label_cell($myrow['mtype']);
            label_cell(sql2date($myrow['rejected_on']));
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/FrontHrm/manage/employee_requests.php?ModifyLR=" . $myrow['id'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();

        }
        end_noti_table(2);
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


    if ($payment_req_count) {
        display_noti_heading(_('Payment Request Approvals (' . $payment_req_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Bank Account '), _('Requested Date'), _(' Amount'), '');

        table_header($th);
        $sql = "SELECT  bnk.bank_account_name AS name,SUM(trans.pay_amount) as amnt,trans.id,trans.pay_date
                    FROM " . TB_PREF . "employee_trans trans
                    LEFT JOIN " . TB_PREF . "payment_batch_employees ba  ON trans.id= ba.emp_trans_id
                    LEFT JOIN " . TB_PREF . "bank_accounts bnk  ON bnk.id= trans.bank_act
                    WHERE  trans.status IN (" . implode(',', $payment_req_status) . ") and  rejected_by=0";
        $sql .= "  GROUP BY ba.batch_id ORDER BY trans.pay_date,trans.status DESC ";
        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell($myrow['name']);
            label_cell(sql2date($myrow['pay_date']));
            amount_cell($myrow['amnt']);
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/FrontHrm/manage/approve_payment_batch.php?ApproveBatchPayment=" . $myrow['id'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();

        }
        end_noti_table(2);
    }


    $payment_req_rej_count = 0;
    $sql = "select count(DISTINCT ba.batch_id) from " . TB_PREF . "employee_trans e
        LEFT JOIN " . TB_PREF . "payment_batch_employees ba  ON e.id= ba.emp_trans_id
        where rejected_by>0 AND e.user=" . db_escape($_SESSION['wa_current_user']->user);
    $result = db_query($sql, "could not get payment_details");
    if (db_num_rows($result)) {
        $payment_req_rej_count += db_fetch($result)[0];
    }

    if ($payment_req_rej_count) {
        display_noti_heading(_('Payment Request Rejections (' . $payment_req_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Bank Account '), _('Requested Date'), _(' Amount'), '');

        table_header($th);
        $sql = "SELECT  bnk.bank_account_name AS name,SUM(trans.pay_amount) as amnt,trans.id,trans.pay_date
                    FROM " . TB_PREF . "employee_trans trans
                    LEFT JOIN " . TB_PREF . "payment_batch_employees ba  ON trans.id= ba.emp_trans_id
                    LEFT JOIN " . TB_PREF . "bank_accounts bnk  ON bnk.id= trans.bank_act
                    WHERE   trans.rejected_by>0 AND trans.user=" . db_escape($_SESSION['wa_current_user']->user);
        $sql .= "  GROUP BY ba.batch_id ORDER BY trans.rejected_on,trans.pay_date  DESC  ";
        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell($myrow['name']);
            label_cell(sql2date($myrow['pay_date']));
            amount_cell($myrow['amnt']);
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/FrontHrm/manage/approve_payment_batch.php?ApproveBatchPayment=" . $myrow['id'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();

        }
        end_noti_table(2);
    }
}

function mr_notifications()
{
    global $path_to_root;

    $user_id = $_SESSION['wa_current_user']->user;
    $role_id = $_SESSION['wa_current_user']->access;

    // Check if current role can approve MRs
    $can_approve = false;
    $sql = "SELECT COUNT(*) FROM " . TB_PREF . "approval_rules
            WHERE role_id = " . db_escape($role_id) . " AND trans_type = 106";
    $result = db_query($sql, "could not check MR approval rules");
    if (db_num_rows($result) && (int)db_fetch($result)[0] > 0)
        $can_approve = true;

    // Pending approvals
    if ($can_approve) {
        $sql = "SELECT COUNT(*) FROM " . TB_PREF . "material_request WHERE status = 1";
        $result = db_query($sql);
        $pending_count = db_num_rows($result) ? (int)db_fetch($result)[0] : 0;

        if ($pending_count) {
            display_noti_heading(_('Material Request Approvals (' . $pending_count . ')'));
            start_noti_table(TABLESTYLE2, 'width="80%"');
            $th = array(_('Reference'), _('To Location'), _('Requested By'), _('Date'), _('Priority'), '');
            table_header($th);

            $sql = "SELECT mr.request_id, mr.reference, mr.request_date, mr.priority,
                    lt.location_name as to_loc_name, u.real_name as requested_by_name
                    FROM " . TB_PREF . "material_request mr
                    LEFT JOIN " . TB_PREF . "locations lt ON mr.to_loc = lt.loc_code
                    LEFT JOIN " . TB_PREF . "users u ON mr.requested_by = u.id
                    WHERE mr.status = 1
                    ORDER BY mr.priority DESC, mr.request_date ASC";
            $result = db_query($sql);
            while ($row = db_fetch($result)) {
                $pri_label = $row['priority'] == 3 ? _('Critical') : ($row['priority'] == 2 ? _('Urgent') : _('Normal'));
                $pri_color = $row['priority'] == 3 ? 'color:#dc3545;font-weight:bold' : ($row['priority'] == 2 ? 'color:#fd7e14;font-weight:bold' : '');
                start_row();
                label_cell($row['reference']);
                label_cell($row['to_loc_name']);
                label_cell($row['requested_by_name']);
                label_cell(sql2date($row['request_date']));
                echo "<td><span style='" . $pri_color . "'>" . $pri_label . "</span></td>";
                echo "<td><a class='btn btn-sm btn-primary glow' href='"
                    . $path_to_root . "/purchasing/inquiry/material_request_inquiry.php'>View</a></td>";
                end_row();
            }
            end_noti_table(2);
        }
    }

    // Rejections for current user
    $sql = "SELECT COUNT(*) FROM " . TB_PREF . "material_request
            WHERE status = 6 AND requested_by = " . db_escape($user_id);
    $result = db_query($sql);
    $rej_count = db_num_rows($result) ? (int)db_fetch($result)[0] : 0;

    if ($rej_count) {
        display_noti_heading(_('Material Request Rejections (' . $rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Reference'), _('To Location'), _('Date'), _('Reason'), '');
        table_header($th);

        $sql = "SELECT mr.request_id, mr.reference, mr.request_date, mr.rejection_reason,
                lt.location_name as to_loc_name
                FROM " . TB_PREF . "material_request mr
                LEFT JOIN " . TB_PREF . "locations lt ON mr.to_loc = lt.loc_code
                WHERE mr.status = 6 AND mr.requested_by = " . db_escape($user_id) . "
                ORDER BY mr.rejected_date DESC";
        $result = db_query($sql);
        while ($row = db_fetch($result)) {
            start_row();
            label_cell($row['reference']);
            label_cell($row['to_loc_name']);
            label_cell(sql2date($row['request_date']));
            label_cell(htmlspecialchars(substr($row['rejection_reason'] ?? '', 0, 80)));
            echo "<td><a class='btn btn-sm btn-warning glow' href='"
                . $path_to_root . "/purchasing/inquiry/material_request_inquiry.php'>Resubmit</a></td>";
            end_row();
        }
        end_noti_table(2);
    }
}

function petty_cash_notifications()
{
    global $path_to_root;

    $user_id = $_SESSION['wa_current_user']->user;
    $role_id = $_SESSION['wa_current_user']->access;

    // Check if current role can approve Petty Cash Expenses using approval_rules table
    // ST_PETTYCASH_EXPENSE = 108
    $can_approve = false;
    $sql = "SELECT COUNT(*) FROM " . TB_PREF . "approval_rules
            WHERE role_id = " . db_escape($role_id) . " AND trans_type = 108";
    $result = db_query($sql, "could not check Petty Cash approval rules");
    if (db_num_rows($result) && (int)db_fetch($result)[0] > 0)
        $can_approve = true;

    // Pending approvals for approvers
    if ($can_approve) {
        $sql = "SELECT COUNT(*) FROM " . TB_PREF . "petty_cash_expense WHERE status = 1";
        $result = db_query($sql);
        $pending_count = db_num_rows($result) ? (int)db_fetch($result)[0] : 0;

        if ($pending_count) {
            display_noti_heading(_('Petty Cash Expense Approvals (' . $pending_count . ')'));
            start_noti_table(TABLESTYLE2, 'width="80%"');
            $th = array(_('Reference'), _('Branch'), _('Entered By'), _('Date'), _('Amount'), '');
            table_header($th);

            $sql = "SELECT pce.expense_id, pce.reference, pce.expense_date,
                    pce.total_amount, pce.total_tax,
                    l.location_name, u.real_name as entered_by_name
                    FROM " . TB_PREF . "petty_cash_expense pce
                    LEFT JOIN " . TB_PREF . "locations l ON pce.loc_code = l.loc_code
                    LEFT JOIN " . TB_PREF . "users u ON pce.entered_by = u.id
                    WHERE pce.status = 1
                    ORDER BY pce.expense_date ASC, pce.expense_id ASC";
            $result = db_query($sql);
            while ($row = db_fetch($result)) {
                $total = $row['total_amount'] + $row['total_tax'];
                start_row();
                label_cell($row['reference']);
                label_cell($row['location_name']);
                label_cell($row['entered_by_name']);
                label_cell(sql2date($row['expense_date']));
                amount_cell($total);
                echo "<td><a class='btn btn-sm btn-primary glow' href='"
                    . $path_to_root . "/gl/pettycash/inquiry/pc_approval_inquiry.php?expense_id=" . $row['expense_id'] . "'>Review</a></td>";
                end_row();
            }
            end_noti_table(2);
        }
    }

    // Rejections for current user (expenses they entered that were rejected)
    $sql = "SELECT COUNT(*) FROM " . TB_PREF . "petty_cash_expense
            WHERE status = 3 AND entered_by = " . db_escape($user_id);
    $result = db_query($sql);
    $rej_count = db_num_rows($result) ? (int)db_fetch($result)[0] : 0;

    if ($rej_count) {
        display_noti_heading(_('Petty Cash Expense Rejections (' . $rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Reference'), _('Branch'), _('Date'), _('Reason'), '');
        table_header($th);

        $sql = "SELECT pce.expense_id, pce.reference, pce.expense_date, pce.rejection_reason,
                l.location_name
                FROM " . TB_PREF . "petty_cash_expense pce
                LEFT JOIN " . TB_PREF . "locations l ON pce.loc_code = l.loc_code
                WHERE pce.status = 3 AND pce.entered_by = " . db_escape($user_id) . "
                ORDER BY pce.rejected_date DESC";
        $result = db_query($sql);
        while ($row = db_fetch($result)) {
            start_row();
            label_cell($row['reference']);
            label_cell($row['location_name']);
            label_cell(sql2date($row['expense_date']));
            label_cell(htmlspecialchars(substr($row['rejection_reason'] ?? '', 0, 80)));
            echo "<td><a class='btn btn-sm btn-warning glow' href='"
                . $path_to_root . "/gl/pettycash/pc_expense_entry.php?expense_id=" . $row['expense_id'] . "'>Edit</a></td>";
            end_row();
        }
        end_noti_table(2);
    }

    // Voided expenses for current user (expenses they entered that were voided)
    $sql = "SELECT COUNT(*) FROM " . TB_PREF . "petty_cash_expense
            WHERE status = 4 AND entered_by = " . db_escape($user_id);
    $result = db_query($sql);
    $void_count = db_num_rows($result) ? (int)db_fetch($result)[0] : 0;

    if ($void_count) {
        display_noti_heading(_('Petty Cash Expense Voided (' . $void_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Reference'), _('Branch'), _('Date'), _('Reason'), '');
        table_header($th);

        $sql = "SELECT pce.expense_id, pce.reference, pce.expense_date, pce.rejection_reason,
                l.location_name
                FROM " . TB_PREF . "petty_cash_expense pce
                LEFT JOIN " . TB_PREF . "locations l ON pce.loc_code = l.loc_code
                WHERE pce.status = 4 AND pce.entered_by = " . db_escape($user_id) . "
                ORDER BY pce.rejected_date DESC";
        $result = db_query($sql);
        while ($row = db_fetch($result)) {
            start_row();
            label_cell($row['reference']);
            label_cell($row['location_name']);
            label_cell(sql2date($row['expense_date']));
            label_cell(htmlspecialchars(substr($row['rejection_reason'] ?? '', 0, 80)));
            $view_url = $path_to_root . "/gl/pettycash/view/view_expense.php?expense_id=" . $row['expense_id'] . "&popup=1";
            echo "<td><a class='btn btn-sm btn-secondary glow' target='_blank' href='" . $view_url . "' onclick=\"javascript:openWindow(this.href,this.target); return false;\">View</a></td>";
            end_row();
        }
        end_noti_table(2);
    }
}

function po_notifications()
{

    global $path_to_root;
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

    if ($po_count && $_SESSION['wa_current_user']->can_access('SA_SUPPTRANSVIEW')) {
        display_noti_heading(_('Purchase Order Approvals (' . $po_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Supplier '), _('Date'), _('Total'), '');

        table_header($th);

        $sql = $sql = "SELECT  po.order_no, s.supp_name,po.ord_date, po.total FROM " . TB_PREF . "purch_orders po,
            " . TB_PREF . "suppliers s  WHERE  s.supplier_id = po.supplier_id
                    AND created_on AND po.status IN (" . implode(',', $po_status) . ")";
        $sql .= " ORDER BY po.ord_date,po.status DESC";


        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell($myrow['supp_name']);
            label_cell(sql2date($myrow['ord_date']));
            amount_cell($myrow['total']);
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/po_approval/po_entry_items.php?ModifyOrderNumber=" . $myrow['order_no'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();
        }

        end_noti_table(2);
    }


    if ($po_rej_count && $_SESSION['wa_current_user']->can_access('SA_SUPPTRANSVIEW')) {
        display_noti_heading(_('Purchase Order Rejections(' . $po_rej_count . ')'));
        start_noti_table(TABLESTYLE2, 'width="80%"');
        $th = array(_('Supplier '), _('Date'), _('Total'), '');

        table_header($th);
        $sql = "SELECT po.order_no, s.supp_name, po.ord_date,po.total FROM " . TB_PREF . "purch_orders po,
            " . TB_PREF . "suppliers s  WHERE  s.supplier_id = po.supplier_id
                    AND po.rejected_by>0 AND po.created_by=" . db_escape($_SESSION['wa_current_user']->user);
        $sql .= " ORDER BY po.rejected_on,po.ord_date  DESC";
        $result = db_query($sql);
        while ($myrow = db_fetch($result)) {
            start_row();
            label_cell($myrow['supp_name']);
            label_cell(sql2date($myrow['ord_date']));
            amount_cell($myrow['total']);
            echo "<td>";
            echo "<a  class='btn btn-sm btn-primary glow' href='" . $path_to_root . "/modules/po_approval/po_entry_items.php?ModifyOrderNumber=" . $myrow['order_no'] . "'
            >Edit</a>";
            echo "</td>";
            end_row();

        }
        end_noti_table(2);
    }

}

$id = find_submit('Edit_est');
if ($id != -1)
    if (isset($_POST['Edit_est' . $id]))


        start_form();

start_outer_table(TABLESTYLE_NOBORDER, 'width="100%"');


if (check_module('Projects'))
    project_notifications();
if (check_module('FrontHrm'))
    hrm_notifications();
if (check_module('po_approval'))
    po_notifications();
mr_notifications();
petty_cash_notifications();

end_outer_table();
end_form();
end_page();
