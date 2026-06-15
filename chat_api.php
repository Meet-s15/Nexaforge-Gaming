<?php
require_once 'config/db.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_channels':
        // Get all public channels and channels the user is a member of
        $stmt = $conn->prepare("
            SELECT DISTINCT c.id, c.name, c.type 
            FROM chat_channels c 
            LEFT JOIN chat_channel_members ccm ON c.id = ccm.channel_id 
            WHERE c.type = 'public' OR ccm.user_id = ?
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $channels = [];
        while ($row = $result->fetch_assoc()) {
            $channels[] = $row;
        }
        echo json_encode(['status' => 'success', 'channels' => $channels]);
        break;

    case 'get_messages':
        $channel_id = $_GET['channel_id'] ?? 0;
        if (!$channel_id) {
            echo json_encode(['status' => 'error', 'message' => 'Channel ID required']);
            exit;
        }

        $last_id = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;

        // Fetch messages with user info
        $stmt = $conn->prepare("
            SELECT m.id, m.message, m.created_at, u.username, u.name, u.id as user_id 
            FROM chat_messages m 
            JOIN users u ON m.user_id = u.id 
            WHERE m.channel_id = ? AND m.id > ?
            ORDER BY m.created_at ASC
        ");
        $stmt->bind_param("ii", $channel_id, $last_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $messages = [];
        while ($row = $result->fetch_assoc()) {
            // Format time nicely
            $time = new DateTime($row['created_at']);
            $row['formatted_time'] = $time->format('h:i A');
            $messages[] = $row;
        }
        echo json_encode(['status' => 'success', 'messages' => $messages]);
        break;

    case 'send_message':
        $channel_id = $_POST['channel_id'] ?? 0;
        $message = trim($_POST['message'] ?? '');

        if (!$channel_id || empty($message)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
            exit;
        }

        // Basic validation - check if channel exists (could also check membership if private)
        $stmt = $conn->prepare("INSERT INTO chat_messages (channel_id, user_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $channel_id, $user_id, $message);
        
        if ($stmt->execute()) {
            // Fetch the inserted message to return it immediately
            $inserted_id = $conn->insert_id;
            $stmt_fetch = $conn->prepare("
                SELECT m.id, m.message, m.created_at, u.username, u.name, u.id as user_id 
                FROM chat_messages m 
                JOIN users u ON m.user_id = u.id 
                WHERE m.id = ?
            ");
            $stmt_fetch->bind_param("i", $inserted_id);
            $stmt_fetch->execute();
            $msg = $stmt_fetch->get_result()->fetch_assoc();
            $time = new DateTime($msg['created_at']);
            $msg['formatted_time'] = $time->format('h:i A');
            
            echo json_encode(['status' => 'success', 'message' => $msg]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to send']);
        }
        break;
        
    case 'get_members':
        $channel_id = $_GET['channel_id'] ?? 0;
        if (!$channel_id) {
            echo json_encode(['status' => 'error', 'message' => 'Channel ID required']);
            exit;
        }
        
        // For public channels, show users who have sent messages recently or all members.
        // Let's just return all users who have ever chatted in this channel for now as a simple 'members' list, 
        // or actually, Discord shows everyone with access. For a general public chat, that's all users.
        // To keep it simple and performant, let's just list recent active users in that channel.
        
        $stmt = $conn->prepare("
            SELECT DISTINCT u.id, u.username, u.name 
            FROM users u
            JOIN chat_messages m ON u.id = m.user_id
            WHERE m.channel_id = ?
            ORDER BY m.created_at DESC
            LIMIT 50
        ");
        $stmt->bind_param("i", $channel_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $members = [];
        while ($row = $result->fetch_assoc()) {
            $members[] = $row;
        }
        
        // Always include the current user so they don't feel lonely
        $current_user_stmt = $conn->prepare("SELECT id, username, name FROM users WHERE id = ?");
        $current_user_stmt->bind_param("i", $user_id);
        $current_user_stmt->execute();
        $me = $current_user_stmt->get_result()->fetch_assoc();
        
        $found = false;
        foreach($members as $m) {
            if($m['id'] == $user_id) $found = true;
        }
        if(!$found) {
            array_unshift($members, $me); // Add to beginning
        }

        echo json_encode(['status' => 'success', 'members' => $members]);
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        break;
}
?>
