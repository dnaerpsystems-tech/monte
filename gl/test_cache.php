<?php
/**
 * Simple test to check cache functions
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// CORRECT PATH: We are in /gl/ directory, so .. goes to /public/
$path_to_root = "..";

echo "<h1>Testing GL Cache System</h1>";
echo "<p>Current directory: " . getcwd() . "</p>";
echo "<p>Path to root: $path_to_root</p>";
echo "<hr>";

// Test 1: Include session
echo "<h2>Test 1: Session Include</h2>";
$session_file = $path_to_root . "/includes/session.inc";
echo "Looking for: $session_file<br>";
echo "File exists: " . (file_exists($session_file) ? "YES" : "NO") . "<br>";

try {
    include($session_file);
    echo "✅ Session loaded<br>";
} catch (Exception $e) {
    echo "❌ Session error: " . $e->getMessage() . "<br>";
    die();
}

// Test 2: Include UI and other dependencies
echo "<h2>Test 2: Load Dependencies</h2>";
try {
    include_once($path_to_root . "/includes/ui.inc");
    echo "✅ UI loaded<br>";
    include_once($path_to_root . "/admin/db/fiscalyears_db.inc");
    echo "✅ Fiscal years DB loaded<br>";
} catch (Exception $e) {
    echo "❌ Dependencies error: " . $e->getMessage() . "<br>";
    die();
}

// Test 3: Include cache file (AFTER dependencies)
echo "<h2>Test 3: Cache File Include</h2>";
$cache_file = $path_to_root . "/gl/includes/db/gl_db_cache.inc";
echo "Looking for: $cache_file<br>";
echo "File exists: " . (file_exists($cache_file) ? "YES" : "NO") . "<br>";

try {
    if (!file_exists($cache_file)) {
        echo "❌ Cache file does not exist at: $cache_file<br>";
        die();
    }
    
    include_once($cache_file);
    echo "✅ Cache file loaded<br>";
} catch (Exception $e) {
    echo "❌ Cache file error: " . $e->getMessage() . "<br>";
    die();
}

// Test 4: Check functions exist
echo "<h2>Test 4: Check Functions</h2>";
if (function_exists('ensure_gl_cache_table')) {
    echo "✅ ensure_gl_cache_table() exists<br>";
} else {
    echo "❌ ensure_gl_cache_table() not found<br>";
}

if (function_exists('rebuild_gl_cache')) {
    echo "✅ rebuild_gl_cache() exists<br>";
} else {
    echo "❌ rebuild_gl_cache() not found<br>";
}

if (function_exists('rebuild_gl_cache_all')) {
    echo "✅ rebuild_gl_cache_all() exists<br>";
} else {
    echo "❌ rebuild_gl_cache_all() not found<br>";
}

// Test 5: Try to create table
echo "<h2>Test 5: Create Cache Table</h2>";
try {
    $result = ensure_gl_cache_table();
    echo "✅ Table check/create successful<br>";
    
    // Check if table exists
    $table_name = TB_PREF . 'gl_trans_cache';
    $check = db_query("SHOW TABLES LIKE '$table_name'", "Cannot check");
    if (db_num_rows($check) > 0) {
        echo "✅ Cache table exists<br>";
    } else {
        echo "⚠️ Cache table does not exist yet<br>";
    }
} catch (Exception $e) {
    echo "❌ Table creation error: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<h2>Summary</h2>";
echo "<p>If all tests pass, the cache system is working. You can now use the full cache manager.</p>";
echo "<p><a href='manage_gl_cache.php'>Go to GL Cache Manager</a></p>";
?>

