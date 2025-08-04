<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header("Location: ../auth/login.php");
    exit();
}

// Get date range for filtering
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-d'); // Today

// Get comprehensive statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_transactions,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count,
        SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) as total_amount
    FROM transactions 
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date]);
$overall_stats = $stmt->fetch();

// Get transactions by type
$stmt = $pdo->prepare("
    SELECT 
        type,
        COUNT(*) as count,
        SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) as total_amount
    FROM transactions 
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY type
    ORDER BY count DESC
");
$stmt->execute([$start_date, $end_date]);
$transactions_by_type = $stmt->fetchAll();

// Get daily transaction trends
$stmt = $pdo->prepare("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as count,
        SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) as amount
    FROM transactions 
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE(created_at)
    ORDER BY date
");
$stmt->execute([$start_date, $end_date]);
$daily_trends = $stmt->fetchAll();

// Get top users by transaction volume
$stmt = $pdo->prepare("
    SELECT 
        u.name,
        u.email,
        COUNT(t.id) as transaction_count,
        SUM(CASE WHEN t.status = 'success' THEN t.amount ELSE 0 END) as total_amount
    FROM users u
    LEFT JOIN transactions t ON u.id = t.user_id 
        AND DATE(t.created_at) BETWEEN ? AND ?
    WHERE u.role = 'user'
    GROUP BY u.id
    HAVING transaction_count > 0
    ORDER BY total_amount DESC
    LIMIT 10
");
$stmt->execute([$start_date, $end_date]);
$top_users = $stmt->fetchAll();

// Get user registration trends
$stmt = $pdo->prepare("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as count
    FROM users 
    WHERE role = 'user' AND DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE(created_at)
    ORDER BY date
");
$stmt->execute([$start_date, $end_date]);
$user_registrations = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        
        <div class="col-md-9 col-lg-10 main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-chart-bar me-2"></i>Reports & Analytics</h2>
                <div>
                    <button type="button" class="btn btn-outline-primary" onclick="exportReport()">
                        <i class="fas fa-download me-2"></i>Export Report
                    </button>
                </div>
            </div>
            
            <!-- Date Range Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row">
                        <div class="col-md-4">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                   value="<?php echo $start_date; ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" 
                                   value="<?php echo $end_date; ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter me-2"></i>Apply Filter
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Overall Statistics -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="stats-card bg-primary text-white">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h3><?php echo number_format($overall_stats['total_transactions']); ?></h3>
                                <p>Total Transactions</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-list fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="stats-card bg-success text-white">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h3><?php echo number_format($overall_stats['success_count']); ?></h3>
                                <p>Successful</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-check-circle fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="stats-card bg-warning text-white">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h3><?php echo number_format($overall_stats['pending_count']); ?></h3>
                                <p>Pending</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-clock fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="stats-card bg-info text-white">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h3>₦<?php echo number_format($overall_stats['total_amount'], 2); ?></h3>
                                <p>Total Amount</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-money-bill-wave fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Transactions by Type -->
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Transactions by Type</h5>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($transactions_by_type)): ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Type</th>
                                                <th>Count</th>
                                                <th>Amount</th>
                                                <th>Percentage</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($transactions_by_type as $type): ?>
                                                <?php $percentage = $overall_stats['total_transactions'] > 0 ? ($type['count'] / $overall_stats['total_transactions']) * 100 : 0; ?>
                                                <tr>
                                                    <td>
                                                        <span class="badge bg-primary">
                                                            <?php echo ucfirst($type['type']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo number_format($type['count']); ?></td>
                                                    <td>₦<?php echo number_format($type['total_amount'], 2); ?></td>
                                                    <td><?php echo number_format($percentage, 1); ?>%</td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No transaction data available for the selected period.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Top Users -->
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-users me-2"></i>Top Users by Volume</h5>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($top_users)): ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>User</th>
                                                <th>Transactions</th>
                                                <th>Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($top_users as $user): ?>
                                                <tr>
                                                    <td>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                                            <br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                                        </div>
                                                    </td>
                                                    <td><?php echo number_format($user['transaction_count']); ?></td>
                                                    <td>₦<?php echo number_format($user['total_amount'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No user data available for the selected period.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Daily Trends Chart -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Daily Transaction Trends</h5>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($daily_trends)): ?>
                                <canvas id="dailyTrendsChart" width="400" height="200"></canvas>
                            <?php else: ?>
                                <p class="text-muted">No trend data available for the selected period.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- User Registration Trends -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-user-plus me-2"></i>User Registration Trends</h5>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($user_registrations)): ?>
                                <canvas id="userRegistrationsChart" width="400" height="200"></canvas>
                            <?php else: ?>
                                <p class="text-muted">No registration data available for the selected period.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Function to export report
function exportReport() {
    // This would generate and download a PDF/Excel report
    alert('Report export functionality would be implemented here.');
}

// Daily Trends Chart
<?php if (!empty($daily_trends)): ?>
const dailyTrendsCtx = document.getElementById('dailyTrendsChart').getContext('2d');
const dailyTrendsChart = new Chart(dailyTrendsCtx, {
    type: 'line',
    data: {
        labels: [<?php echo implode(',', array_map(function($item) { return '"' . $item['date'] . '"'; }, $daily_trends)); ?>],
        datasets: [{
            label: 'Transaction Count',
            data: [<?php echo implode(',', array_map(function($item) { return $item['count']; }, $daily_trends)); ?>],
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.1
        }, {
            label: 'Amount (₦)',
            data: [<?php echo implode(',', array_map(function($item) { return $item['amount']; }, $daily_trends)); ?>],
            borderColor: 'rgb(255, 99, 132)',
            backgroundColor: 'rgba(255, 99, 132, 0.2)',
            tension: 0.1,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        interaction: {
            mode: 'index',
            intersect: false,
        },
        scales: {
            y: {
                type: 'linear',
                display: true,
                position: 'left',
            },
            y1: {
                type: 'linear',
                display: true,
                position: 'right',
                grid: {
                    drawOnChartArea: false,
                },
            }
        }
    }
});
<?php endif; ?>

// User Registrations Chart
<?php if (!empty($user_registrations)): ?>
const userRegistrationsCtx = document.getElementById('userRegistrationsChart').getContext('2d');
const userRegistrationsChart = new Chart(userRegistrationsCtx, {
    type: 'bar',
    data: {
        labels: [<?php echo implode(',', array_map(function($item) { return '"' . $item['date'] . '"'; }, $user_registrations)); ?>],
        datasets: [{
            label: 'New Users',
            data: [<?php echo implode(',', array_map(function($item) { return $item['count']; }, $user_registrations)); ?>],
            backgroundColor: 'rgba(54, 162, 235, 0.2)',
            borderColor: 'rgb(54, 162, 235)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?> 