<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
function get_wo_requirements($woid)
{
    $sql = "SELECT req.*, item.description, item.mb_flag, loc.location_name, 
			center.name AS WorkCentreDescription,
			item.material_cost as ComponentCost,
			item.inventory_account,
			item.cogs_account
		FROM (" . TB_PREF . "wo_requirements req,"
        . TB_PREF . "locations loc,"
        . TB_PREF . "workcentres center)
			INNER JOIN " . TB_PREF . "stock_master item ON req.stock_id=item.stock_id 
		WHERE workorder_id=" . db_escape($woid) . "
		AND loc.loc_code = req.loc_code
		AND center.id=workcentre";

    return db_query($sql, "The work order requirements could not be retrieved");
}

function get_requirements_costs($woid)
{
    $sql = "SELECT SUM(units_req*unit_cost) cost
		FROM " . TB_PREF . "wo_requirements
		WHERE workorder_id=" . db_escape($woid);

    $result = db_query($sql, "The work order requirements costs could not be retrieved");
    $costs = db_fetch($result);

    return $costs['cost'] ? $costs['cost'] : 0;
}

//--------------------------------------------------------------------------------------

function create_wo_requirements($woid, $stock_id,$draw_loc_code=ALL_TEXT,$type=WO_ASSEMBLY)
{
    if($type == WO_SEMI_ASSEMBLY && isset($_SESSION['workorder']['boms']) && count($_SESSION['workorder']['boms']) > 0){
        foreach ($_SESSION['workorder']['boms'] as $bom){
            $sql = "INSERT INTO " . TB_PREF . "wo_requirements (workorder_id, stock_id, workcentre, units_req, loc_code)
		            VALUES( " . db_escape($woid) . ", " . db_escape($bom['component']) . ", " . db_escape($bom['workcenter']) . ",
		             " . db_escape($bom['quantity']) . ", " . db_escape($bom['loc_code']) . ")";
            db_query($sql, "The work order requirements could not be added");
        }
    }else{
        if($draw_loc_code != ALL_TEXT ){
            $sql = "INSERT INTO " . TB_PREF . "wo_requirements (workorder_id, stock_id, workcentre, units_req, loc_code)
		SELECT " . db_escape($woid) . ", component, workcentre_added, quantity, " . db_escape($draw_loc_code) . "
		FROM " . TB_PREF . "bom WHERE parent=" . db_escape($stock_id);
        }else{
            $sql = "INSERT INTO " . TB_PREF . "wo_requirements (workorder_id, stock_id, workcentre, units_req, loc_code)
		SELECT " . db_escape($woid) . ", component, workcentre_added, quantity, loc_code
		FROM " . TB_PREF . "bom WHERE parent=" . db_escape($stock_id);
        }
        db_query($sql, "The work order requirements could not be added");
    }

}

//--------------------------------------------------------------------------------------

function delete_wo_requirements($woid)
{
    $sql = "DELETE FROM " . TB_PREF . "wo_requirements WHERE workorder_id=" . db_escape($woid);
    db_query($sql, "The work order requirements could not be deleted");
}


//--------------------------------------------------------------------------------------
/*
	Update total component units issued and average component cost
*/
function update_wo_requirement_issued($id, $quantity, $cost)
{
    $sql = "UPDATE " . TB_PREF . "wo_requirements SET 
				unit_cost = (units_issued*unit_cost+" . $quantity * $cost . ")/(units_issued+" . $quantity . "),
				units_issued = units_issued + " . db_escape($quantity) . "
			WHERE id = " . db_escape($id);

    db_query($sql, "The work requirements issued quantity couldn't be updated");
}

//--------------------------------------------------------------------------------------

function void_wo_requirements($woid)
{
    $sql = "UPDATE " . TB_PREF . "wo_requirements SET units_issued = 0
		WHERE workorder_id = " . db_escape($woid);

    db_query($sql, "The work requirements issued quantity couldn't be voided");
}

