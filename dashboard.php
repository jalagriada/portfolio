<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

$admin_username = $_SESSION['admin_username'] ?? 'Admin';

// Database connection
$host = 'localhost';
$dbname = 'admin_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Create tables if not exists
$pdo->exec("CREATE TABLE IF NOT EXISTS website_content (
    id INT PRIMARY KEY AUTO_INCREMENT,
    section VARCHAR(100) NOT NULL,
    content_key VARCHAR(100) NOT NULL,
    content_value TEXT,
    content_type ENUM('text', 'json', 'list') DEFAULT 'text',
    sort_order INT DEFAULT 0,
    UNIQUE KEY unique_section_key (section, content_key)
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(200),
    message TEXT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('unread', 'read', 'replied') DEFAULT 'unread'
)");

// Handle content updates
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_content'])) {
        foreach ($_POST['content'] as $key => $value) {
            list($section, $content_key) = explode('|', $key, 2);
            
            $stmt = $pdo->prepare("
                INSERT INTO website_content (section, content_key, content_value) 
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE content_value = VALUES(content_value)
            ");
            $stmt->execute([$section, $content_key, $value]);
        }
        
        $stmt = $pdo->prepare("INSERT INTO activity_logs (admin_id, action, ip_address, user_agent) VALUES (1, 'Updated website content', ?, ?)");
        $stmt->execute([$_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
        
        $success_message = "Content updated successfully!";
    }
    
    // Handle message status updates
    if (isset($_POST['update_message_status'])) {
        $message_id = $_POST['message_id'];
        $status = $_POST['status'];
        
        $stmt = $pdo->prepare("UPDATE messages SET status = ? WHERE id = ?");
        $stmt->execute([$status, $message_id]);
        
        $success_message = "Message status updated!";
    }
}

// Get recent activities
$stmt = $pdo->prepare("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 10");
$stmt->execute();
$recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unread messages count
$stmt = $pdo->query("SELECT COUNT(*) as count FROM messages WHERE status = 'unread'");
$unread_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Get all messages
$stmt = $pdo->query("SELECT * FROM messages ORDER BY created_at DESC");
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all website content
$stmt = $pdo->query("SELECT section, content_key, content_value FROM website_content");
$contents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organize by section
$content_by_section = [];
foreach ($contents as $content) {
    $content_by_section[$content['section']][$content['content_key']] = $content['content_value'];
}

// Default content if not in database
$default_content = [
    'hero' => [
        'name' => 'John Lagriada',
        'profession' => 'Security Researcher',
        'specialization' => 'Bug Bounty Hunting',
        'platforms' => '"HackerOne", "Google VRP"',
        'status' => 'Actively hunting for vulnerabilities',
        'cta_text' => 'Connect With Me'
    ],
    'about' => [
        'background' => 'Security Researcher with focus on web application security',
        'experience' => 'Active bug bounty hunter on HackerOne with valid bug reports submitted to Google',
        'methodology' => 'Comprehensive security testing using manual techniques and automated tools',
        'passion' => 'Making the internet safer by identifying and reporting security vulnerabilities',
        'para1' => "I'm a dedicated security researcher specializing in identifying vulnerabilities in web applications. My journey in cybersecurity began with a curiosity about how systems can be secured and has evolved into a professional pursuit of finding and responsibly disclosing security flaws.",
        'para2' => "Through platforms like HackerOne, I've honed my skills in vulnerability assessment and penetration testing, successfully identifying valid security issues in high-profile targets including Google. While competition is fierce in bug bounty programs, each discovery contributes to a more secure digital ecosystem.",
        'para3' => "My approach combines systematic testing methodologies with creative thinking to uncover vulnerabilities that automated scanners might miss."
    ],
    'skills' => [
        'primary_os' => 'Linux',
        'primary_tool' => 'Burp Suite',
        'testing_focus' => '"Web Applications", "APIs"',
        'vulnerability_specialties' => '"XSS", "IDOR", "SQLi", "Authentication Bypass"',
        'description1' => "I'm experienced in web application security testing with a focus on discovering issues that automated scanners may miss. I combine manual techniques with targeted automation to validate findings and produce high-quality reports.",
        'description2' => "My testing focuses on authentication, access control, data exposure, and injection flaws. I routinely use Burp Suite and Linux security tools during assessments and participate in bug bounty programs to stay sharp."
    ],
    'experience' => [
        'title1' => 'Security Researcher / Bug Bounty Hunter',
        'company1' => 'HackerOne & Various Bug Bounty Programs',
        'date1' => '2025 - Present',
        'description1' => 'Actively participating in bug bounty programs, with a focus on web application security. Successfully identified and reported valid security vulnerabilities to multiple organizations including Google. Developed systematic approaches to vulnerability discovery and reporting.',
        'title2' => 'Independent Security Research',
        'company2' => 'Personal Projects & Learning',
        'date2' => '2018 - 2025',
        'description2' => 'Self-directed study and practice in cybersecurity fundamentals, web application security, and penetration testing methodologies. Built home lab environments for testing and honing security assessment skills.',
        'bug_bounty_platform' => '"HackerOne", "Google"',
        'top_achievement' => 'Valid bug reports to Google',
        'cv_button_text' => 'Download CV'
    ],
    'contact' => [
        'email' => 'johnlagriada@gmail.com',
        'response_time' => 'Within 24 hours',
        'availability' => 'Open to security collaboration and bug bounty tips',
        'form_button_text' => 'Send Message'
    ],
    'social' => [
        'github' => 'https://github.com/jalagriada',
        'facebook' => 'https://facebook.com/johnlagriada'
    ],
    'footer' => [
        'copyright' => '&copy; 2025 John Lagriada. All rights reserved.'
    ]
];

// Merge database content with defaults
foreach ($default_content as $section => $keys) {
    if (!isset($content_by_section[$section])) {
        $content_by_section[$section] = [];
    }
    foreach ($keys as $key => $default_value) {
        if (!isset($content_by_section[$section][$key])) {
            $content_by_section[$section][$key] = $default_value;
        }
    }
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin_login.php');
    exit;
}

// Get current active tab
$active_tab = $_GET['tab'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Consolas', 'Monaco', monospace;
        }
        
        body {
            background-color: #f5f5f5;
            color: #000;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: 250px;
            background-color: white;
            padding: 30px 20px;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 40px;
            padding-left: 10px;
            color: #000;
        }
        
        .nav-menu {
            list-style: none;
        }
        
        .nav-menu li {
            margin-bottom: 10px;
        }
        
        .nav-menu a {
            display: block;
            padding: 12px 15px;
            color: #000;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s;
            position: relative;
        }
        
        .nav-menu a:hover,
        .nav-menu a.active {
            background-color: #f2f2f2;
        }
        
        .badge {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background-color: #ff4444;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }
        
        .logout-btn {
            display: block;
            width: 100%;
            padding: 12px;
            background-color: transparent;
            color: #000;
            border: 2px solid #000;
            border-radius: 5px;
            text-decoration: none;
            text-align: center;
            margin-top: 30px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .logout-btn:hover {
            background-color: #f2f2f2;
        }
        
        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 40px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid #ddd;
        }
        
        .welcome-message h1 {
            font-size: 2rem;
            color: #000;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background-color: #000;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background-color: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #000;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card h3 {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-card .number {
            font-size: 2rem;
            font-weight: bold;
            color: #000;
        }
        
        /* Content Sections */
        .dashboard-section {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: none;
        }
        
        .dashboard-section.active {
            display: block;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .section-header h2 {
            color: #000;
            font-size: 1.5rem;
        }
        
        /* Section Tabs (for content editor) */
        .section-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .section-tab {
            padding: 10px 20px;
            background-color: transparent;
            color: #000;
            border: 2px solid #000;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .section-tab.active,
        .section-tab:hover {
            background-color: #000;
            color: white;
        }
        
        /* Content Form */
        .content-section {
            display: none;
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .content-section.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #000;
        }
        
        .form-group .field-description {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 5px;
        }
        
        .form-control {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            background-color: white;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #000;
        }
        
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }
        
        .btn {
            padding: 12px 25px;
            background-color: transparent;
            color: #000;
            border: 2px solid #000;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        
        .btn:hover {
            background-color: #f2f2f2;
        }
        
        .btn-primary {
            background-color: #000;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #333;
            border-color: #333;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.9rem;
        }
        
        .success-message {
            background-color: #e8f5e9;
            color: #2e7d32;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #2e7d32;
        }
        
        /* Messages Table */
        .messages-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .messages-table th,
        .messages-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .messages-table th {
            background-color: #f9f9f9;
            font-weight: bold;
            color: #000;
        }
        
        .messages-table tr:hover {
            background-color: #f5f5f5;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .status-unread {
            background-color: #ffebee;
            color: #c62828;
        }
        
        .status-read {
            background-color: #e8f5e9;
            color: #2e7d32;
        }
        
        .status-replied {
            background-color: #e3f2fd;
            color: #1565c0;
        }
        
        /* Activity Log */
        .activity-list {
            list-style: none;
        }
        
        .activity-item {
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-info {
            flex: 1;
        }
        
        .activity-action {
            font-weight: bold;
            color: #000;
            margin-bottom: 5px;
        }
        
        .activity-meta {
            font-size: 0.85rem;
            color: #666;
        }
        
        .activity-time {
            font-size: 0.8rem;
            color: #999;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .dashboard-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                margin-bottom: 20px;
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .section-tabs {
                flex-direction: column;
            }
            
            .messages-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">Admin Panel</div>
            <ul class="nav-menu">
                <li><a href="?tab=dashboard" class="<?php echo $active_tab == 'dashboard' ? 'active' : ''; ?>">Dashboard</a></li>
                <li><a href="?tab=content" class="<?php echo $active_tab == 'content' ? 'active' : ''; ?>">Content Editor</a></li>
                <li><a href="?tab=messages" class="<?php echo $active_tab == 'messages' ? 'active' : ''; ?>">
                    Messages
                    <?php if ($unread_count > 0): ?>
                        <span class="badge"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </a></li>
                <li><a href="?tab=activity" class="<?php echo $active_tab == 'activity' ? 'active' : ''; ?>">Activity Log</a></li>
                <li><a href="index.php" target="_blank">View Website</a></li>
            </ul>
            <a href="?logout=1" class="logout-btn">Logout</a>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div class="welcome-message">
                    <h1>Welcome, <?php echo htmlspecialchars($admin_username); ?>!</h1>
                    <p>Last login: <?php echo date('F j, Y, g:i a'); ?></p>
                </div>
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($admin_username, 0, 1)); ?></div>
                    <span><?php echo htmlspecialchars($admin_username); ?></span>
                </div>
            </div>
            
            <?php if (isset($success_message)): ?>
                <div class="success-message"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <!-- Dashboard Tab -->
            <div id="dashboard-section" class="dashboard-section <?php echo $active_tab == 'dashboard' ? 'active' : ''; ?>">
                <div class="section-header">
                    <h2>Dashboard Overview</h2>
                </div>
                
                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card" onclick="window.location.href='?tab=messages'">
                        <h3>New Messages</h3>
                        <div class="number"><?php echo $unread_count; ?></div>
                    </div>
                    <div class="stat-card" onclick="window.location.href='?tab=content'">
                        <h3>Content Items</h3>
                        <div class="number"><?php echo count($contents); ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Total Messages</h3>
                        <div class="number"><?php echo count($messages); ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>System Status</h3>
                        <div class="number">Online</div>
                    </div>
                </div>
                
                <!-- Recent Activities -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>Recent Activities</h2>
                    </div>
                    <ul class="activity-list">
                        <?php if (empty($recent_activities)): ?>
                            <li class="activity-item">
                                <div class="activity-info">
                                    <div class="activity-action">No activities yet</div>
                                </div>
                            </li>
                        <?php else: ?>
                            <?php foreach ($recent_activities as $activity): ?>
                                <li class="activity-item">
                                    <div class="activity-info">
                                        <div class="activity-action"><?php echo htmlspecialchars($activity['action']); ?></div>
                                        <div class="activity-meta">
                                            IP: <?php echo htmlspecialchars($activity['ip_address'] ?? 'N/A'); ?>
                                        </div>
                                    </div>
                                    <div class="activity-time">
                                        <?php echo date('M j, g:i a', strtotime($activity['created_at'])); ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            
            <!-- Content Editor Tab -->
            <div id="content-section" class="dashboard-section <?php echo $active_tab == 'content' ? 'active' : ''; ?>">
                <div class="section-header">
                    <h2>Website Content Editor</h2>
                    <p>Edit content for your portfolio website</p>
                </div>
                
                <!-- Section Tabs -->
                <div class="section-tabs">
                    <button type="button" class="section-tab active" data-section="hero">Hero</button>
                    <button type="button" class="section-tab" data-section="about">About</button>
                    <button type="button" class="section-tab" data-section="skills">Skills</button>
                    <button type="button" class="section-tab" data-section="experience">Experience</button>
                    <button type="button" class="section-tab" data-section="contact">Contact</button>
                    <button type="button" class="section-tab" data-section="social">Social</button>
                    <button type="button" class="section-tab" data-section="footer">Footer</button>
                </div>
                
                <form method="POST" action="">
                    <!-- Hero Section -->
                    <div id="hero-subsection" class="content-section active">
                        <div class="section-header">
                            <h3>Hero Section Content</h3>
                        </div>
                        
                        <div class="form-group">
                            <label for="hero_name">Your Name</label>
                            <div class="field-description">This appears in the typed animation</div>
                            <input type="text" id="hero_name" name="content[hero|name]" 
                                   value="<?php echo htmlspecialchars($content_by_section['hero']['name'] ?? ''); ?>" 
                                   class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="hero_profession">Profession</label>
                            <input type="text" id="hero_profession" name="content[hero|profession]" 
                                   value="<?php echo htmlspecialchars($content_by_section['hero']['profession'] ?? ''); ?>" 
                                   class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="hero_specialization">Specialization</label>
                            <input type="text" id="hero_specialization" name="content[hero|specialization]" 
                                   value="<?php echo htmlspecialchars($content_by_section['hero']['specialization'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="hero_platforms">Platforms (JSON format)</label>
                            <div class="field-description">Enter as: "Platform1", "Platform2"</div>
                            <input type="text" id="hero_platforms" name="content[hero|platforms]" 
                                   value="<?php echo htmlspecialchars($content_by_section['hero']['platforms'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="hero_status">Status Message</label>
                            <input type="text" id="hero_status" name="content[hero|status]" 
                                   value="<?php echo htmlspecialchars($content_by_section['hero']['status'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="hero_cta_text">Button Text</label>
                            <input type="text" id="hero_cta_text" name="content[hero|cta_text]" 
                                   value="<?php echo htmlspecialchars($content_by_section['hero']['cta_text'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                    </div>
                    
                    <!-- About Section -->
                    <div id="about-subsection" class="content-section">
                        <div class="section-header">
                            <h3>About Section Content</h3>
                        </div>
                        
                        <div class="form-group">
                            <label for="about_background">Background</label>
                            <input type="text" id="about_background" name="content[about|background]" 
                                   value="<?php echo htmlspecialchars($content_by_section['about']['background'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="about_experience">Experience</label>
                            <input type="text" id="about_experience" name="content[about|experience]" 
                                   value="<?php echo htmlspecialchars($content_by_section['about']['experience'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="about_methodology">Methodology</label>
                            <input type="text" id="about_methodology" name="content[about|methodology]" 
                                   value="<?php echo htmlspecialchars($content_by_section['about']['methodology'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="about_passion">Passion</label>
                            <input type="text" id="about_passion" name="content[about|passion]" 
                                   value="<?php echo htmlspecialchars($content_by_section['about']['passion'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="about_para1">Paragraph 1</label>
                            <textarea id="about_para1" name="content[about|para1]" 
                                      class="form-control"><?php echo htmlspecialchars($content_by_section['about']['para1'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="about_para2">Paragraph 2</label>
                            <textarea id="about_para2" name="content[about|para2]" 
                                      class="form-control"><?php echo htmlspecialchars($content_by_section['about']['para2'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="about_para3">Paragraph 3</label>
                            <textarea id="about_para3" name="content[about|para3]" 
                                      class="form-control"><?php echo htmlspecialchars($content_by_section['about']['para3'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <!-- Skills Section -->
                    <div id="skills-subsection" class="content-section">
                        <div class="section-header">
                            <h3>Skills Section Content</h3>
                        </div>
                        
                        <div class="form-group">
                            <label for="skills_primary_os">Primary OS</label>
                            <input type="text" id="skills_primary_os" name="content[skills|primary_os]" 
                                   value="<?php echo htmlspecialchars($content_by_section['skills']['primary_os'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="skills_primary_tool">Primary Tool</label>
                            <input type="text" id="skills_primary_tool" name="content[skills|primary_tool]" 
                                   value="<?php echo htmlspecialchars($content_by_section['skills']['primary_tool'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="skills_testing_focus">Testing Focus (JSON format)</label>
                            <div class="field-description">Enter as: "Focus1", "Focus2"</div>
                            <input type="text" id="skills_testing_focus" name="content[skills|testing_focus]" 
                                   value="<?php echo htmlspecialchars($content_by_section['skills']['testing_focus'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="skills_vulnerability_specialties">Vulnerability Specialties (JSON format)</label>
                            <div class="field-description">Enter as: "Specialty1", "Specialty2"</div>
                            <input type="text" id="skills_vulnerability_specialties" name="content[skills|vulnerability_specialties]" 
                                   value="<?php echo htmlspecialchars($content_by_section['skills']['vulnerability_specialties'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="skills_description1">Description Paragraph 1</label>
                            <textarea id="skills_description1" name="content[skills|description1]" 
                                      class="form-control"><?php echo htmlspecialchars($content_by_section['skills']['description1'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="skills_description2">Description Paragraph 2</label>
                            <textarea id="skills_description2" name="content[skills|description2]" 
                                      class="form-control"><?php echo htmlspecialchars($content_by_section['skills']['description2'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <!-- Experience Section -->
                    <div id="experience-subsection" class="content-section">
                        <div class="section-header">
                            <h3>Experience Section Content</h3>
                        </div>
                        
                        <h4>Experience 1</h4>
                        <div class="form-group">
                            <label for="experience_title1">Job Title</label>
                            <input type="text" id="experience_title1" name="content[experience|title1]" 
                                   value="<?php echo htmlspecialchars($content_by_section['experience']['title1'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="experience_company1">Company</label>
                            <input type="text" id="experience_company1" name="content[experience|company1]" 
                                   value="<?php echo htmlspecialchars($content_by_section['experience']['company1'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="experience_date1">Date Range</label>
                            <input type="text" id="experience_date1" name="content[experience|date1]" 
                                   value="<?php echo htmlspecialchars($content_by_section['experience']['date1'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="experience_description1">Description</label>
                            <textarea id="experience_description1" name="content[experience|description1]" 
                                      class="form-control"><?php echo htmlspecialchars($content_by_section['experience']['description1'] ?? ''); ?></textarea>
                        </div>
                        
                        <h4>Experience 2</h4>
                        <div class="form-group">
                            <label for="experience_title2">Job Title</label>
                            <input type="text" id="experience_title2" name="content[experience|title2]" 
                                   value="<?php echo htmlspecialchars($content_by_section['experience']['title2'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="experience_company2">Company</label>
                            <input type="text" id="experience_company2" name="content[experience|company2]" 
                                   value="<?php echo htmlspecialchars($content_by_section['experience']['company2'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="experience_date2">Date Range</label>
                            <input type="text" id="experience_date2" name="content[experience|date2]" 
                                   value="<?php echo htmlspecialchars($content_by_section['experience']['date2'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="experience_description2">Description</label>
                            <textarea id="experience_description2" name="content[experience|description2]" 
                                      class="form-control"><?php echo htmlspecialchars($content_by_section['experience']['description2'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="experience_bug_bounty_platform">Bug Bounty Platforms (JSON format)</label>
                            <input type="text" id="experience_bug_bounty_platform" name="content[experience|bug_bounty_platform]" 
                                   value="<?php echo htmlspecialchars($content_by_section['experience']['bug_bounty_platform'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="experience_top_achievement">Top Achievement</label>
                            <input type="text" id="experience_top_achievement" name="content[experience|top_achievement]" 
                                   value="<?php echo htmlspecialchars($content_by_section['experience']['top_achievement'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="experience_cv_button_text">CV Button Text</label>
                            <input type="text" id="experience_cv_button_text" name="content[experience|cv_button_text]" 
                                   value="<?php echo htmlspecialchars($content_by_section['experience']['cv_button_text'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                    </div>
                    
                    <!-- Contact Section -->
                    <div id="contact-subsection" class="content-section">
                        <div class="section-header">
                            <h3>Contact Section Content</h3>
                        </div>
                        
                        <div class="form-group">
                            <label for="contact_email">Email Address</label>
                            <input type="email" id="contact_email" name="content[contact|email]" 
                                   value="<?php echo htmlspecialchars($content_by_section['contact']['email'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="contact_response_time">Response Time</label>
                            <input type="text" id="contact_response_time" name="content[contact|response_time]" 
                                   value="<?php echo htmlspecialchars($content_by_section['contact']['response_time'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="contact_availability">Availability Message</label>
                            <input type="text" id="contact_availability" name="content[contact|availability]" 
                                   value="<?php echo htmlspecialchars($content_by_section['contact']['availability'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="contact_form_button_text">Form Button Text</label>
                            <input type="text" id="contact_form_button_text" name="content[contact|form_button_text]" 
                                   value="<?php echo htmlspecialchars($content_by_section['contact']['form_button_text'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                    </div>
                    
                    <!-- Social Section -->
                    <div id="social-subsection" class="content-section">
                        <div class="section-header">
                            <h3>Social Links</h3>
                        </div>
                        
                        <div class="form-group">
                            <label for="social_github">GitHub URL</label>
                            <input type="url" id="social_github" name="content[social|github]" 
                                   value="<?php echo htmlspecialchars($content_by_section['social']['github'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="social_facebook">Facebook URL</label>
                            <input type="url" id="social_facebook" name="content[social|facebook]" 
                                   value="<?php echo htmlspecialchars($content_by_section['social']['facebook'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                    </div>
                    
                    <!-- Footer Section -->
                    <div id="footer-subsection" class="content-section">
                        <div class="section-header">
                            <h3>Footer Content</h3>
                        </div>
                        
                        <div class="form-group">
                            <label for="footer_copyright">Copyright Text</label>
                            <div class="field-description">Use &copy; for copyright symbol</div>
                            <input type="text" id="footer_copyright" name="content[footer|copyright]" 
                                   value="<?php echo htmlspecialchars($content_by_section['footer']['copyright'] ?? ''); ?>" 
                                   class="form-control">
                        </div>
                    </div>
                    
                    <button type="submit" name="update_content" class="btn btn-primary">Save All Changes</button>
                </form>
            </div>
            
            <!-- Messages Tab -->
            <div id="messages-section" class="dashboard-section <?php echo $active_tab == 'messages' ? 'active' : ''; ?>">
                <div class="section-header">
                    <h2>Contact Messages</h2>
                    <p>Total: <?php echo count($messages); ?> messages (<?php echo $unread_count; ?> unread)</p>
                </div>
                
                <?php if (empty($messages)): ?>
                    <p>No messages yet.</p>
                <?php else: ?>
                    <table class="messages-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($messages as $message): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($message['name']); ?></td>
                                    <td><?php echo htmlspecialchars($message['email']); ?></td>
                                    <td><?php echo htmlspecialchars($message['subject'] ?? 'No subject'); ?></td>
                                    <td><?php echo htmlspecialchars(substr($message['message'], 0, 100)) . '...'; ?></td>
                                    <td><?php echo date('M j, Y', strtotime($message['created_at'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $message['status']; ?>">
                                            <?php echo ucfirst($message['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                            <select name="status" onchange="this.form.submit()" class="form-control btn-sm">
                                                <option value="unread" <?php echo $message['status'] == 'unread' ? 'selected' : ''; ?>>Unread</option>
                                                <option value="read" <?php echo $message['status'] == 'read' ? 'selected' : ''; ?>>Read</option>
                                                <option value="replied" <?php echo $message['status'] == 'replied' ? 'selected' : ''; ?>>Replied</option>
                                            </select>
                                            <input type="hidden" name="update_message_status" value="1">
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            
            <!-- Activity Log Tab -->
            <div id="activity-section" class="dashboard-section <?php echo $active_tab == 'activity' ? 'active' : ''; ?>">
                <div class="section-header">
                    <h2>Activity Log</h2>
                    <p>Recent admin activities</p>
                </div>
                <ul class="activity-list">
                    <?php if (empty($recent_activities)): ?>
                        <li class="activity-item">
                            <div class="activity-info">
                                <div class="activity-action">No activities yet</div>
                            </div>
                        </li>
                    <?php else: ?>
                        <?php foreach ($recent_activities as $activity): ?>
                            <li class="activity-item">
                                <div class="activity-info">
                                    <div class="activity-action"><?php echo htmlspecialchars($activity['action']); ?></div>
                                    <div class="activity-meta">
                                        IP: <?php echo htmlspecialchars($activity['ip_address'] ?? 'N/A'); ?> • 
                                        <?php echo htmlspecialchars(substr($activity['user_agent'] ?? '', 0, 50)); ?>...
                                    </div>
                                </div>
                                <div class="activity-time">
                                    <?php echo date('M j, g:i a', strtotime($activity['created_at'])); ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
    
    <script>
        // Tab switching for main tabs
        document.querySelectorAll('.nav-menu a').forEach(link => {
            if (link.getAttribute('href').includes('?tab=')) {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const url = new URL(this.href);
                    const tab = url.searchParams.get('tab');
                    window.history.pushState({}, '', `?tab=${tab}`);
                    
                    // Update active tab
                    document.querySelectorAll('.nav-menu a').forEach(l => l.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Update active section
                    document.querySelectorAll('.dashboard-section').forEach(s => s.classList.remove('active'));
                    document.getElementById(`${tab}-section`).classList.add('active');
                });
            }
        });
        
        // Tab switching for content editor subsections
        document.querySelectorAll('.section-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                // Update active tab
                document.querySelectorAll('.section-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                // Update active subsection
                const section = this.dataset.section;
                document.querySelectorAll('.content-section').forEach(s => s.classList.remove('active'));
                document.getElementById(`${section}-subsection`).classList.add('active');
            });
        });
        
        // Handle logout
        document.querySelector('a[href="?logout=1"]').addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to logout?')) {
                e.preventDefault();
            }
        });
        
        // Initialize based on URL parameter
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab') || 'dashboard';
        
        // Update active tab on page load
        document.querySelectorAll('.nav-menu a').forEach(link => {
            if (link.getAttribute('href').includes(`?tab=${tab}`)) {
                link.classList.add('active');
            }
        });
        
        // Update active section on page load
        document.querySelectorAll('.dashboard-section').forEach(section => {
            if (section.id === `${tab}-section`) {
                section.classList.add('active');
            }
        });
    </script>
</body>
</html>