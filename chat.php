<?php
require_once 'config/db.php';
// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NexaForge - Command Center Chat</title>
    <style>
        :root {
            --rog-red: #ff003c;
            --rog-red-dark: #cc0030;
            --rog-bg: #0a0a0c;
            --rog-panel: #141416;
            --rog-panel-hover: #1c1c1f;
            --rog-text: #f0f0f0;
            --rog-text-muted: #888888;
            --rog-border: #2a2a2c;
            --rog-highlight: #ff003c40;
            --chat-header-height: 60px;
            --chat-input-height: 80px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--rog-bg);
            color: var(--rog-text);
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        /* Top Nav - Minimal */
        .top-nav {
            height: 50px;
            background: var(--rog-panel);
            border-bottom: 1px solid var(--rog-border);
            display: flex;
            align-items: center;
            padding: 0 20px;
            gap: 20px;
        }

        .top-nav a {
            color: var(--rog-text);
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            transition: color 0.2s;
        }

        .top-nav a:hover {
            color: var(--rog-red);
        }

        .top-nav .brand {
            color: var(--rog-red);
            font-size: 18px;
            font-weight: 900;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        /* Chat Layout */
        .app-container {
            display: flex;
            flex: 1;
            height: calc(100vh - 50px);
        }

        /* Channels Sidebar */
        .sidebar {
            width: 250px;
            background: var(--rog-panel);
            border-right: 1px solid var(--rog-border);
            display: flex;
            flex-direction: column;
        }

        .sidebar-header {
            padding: 20px;
            font-weight: bold;
            font-size: 12px;
            text-transform: uppercase;
            color: var(--rog-text-muted);
            letter-spacing: 1px;
            border-bottom: 1px solid var(--rog-border);
        }

        .channel-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
        }

        .channel-item {
            padding: 10px 15px;
            margin-bottom: 5px;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--rog-text-muted);
            transition: all 0.2s;
        }

        .channel-item:hover, .channel-item.active {
            background: var(--rog-panel-hover);
            color: var(--rog-text);
        }

        .channel-item.active {
            border-left: 3px solid var(--rog-red);
            background: var(--rog-highlight);
        }

        .channel-item span.hash {
            font-size: 18px;
            color: var(--rog-text-muted);
        }

        /* Main Chat Area */
        .main-chat {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: var(--rog-bg);
            position: relative;
        }

        .chat-header {
            height: var(--chat-header-height);
            border-bottom: 1px solid var(--rog-border);
            display: flex;
            align-items: center;
            padding: 0 20px;
            font-size: 18px;
            font-weight: bold;
            background: var(--rog-panel);
        }

        .chat-header .hash {
            color: var(--rog-text-muted);
            margin-right: 10px;
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .message {
            display: flex;
            gap: 15px;
        }

        .message-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--rog-red) 0%, #000 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
            color: white;
            flex-shrink: 0;
            border: 2px solid var(--rog-border);
        }

        .message-content {
            flex: 1;
        }

        .message-header {
            display: flex;
            align-items: baseline;
            gap: 10px;
            margin-bottom: 5px;
        }

        .message-author {
            font-weight: bold;
            color: var(--rog-text);
            font-size: 15px;
        }

        .message-time {
            font-size: 12px;
            color: var(--rog-text-muted);
        }

        .message-text {
            color: #d1d1d1;
            line-height: 1.5;
            font-size: 15px;
        }

        .chat-input-container {
            padding: 0 20px 20px 20px;
            height: var(--chat-input-height);
        }

        .chat-form {
            display: flex;
            background: var(--rog-panel);
            border-radius: 8px;
            padding: 10px;
            gap: 10px;
            border: 1px solid var(--rog-border);
            transition: border-color 0.3s;
        }

        .chat-form:focus-within {
            border-color: var(--rog-red);
            box-shadow: 0 0 10px var(--rog-highlight);
        }

        .chat-form input {
            flex: 1;
            background: transparent;
            border: none;
            color: var(--rog-text);
            font-size: 15px;
            padding: 5px 10px;
            outline: none;
        }

        .chat-form input::placeholder {
            color: var(--rog-text-muted);
        }

        .chat-form button {
            background: var(--rog-red);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 1px;
        }

        .chat-form button:hover {
            background: var(--rog-red-dark);
        }

        /* Members Sidebar */
        .members-sidebar {
            width: 250px;
            background: var(--rog-panel);
            border-left: 1px solid var(--rog-border);
            display: flex;
            flex-direction: column;
        }

        .members-header {
            padding: 20px;
            font-weight: bold;
            font-size: 12px;
            text-transform: uppercase;
            color: var(--rog-text-muted);
            letter-spacing: 1px;
            border-bottom: 1px solid var(--rog-border);
        }

        .members-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
        }

        .member-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 10px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .member-item:hover {
            background: var(--rog-panel-hover);
        }

        .member-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #2a2a2c;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: bold;
            position: relative;
        }
        
        .status-dot {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 10px;
            height: 10px;
            background: #23a559; /* Discord green */
            border-radius: 50%;
            border: 2px solid var(--rog-panel);
        }

        .member-name {
            color: var(--rog-text);
            font-size: 14px;
            font-weight: 500;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: var(--rog-bg);
        }
        ::-webkit-scrollbar-thumb {
            background: var(--rog-border);
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: var(--rog-text-muted);
        }
    </style>
</head>
<body>

    <div class="top-nav">
        <a href="index.php" class="brand">NexaForge</a>
        <a href="index.php">Back to Main</a>
    </div>

    <div class="app-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">Command Channels</div>
            <div class="channel-list" id="channels-container">
                <!-- Channels loaded via JS -->
            </div>
        </div>

        <!-- Main Chat -->
        <div class="main-chat">
            <div class="chat-header" id="current-channel-header">
                <span class="hash">#</span> <span id="current-channel-name">Select a channel</span>
            </div>
            
            <div class="chat-messages" id="messages-container">
                <!-- Messages loaded via JS -->
            </div>

            <div class="chat-input-container">
                <form class="chat-form" id="chat-form">
                    <input type="text" id="message-input" placeholder="Message..." autocomplete="off" disabled>
                    <button type="submit" id="send-btn" disabled>Send</button>
                </form>
            </div>
        </div>

        <!-- Members -->
        <div class="members-sidebar">
            <div class="members-header">Active Members</div>
            <div class="members-list" id="members-container">
                <!-- Members loaded via JS -->
            </div>
        </div>
    </div>

    <script>
        let currentChannelId = null;
        let lastMessageId = 0;
        let pollInterval = null;

        const API_URL = 'chat_api.php';
        
        // DOM Elements
        const channelsContainer = document.getElementById('channels-container');
        const messagesContainer = document.getElementById('messages-container');
        const membersContainer = document.getElementById('members-container');
        const messageInput = document.getElementById('message-input');
        const chatForm = document.getElementById('chat-form');
        const sendBtn = document.getElementById('send-btn');
        const channelNameDisplay = document.getElementById('current-channel-name');

        // Helper to generate initials
        function getInitials(name) {
            return name ? name.substring(0, 2).toUpperCase() : 'U';
        }

        // 1. Load Channels
        async function loadChannels() {
            try {
                const response = await fetch(`${API_URL}?action=get_channels`);
                const data = await response.json();
                
                if (data.status === 'success') {
                    channelsContainer.innerHTML = '';
                    data.channels.forEach(channel => {
                        const div = document.createElement('div');
                        div.className = `channel-item ${currentChannelId === channel.id ? 'active' : ''}`;
                        div.innerHTML = `<span class="hash">#</span> ${channel.name}`;
                        div.onclick = () => selectChannel(channel.id, channel.name);
                        channelsContainer.appendChild(div);
                    });

                    // Auto select first channel if none selected
                    if (!currentChannelId && data.channels.length > 0) {
                        selectChannel(data.channels[0].id, data.channels[0].name);
                    }
                }
            } catch (err) {
                console.error("Error loading channels:", err);
            }
        }

        // 2. Select Channel
        function selectChannel(id, name) {
            currentChannelId = id;
            lastMessageId = 0; // Reset last message ID for new channel
            messagesContainer.innerHTML = ''; // Clear messages
            
            // Update UI
            channelNameDisplay.textContent = name;
            messageInput.placeholder = `Message #${name}`;
            messageInput.disabled = false;
            sendBtn.disabled = false;
            
            // Highlight active
            document.querySelectorAll('.channel-item').forEach(el => el.classList.remove('active'));
            // Very basic way to add active class back, ideally we'd pass the element or re-render
            loadChannels(); // Re-render to show active state properly

            // Fetch data
            loadMembers();
            loadMessages(true); // true = scroll to bottom

            // Setup polling
            if (pollInterval) clearInterval(pollInterval);
            pollInterval = setInterval(() => loadMessages(false), 3000);
        }

        // 3. Load Members
        async function loadMembers() {
            if (!currentChannelId) return;
            try {
                const response = await fetch(`${API_URL}?action=get_members&channel_id=${currentChannelId}`);
                const data = await response.json();
                
                if (data.status === 'success') {
                    membersContainer.innerHTML = '';
                    data.members.forEach(member => {
                        const div = document.createElement('div');
                        div.className = 'member-item';
                        div.innerHTML = `
                            <div class="member-avatar">
                                ${getInitials(member.username || member.name)}
                                <div class="status-dot"></div>
                            </div>
                            <div class="member-name">${member.username || member.name}</div>
                        `;
                        membersContainer.appendChild(div);
                    });
                }
            } catch (err) {
                console.error("Error loading members:", err);
            }
        }

        // 4. Load Messages
        async function loadMessages(scrollToBottom = false) {
            if (!currentChannelId) return;
            try {
                const response = await fetch(`${API_URL}?action=get_messages&channel_id=${currentChannelId}&last_id=${lastMessageId}`);
                const data = await response.json();
                
                if (data.status === 'success' && data.messages.length > 0) {
                    let isScrolledToBottom = messagesContainer.scrollHeight - messagesContainer.clientHeight <= messagesContainer.scrollTop + 50;

                    data.messages.forEach(msg => {
                        if(msg.id > lastMessageId) lastMessageId = msg.id;
                        
                        const div = document.createElement('div');
                        div.className = 'message';
                        div.innerHTML = `
                            <div class="message-avatar">${getInitials(msg.username || msg.name)}</div>
                            <div class="message-content">
                                <div class="message-header">
                                    <span class="message-author">${msg.username || msg.name}</span>
                                    <span class="message-time">${msg.formatted_time}</span>
                                </div>
                                <div class="message-text">${escapeHTML(msg.message)}</div>
                            </div>
                        `;
                        messagesContainer.appendChild(div);
                    });

                    if (scrollToBottom || isScrolledToBottom) {
                        messagesContainer.scrollTop = messagesContainer.scrollHeight;
                    }
                }
            } catch (err) {
                console.error("Error loading messages:", err);
            }
        }

        // 5. Send Message
        chatForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const text = messageInput.value.trim();
            if (!text || !currentChannelId) return;

            messageInput.value = ''; // clear input

            try {
                const formData = new FormData();
                formData.append('action', 'send_message');
                formData.append('channel_id', currentChannelId);
                formData.append('message', text);

                const response = await fetch(API_URL, {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.status === 'success') {
                    // Instantly load the new message
                    loadMessages(true);
                }
            } catch (err) {
                console.error("Error sending message:", err);
            }
        });

        // Basic HTML escaping
        function escapeHTML(str) {
            return str.replace(/[&<>'"]/g, 
                tag => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    "'": '&#39;',
                    '"': '&quot;'
                }[tag])
            );
        }

        // Initialize
        loadChannels();

    </script>
</body>
</html>
