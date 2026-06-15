<?php
$files_to_delete = [
    'add_subscription_fields.php',
    'add_gst_column.php',
    'check_db_temp.php',
    'my_orders.php',
    'orders.php',
    'setup_subscription.php'
];

echo "<h3>Cleaning up unused project files...</h3>";
echo "<ul>";
foreach ($files_to_delete as $file) {
    if (file_exists($file)) {
        if (unlink($file)) {
            echo "<li style='color: green;'>✓ Deleted: $file</li>";
        } else {
            echo "<li style='color: red;'>✗ Failed to delete: $file</li>";
        }
    } else {
        echo "<li style='color: orange;'>i File not found (already deleted): $file</li>";
    }
}
echo "</ul>";
echo "<p><a href='index.php'>Return to Home</a></p>";
?>
