<?php

/*Connection Information for the database
$def_coy - the default company that is pre-selected on login

'host' - the computer ip address or name where the database is. The default is 'localhost' assuming that the web server is also the sql server.

'port' - the computer port where the database is. The default is '3306'. Set empty for default.

'dbuser' - the user name under which the company database should be accessed.
  NB it is not secure to use root as the dbuser with no password - a user with appropriate privileges must be set up.

'dbpassword' - the password required for the dbuser to authorise the above database user.

'dbname' - the name of the database as defined in the RDMS being used. Typically RDMS allow many databases to be maintained under the same server.
'collation' - the character set used for the database.
'tbpref' - prefix on table names, or '' if not used. Always use non-empty prefixes if multiply company use the same database.
*/


$def_coy = 0;

$tb_pref_counter = 2;

$db_connections = array(
  0 =>
    array(
      'name' => 'Manto Rose Catering Company',
      'host' => 'localhost',
      'port' => '',
      'dbname' => 'monte',
      'collation' => 'utf8_xx',
      'tbpref' => '0_',
      'dbuser' => 'root1',
      'dbpassword' => '123456',
    ),
  1 =>
    array(
      'name' => 'Fantasy Recipe Factory For Sweet',
      'host' => 'localhost',
      'port' => '',
      'dbname' => 'mantorose_2',
      'collation' => 'utf8_xx',
      'tbpref' => '0_',
      'dbuser' => 'mantorose_2',
      'dbpassword' => 'Mohamed251290*',
    ),
  2 =>
    array(
      'name' => 'Nxt Digital Advertising Company',
      'host' => 'localhost',
      'port' => '',
      'dbname' => 'mantorose_3',
      'collation' => 'utf8_xx',
      'tbpref' => '0_',
      'dbuser' => 'mantorose_3',
      'dbpassword' => 'Mohamed251290*',
    ),
  3 =>
    array(
      'name' => 'United Cities Company For Drinks',
      'host' => 'localhost',
      'port' => '',
      'dbname' => 'mantorose_4',
      'collation' => 'utf8_xx',
      'tbpref' => '0_',
      'dbuser' => 'mantorose_4',
      'dbpassword' => 'Mohamed251290*',
    ),
  4 =>
    array(
      'name' => 'Shahaq Food Services Company',
      'host' => 'localhost',
      'port' => '',
      'dbname' => 'mantorose_5',
      'collation' => 'utf8_xx',
      'tbpref' => '0_',
      'dbuser' => 'mantorose_5',
      'dbpassword' => 'Mohamed251290*',
    ),
  5 =>
    array(
      'name' => 'Demo Company',
      'host' => 'localhost',
      'port' => '',
      'dbuser' => 'mantrose_demo',
      'dbpassword' => 'Mohamed251290*',
      'dbname' => 'mantrose_demo',
      'collation' => 'utf8_xx',
      'tbpref' => '0_',
    ),
);
