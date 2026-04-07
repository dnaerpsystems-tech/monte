<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing cache file include...<br>";

$cache_file = "../../gl/includes/db/gl_db_cache.inc";
echo "File path: $cache_file<br>";
echo "File exists: " . (file_exists($cache_file) ? "YES" : "NO") . "<br>";
echo "File readable: " . (is_readable($cache_file) ? "YES" : "NO") . "<br>";
echo "File size: " . filesize($cache_file) . " bytes<br>";

echo "<hr>";
echo "Attempting to include...<br>";

ob_start();
$result = include($cache_file);
$output = ob_get_clean();

echo "Include result: " . ($result ? "SUCCESS" : "FAILED") . "<br>";
echo "Output during include: " . ($output ? $output : "(none)") . "<br>";

echo "<hr>";
echo "Checking functions after include:<br>";
echo "ensure_gl_cache_table exists: " . (function_exists('ensure_gl_cache_table') ? "YES" : "NO") . "<br>";
echo "rebuild_gl_cache exists: " . (function_exists('rebuild_gl_cache') ? "YES" : "NO") . "<br>";
echo "rebuild_gl_cache_all exists: " . (function_exists('rebuild_gl_cache_all') ? "YES" : "NO") . "<br>";

echo "<hr>";
echo "Get included files:<br>";
$files = get_included_files();
foreach ($files as $file) {
    if (strpos($file, 'cache') !== false) {
        echo "- $file<br>";
    }
}
?>

