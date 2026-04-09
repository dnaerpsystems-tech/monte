<?php
/**********************************************************************
 * Copyright (C) Monterose ERP System
 ***********************************************************************/


function add_approval_locations($role_id, $loc_codes)
{
    delete_approval_location_with_role($role_id);
    foreach ($loc_codes as $loc_code) {
        if (!$loc_code) continue;
        $sql = "INSERT INTO " . TB_PREF . "approval_loc_setup (role_id, loc_code)
				VALUES (" . db_escape($role_id) . ", " . db_escape($loc_code) . ")";

        db_query($sql, "could not add locations for user");
    }
}

//--------------------------------------------------------------------------------------

function update_approval_locations($id, $role_id, $loc_codes)
{
    delete_approval_location_with_role($role_id);
    add_approval_locations($role_id, $loc_codes);
}

//--------------------------------------------------------------------------------------

function delete_approval_location_with_role($role_id)
{
    $sql = "DELETE FROM " . TB_PREF . "approval_loc_setup WHERE role_id =" . db_escape($role_id);
    db_query($sql, "could not delete a locations");
}

//--------------------------------------------------------------------------------------

function delete_approval_locations($selected_id)
{
    $sql = "DELETE FROM " . TB_PREF . "approval_loc_setup WHERE id =" . db_escape($selected_id);
    db_query($sql, "could not delete a locations");
}

//--------------------------------------------------------------------------------------

function get_approval_locations_all()
{
    $sql = "SELECT * FROM " . TB_PREF . "approval_loc_setup";
    return db_query($sql, "could not get location");
}

//--------------------------------------------------------------------------------------

function get_approval_locations($selected_id)
{
    $sql = "SELECT * FROM " . TB_PREF . "approval_loc_setup WHERE id=" . db_escape($selected_id);

    $result = db_query($sql, "could not get location");

    return db_fetch($result);
}

//--------------------------------------------------------------------------------------

function get_approval_locations_with_role($role_id)
{
    $sql = "SELECT loc_code FROM " . TB_PREF . "approval_loc_setup
            WHERE role_id = " . db_escape($role_id);

    $result = db_query($sql, "could not get location codes for the role");

    $loc_codes = array();

    while ($row = db_fetch_assoc($result)) {
        $loc_codes[] = $row['loc_code'];
    }

    return $loc_codes;
}

//--------------------------------------------------------------------------------------

function get_approval_locations_for_role($role_id)
{
    $sql = "SELECT loc_code FROM " . TB_PREF . "approval_loc_setup
            WHERE role_id = " . db_escape($role_id);
    $result = db_query($sql, "could not get location codes for the role");

    $row = db_fetch_row($result);
    return $row[0];
}
