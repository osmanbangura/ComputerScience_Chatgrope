<?php
// chat.php
session_start();

// Access Control: If the user is not authenticated, bounce them to the landing portal
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

require_once 'config/db_connect.php';

// Fetch the available chat channels from the database
try {
    $channel_stmt = $pdo->query("SELECT id, name, description FROM channels ORDER BY id ASC");
    $channels = $channel_stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching system rooms: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MMTU Chat Workspace</title>
    <!-- Direct Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Direct Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        /* CSS THEME VARIABLES - Matches the deep professional blue of your index page */
        :root {
            --theme-blue: #0f4c81;        /* Primary Deep Blue */
            --theme-blue-hover: #155a96;  /* Slightly lighter for hover states */
            --theme-blue-light: #e6f0fa;  /* Ultra light background tint for active states */
        }

        body {
            background-color: #f8f9fa; 
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        
        /* Layout Panels */
        .workspace-container {
            height: calc(100vh - 60px); 
        }
        
        .sidebar-panel {
            background-color: #ffffff;
            border-right: 1px solid #e9ecef;
            height: 100%;
        }

        .chat-panel {
            height: 100%;
            background-color: #f8f9fa;
        }

        /* Message feed scrolling viewport */
        #chat-window {
            flex-grow: 1;
            background-color: #ffffff;
            border-radius: 16px;
            border: 1px solid #eef0f3;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
        }

        /* Professional Channel Navigation Items (Cleaned - No # symbols) */
        .channel-link {
            transition: all 0.2s ease;
            border-radius: 10px;
            color: #495057;
            font-weight: 500;
            text-decoration: none;
        }
        .channel-link:hover {
            background-color: #f1f3f5;
            color: var(--theme-blue-hover);
        }
        .channel-link.active {
            background-color: var(--theme-blue-light);
            color: var(--theme-blue);
            font-weight: 600;
        }

        /* Advanced Chat Bubbles */
        .msg-row {
            display: flex;
            margin-bottom: 1rem;
            width: 100%;
        }
        .msg-row.incoming {
            justify-content: flex-start;
        }
        .msg-row.outgoing {
            justify-content: flex-end;
        }

        .msg-bubble {
            max-width: 70%;
            padding: 12px 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
        }
        .incoming .msg-bubble {
            background-color: #f1f3f5;
            color: #212529;
            border-radius: 4px 16px 16px 16px;
        }
        .outgoing .msg-bubble {
            background-color: var(--theme-blue); 
            color: #ffffff;
            border-radius: 16px 4px 16px 16px;
        }

        /* Form Customizations */
        .chat-input-card {
            border: 1px solid #eef0f3;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.04) !important;
            border-radius: 12px;
        }
        .btn-theme-send {
            background-color: var(--theme-blue);
            color: white;
        }
        .btn-theme-send:hover {
            background-color: var(--theme-blue-hover);
            color: white;
        }

        /* Dynamic Badge Coloring overrides */
        .bg-theme-badge {
            background-color: var(--theme-blue);
            color: white;
        }
        .bg-theme-badge-subtle {
            background-color: var(--theme-blue-light);
            color: var(--theme-blue);
        }
        .text-theme {
            color: var(--theme-blue) !important;
        }

        @media (min-width: 768px) {
            .mobile-top-nav {
                display: none !important;
            }
            .workspace-container {
                height: 100vh; 
            }
        }
    </style>
</head>
<body>

    <!-- 1. MOBILE RESPONSIVE TOP NAVBAR -->
    <nav class="navbar navbar-expand-md mobile-top-nav bg-white border-bottom px-3 py-2 shadow-sm d-flex justify-content-between align-items-center">
        <button class="btn btn-light text-theme border" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar">
            <i class="bi bi-list fs-4"></i>
        </button>
        <div class="d-flex align-items-center">
            <i class="bi bi-cpu text-theme fs-4 me-2"></i>
            <span class="fw-bold text-dark h6 mb-0">MMTU CS Portal</span>
        </div>
        <div class="rounded-circle bg-theme-badge d-flex align-items-center justify-content-center fw-bold small" style="width: 35px; height: 35px;">
            <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1)); ?>
        </div>
    </nav>

    <!-- MAIN CORE WORKSPACE WRAPPER -->
    <div class="container-fluid p-0 workspace-container">
        <div class="row g-0 h-100">
            
            <!-- 2. DESKTOP SIDEBAR PANEL -->
            <div class="col-md-4 col-lg-3 sidebar-panel d-none d-md-flex flex-column p-4 justify-content-between">
                <?php include_sidebar_content($channels); ?>
            </div>

            <!-- 3. MAIN CHAT AREA VIEWPORT -->
            <div class="col-12 col-md-8 col-lg-9 chat-panel d-flex flex-column p-3 p-md-4">
                
                <!-- Active Room Title Tray -->
                <div class="d-flex align-items-center justify-content-between mb-3 px-1">
                    <div>
                        <h3 class="fw-bold text-dark mb-0 d-flex align-items-center">
                            <span id="active-channel-title">general</span>
                        </h3>
                    </div>
                    <div class="text-muted small d-none d-sm-flex align-items-center bg-white px-3 py-1.5 rounded-pill border">
                        <span class="spinner-grow text-success spinner-grow-sm me-2" role="status"></span>
                        <span>MMTU Server Connected</span>
                    </div>
                </div>

                <!-- Scrollable Chat Stream Container -->
                <div id="chat-window" class="p-4 mb-3 overflow-auto">
                    <div class="text-center text-muted my-5 py-5">
                        <div class="spinner-border text-theme spinner-border-sm mb-2" role="status"></div>
                        <p class="small mb-0 text-secondary">Synchronizing department channels...</p>
                    </div>
                </div>

                <!-- Message Input & File Upload Tray -->
                <div class="px-0">
                    <form id="chat-form" class="card chat-input-card border-0 overflow-hidden bg-white" autocomplete="off">
                        <!-- Hidden file input to intercept operating system document selection streams -->
                        <input type="file" id="file-input" style="display: none;" accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip">
                        
                        <div class="input-group">
                            <!-- Paperclip Attachment Access Point -->
                            <button type="button" class="btn btn-light bg-white border-0 px-3 text-secondary" id="btn-attach" title="Attach a file">
                                <i class="bi bi-paperclip fs-5"></i>
                            </button>
                            
                            <!-- Text Input Box -->
                            <input type="text" 
                                   id="message-input" 
                                   class="form-control border-0 px-3 py-3 bg-white text-dark" 
                                   placeholder="Type your message to the department here..." style="box-shadow: none;">
                            
                            <!-- Send Action Interface Trigger -->
                            <button class="btn btn-theme-send px-4 border-0 m-1 rounded-3" type="submit" id="btn-send">
                                <i class="bi bi-send-fill fs-5"></i>
                            </button>
                        </div>
                    </form>
                    
                    <!-- Dynamic File Upload Engine Status Message Banner -->
                    <div id="upload-status-tray" class="mt-2 px-2 small d-none text-muted">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                        <span id="upload-status-text">Processing server media storage stream...</span>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- 4. MOBILE OFFCANVAS DRAWER -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel" style="width: 280px;">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold text-dark" id="mobileSidebarLabel">
                <i class="bi bi-cpu text-theme me-2"></i>Navigation Menu
            </h5>
            <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column justify-content-between p-3">
            <?php include_sidebar_content($channels, true); ?>
        </div>
    </div>

    <!-- Reusable PHP Sidebar Template block -->
    <?php 
    function include_sidebar_content($channels, $isMobile = false) {
        global $_SESSION;
        ?>
        <div>
            <?php if(!$isMobile): ?>
            <!-- Brand Badge -->
            <div class="d-flex align-items-center mb-4 pb-3 border-bottom">
                <div class="p-2.5 bg-theme-badge-subtle text-theme rounded-3 me-3">
                    <i class="bi bi-cpu fs-4"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-0 text-dark">MMTU CS Hub</h6>
                    <small class="text-muted tracking-wider text-uppercase fw-semibold" style="font-size: 9px;">Internal System</small>
                </div>
            </div>
            <?php endif; ?>

            <!-- Channels Listing Loop -->
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center px-2 mb-2">
                    <span class="text-muted text-uppercase fw-bold tracking-wider" style="font-size: 11px;">Chat Channels</span>
                    <i class="bi bi-chat-left-dots text-muted small"></i>
                </div>
                <div class="nav flex-column nav-pills" id="channels-list">
                    <?php foreach ($channels as $index => $room): ?>
                        <a href="#" 
                           class="nav-link channel-link px-3 py-2.5 mb-1 d-flex align-items-center <?php echo $index === 0 ? 'active' : ''; ?>" 
                           data-channel-id="<?php echo $room['id']; ?>"
                           data-channel-name="<?php echo htmlspecialchars($room['name']); ?>"
                           <?php echo $isMobile ? 'data-bs-dismiss="offcanvas"' : ''; ?>>
                            <span class="text-truncate"><?php echo htmlspecialchars($room['name']); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- User Information Tray -->
        <div class="p-3 bg-light rounded-4 border d-flex align-items-center justify-content-between shadow-sm">
            <div class="d-flex align-items-center overflow-hidden me-2">
                <div class="rounded-circle bg-theme-badge d-flex align-items-center justify-content-center fw-bold me-2.5 shadow-sm" style="width: 40px; height: 40px; min-width: 40px;">
                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1)); ?>
                </div>
                <div class="overflow-hidden">
                    <h6 class="fw-bold mb-0 text-dark text-truncate small"><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></h6>
                    <span class="badge bg-theme-badge-subtle text-theme text-uppercase px-2" style="font-size: 9px;"><?php echo htmlspecialchars($_SESSION['role']); ?></span>
                </div>
            </div>
            <a href="logout.php" class="btn btn-outline-danger btn-sm border-0 rounded-3" title="Sign Out">
                <i class="bi bi-box-arrow-right fs-5"></i>
            </a>
        </div>
        <?php
    }
    ?>

    <!-- Safe Bridge to pass the logged in user ID to JavaScript -->
    <script>
        const CURRENT_USER_ID = <?php echo json_encode($_SESSION['user_id']); ?>;

        // Automatically request browser desktop notification permissions on login
        document.addEventListener("DOMContentLoaded", function() {
            if ("Notification" in window && Notification.permission === "default") {
                Notification.requestPermission().then(permission => {
                    console.log("Desktop notification permission status:", permission);
                });
            }
        });
    </script>

    <!-- Direct Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Internal Chat Polling Engine File (Points to your exact folder location) -->
    <script src="assets/js/chat.js"></script>
</body>
</html>