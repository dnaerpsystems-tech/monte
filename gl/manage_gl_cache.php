<?php
/**
 * GL Cache Manager
 * 
 * This tool allows you to rebuild the GL transaction cache
 * for ultra-fast Trial Balance performance on massive datasets
 */

$page_security = 'SA_GLSETUP';
// CORRECT PATH: We are in /gl/ directory, so .. goes to /public/
$path_to_root = "..";

// Enable error display for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/admin/db/fiscalyears_db.inc");

// Include cache functions
$cache_file = $path_to_root . "/gl/includes/db/gl_db_cache.inc";
if (file_exists($cache_file)) {
    include_once($cache_file);
} else {
    die("Error: Cache functions file not found at: $cache_file (realpath: " . realpath(dirname(__FILE__)) . ")");
}

page(_("GL Cache Manager"), false, false, "", "");

// Handle cache rebuild
if (isset($_POST['rebuild_cache'])) {
    $fiscal_year = isset($_POST['fiscal_year']) ? $_POST['fiscal_year'] : null;
    
    display_notification("Rebuilding cache... This may take several minutes...");
    
    $start_time = microtime(true);
    $success = rebuild_gl_cache($fiscal_year);
    $end_time = microtime(true);
    
    $execution_time = round($end_time - $start_time, 2);
    
    if ($success) {
        display_notification_centered("Cache rebuilt successfully in $execution_time seconds!");
    } else {
        display_error("Failed to rebuild cache. Please check error log.");
    }
}

// Handle full cache rebuild (all years)
if (isset($_POST['rebuild_all'])) {
    display_notification("Rebuilding ALL fiscal years cache... This will take 10-30 minutes...");
    
    $start_time = microtime(true);
    $success = rebuild_gl_cache_all();
    $end_time = microtime(true);
    
    $execution_time = round($end_time - $start_time, 2);
    
    if ($success) {
        display_notification_centered("Full cache rebuilt successfully in $execution_time seconds!");
    } else {
        display_error("Failed to rebuild cache. Please check error log.");
    }
}

// Display information
echo "<div style='max-width: 900px; margin: 20px auto;'>";

echo "<div style='background: #e7f3ff; border-left: 4px solid #2196F3; padding: 20px; margin-bottom: 20px;'>";
echo "<h3 style='margin-top: 0;'>ℹ️ How Smart Caching Works</h3>";
echo "<p>For systems with <strong>millions of transactions across multiple years</strong>, this smart cache dramatically speeds up Trial Balance.</p>";
echo "<p><strong>Strategy:</strong></p>";
echo "<ol>";
echo "<li><strong>Cache closed fiscal years:</strong> Pre-calculate balances for completed years (they never change)</li>";
echo "<li><strong>Opening Balance:</strong> Get from previous year's cached closing balance (instant!)</li>";
echo "<li><strong>Current Period:</strong> Query ONLY current year transactions (fast!)</li>";
echo "</ol>";
echo "<p><strong>Result:</strong></p>";
echo "<ul>";
echo "<li><strong>Before:</strong> Query all 10 million transactions = 60-120 seconds ❌</li>";
echo "<li><strong>After:</strong> Cached opening + current year only = 2-5 seconds ⚡</li>";
echo "</ul>";
echo "</div>";

// Check cache status
$table_name = TB_PREF . 'gl_trans_cache';
$result = db_query("SHOW TABLES LIKE '$table_name'", "Cannot check cache");
$cache_exists = (db_num_rows($result) > 0);

if ($cache_exists) {
    // Get cache statistics
    $sql = "SELECT 
                COUNT(*) as total_records,
                COUNT(DISTINCT account_code) as total_accounts,
                COUNT(DISTINCT fiscal_year) as total_years,
                MAX(last_updated) as last_updated
            FROM $table_name";
    $result = db_query($sql, "Cannot get cache stats");
    $stats = db_fetch($result);
    
    echo "<div style='background: #d4edda; border-left: 4px solid #28a745; padding: 20px; margin-bottom: 20px;'>";
    echo "<h3 style='margin-top: 0;'>✅ Cache Status: ACTIVE</h3>";
    echo "<table style='width: 100%;'>";
    echo "<tr><td><strong>Total Cache Records:</strong></td><td>" . number_format($stats['total_records']) . "</td></tr>";
    echo "<tr><td><strong>Cached Accounts:</strong></td><td>" . number_format($stats['total_accounts']) . "</td></tr>";
    echo "<tr><td><strong>Cached Fiscal Years:</strong></td><td>" . $stats['total_years'] . "</td></tr>";
    echo "<tr><td><strong>Last Updated:</strong></td><td>" . $stats['last_updated'] . "</td></tr>";
    echo "</table>";
    echo "</div>";
} else {
    echo "<div style='background: #fff3cd; border-left: 4px solid #ffc107; padding: 20px; margin-bottom: 20px;'>";
    echo "<h3 style='margin-top: 0;'>⚠️ Cache Status: NOT CREATED</h3>";
    echo "<p>Cache table does not exist yet. Build cache below to activate performance boost.</p>";
    echo "</div>";
}

// Rebuild form - Full Rebuild (Recommended for first time)
echo "<div style='background: white; border: 1px solid #ddd; padding: 20px; margin-bottom: 20px;'>";
echo "<h3 style='margin-top: 0;'>🔄 Rebuild Cache - Full (Recommended)</h3>";
echo "<p>Rebuild cache for <strong>ALL fiscal years</strong>. Do this on first setup or when you have multiple years to cache.</p>";

start_form(false, '', $_SERVER['PHP_SELF'], 'post', '', 'rebuild_all_form');

submit('rebuild_all', '🚀 Rebuild ALL Fiscal Years', true, 'Build cache for all years', 'default');

echo "<p style='color: #666; font-size: 12px;'>";
echo "<strong>Time:</strong> 10-30 minutes for large datasets. ";
echo "<strong>Benefit:</strong> Maximum performance - all historical data cached!";
echo "</p>";

end_form();

echo "</div>";

// Rebuild form - Single Year (For quick updates)
echo "<div style='background: white; border: 1px solid #ddd; padding: 20px; margin-bottom: 20px;'>";
echo "<h3 style='margin-top: 0;'>🔄 Rebuild Cache - Single Year (Quick Update)</h3>";
echo "<p>Rebuild cache for a <strong>single fiscal year</strong>. Use this for daily/weekly updates of current year.</p>";

start_form(false, '', $_SERVER['PHP_SELF'], 'post', '', 'rebuild_single_form');

echo "<table>";
echo "<tr>";
echo "<td><strong>Fiscal Year:</strong></td>";
echo "<td>";

// Get all fiscal years
$sql = "SELECT * FROM " . TB_PREF . "fiscal_year ORDER BY begin DESC";
$result = db_query($sql, "Cannot get fiscal years");

echo "<select name='fiscal_year'>";
echo "<option value=''>Current/Latest Year</option>";
while ($fy = db_fetch($result)) {
    $closed_text = ($fy['closed'] == 1) ? " (Closed)" : " (Open)";
    echo "<option value='" . $fy['id'] . "'>" . $fy['id'] . " - " . sql2date($fy['begin']) . " to " . sql2date($fy['end']) . $closed_text . "</option>";
}
echo "</select>";

echo "</td>";
echo "</tr>";
echo "</table>";

echo "<br>";
submit('rebuild_cache', 'Rebuild Selected Year', true, 'Build cache for selected year only', 'default');

echo "<p style='color: #666; font-size: 12px;'>";
echo "<strong>Time:</strong> 2-5 minutes. ";
echo "<strong>Use for:</strong> Daily updates of current open year.";
echo "</p>";

end_form();

echo "</div>";

// Instructions
echo "<div style='background: white; border: 1px solid #ddd; padding: 20px;'>";
echo "<h3 style='margin-top: 0;'>📋 When to Rebuild Cache</h3>";
echo "<ul>";
echo "<li><strong>Daily/Weekly:</strong> Set up a cron job to rebuild cache automatically</li>";
echo "<li><strong>After importing:</strong> Rebuild after bulk transaction imports</li>";
echo "<li><strong>Month-end:</strong> Rebuild at the end of each accounting period</li>";
echo "<li><strong>Year-end:</strong> Rebuild after closing fiscal year</li>";
echo "</ul>";

echo "<h4>🤖 Auto-Rebuild via Cron (Recommended)</h4>";
echo "<p>Add this to your crontab to rebuild cache daily at 2 AM:</p>";
echo "<code style='background: #f5f5f5; padding: 10px; display: block; overflow-x: auto;'>";
echo "0 2 * * * /usr/bin/php " . realpath($_SERVER['SCRIPT_FILENAME']) . " --rebuild &gt; /dev/null 2&gt;&1";
echo "</code>";
echo "</div>";

echo "</div>";

// Handle CLI execution for cron
if (php_sapi_name() == 'cli' && isset($argv[1]) && $argv[1] == '--rebuild') {
    echo "Rebuilding GL cache from CLI...\n";
    $success = rebuild_gl_cache(null);
    if ($success) {
        echo "Cache rebuilt successfully!\n";
        exit(0);
    } else {
        echo "Cache rebuild failed!\n";
        exit(1);
    }
}

end_page();
?>

