<?php
require_once '../../functions/superadmin/f_dashboard.php';
?>
<head>
<link href="../../styles/superadmin/dashboard.css" rel="stylesheet">
</head>
    
<style>
    :root {
        --primary-color: #0ea75b;
        --secondary-color: #28a745;
        --success-color: #4cc9f0;
        --info-color: #4895ef;
        --warning-color: #f72585;
        --light-bg: #f8f9fa;
        --dark-bg: #28a745;
        --sidebar-width: 280px;
        --border-radius: 12px;
        --shadow: 0 8px 30px rgba(0,0,0,0.08);
        --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
    }

    
</style>

<div class="container-fluid px-2">
    <!-- Stats Grid -->
    <?php
    // Get counts from database
    $staffCount = $admin->getCount('staff');
    $payslipCount = $admin->getCount('upload_payslip');
    $adminCount = $admin->getCount('admin');
    $successRate = isset($monthlyStats['success_rate']) ? $monthlyStats['success_rate'] : 0;
    ?>
    
    <div class="stats-grid fade-in">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-white-50 mb-2">Total Staff</h6>
                    <h2 class="mb-0"><?= number_format($staffCount) ?></h2>
                </div>
                <i class="bi bi-people-fill display-4 opacity-25"></i>
            </div>
            <a href="../staff/manage_staff.php" class="btn btn-sm btn-light mt-3">
                <i class="bi bi-arrow-right me-1"></i> View All
            </a>
        </div>

        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-white-50 mb-2">Total Payslips</h6>
                    <h2 class="mb-0"><?= number_format($payslipCount) ?></h2>
                </div>
                <i class="bi bi-file-earmark-text-fill display-4 opacity-25"></i>
            </div>
            <a href="../payslip/manage_payslips.php" class="btn btn-sm btn-light mt-3">
                <i class="bi bi-arrow-right me-1"></i> View All
            </a>
        </div>

        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-white-50 mb-2">Active Admins</h6>
                    <h2 class="mb-0"><?= number_format($adminCount) ?></h2>
                </div>
                <i class="bi bi-shield-lock display-4 opacity-25"></i>
            </div>
            <a href="add_admin.php" class="btn btn-sm btn-light mt-3">
                <i class="bi bi-plus-circle me-1"></i> Add Admin
            </a>
        </div>

        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-white-50 mb-2">Email Success Rate</h6>
                    <h2 class="mb-0"><?= number_format($successRate, 1) ?>%</h2>
                </div>
                <i class="bi bi-envelope-check display-4 opacity-25"></i>
            </div>
            <div class="mt-3">
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar bg-white" style="width: <?= $successRate ?>%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Enhanced System Analytics with Email Stats -->
    <div class="charts-container mb-4">
        <!-- Main Chart Area -->
        <div class="modern-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">System Analytics</h5>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-primary active" data-period="day">Day</button>
                    <button class="btn btn-outline-primary" data-period="week">Week</button>
                    <button class="btn btn-outline-primary" data-period="month">Month</button>
                </div>
            </div>
            
            <!-- Email Analytics Summary -->
            <div class="analytics-grid mb-4">
                <div class="analytics-card daily">
                    <h6 class="mb-2 text-muted">Today</h6>
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?= $dailyStats['total_attempts'] ?? 0 ?></h4>
                            <small class="text-success"><?= $dailyStats['success_count'] ?? 0 ?> sent</small>
                        </div>
                        <div class="text-end">
                            <small class="text-danger"><?= $dailyStats['failed_count'] ?? 0 ?> failed</small>
                            <div class="progress-container">
                                <div class="progress">
                                    <?php if(isset($dailyStats['total_attempts']) && $dailyStats['total_attempts'] > 0): ?>
                                        <div class="progress-bar progress-bar-success" 
                                             style="width: <?= (($dailyStats['success_count'] ?? 0) / $dailyStats['total_attempts']) * 100 ?>%">
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="analytics-card weekly">
                    <h6 class="mb-2 text-muted">This Week</h6>
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?= $weeklyStats['total_attempts'] ?? 0 ?></h4>
                            <small class="text-success"><?= $weeklyStats['success_count'] ?? 0 ?> sent</small>
                        </div>
                        <div class="text-end">
                            <small class="text-danger"><?= $weeklyStats['failed_count'] ?? 0 ?> failed</small>
                            <div class="progress-container">
                                <div class="progress">
                                    <?php if(isset($weeklyStats['total_attempts']) && $weeklyStats['total_attempts'] > 0): ?>
                                        <div class="progress-bar progress-bar-success" 
                                             style="width: <?= (($weeklyStats['success_count'] ?? 0) / $weeklyStats['total_attempts']) * 100 ?>%">
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="analytics-card monthly">
                    <h6 class="mb-2 text-muted">This Month</h6>
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?= $monthlyStats['total_attempts'] ?? 0 ?></h4>
                            <small class="text-success"><?= $monthlyStats['success_count'] ?? 0 ?> sent</small>
                        </div>
                        <div class="text-end">
                            <small class="text-danger"><?= $monthlyStats['failed_count'] ?? 0 ?> failed</small>
                            <div class="progress-container">
                                <div class="progress">
                                    <?php if(isset($monthlyStats['total_attempts']) && $monthlyStats['total_attempts'] > 0): ?>
                                        <div class="progress-bar progress-bar-success" 
                                             style="width: <?= (($monthlyStats['success_count'] ?? 0) / $monthlyStats['total_attempts']) * 100 ?>%">
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Chart Container -->
            <div id="emailTrendChart" style="height: 250px;"></div>
        </div>

        <!-- Recent Activity Log -->
        <div class="modern-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">Recent Activity Log</h5>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-filter"></i> Filter
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#" data-filter="all">All Activities</a></li>
                        <li><a class="dropdown-item" href="#" data-filter="admin">Admin Actions</a></li>
                        <li><a class="dropdown-item" href="#" data-filter="payslip">Payslip Activities</a></li>
                        <li><a class="dropdown-item" href="#" data-filter="staff">Staff Management</a></li>
                        <li><a class="dropdown-item" href="#" data-filter="login">Login Activities</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="activity-timeline" id="activityTimeline">
                <?php if(!empty($recentActivities)): ?>
                    <?php foreach($recentActivities as $activity): 
                        // Determine activity type for styling
                        $activityType = strtolower($activity['activity_type'] ?? 'system');
                        $typeClass = '';
                        $badgeClass = '';
                        
                        if (strpos($activityType, 'login') !== false) {
                            $typeClass = 'success';
                            $badgeClass = 'type-login';
                        } elseif (strpos($activityType, 'admin') !== false) {
                            $typeClass = 'info';
                            $badgeClass = 'type-admin';
                        } elseif (strpos($activityType, 'payslip') !== false || strpos($activityType, 'email') !== false) {
                            $typeClass = 'warning';
                            $badgeClass = 'type-payslip';
                        } elseif (strpos($activityType, 'staff') !== false) {
                            $typeClass = 'info';
                            $badgeClass = 'type-staff';
                        } else {
                            $typeClass = 'info';
                            $badgeClass = 'type-system';
                        }
                        
                        // Get user initials
                        $username = $activity['username'] ?? 'System';
                        $initials = strtoupper(substr($username, 0, 2));
                    ?>
                        <div class="timeline-item <?= $typeClass ?>" data-type="<?= $activityType ?>">
                            <div class="d-flex align-items-start">
                                <div class="me-3">
                                    <div class="user-avatar-sm">
                                        <?= $initials ?>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <div>
                                            <span class="activity-type <?= $badgeClass ?>">
                                                <?= ucfirst($activityType) ?>
                                            </span>
                                            <strong><?= htmlspecialchars($username) ?></strong>
                                        </div>
                                        <small class="text-muted">
                                            <?= date('H:i', strtotime($activity['created_at'])) ?>
                                        </small>
                                    </div>
                                    <div class="small text-muted mb-1">
                                        <?= date('M d, Y', strtotime($activity['created_at'])) ?>
                                    </div>
                                    <div class="small">
                                        <?= htmlspecialchars($activity['activity_details'] ?? 'No details available') ?>
                                    </div>
                                    <?php if(!empty($activity['ip_address'])): ?>
                                        <div class="small text-muted mt-1">
                                            <i class="bi bi-globe me-1"></i> IP: <?= htmlspecialchars($activity['ip_address']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-activity display-6 mb-3"></i>
                        <p class="mb-1">No activity logs yet</p>
                        <small>Activities will appear here as they occur</small>
                    </div>
                <?php endif; ?>
            </div>
            
            <a href="activity_log.php" class="btn btn-sm btn-outline-primary w-100 mt-3">
                <i class="bi bi-clock-history me-1"></i> View Full Activity Log
            </a>
        </div>
    </div>

    <!-- Recent Payslip Emails Table -->
    <div class="modern-card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">Recent Payslip Emails</h5>
            <div class="btn-group">
                <a href="../payslip/send_payslips.php" class="btn btn-sm btn-primary">
                    <i class="bi bi-send me-1"></i> Send New
                </a>
                <button class="btn btn-sm btn-outline-secondary" id="refreshEmailsBtn">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Staff</th>
                        <th>Period</th>
                        <th>Status</th>
                        <th>Date Sent</th>
                        <th>Error Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($recentEmails)): ?>
                        <?php foreach($recentEmails as $email): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar-sm rounded-circle bg-light d-flex align-items-center justify-content-center">
                                            <i class="bi bi-person text-primary"></i>
                                        </div>
                                        <div>
                                            <strong><?= htmlspecialchars($email['FullName'] ?? 'Unknown') ?></strong>
                                            <div class="small text-muted">
                                                <?= htmlspecialchars($email['staff_email'] ?? 'No email') ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if($email['payslip_month'] && $email['payslip_year']): ?>
                                        <?= $email['payslip_month'] ?> <?= $email['payslip_year'] ?>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?= $email['status'] == 'success' ? 'status-success' : 'status-danger' ?>">
                                        <i class="bi bi-<?= $email['status'] == 'success' ? 'check-circle' : 'exclamation-circle' ?> me-1"></i>
                                        <?= ucfirst($email['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= date('M d, Y H:i', strtotime($email['sent_at'])) ?>
                                </td>
                                <td>
                                    <?php if($email['status'] == 'failed' && !empty($email['error_message'])): ?>
                                        <span class="small text-danger" 
                                              title="<?= htmlspecialchars($email['error_message']) ?>"
                                              style="cursor: help;">
                                            <i class="bi bi-exclamation-triangle"></i>
                                            <?= substr(htmlspecialchars($email['error_message']), 0, 30) ?>...
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                <i class="bi bi-envelope display-6 mb-2"></i>
                                <p>No email records found</p>
                                <a href="../payslip/send_payslips.php" class="btn btn-sm btn-primary">
                                    Send your first payslip
                                </a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if(!empty($recentFails)): ?>
            <div class="mt-4 p-3 bg-light rounded">
                <h6 class="mb-3 text-danger">
                    <i class="bi bi-exclamation-triangle me-2"></i> Recent Failed Attempts
                </h6>
                <div class="row">
                    <?php foreach($recentFails as $fail): ?>
                        <div class="col-md-4 mb-2">
                            <div class="p-2 bg-white rounded border">
                                <small class="d-block text-truncate">
                                    <strong><?= htmlspecialchars($fail['FullName'] ?? 'Unknown') ?></strong>
                                </small>
                                <small class="text-danger">
                                    <?= htmlspecialchars(substr($fail['error_message'] ?? 'Unknown error', 0, 40)) ?>...
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- JavaScript Libraries -->
<script src="https://cdn.jsdelivr.net/npm/moment@2.29.1/moment.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.45.0/dist/apexcharts.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Email Trend Chart
    const trendData = <?= json_encode($trendData) ?>;
    
    const dates = trendData.map(item => moment(item.date).format('MMM D'));
    const totalSent = trendData.map(item => parseInt(item.total_sent) || 0);
    const successCount = trendData.map(item => parseInt(item.success_count) || 0);
    
    const chartOptions = {
        series: [{
            name: 'Total Sent',
            data: totalSent,
            color: '#4cc9f0'
        }, {
            name: 'Successful',
            data: successCount,
            color: '#43e97b'
        }],
        chart: {
            type: 'line',
            height: 250,
            toolbar: {
                show: false
            },
            zoom: {
                enabled: false
            }
        },
        stroke: {
            curve: 'smooth',
            width: 3
        },
        markers: {
            size: 4
        },
        xaxis: {
            categories: dates,
            labels: {
                rotate: -45,
                style: {
                    fontSize: '11px'
                }
            }
        },
        yaxis: {
            title: {
                text: 'Emails'
            },
            min: 0
        },
        legend: {
            position: 'top',
            horizontalAlign: 'right'
        },
        grid: {
            borderColor: '#f1f1f1'
        },
        tooltip: {
            theme: 'light'
        }
    };

    const chart = new ApexCharts(document.querySelector("#emailTrendChart"), chartOptions);
    chart.render();

    // Activity log filtering
    document.querySelectorAll('[data-filter]').forEach(filterItem => {
        filterItem.addEventListener('click', function(e) {
            e.preventDefault();
            const filterType = this.dataset.filter;
            const timelineItems = document.querySelectorAll('.timeline-item');
            
            timelineItems.forEach(item => {
                if (filterType === 'all') {
                    item.style.display = 'block';
                } else {
                    const itemType = item.dataset.type || '';
                    if (itemType.includes(filterType)) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }
                }
            });
            
            // Update active filter
            document.querySelectorAll('[data-filter]').forEach(item => {
                item.classList.remove('active');
            });
            this.classList.add('active');
        });
    });

    // Period buttons for analytics
    document.querySelectorAll('[data-period]').forEach(button => {
        button.addEventListener('click', function() {
            const period = this.dataset.period;
            document.querySelectorAll('[data-period]').forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            
            // Update analytics display based on period
            updateAnalyticsDisplay(period);
        });
    });

    // Refresh emails button
    document.getElementById('refreshEmailsBtn').addEventListener('click', function() {
        const btn = this;
        const originalHtml = btn.innerHTML;
        
        btn.innerHTML = '<i class="bi bi-arrow-clockwise spin"></i>';
        btn.disabled = true;
        
        // Add spinning animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            .spin {
                animation: spin 1s linear infinite;
            }
        `;
        document.head.appendChild(style);
        
        // Refresh the page
        setTimeout(() => {
            location.reload();
        }, 1000);
    });

    // Function to update analytics display based on period
    function updateAnalyticsDisplay(period) {
        // This would typically make an AJAX call to fetch new data
        // For now, we'll just update the active state
        console.log('Updating analytics for period:', period);
        
        // Show loading state
        Swal.fire({
            title: 'Loading...',
            text: `Fetching ${period} analytics`,
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        // Simulate API call
        setTimeout(() => {
            Swal.close();
            // In a real implementation, update chart data here
        }, 500);
    }

    // Auto-refresh activity log every 60 seconds
    setInterval(() => {
        // Optional: Implement auto-refresh if needed
        // refreshActivityLog();
    }, 60000);

    // Function to refresh activity log (for future implementation)
    function refreshActivityLog() {
        fetch('?action=refresh_activities')
            .then(response => response.text())
            .then(html => {
                document.querySelector('#activityTimeline').innerHTML = html;
            })
            .catch(error => console.error('Error refreshing activity log:', error));
    }
});
</script>