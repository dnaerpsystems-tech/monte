<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
include_once($path_to_root . "/includes/db/inventory_db.inc");


function is_manufactured($mb_flag)
{
    return ($mb_flag == 'M');
}

function is_sales_kit($mb_flag)
{
    return ($mb_flag == 'S');
}

function is_purchased($mb_flag)
{
    return ($mb_flag == 'B');
}

function is_service($mb_flag)
{
    return ($mb_flag == 'D');
}

function is_fixed_asset($mb_flag)
{
    return ($mb_flag == 'F');
}

function has_stock_holding($mb_flag)
{
    return is_purchased($mb_flag) || is_manufactured($mb_flag);
}
