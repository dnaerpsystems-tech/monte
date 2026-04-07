<?php
/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/

function add_item_tag($type, $name, $description)
{
    $sql = "INSERT INTO " . TB_PREF . "item_tags_master (type, name, description)
		VALUES (" . db_escape($type) . ", " . db_escape($name) . ", " . db_escape($description) . ")";

    return db_query($sql);
}

//--------------------------------------------------------------------------------------

function update_item_tag($id, $name, $description, $type = null)
{
    $sql = "UPDATE " . TB_PREF . "item_tags_master SET name=" . db_escape($name) . ", 
                                       description=" . db_escape($description);
    if ($type != null)
        $sql .= ", type=" . db_escape($type);

    $sql .= " WHERE id = " . db_escape($id);

    return db_query($sql);
}

//--------------------------------------------------------------------------------------

function get_item_tags($type, $all = false)
{
    $sql = "SELECT * FROM " . TB_PREF . "item_tags_master WHERE type=" . db_escape($type);

    if (!$all) $sql .= " AND !inactive";

    $sql .= " ORDER BY name";

    return db_query($sql, "could not get item tags");
}

//--------------------------------------------------------------------------------------

function get_item_tag($id)
{
    $sql = "SELECT * FROM " . TB_PREF . "item_tags_master WHERE id = " . db_escape($id);

    $result = db_query($sql, "could not get item tags ");

    return db_fetch($result);
}

//--------------------------------------------------------------------------------------

function get_item_tag_type($id)
{
    $sql = "SELECT type FROM " . TB_PREF . "item_tags_master WHERE id = " . db_escape($id);

    $result = db_query($sql, "could not get item tag type");

    $row = db_fetch_row($result);
    return $row[0];
}

//--------------------------------------------------------------------------------------

function get_item_tag_name($id)
{
    $sql = "SELECT name FROM " . TB_PREF . "item_tags_master WHERE id = " . db_escape($id);

    $result = db_query($sql, "could not get item tag name");

    $row = db_fetch_row($result);
    return $row ? $row[0] : '';
}

//----------------------------------------------------------------------------------------------------
function get_item_tag_names($tags)
{
    $str = "";
    if ($tags == -1)
        return $str;
    foreach ($tags as $id) {
        $tag = get_item_tag_name($id);
        if ($str == "")
            $str .= $tag;
        else
            $str .= ", " . $tag;
    }
    return $str;
}

//--------------------------------------------------------------------------------------

function get_item_tag_description($id)
{
    $sql = "SELECT description FROM " . TB_PREF . "item_tags_master WHERE id = " . db_escape($id);

    $result = db_query($sql, "could not get tag description");

    $row = db_fetch_row($result);
    return $row[0];
}

//--------------------------------------------------------------------------------------

function delete_item_tag($id)
{
    $sql = "DELETE FROM " . TB_PREF . "item_tags_master WHERE id = " . db_escape($id);

    db_query($sql, "could not delete item tag");
}

//--------------------------------------------------------------------------------------

function add_item_tag_associations($item_code, $tagids)
{
    foreach ($tagids as $tagid) {
        if (!$tagid) continue;
        $sql = "INSERT INTO " . TB_PREF . "item_tags (item_code, tag_id)
			VALUES (" . db_escape($item_code) . ", " . db_escape($tagid) . ")";

        db_query($sql, "could not add tags for items");
    }
}

//--------------------------------------------------------------------------------------

function update_item_tag_associations($type, $item_code, $tagids)
{
    // Delete the old associations
    delete_item_tag_associations($type, $item_code, false);
    // Add the new associations
    add_item_tag_associations($item_code, $tagids);
}

//--------------------------------------------------------------------------------------

function delete_item_tag_associations($type, $item_code, $all = false)
{

    $sql = "SELECT * FROM " . TB_PREF . "item_tags ta 
			INNER JOIN " . TB_PREF . "item_tags_master tags ON tags.id = ta.tag_id 
			WHERE tags.type = " . db_escape($type) . " AND ta.item_code = " . db_escape($item_code);
    if (!$all)
        $sql .= " AND tags.inactive = 0";
    $result = db_query($sql, "could not select tag associations of items");

    while ($ta = db_fetch($result)) {
        $sql2 = "DELETE FROM " . TB_PREF . "item_tags WHERE 
			item_code = '" . $ta['item_code'] . "' AND tag_id=" . $ta['tag_id'];
        db_query($sql2, "could not delete tag associations of item");
    }
}

//--------------------------------------------------------------------------------------

function get_records_associated_with_item_tag($id)
{
    // Which table we query is based on the tag type
    $type = get_item_tag_type($id);

    $table = $key = '';
    switch ($type) {
        case TAG_ITEM:
            $table = TB_PREF . "stock_master";
            $key = "stock_id";
            break;
    }

    $sql = "SELECT $table.* FROM $table 
		INNER JOIN " . TB_PREF . "item_tags AS ta ON ta.item_code = $table.$key
		INNER JOIN " . TB_PREF . "item_tags_master AS tags ON ta.tag_id = tags.id
	        WHERE tags.id = " . db_escape($id);

    return db_query($sql, "could not get tag associations for item tag");
}

//--------------------------------------------------------------------------------------

function get_tags_associated_with_item($type, $item_code)
{
    $sql = "SELECT tags.* FROM " . TB_PREF . "item_tags AS ta 
				INNER JOIN " . TB_PREF . "item_tags_master AS tags ON tags.id = ta.tag_id 
				WHERE tags.type = $type	AND ta.item_code = " . db_escape($item_code);

    return db_query($sql, "could not get tags associations for item");
}

//--------------------------------------------------------------------------------------

function is_item_in_tags($tags, $type, $item_code)
{
    foreach ($tags as $id) {
        $sql = "SELECT ta.item_code FROM " . TB_PREF . "item_tags AS ta 
				INNER JOIN " . TB_PREF . "item_tags_master AS tags ON tags.id = ta.tag_id 
				WHERE tags.type = $type AND tags.id = $id AND ta.item_code = " . db_escape($item_code);
        $res = db_query($sql, "could not get tags associations for item");
        if (db_num_rows($res) == 0)
            return false;
    }
    return true;
}

