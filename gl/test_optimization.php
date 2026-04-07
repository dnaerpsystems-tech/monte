<?php
/**
 * Test if Trial Balance Optimization is loaded
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// CORRECT PATH: We are in /gl/ directory, so .. goes to /public/
$path_to_root = "..";

echo "<h1>Trial Balance Optimization Test</h1>";
echo "<p><strong>Current directory:</strong> " . getcwd() . "</p>";
echo "<p><strong>Path to root:</strong> $path_to_root (realpath: " . realpath($path_to_root) . ")</p>";
echo "<hr>";

// Load session
include_once($path_to_root . "/includes/session.inc");
echo "✅ Session loaded<br>";

// Check if optimized file exists
$opt_file = $path_to_root . "/gl/includes/db/gl_db_trial_balance_optimized.inc";
echo "<h2>1. File Check</h2>";
echo "Optimized file path: $opt_file<br>";
echo "File exists: " . (file_exists($opt_file) ? "✅ YES" : "❌ NO") . "<br>";
echo "File size: " . (file_exists($opt_file) ? filesize($opt_file) . " bytes" : "N/A") . "<br>";

// Try to include it
echo "<hr>";
echo "<h2>2. Include Test</h2>";
if (file_exists($opt_file)) {
    include_once($opt_file);
    echo "✅ File included<br>";
} else {
    echo "❌ Cannot include - file not found<br>";
    die();
}

// Check constants
echo "<hr>";
echo "<h2>3. Constants Check</h2>";
echo "TB_OPTIMIZATION_VERSION: " . (defined('TB_OPTIMIZATION_VERSION') ? TB_OPTIMIZATION_VERSION : "NOT DEFINED") . "<br>";

// Check functions
echo "<hr>";
echo "<h2>4. Functions Check</h2>";
$functions = array(
    'display_trial_balance_optimized',
    'get_balances_batch',
    'get_opening_balances_batch'
);

foreach ($functions as $func) {
    echo "$func(): " . (function_exists($func) ? "✅ EXISTS" : "❌ NOT FOUND") . "<br>";
}

// Check cache functions
echo "<hr>";
echo "<h2>5. Cache Functions Check</h2>";

$cache_file = $path_to_root . "/gl/includes/db/gl_db_cache.inc";
echo "Cache file path: $cache_file<br>";
echo "Cache file exists: " . (file_exists($cache_file) ? "✅ YES" : "❌ NO") . "<br>";

if (file_exists($cache_file)) {
    include_once($path_to_root . "/includes/ui.inc");
    include_once($cache_file);
    echo "Cache file included<br>";
    
    $cache_functions = array(
        'ensure_gl_cache_table',
        'rebuild_gl_cache',
        'rebuild_gl_cache_all',
        'get_balances_from_cache'
    );
    
    echo "<br>";
    foreach ($cache_functions as $func) {
        echo "$func(): " . (function_exists($func) ? "✅ EXISTS" : "❌ NOT FOUND") . "<br>";
    }
}

echo "<hr>";
echo "<h2>6. Summary</h2>";

$all_good = true;
if (!defined('TB_OPTIMIZATION_VERSION')) {
    echo "❌ TB_OPTIMIZATION_VERSION not defined<br>";
    $all_good = false;
}
if (!function_exists('display_trial_balance_optimized')) {
    echo "❌ display_trial_balance_optimized() not found<br>";
    $all_good = false;
}
if (!function_exists('get_balances_batch')) {
    echo "❌ get_balances_batch() not found<br>";
    $all_good = false;
}

if ($all_good) {
    echo "<div style='background: #d4edda; padding: 20px; border: 1px solid #c3e6cb;'>";
    echo "<h3 style='margin-top: 0;'>✅ All Checks Passed!</h3>";
    echo "<p>Optimization functions are loaded and ready.</p>";
    echo "<p><strong>Version:</strong> " . TB_OPTIMIZATION_VERSION . "</p>";
    echo "<p>The Trial Balance should now use optimized functions.</p>";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; padding: 20px; border: 1px solid #f5c6cb;'>";
    echo "<h3 style='margin-top: 0;'>❌ Problems Found</h3>";
    echo "<p>Some optimization functions are missing.</p>";
    echo "</div>";
}
?>

