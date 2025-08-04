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
    
    if ($action == 'add_giftcard') {
        $name = sanitize_input($_POST['name']);
        $rate = (float)$_POST['rate'];
        $description = sanitize_input($_POST['description']);
        
        if (empty($name) || $rate <= 0) {
            $error = 'Please fill in all required fields with valid values.';
        } else {
            // Handle image upload
            $image_path = '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $file_type = $_FILES['image']['type'];
                
                if (in_array($file_type, $allowed_types)) {
                    $upload_dir = '../uploads/giftcards/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '.' . $file_extension;
                    $filepath = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $filepath)) {
                        $image_path = 'uploads/giftcards/' . $filename;
                    } else {
                        $error = 'Failed to upload image.';
                    }
                } else {
                    $error = 'Please upload a valid image file (JPEG, PNG, GIF).';
                }
            }
            
            if (empty($error)) {
                $stmt = $pdo->prepare("INSERT INTO giftcards (name, rate, description, image, is_active) VALUES (?, ?, ?, ?, 1)");
                if ($stmt->execute([$name, $rate, $description, $image_path])) {
                    $success = 'Giftcard type added successfully.';
                } else {
                    $error = 'Failed to add giftcard type.';
                }
            }
        }
    } elseif ($action == 'update_giftcard') {
        $giftcard_id = (int)$_POST['giftcard_id'];
        $name = sanitize_input($_POST['name']);
        $rate = (float)$_POST['rate'];
        $description = sanitize_input($_POST['description']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if (empty($name) || $rate <= 0) {
            $error = 'Please fill in all required fields with valid values.';
        } else {
            $stmt = $pdo->prepare("UPDATE giftcards SET name = ?, rate = ?, description = ?, is_active = ? WHERE id = ?");
            if ($stmt->execute([$name, $rate, $description, $is_active, $giftcard_id])) {
                $success = 'Giftcard type updated successfully.';
            } else {
                $error = 'Failed to update giftcard type.';
            }
        }
    } elseif ($action == 'delete_giftcard') {
        $giftcard_id = (int)$_POST['giftcard_id'];
        
        $stmt = $pdo->prepare("DELETE FROM giftcards WHERE id = ?");
        if ($stmt->execute([$giftcard_id])) {
            $success = 'Giftcard type deleted successfully.';
        } else {
            $error = 'Failed to delete giftcard type.';
        }
    }
}

// Get all giftcard types
$stmt = $pdo->prepare("SELECT * FROM giftcards ORDER BY name");
$stmt->execute();
$giftcards = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<style>
/* Modern Giftcard Admin Cards Styling */
.giftcard-admin-card {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    border: 1px solid rgba(0, 0, 0, 0.08) !important;
    overflow: hidden;
}

.giftcard-admin-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15) !important;
    border-color: rgba(13, 110, 253, 0.2) !important;
}

.giftcard-admin-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #0d6efd, #0dcaf0);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.giftcard-admin-card:hover::before {
    opacity: 1;
}

/* Status Badge Styling */
.badge {
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.025em;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

/* Card Image Container */
.giftcard-image-container {
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 1rem;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 12px;
    margin-bottom: 1rem;
    transition: all 0.3s ease;
}

.giftcard-admin-card:hover .giftcard-image-container {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    transform: scale(1.02);
}

/* Placeholder Icon */
.giftcard-placeholder {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 50%;
    margin: 0 auto;
    transition: all 0.3s ease;
}

.giftcard-admin-card:hover .giftcard-placeholder {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    transform: scale(1.05);
}

/* Rate Display Styling */
.rate-display {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 12px;
    padding: 1rem;
    margin: 1rem 0;
    border: 1px solid rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
}

.giftcard-admin-card:hover .rate-display {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border-color: rgba(13, 110, 253, 0.2);
    transform: scale(1.02);
}

.rate-value {
    margin-bottom: 0.25rem;
}

.rate-label {
    font-size: 0.875rem;
    font-weight: 500;
}

/* Description Container */
.description-container {
    background: rgba(248, 249, 250, 0.8);
    border-radius: 8px;
    padding: 0.75rem;
    border-left: 3px solid #0d6efd;
    margin: 1rem 0;
}

/* Action Buttons */
.action-buttons .btn {
    transition: all 0.3s ease;
    font-weight: 600;
    font-size: 0.875rem;
    border-width: 2px;
    min-width: 80px;
}

.action-buttons .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
}

.btn-outline-primary:hover {
    background: linear-gradient(135deg, #0d6efd, #0b5ed7);
    border-color: #0d6efd;
}

.btn-outline-danger:hover {
    background: linear-gradient(135deg, #dc3545, #c82333);
    border-color: #dc3545;
}

/* Card Title */
.card-title {
    font-size: 1.1rem;
    line-height: 1.3;
    color: #212529;
    margin-bottom: 1rem;
}

/* Mobile Header */
.mobile-header {
    display: none;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.5rem;
    background-color: #0e2238;
    border-bottom: 1px solid #404040;
    margin-bottom: 2rem;
    border-radius: 12px;
    position: relative;
    z-index: 999;
}

.mobile-header-left {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.mobile-menu-btn {
    background: none;
    border: none;
    color: #ffffff;
    font-size: 1.5rem;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 8px;
    transition: background-color 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    z-index: 1000;
    position: relative;
}

.mobile-menu-btn:hover {
    background-color: rgba(255, 255, 255, 0.1);
}

.mobile-header-center {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.mobile-logo {
    width: 32px;
    height: 32px;
    background: #0e2238;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: white;
    font-size: 1rem;
}

.mobile-title {
    font-size: 1.2rem;
    font-weight: 700;
    color: #ffffff;
}

.mobile-header-right {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.mobile-icon-btn {
    background: none;
    border: none;
    color: #b0b0b0;
    font-size: 1.2rem;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 50%;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
}

.mobile-icon-btn:hover {
    background-color: rgba(255, 255, 255, 0.1);
    color: #ffffff;
}

.mobile-user-btn {
    background: #0e2238;
    color: white;
}

/* Mobile Overlay */
.mobile-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: rgba(0, 0, 0, 0.8);
    z-index: 1000;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.mobile-overlay.active {
    opacity: 1;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .page-header {
        display: none;
    }
    
    .mobile-header {
        display: flex;
    }
    
    .giftcard-admin-card {
        margin-bottom: 1rem;
    }
    
    .card-body {
        padding: 1rem !important;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 0.5rem !important;
    }
    
    .action-buttons .btn {
        width: 100%;
        min-width: auto;
    }
    
    .rate-display {
        padding: 0.75rem;
    }
    
    .card-title {
        font-size: 1rem;
    }
    
    /* Mobile Sidebar */
    .sidebar {
        position: fixed;
        left: 0;
        top: 0;
        height: 100vh;
        width: 280px;
        z-index: 1001;
        transform: translateX(-100%);
        transition: transform 0.3s ease;
    }
    
    .sidebar.mobile-open {
        transform: translateX(0);
    }
    
    .main-content {
        margin-left: 0;
    }
}

/* Loading animation for cards */
@keyframes cardFadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.giftcard-admin-card {
    animation: cardFadeIn 0.6s ease-out;
}

/* Stagger animation for multiple cards */
.giftcard-admin-card:nth-child(1) { animation-delay: 0.1s; }
.giftcard-admin-card:nth-child(2) { animation-delay: 0.2s; }
.giftcard-admin-card:nth-child(3) { animation-delay: 0.3s; }
.giftcard-admin-card:nth-child(4) { animation-delay: 0.4s; }
.giftcard-admin-card:nth-child(5) { animation-delay: 0.5s; }
.giftcard-admin-card:nth-child(6) { animation-delay: 0.6s; }
</style>

<div class="container-fluid">
    <!-- Mobile Overlay -->
    <div class="mobile-overlay" id="mobileOverlay"></div>
    
    <div class="row">
        <?php include 'sidebar.php'; ?>
        
        <div class="col-md-9 col-lg-10 main-content">
            <!-- Mobile Header -->
            <div class="mobile-header">
                <div class="mobile-header-left">
                    <button class="mobile-menu-btn" id="mobileMenuBtn">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
                
                <div class="mobile-header-center">
                    <div class="mobile-logo">A</div>
                    <div class="mobile-title">Giftcard Types</div>
                </div>
                
                <div class="mobile-header-right">
                    <button class="mobile-icon-btn" id="mobileNotificationsBtn" title="Notifications">
                        <i class="fas fa-bell"></i>
                    </button>
                    <button class="mobile-icon-btn mobile-user-btn" id="mobileProfileBtn" title="Admin Profile">
                        <i class="fas fa-user-shield"></i>
                    </button>
                </div>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-gift me-2"></i>Giftcard Types Management</h2>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addGiftcardModal">
                    <i class="fas fa-plus me-2"></i>Add New Giftcard
                </button>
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
            
            <!-- Giftcard Types Grid -->
            <div class="row g-4">
                <?php foreach ($giftcards as $giftcard): ?>
                    <div class="col-6 col-md-6 col-lg-4">
                        <div class="card h-100 giftcard-admin-card shadow-sm border-0 rounded-3">
                            <div class="card-body p-4 text-center position-relative">
                                <!-- Status Badge -->
                                <div class="position-absolute top-0 end-0 mt-3 me-3">
                                    <span class="badge <?php echo $giftcard['is_active'] ? 'bg-success bg-opacity-90' : 'bg-secondary bg-opacity-75'; ?> rounded-pill px-3 py-2">
                                        <i class="fas <?php echo $giftcard['is_active'] ? 'fa-check-circle' : 'fa-pause-circle'; ?> me-1"></i>
                                        <?php echo $giftcard['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </div>
                                
                                <!-- Card Image/Icon -->
                                <div class="giftcard-icon mb-4">
                                    <?php if ($giftcard['image']): ?>
                                        <div class="giftcard-image-container">
                                            <img src="../<?php echo htmlspecialchars($giftcard['image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($giftcard['name']); ?>" 
                                                 class="img-fluid rounded-3 shadow-sm" style="max-height: 100px; width: auto;">
                                        </div>
                                    <?php else: ?>
                                        <div class="giftcard-placeholder">
                                            <i class="fas fa-gift fa-3x text-primary opacity-75"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Card Title -->
                                <h5 class="card-title fw-bold text-dark mb-3"><?php echo htmlspecialchars($giftcard['name']); ?></h5>
                                
                                <!-- Rate Display -->
                                <div class="rate-display mb-3">
                                    <div class="rate-value">
                                        <span class="h4 fw-bold text-primary mb-0">₦<?php echo number_format($giftcard['rate'], 2); ?></span>
                                    </div>
                                    <div class="rate-label">
                                        <small class="text-muted fw-medium">per $1 USD</small>
                                    </div>
                                </div>
                                
                                <!-- Description -->
                                <?php if ($giftcard['description']): ?>
                                    <div class="description-container mb-4">
                                        <p class="card-text text-muted small lh-sm">
                                            <?php echo htmlspecialchars($giftcard['description']); ?>
                                        </p>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Action Buttons -->
                                <div class="action-buttons d-flex justify-content-center gap-2">
                                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" 
                                            onclick="editGiftcard(<?php echo $giftcard['id']; ?>, '<?php echo addslashes(htmlspecialchars($giftcard['name'])); ?>', <?php echo $giftcard['rate']; ?>, '<?php echo addslashes(htmlspecialchars($giftcard['description'])); ?>', <?php echo $giftcard['is_active']; ?>)">
                                        <i class="fas fa-edit me-1"></i>Edit
                                    </button>
                                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" 
                                            onclick="deleteGiftcard(<?php echo $giftcard['id']; ?>, '<?php echo addslashes(htmlspecialchars($giftcard['name'])); ?>')">
                                        <i class="fas fa-trash me-1"></i>Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if (empty($giftcards)): ?>
                <div class="text-center text-muted py-5">
                    <i class="fas fa-gift fa-3x mb-3"></i>
                    <p>No giftcard types found. Add your first giftcard type above!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Giftcard Modal -->
<div class="modal fade" id="addGiftcardModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Giftcard Type</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_giftcard">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Giftcard Name *</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="rate" class="form-label">Exchange Rate (₦ per $1 USD) *</label>
                        <input type="number" class="form-control" id="rate" name="rate" step="0.01" min="0" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="image" class="form-label">Giftcard Image</label>
                        <input type="file" class="form-control" id="image" name="image" accept="image/*">
                        <small class="text-muted">Upload an image for this giftcard type (optional)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Giftcard</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Giftcard Modal -->
<div class="modal fade" id="editGiftcardModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Giftcard Type</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_giftcard">
                    <input type="hidden" name="giftcard_id" id="edit_giftcard_id">
                    
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Giftcard Name *</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_rate" class="form-label">Exchange Rate (₦ per $1 USD) *</label>
                        <input type="number" class="form-control" id="edit_rate" name="rate" step="0.01" min="0" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_description" class="form-label">Description</label>
                        <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="edit_is_active" name="is_active">
                            <label class="form-check-label" for="edit_is_active">
                                Active (available for users)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Giftcard</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Function to edit giftcard
function editGiftcard(id, name, rate, description, isActive) {
    document.getElementById('edit_giftcard_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_rate').value = rate;
    document.getElementById('edit_description').value = description;
    document.getElementById('edit_is_active').checked = isActive == 1;
    
    $('#editGiftcardModal').modal('show');
}

// Function to delete giftcard
function deleteGiftcard(id, name) {
    if (confirm('Are you sure you want to delete the giftcard type "' + name + '"? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_giftcard">
            <input type="hidden" name="giftcard_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Mobile Menu Functionality
document.addEventListener('DOMContentLoaded', function() {
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.getElementById('sidebar');
    const mobileOverlay = document.getElementById('mobileOverlay');
    
    console.log('Mobile menu button element:', mobileMenuBtn);
    console.log('Sidebar element:', sidebar);
    console.log('Mobile overlay element:', mobileOverlay);
    
    // Toggle mobile menu
    if (mobileMenuBtn) {
        console.log('Mobile menu button found and event listener attached');
        
        mobileMenuBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Mobile menu button clicked');
            
            const isOpen = sidebar.classList.contains('mobile-open');
            console.log('Sidebar before toggle:', isOpen);
            
            if (isOpen) {
                // Close menu
                sidebar.classList.remove('mobile-open');
                mobileOverlay.classList.remove('active');
                document.body.style.overflow = '';
            } else {
                // Open menu
                sidebar.classList.add('mobile-open');
                mobileOverlay.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
            
            console.log('Sidebar after toggle:', sidebar.classList.contains('mobile-open'));
            console.log('Overlay active class:', mobileOverlay.classList.contains('active'));
            console.log('Sidebar transform:', window.getComputedStyle(sidebar).transform);
        });
    } else {
        console.error('Mobile menu button not found!');
    }
    
    // Close mobile menu when clicking overlay
    if (mobileOverlay) {
        mobileOverlay.addEventListener('click', function() {
            sidebar.classList.remove('mobile-open');
            mobileOverlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }
    
    // Close mobile menu when clicking close button in sidebar
    const closeSidebarBtn = document.getElementById('closeSidebar');
    if (closeSidebarBtn) {
        closeSidebarBtn.addEventListener('click', function() {
            sidebar.classList.remove('mobile-open');
            mobileOverlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }
    
    // Close mobile menu when clicking on a nav link
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('mobile-open');
                mobileOverlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });
    
    // Close mobile menu on window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('mobile-open');
            mobileOverlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
    
    // Mobile header buttons functionality
    const mobileNotificationsBtn = document.getElementById('mobileNotificationsBtn');
    const mobileProfileBtn = document.getElementById('mobileProfileBtn');
    
    console.log('Mobile notifications button element:', mobileNotificationsBtn);
    console.log('Mobile profile button element:', mobileProfileBtn);
    
    // Mobile notifications button click
    if (mobileNotificationsBtn) {
        mobileNotificationsBtn.addEventListener('click', function() {
            console.log('Mobile notifications button clicked');
            alert('Notifications functionality coming soon!');
        });
    }
    
    // Mobile profile button click
    if (mobileProfileBtn) {
        mobileProfileBtn.addEventListener('click', function() {
            console.log('Mobile profile button clicked');
            window.location.href = 'profile.php';
        });
    }
});

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    $('.alert').fadeOut();
}, 5000);
</script>

<?php include '../includes/footer.php'; ?> 