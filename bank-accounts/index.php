<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!is_logged_in()) {
    header("Location: ../auth/login.php");
    exit();
}

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add') {
        $account_name = sanitize_input($_POST['account_name']);
        $account_number = sanitize_input($_POST['account_number']);
        $bank_name = sanitize_input($_POST['bank_name']);
        $account_type = sanitize_input($_POST['account_type']);
        $is_default = isset($_POST['is_default']) ? 1 : 0;
        
        if (empty($account_name) || empty($account_number) || empty($bank_name) || empty($account_type)) {
            $error = 'Please fill in all required fields.';
        } elseif (!is_numeric($account_number) || strlen($account_number) < 10) {
            $error = 'Please enter a valid account number (minimum 10 digits).';
        } else {
            // If this is set as default, unset other defaults for this user
            if ($is_default) {
                $stmt = $pdo->prepare("UPDATE bank_accounts SET is_default = 0 WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
            }
            
            // Check if account number already exists for this user
            $stmt = $pdo->prepare("SELECT id FROM bank_accounts WHERE user_id = ? AND account_number = ?");
            $stmt->execute([$_SESSION['user_id'], $account_number]);
            
            if ($stmt->fetch()) {
                $error = 'This account number is already registered.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO bank_accounts (user_id, account_name, account_number, bank_name, account_type, is_default) VALUES (?, ?, ?, ?, ?, ?)");
                
                if ($stmt->execute([$_SESSION['user_id'], $account_name, $account_number, $bank_name, $account_type, $is_default])) {
                    $success = 'Bank account added successfully.';
                } else {
                    $error = 'Failed to add bank account. Please try again.';
                }
            }
        }
    } elseif ($action == 'update') {
        $account_id = (int)$_POST['account_id'];
        $account_name = sanitize_input($_POST['account_name']);
        $account_number = sanitize_input($_POST['account_number']);
        $bank_name = sanitize_input($_POST['bank_name']);
        $account_type = sanitize_input($_POST['account_type']);
        $is_default = isset($_POST['is_default']) ? 1 : 0;
        
        if (empty($account_name) || empty($account_number) || empty($bank_name) || empty($account_type)) {
            $error = 'Please fill in all required fields.';
        } elseif (!is_numeric($account_number) || strlen($account_number) < 10) {
            $error = 'Please enter a valid account number (minimum 10 digits).';
        } else {
            // If this is set as default, unset other defaults for this user
            if ($is_default) {
                $stmt = $pdo->prepare("UPDATE bank_accounts SET is_default = 0 WHERE user_id = ? AND id != ?");
                $stmt->execute([$_SESSION['user_id'], $account_id]);
            }
            
            // Check if account number already exists for this user (excluding current account)
            $stmt = $pdo->prepare("SELECT id FROM bank_accounts WHERE user_id = ? AND account_number = ? AND id != ?");
            $stmt->execute([$_SESSION['user_id'], $account_number, $account_id]);
            
            if ($stmt->fetch()) {
                $error = 'This account number is already registered.';
            } else {
                $stmt = $pdo->prepare("UPDATE bank_accounts SET account_name = ?, account_number = ?, bank_name = ?, account_type = ?, is_default = ? WHERE id = ? AND user_id = ?");
                
                if ($stmt->execute([$account_name, $account_number, $bank_name, $account_type, $is_default, $account_id, $_SESSION['user_id']])) {
                    $success = 'Bank account updated successfully.';
                } else {
                    $error = 'Failed to update bank account. Please try again.';
                }
            }
        }
    } elseif ($action == 'delete') {
        $account_id = (int)$_POST['account_id'];
        
        $stmt = $pdo->prepare("DELETE FROM bank_accounts WHERE id = ? AND user_id = ?");
        
        if ($stmt->execute([$account_id, $_SESSION['user_id']])) {
            $success = 'Bank account deleted successfully.';
        } else {
            $error = 'Failed to delete bank account. Please try again.';
        }
    } elseif ($action == 'set_default') {
        $account_id = (int)$_POST['account_id'];
        
        // Unset all defaults for this user
        $stmt = $pdo->prepare("UPDATE bank_accounts SET is_default = 0 WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        
        // Set the selected account as default
        $stmt = $pdo->prepare("UPDATE bank_accounts SET is_default = 1 WHERE id = ? AND user_id = ?");
        
        if ($stmt->execute([$account_id, $_SESSION['user_id']])) {
            $success = 'Default bank account updated successfully.';
        } else {
            $error = 'Failed to update default bank account. Please try again.';
        }
    }
}

// Get user's bank accounts
$stmt = $pdo->prepare("SELECT * FROM bank_accounts WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$bank_accounts = $stmt->fetchAll();

// Get default account
$stmt = $pdo->prepare("SELECT * FROM bank_accounts WHERE user_id = ? AND is_default = 1 LIMIT 1");
$stmt->execute([$_SESSION['user_id']]);
$default_account = $stmt->fetch();
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="col-md-9 col-lg-10 main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-university me-2"></i>Bank Accounts</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBankAccountModal">
                    <i class="fas fa-plus me-2"></i>Add Bank Account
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
            
            <!-- Default Account Display -->
            <?php if ($default_account): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-primary">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-star me-2"></i>Default Bank Account</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <strong>Account Name:</strong><br>
                                        <?php echo htmlspecialchars($default_account['account_name']); ?>
                                    </div>
                                    <div class="col-md-3">
                                        <strong>Account Number:</strong><br>
                                        <?php echo htmlspecialchars($default_account['account_number']); ?>
                                    </div>
                                    <div class="col-md-3">
                                        <strong>Bank Name:</strong><br>
                                        <?php echo htmlspecialchars($default_account['bank_name']); ?>
                                    </div>
                                    <div class="col-md-3">
                                        <strong>Account Type:</strong><br>
                                        <?php echo ucfirst($default_account['account_type']); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Bank Accounts List -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Your Bank Accounts</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($bank_accounts)): ?>
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-university fa-3x mb-3"></i>
                                    <p>No bank accounts added yet. Add your first bank account to receive payments!</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Account Name</th>
                                                <th>Account Number</th>
                                                <th>Bank Name</th>
                                                <th>Account Type</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($bank_accounts as $account): ?>
                                                <tr>
                                                    <td>
                                                        <?php echo htmlspecialchars($account['account_name']); ?>
                                                        <?php if ($account['is_default']): ?>
                                                            <span class="badge bg-warning ms-2">Default</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($account['account_number']); ?></td>
                                                    <td><?php echo htmlspecialchars($account['bank_name']); ?></td>
                                                    <td><?php echo ucfirst($account['account_type']); ?></td>
                                                    <td>
                                                        <?php if ($account['is_active']): ?>
                                                            <span class="badge bg-success">Active</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">Inactive</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <?php if (!$account['is_default']): ?>
                                                                <button class="btn btn-sm btn-outline-primary" 
                                                                        onclick="setDefaultAccount(<?php echo $account['id']; ?>)">
                                                                    <i class="fas fa-star"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                            <button class="btn btn-sm btn-outline-secondary" 
                                                                    onclick="editBankAccount(<?php echo $account['id']; ?>)">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-outline-danger" 
                                                                    onclick="deleteBankAccount(<?php echo $account['id']; ?>)">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Bank Account Modal -->
<div class="modal fade" id="addBankAccountModal" tabindex="-1" aria-labelledby="addBankAccountModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addBankAccountModalLabel">
                    <i class="fas fa-plus me-2"></i>Add Bank Account
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label for="account_name" class="form-label">Account Name *</label>
                        <input type="text" class="form-control" id="account_name" name="account_name" required 
                               placeholder="Enter account holder name">
                    </div>
                    
                    <div class="mb-3">
                        <label for="account_number" class="form-label">Account Number *</label>
                        <input type="text" class="form-control" id="account_number" name="account_number" required 
                               placeholder="Enter account number" minlength="10">
                        <small class="text-muted">Minimum 10 digits</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="bank_name" class="form-label">Bank Name *</label>
                        <input type="text" class="form-control" id="bank_name" name="bank_name" required 
                               placeholder="Enter bank name">
                    </div>
                    
                    <div class="mb-3">
                        <label for="account_type" class="form-label">Account Type *</label>
                        <select class="form-select" id="account_type" name="account_type" required>
                            <option value="">Select account type</option>
                            <option value="savings">Savings Account</option>
                            <option value="current">Current Account</option>
                            <option value="checking">Checking Account</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_default" name="is_default">
                            <label class="form-check-label" for="is_default">
                                Set as default account for payments
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Bank Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Bank Account Modal -->
<div class="modal fade" id="editBankAccountModal" tabindex="-1" aria-labelledby="editBankAccountModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editBankAccountModalLabel">
                    <i class="fas fa-edit me-2"></i>Edit Bank Account
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="account_id" id="edit_account_id">
                    
                    <div class="mb-3">
                        <label for="edit_account_name" class="form-label">Account Name *</label>
                        <input type="text" class="form-control" id="edit_account_name" name="account_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_account_number" class="form-label">Account Number *</label>
                        <input type="text" class="form-control" id="edit_account_number" name="account_number" required minlength="10">
                        <small class="text-muted">Minimum 10 digits</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_bank_name" class="form-label">Bank Name *</label>
                        <input type="text" class="form-control" id="edit_bank_name" name="bank_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_account_type" class="form-label">Account Type *</label>
                        <select class="form-select" id="edit_account_type" name="account_type" required>
                            <option value="savings">Savings Account</option>
                            <option value="current">Current Account</option>
                            <option value="checking">Checking Account</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="edit_is_default" name="is_default">
                            <label class="form-check-label" for="edit_is_default">
                                Set as default account for payments
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Bank Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    console.log('Bank accounts page loaded');
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut();
    }, 5000);
});

// Function to edit bank account
function editBankAccount(accountId) {
    // Fetch account details via AJAX
    $.ajax({
        url: 'get_account.php',
        method: 'GET',
        data: { account_id: accountId },
        success: function(data) {
            if (data.success) {
                const account = data.account;
                $('#edit_account_id').val(account.id);
                $('#edit_account_name').val(account.account_name);
                $('#edit_account_number').val(account.account_number);
                $('#edit_bank_name').val(account.bank_name);
                $('#edit_account_type').val(account.account_type);
                $('#edit_is_default').prop('checked', account.is_default == 1);
                
                $('#editBankAccountModal').modal('show');
            } else {
                alert('Error loading account details.');
            }
        },
        error: function() {
            alert('Error loading account details.');
        }
    });
}

// Function to delete bank account
function deleteBankAccount(accountId) {
    if (confirm('Are you sure you want to delete this bank account? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="account_id" value="${accountId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Function to set default account
function setDefaultAccount(accountId) {
    if (confirm('Set this as your default bank account for payments?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="set_default">
            <input type="hidden" name="account_id" value="${accountId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php include '../includes/footer.php'; ?> 