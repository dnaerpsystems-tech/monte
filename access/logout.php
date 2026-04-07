<?php
/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/

define("FA_LOGOUT_PHP_FILE", "");

$page_security = 'SA_OPEN';
$path_to_root = "..";
include($path_to_root . "/includes/session.inc");
add_js_file('login.js');

$title = $SysPrefs->app_title." ".$version." - "._("Logout");
$encoding = isset($_SESSION['language']->encoding) ? $_SESSION['language']->encoding : "iso-8859-1";
$rtl = isset($_SESSION['language']->dir) ? $_SESSION['language']->dir : "ltr";

echo "<html dir='$rtl' >\n";
echo "<head profile=\"http://www.w3.org/2005/10/profile\"><title>$title</title>\n";
echo "<meta http-equiv='Content-type' content='text/html; charset=$encoding' >\n";
echo '<meta name="viewport" content="width=device-width,initial-scale=1">';
echo '<body>';

echo "<table width='100%' border='0'>
  <tr>
	<td align='center'><img src='$path_to_root/themes/default/images/logo_solutionerp.png' alt='SolutionERP' width='250'  onload='fixPNG(this)' ></td>
  </tr>
  <tr>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td><div align='center'><font size=2>";
echo _("Thank you for using") . " ";

echo "<strong>" . $SysPrefs->app_title . " $version</strong>";

echo "</font></div></td>
  </tr>
  <tr>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td><div align='center'>";
echo "<a href='$path_to_root/index.php'><b>" . _("Click here to Login Again.") . "</b></a>";
echo "</div></td>
  </tr>
</table>
<br>\n";


echo "</body>";
echo "</html>";
session_unset();
@session_destroy();