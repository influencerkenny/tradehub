// TradeHub - Main JavaScript File

$(document).ready(function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // File upload preview
    $('input[type="file"]').change(function() {
        var file = this.files[0];
        var reader = new FileReader();
        var preview = $(this).siblings('.file-preview');
        
        if (preview.length === 0) {
            preview = $('<div class="file-preview mt-2"></div>');
            $(this).after(preview);
        }
        
        reader.onload = function(e) {
            if (file.type.startsWith('image/')) {
                preview.html('<img src="' + e.target.result + '" class="img-thumbnail" style="max-height: 150px;">');
            } else {
                preview.html('<div class="alert alert-info">File selected: ' + file.name + '</div>');
            }
        };
        
        if (file) {
            reader.readAsDataURL(file);
        }
    });

    // Form validation
    $('form').submit(function() {
        var isValid = true;
        $(this).find('[required]').each(function() {
            if (!$(this).val()) {
                $(this).addClass('is-invalid');
                isValid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        return isValid;
    });

    // Remove validation classes on input
    $('input, select, textarea').on('input change', function() {
        $(this).removeClass('is-invalid');
    });
});

// View transaction modal
function viewTransaction(id, type) {
    $.ajax({
        url: '../admin/get_transaction_alt.php',
        method: 'GET',
        data: { 
            id: id
        },
        beforeSend: function() {
            $('#transactionModal .modal-body').html('<div class="text-center"><div class="spinner-border" role="status"></div></div>');
            $('#transactionModal').modal('show');
        },
        success: function(data) {
            if (data.success) {
                const transaction = data.transaction;
                let detailsHtml = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">User Information</h6>
                            <div class="mb-3">
                                <strong>Name:</strong> ${transaction.user_name}
                            </div>
                            <div class="mb-3">
                                <strong>Email:</strong> ${transaction.user_email}
                            </div>
                                                         <div class="mb-3">
                                 <strong>Phone:</strong> Not provided
                             </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Transaction Information</h6>
                            <div class="mb-3">
                                <strong>Transaction ID:</strong> #${transaction.id}
                            </div>
                            <div class="mb-3">
                                <strong>Date:</strong> ${new Date(transaction.created_at).toLocaleString()}
                            </div>
                            <div class="mb-3">
                                <strong>Status:</strong> 
                                <span class="badge badge-${transaction.status}">
                                    ${transaction.status.charAt(0).toUpperCase() + transaction.status.slice(1)}
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Giftcard Details</h6>
                            <div class="mb-3">
                                <strong>Giftcard Type:</strong> ${transaction.giftcard_name}
                            </div>
                            <div class="mb-3">
                                <strong>USDT Amount:</strong> USDT ${parseFloat(transaction.usd_amount).toFixed(2)}
                            </div>
                            <div class="mb-3">
                                <strong>Exchange Rate:</strong> ₦${parseFloat(transaction.rate).toFixed(2)}
                            </div>
                            <div class="mb-3">
                                <strong>Naira Amount:</strong> ₦${parseFloat(transaction.amount).toFixed(2)}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Additional Information</h6>
                            <div class="mb-3">
                                <strong>Instructions:</strong><br>
                                <span class="text-muted">${transaction.instructions || 'No instructions provided'}</span>
                            </div>
                        </div>
                    </div>
                `;
                
                                 console.log('Giftcard image path:', transaction.giftcard_image);
                 if (transaction.giftcard_image && transaction.giftcard_image.trim() !== '') {
                     detailsHtml += `
                         <hr>
                         <div class="row">
                             <div class="col-12">
                                 <h6 class="text-muted mb-3">
                                     <i class="fas fa-image"></i> Giftcard Image
                                 </h6>
                                 <div class="text-center">
                                     <div class="giftcard-image-container" style="background: #f8f9fa; border-radius: 12px; padding: 20px; border: 2px dashed #dee2e6;">
                                         <img src="${transaction.giftcard_image}" alt="Giftcard" class="img-fluid rounded shadow-sm" style="max-height: 400px; max-width: 100%; object-fit: contain;" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                         <div style="display: none; color: #dc3545; font-size: 0.9rem;">
                                             <i class="fas fa-exclamation-triangle"></i> Image could not be loaded
                                         </div>
                                     </div>
                                     <p class="text-muted mt-2 mb-0">
                                         <small>Uploaded giftcard image for verification</small>
                                     </p>
                                     <p class="text-muted mt-1 mb-0">
                                         <small>Image path: ${transaction.giftcard_image}</small>
                                     </p>
                                 </div>
                             </div>
                         </div>
                     `;
                 } else {
                     detailsHtml += `
                         <hr>
                         <div class="row">
                             <div class="col-12">
                                 <h6 class="text-muted mb-3">
                                     <i class="fas fa-image"></i> Giftcard Image
                                 </h6>
                                 <div class="text-center">
                                     <div class="giftcard-image-container" style="background: #f8f9fa; border-radius: 12px; padding: 40px; border: 2px dashed #dee2e6;">
                                         <i class="fas fa-image text-muted" style="font-size: 3rem; opacity: 0.5;"></i>
                                         <p class="text-muted mt-2 mb-0">No image uploaded</p>
                                     </div>
                                 </div>
                             </div>
                         </div>
                     `;
                 }
                
                $('#transactionModal .modal-body').html(detailsHtml);
            } else {
                $('#transactionModal .modal-body').html('<div class="alert alert-danger">' + (data.message || 'Error loading transaction details') + '</div>');
            }
        },
        error: function() {
            $('#transactionModal .modal-body').html('<div class="alert alert-danger">Error loading transaction details.</div>');
        }
    });
}

// Approve transaction
function approveTransaction(id, type) {
    if (confirm('Are you sure you want to approve this transaction?')) {
        $.ajax({
            url: '../admin/approve.php',
            method: 'POST',
            data: { 
                id: id,
                type: type
            },
            success: function(response) {
                if (response === 'success') {
                    location.reload();
                } else {
                    alert('Error approving transaction.');
                }
            },
            error: function() {
                alert('Error approving transaction.');
            }
        });
    }
}

// Reject transaction
function rejectTransaction(id, type) {
    if (confirm('Are you sure you want to reject this transaction?')) {
        $.ajax({
            url: '../admin/reject.php',
            method: 'POST',
            data: { 
                id: id,
                type: type
            },
            success: function(response) {
                if (response === 'success') {
                    location.reload();
                } else {
                    alert('Error rejecting transaction.');
                }
            },
            error: function() {
                alert('Error rejecting transaction.');
            }
        });
    }
}

// Delete transaction
function deleteTransaction(id, type) {
    if (confirm('Are you sure you want to delete this transaction? This action cannot be undone.')) {
        $.ajax({
            url: '../admin/delete.php',
            method: 'POST',
            data: { 
                id: id,
                type: type
            },
            success: function(response) {
                if (response === 'success') {
                    location.reload();
                } else {
                    alert('Error deleting transaction.');
                }
            },
            error: function() {
                alert('Error deleting transaction.');
            }
        });
    }
}

// Filter table
function filterTable() {
    var type = $('#filterType').val();
    var status = $('#filterStatus').val();
    
    $('.table tbody tr').each(function() {
        var row = $(this);
        var rowType = row.data('type');
        var rowStatus = row.data('status');
        
        var showRow = true;
        
        if (type && type !== rowType) {
            showRow = false;
        }
        
        if (status && status !== rowStatus) {
            showRow = false;
        }
        
        if (showRow) {
            row.show();
        } else {
            row.hide();
        }
    });
}

// Show success message
function showSuccess(message) {
    var alert = '<div class="alert alert-success alert-dismissible fade show" role="alert">' +
                message +
                '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
                '</div>';
    $('.main-content').prepend(alert);
}

// Show error message
function showError(message) {
    var alert = '<div class="alert alert-danger alert-dismissible fade show" role="alert">' +
                message +
                '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
                '</div>';
    $('.main-content').prepend(alert);
}

// Format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-NG', {
        style: 'currency',
        currency: 'NGN'
    }).format(amount);
}

// Format date
function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString('en-NG', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
} 