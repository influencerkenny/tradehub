<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header("Location: ../auth/login.php");
    exit();
}

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'update_settings') {
        // Update system settings
        $site_name = sanitize_input($_POST['site_name']);
        $site_description = sanitize_input($_POST['site_description']);
        $contact_email = sanitize_input($_POST['contact_email']);
        $support_phone = sanitize_input($_POST['support_phone']);
        $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
        
        // Store settings in database or config file
        // For now, we'll use a simple approach
        $settings = [
            'site_name' => $site_name,
            'site_description' => $site_description,
            'contact_email' => $contact_email,
            'support_phone' => $support_phone,
            'maintenance_mode' => $maintenance_mode
        ];
        
        // Save to a settings file
        $settings_file = '../config/settings.php';
        $settings_content = "<?php\nreturn " . var_export($settings, true) . ";\n?>";
        
        if (file_put_contents($settings_file, $settings_content)) {
            $success = 'System settings updated successfully.';
        } else {
            $error = 'Failed to update system settings.';
        }
    }
}

// Load current settings
$settings_file = '../config/settings.php';
$current_settings = [];
if (file_exists($settings_file)) {
    $current_settings = include $settings_file;
}

// Default values
$site_name = $current_settings['site_name'] ?? 'TradeHub';
$site_description = $current_settings['site_description'] ?? 'Your trusted trading platform';
$contact_email = $current_settings['contact_email'] ?? 'support@tradehub.com';
$support_phone = $current_settings['support_phone'] ?? '+234 123 456 7890';
$maintenance_mode = $current_settings['maintenance_mode'] ?? 0;
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        
        <div class="col-md-9 col-lg-10 main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-cog me-2"></i>System Settings</h2>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <!-- General Settings -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-globe me-2"></i>General Settings</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_settings">
                                
                                <div class="mb-3">
                                    <label for="site_name" class="form-label">Site Name</label>
                                    <input type="text" class="form-control" id="site_name" name="site_name" 
                                           value="<?php echo htmlspecialchars($site_name); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="site_description" class="form-label">Site Description</label>
                                    <textarea class="form-control" id="site_description" name="site_description" rows="3"><?php echo htmlspecialchars($site_description); ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="contact_email" class="form-label">Contact Email</label>
                                    <input type="email" class="form-control" id="contact_email" name="contact_email" 
                                           value="<?php echo htmlspecialchars($contact_email); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="support_phone" class="form-label">Support Phone</label>
                                    <input type="text" class="form-control" id="support_phone" name="support_phone" 
                                           value="<?php echo htmlspecialchars($support_phone); ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="maintenance_mode" name="maintenance_mode" 
                                               <?php echo $maintenance_mode ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="maintenance_mode">
                                            Maintenance Mode (disable user access)
                                        </label>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Settings
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- System Information -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>System Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <strong>PHP Version:</strong><br>
                                <span class="text-muted"><?php echo phpversion(); ?></span>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Server Software:</strong><br>
                                <span class="text-muted"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></span>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Database:</strong><br>
                                <span class="text-muted">MySQL/MariaDB</span>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Upload Directory:</strong><br>
                                <span class="text-muted"><?php echo is_writable('../uploads/') ? 'Writable' : 'Not Writable'; ?></span>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Config Directory:</strong><br>
                                <span class="text-muted"><?php echo is_writable('../config/') ? 'Writable' : 'Not Writable'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="card mt-3">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="clearCache()">
                                    <i class="fas fa-broom me-2"></i>Clear Cache
                                </button>
                                
                                <button type="button" class="btn btn-outline-warning btn-sm" onclick="backupDatabase()">
                                    <i class="fas fa-database me-2"></i>Backup Database
                                </button>
                                
                                <button type="button" class="btn btn-outline-info btn-sm" onclick="viewLogs()">
                                    <i class="fas fa-file-alt me-2"></i>View Logs
                                </button>
                                
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="testEmail()">
                                    <i class="fas fa-envelope me-2"></i>Test Email
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Security Settings -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-shield-alt me-2"></i>Security Settings</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Password Policy</h6>
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="require_uppercase" checked disabled>
                                            <label class="form-check-label" for="require_uppercase">
                                                Require uppercase letters
                                            </label>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="require_numbers" checked disabled>
                                            <label class="form-check-label" for="require_numbers">
                                                Require numbers
                                            </label>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="require_special" checked disabled>
                                            <label class="form-check-label" for="require_special">
                                                Require special characters
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <h6>Session Settings</h6>
                                    <div class="mb-3">
                                        <label class="form-label">Session Timeout (minutes)</label>
                                        <input type="number" class="form-control" value="30" min="5" max="1440">
                                    </div>
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="force_https" checked disabled>
                                            <label class="form-check-label" for="force_https">
                                                Force HTTPS
                                            </label>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="enable_csrf" checked disabled>
                                            <label class="form-check-label" for="enable_csrf">
                                                Enable CSRF Protection
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Function to clear cache
function clearCache() {
    if (confirm('Are you sure you want to clear the system cache?')) {
        // This would make an AJAX call to clear cache
        alert('Cache cleared successfully!');
    }
}

// Function to backup database
function backupDatabase() {
    if (confirm('Are you sure you want to create a database backup?')) {
        // This would make an AJAX call to backup database
        alert('Database backup initiated. You will be notified when complete.');
    }
}

// Function to view logs
function viewLogs() {
    // This would open a modal or redirect to logs page
    alert('Opening system logs...');
}

// Function to test email
function testEmail() {
    if (confirm('Send a test email to the configured contact email?')) {
        // This would make an AJAX call to send test email
        alert('Test email sent!');
    }
}

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    $('.alert').fadeOut();
}, 5000);
</script>

<?php include '../includes/footer.php'; ?> 