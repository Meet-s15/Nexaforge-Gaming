<?php
require_once 'config/db.php';

// Create user_activity table
$create_table = "CREATE TABLE IF NOT EXISTS user_activity (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    activity_type VARCHAR(50) NOT NULL,
    activity_description TEXT,
    page_url VARCHAR(255),
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

try {
    $result = $conn->query($create_table);
    if ($result) {
        echo "<div style='color: green;'>✓ user_activity table created successfully!</div>";
    } else {
        echo "<div style='color: red;'>✗ Failed to create user_activity table</div>";
        echo "<div style='color: red;'>Error: " . htmlspecialchars($conn->error) . "</div>";
    }
} catch (Exception $e) {
    echo "<div style='color: red;'>✗ Exception: " . htmlspecialchars($e->getMessage()) . "</div>";
}

echo "<h2 style='color: green;'>Activity tracking setup completed!</h2>";
echo "<p><a href='index.php'>Return to Home</a></p>";
?>
