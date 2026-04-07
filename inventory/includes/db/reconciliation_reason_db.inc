<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
function write_reconciliation_reason($selected, $code, $description)
{
    if ($selected != '')
        $sql = "UPDATE " . TB_PREF . "reconciliation_reason SET
	 	code = " . db_escape($code) . ",
	 	name = " . db_escape($description) . "
	 
        	WHERE code = " . db_escape($selected);
    else
        $sql = "INSERT INTO " . TB_PREF . "reconciliation_reason
			(code, name) VALUES( " . db_escape($code) . ",
	  		" . db_escape($description) . ")";

    db_query($sql, "an item unit could not be updated");
}

function delete_reconciliation_reason($id)
{
    $sql = "DELETE FROM " . TB_PREF . "reconciliation_reason WHERE code=" . db_escape($id);

    db_query($sql, "an unit of measure could not be deleted");
}

function get_reconciliation_reason_by_id($id)
{
    $sql = "SELECT * FROM " . TB_PREF . "reconciliation_reason WHERE code=" . db_escape($id);

    $result = db_query($sql, "an unit of measure could not be retrieved");

    return db_fetch($result);
}



function get_all_reconciliation_reason($all = false)
{
    $sql = "SELECT * FROM " . TB_PREF . "reconciliation_reason";
    if (!$all) $sql .= " WHERE !inactive";
    $sql .= " ORDER BY name";
    return db_query($sql, "could not get stock categories");
}

