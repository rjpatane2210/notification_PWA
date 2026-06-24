<?php
/**
 * PWA Installation Guide (install.php)
 * Explains how users can add the application to their home screen on Android, iOS, or Desktop.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Require user to be logged in to view installation instructions
requireUserLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install PWA - PWA Notification System</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#6366f1">
    <link rel="icon" type="image/png" href="assets/icon-192.png">
</head>
<body>
    <header>
        <div class="nav-container">
            <a href="index.php" class="logo">
                <img src="assets/icon-192.png" alt="Logo">
                <span>PWA Push</span>
            </a>
            <div class="nav-links">
                <a href="index.php">Back to App</a>
            </div>
        </div>
    </header>

    <main>
        <div class="card">
            <div class="card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                PWA Installation Guide
            </div>
            <p style="color: var(--text-secondary); margin-bottom: 2rem;">
                To enable Web Push Notifications, you must run this application from your device home screen. Follow the instructions below for your specific operating system.
            </p>

            <div style="display: flex; flex-direction: column; gap: 2.5rem;">
                
                <!-- Android Guide -->
                <div>
                    <h3 style="margin-bottom: 1rem; color: var(--primary); display: flex; align-items: center; gap: 0.5rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg>
                        Android (Google Chrome)
                    </h3>
                    <div class="install-guide">
                        <div class="step-card">
                            <div class="step-num">1</div>
                            <div class="step-desc">
                                <h4>Open browser menu</h4>
                                <p>Tap the three vertical dots (menu icon) in the top-right corner of Chrome.</p>
                            </div>
                        </div>
                        <div class="step-card">
                            <div class="step-num">2</div>
                            <div class="step-desc">
                                <h4>Select Install</h4>
                                <p>Tap on <strong>"Install app"</strong> or <strong>"Add to Home screen"</strong> in the list.</p>
                            </div>
                        </div>
                        <div class="step-card">
                            <div class="step-num">3</div>
                            <div class="step-desc">
                                <h4>Confirm and Open</h4>
                                <p>Tap <strong>"Install"</strong> in the prompt. Once installed, launch the app from your home screen icon.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- iOS Safari Guide -->
                <div>
                    <h3 style="margin-bottom: 1rem; color: #a855f7; display: flex; align-items: center; gap: 0.5rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                        iOS / iPhone (Apple Safari)
                    </h3>
                    <div class="install-guide">
                        <div class="step-card">
                            <div class="step-num">1</div>
                            <div class="step-desc">
                                <h4>Tap the Share button</h4>
                                <p>Tap the <strong>Share</strong> icon (square with upward arrow) in the Safari bottom toolbar.</p>
                            </div>
                        </div>
                        <div class="step-card">
                            <div class="step-num">2</div>
                            <div class="step-desc">
                                <h4>Add to Home Screen</h4>
                                <p>Scroll down the share menu list and tap on <strong>"Add to Home Screen"</strong>.</p>
                            </div>
                        </div>
                        <div class="step-card">
                            <div class="step-num">3</div>
                            <div class="step-desc">
                                <h4>Confirm and Open</h4>
                                <p>Tap <strong>"Add"</strong> in the top-right corner. Open the app from your home screen.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Desktop Guide -->
                <div>
                    <h3 style="margin-bottom: 1rem; color: var(--text-primary); display: flex; align-items: center; gap: 0.5rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
                        Desktop (Chrome / Edge)
                    </h3>
                    <div class="install-guide">
                        <div class="step-card">
                            <div class="step-num">1</div>
                            <div class="step-desc">
                                <h4>Look at the Address Bar</h4>
                                <p>Click the <strong>Install</strong> icon (computer screen with a down arrow) on the right side of your URL address bar.</p>
                            </div>
                        </div>
                        <div class="step-card">
                            <div class="step-num">2</div>
                            <div class="step-desc">
                                <h4>Confirm Installation</h4>
                                <p>Click <strong>"Install"</strong> in the browser prompt to launch the standalone desktop window.</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            
            <div style="margin-top: 3rem; text-align: center;">
                <p style="color: var(--text-secondary); margin-bottom: 1rem; font-size: 0.9rem;">
                    Once you open the installed app, you will be prompted to enable push notifications immediately.
                </p>
                <a href="index.php" class="btn btn-secondary">
                    Back to Mobile View
                </a>
            </div>
        </div>
    </main>

    <footer>
        &copy; <?php echo date('Y'); ?> PWA Notification System. All rights reserved.
    </footer>
</body>
</html>
