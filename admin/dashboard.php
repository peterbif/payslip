<?php
require_once 'includes/config.php';
require_once 'includes/Admin.php';

$admin = new Admin();

if (!$admin->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['admin_level'] == 2) {
    header('Location: superadmin/dashboard.php');
    exit;
}

$adminData = $admin->getAdminById($_SESSION['admin_id']);

// Optional: set page title for header
$pageTitle = "Dashboard";

require_once 'includes/admin_header.php';
?>
  <!DOCTYPE html>
<html lang="en" data-bs-theme="light">
 <head>
<link href="../styles/admin/dashboard.css" rel="stylesheet">
<link rel="stylesheet" href="../styles/admin_header.css">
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
  <!-- Main Content -->
    <div class="container-fluid px-2">
      
        <!-- Stats Grid -->
        <?php
        // Get counts from database
        $staffCount = $admin->getCount('staff');
        $payslipCount = $admin->getCount('upload_payslip');
        $stats = $admin->getPayslipEmailStats('monthly');
        $successCount = $stats['success_count'] ?? 0;
        $failedCount = $stats['failed_count'] ?? 0;
        $total = $successCount + $failedCount;
        $successRate = $total > 0 ? round(($successCount / $total) * 100) : 0;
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
                <a href="staff/manage_staff.php" class="btn btn-sm btn-light mt-3">
                    <i class="bi bi-arrow-right me-1"></i> Manage Staff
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
                    <small class="text-white-75"><?= $successCount ?> successful, <?= $failedCount ?> failed</small>
                </div>
            </div>
        </div>

        <!-- Charts Container -->
        <div class="charts-container">
            <!-- Main Chart -->
            <div class="modern-card">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="mb-0">Email Performance</h5>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-primary active" data-period="day">Day</button>
                        <button class="btn btn-outline-primary" data-period="week">Week</button>
                        <button class="btn btn-outline-primary" data-period="month">Month</button>
                    </div>
                </div>
                <div id="emailChart" style="height: 300px;"></div>
            </div>

            <!-- Quick Actions -->
            <div class="modern-card">
                <h5 class="mb-4">Quick Actions</h5>
                <div class="quick-actions">
                    <a href="staff/add_staff.php" class="action-btn text-decoration-none">
                        <div class="card-icon bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-person-plus"></i>
                        </div>
                        <h6 class="mb-1">Add Staff</h6>
                        <p class="small text-muted mb-0">Add new staff member</p>
                    </a>

                    <a href="payslip/send_payslips.php" class="action-btn text-decoration-none">
                        <div class="card-icon bg-success bg-opacity-10 text-success">
                            <i class="bi bi-send"></i>
                        </div>
                        <h6 class="mb-1">Send Payslips</h6>
                        <p class="small text-muted mb-0">Send payslips to staff</p>
                    </a>
                </div>
            </div>
        </div>

        <!-- Email Analytics Section -->
        <div class="modern-card mb-4">
            <div class="analytics-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-1 text-white">Payslip Email Analytics</h5>
                        <p class="mb-0 text-white-75">Track and analyze payslip email delivery performance</p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="input-group input-group-sm" style="width: 220px;">
                            <span class="input-group-text bg-white"><i class="bi bi-calendar"></i></span>
                            <input type="text" class="form-control" id="dateRangePicker" placeholder="Select date range">
                        </div>
                        <button class="btn btn-sm btn-light" id="applyFilterBtn">
                            <i class="bi bi-funnel me-1"></i> Apply
                        </button>
                    </div>
                </div>
            </div>

            <div class="p-4">
                <!-- Detailed Stats -->
                <div class="analytics-stats">
                    <div class="stat-item">
                        <div class="text-primary mb-1">
                            <i class="bi bi-check-all fs-3"></i>
                        </div>
                        <h4 class="mb-1"><?= $successRate ?>%</h4>
                        <small class="text-muted">Success Rate</small>
                    </div>
                    
                    <div class="stat-item">
                        <div class="text-success mb-1">
                            <i class="bi bi-check-circle fs-3"></i>
                        </div>
                        <h4 class="mb-1"><?= $successCount ?></h4>
                        <small class="text-muted">Successful Sends</small>
                    </div>
                    
                    <div class="stat-item">
                        <div class="text-danger mb-1">
                            <i class="bi bi-exclamation-triangle fs-3"></i>
                        </div>
                        <h4 class="mb-1"><?= $failedCount ?></h4>
                        <small class="text-muted">Failed Sends</small>
                    </div>
                    
                    <div class="stat-item">
                        <div class="text-info mb-1">
                            <i class="bi bi-clock-history fs-3"></i>
                        </div>
                        <h4 class="mb-1"><?= date('H:i') ?></h4>
                        <small class="text-muted">Last Updated</small>
                    </div>
                </div>

                <!-- Recent Activity Table -->
                <div class="mt-4">
                    <h6 class="mb-3">Recent Email Activity</h6>
                    <div class="table-responsive">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Date Sent</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $recentSends = $admin->getRecentPayslipEmails(5);
                                foreach ($recentSends as $send):
                                    $status = $send['status'] ?? 'unknown';
                                    $statusClass = $status === 'success' ? 'status-success' : 
                                                  ($status === 'failed' ? 'status-danger' : 'status-warning');
                                    $icon = $status === 'success' ? 'check-circle' : 'exclamation-circle';
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar-sm rounded-circle bg-light d-flex align-items-center justify-content-center">
                                                <i class="bi bi-person text-primary"></i>
                                            </div>
                                            <div>
                                                <strong><?= htmlspecialchars($send['FullName'] ?? 'Unknown') ?></strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-truncate" style="max-width: 200px;">
                                        <?= htmlspecialchars($send['staff_email'] ?? 'N/A') ?>
                                    </td>
                                    <td>
                                        <span class="status-badge <?= $statusClass ?>">
                                            <i class="bi bi-<?= $icon ?> me-1"></i>
                                            <?= ucfirst($status) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M d, Y H:i', strtotime($send['sent_at'] ?? 'now')) ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <?php if($status === 'failed'): ?>
                                            <button class="btn btn-outline-danger">
                                                <i class="bi bi-arrow-repeat"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (empty($recentSends)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-envelope-slash text-muted fs-1"></i>
                        <p class="text-muted mt-2">No recent email activity</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Imports -->
   <!-- Dashboard-specific libraries & initialization -->
<script src="https://cdn.jsdelivr.net/npm/moment@2.29.1/moment.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/daterangepicker@3.1/daterangepicker.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.45.0/dist/apexcharts.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
      

        // Theme Toggle
        const themeToggle = document.getElementById('themeToggle');
        themeToggle.addEventListener('click', function(e) {
            e.preventDefault();
            const currentTheme = document.documentElement.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-bs-theme', newTheme);
            
            // Save preference
            localStorage.setItem('theme', newTheme);
        });

        // Initialize saved theme
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);

        // Logout functionality
        document.getElementById('logoutBtn').addEventListener('click', function(e) {
            e.preventDefault();
            
            Swal.fire({
                title: 'Logout?',
                text: 'Are you sure you want to log out?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#4361ee',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, log out',
                cancelButtonText: 'Cancel',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'logout.php';
                }
            });
        });

        // Date Range Picker
        $('#dateRangePicker').daterangepicker({
            opens: 'left',
            ranges: {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                'This Month': [moment().startOf('month'), moment().endOf('month')]
            },
            locale: {
                format: 'MMM D, YYYY'
            }
        });

        // Initialize Email Performance Chart
        const chartOptions = {
            series: [{
                name: 'Successful',
                data: [<?= implode(',', array_fill(0, 12, rand(80, 95))) ?>]
            }, {
                name: 'Failed',
                data: [<?= implode(',', array_fill(0, 12, rand(5, 20))) ?>]
            }],
            chart: {
                type: 'area',
                height: 300,
                toolbar: {
                    show: false
                },
                zoom: {
                    enabled: false
                }
            },
            colors: ['#4cc9f0', '#f72585'],
            dataLabels: {
                enabled: false
            },
            stroke: {
                curve: 'smooth',
                width: 2
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.7,
                    opacityTo: 0.1,
                    stops: [0, 90, 100]
                }
            },
            xaxis: {
                categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
            },
            tooltip: {
                x: {
                    format: 'MMM'
                }
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right'
            }
        };

        const chart = new ApexCharts(document.querySelector("#emailChart"), chartOptions);
        chart.render();

        // Period buttons for chart
        document.querySelectorAll('[data-period]').forEach(button => {
            button.addEventListener('click', function() {
                document.querySelectorAll('[data-period]').forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                
                // Update chart based on period
                const period = this.getAttribute('data-period');
                
                // Show loading
                Swal.fire({
                    title: 'Loading...',
                    text: `Loading ${period} data`,
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Simulate API call
                setTimeout(() => {
                    Swal.close();
                    
                    // Update chart with new data (in a real app, this would come from an API)
                    const newData = {
                        day: [rand(85, 95), rand(5, 15)],
                        week: [rand(80, 90), rand(10, 20)],
                        month: [rand(75, 85), rand(15, 25)]
                    };
                    
                    // Update chart with new data
                    chart.updateSeries([{
                        name: 'Successful',
                        data: newData[period][0]
                    }, {
                        name: 'Failed',
                        data: newData[period][1]
                    }]);
                }, 800);
            });
        });

        // Apply filter button
        document.getElementById('applyFilterBtn').addEventListener('click', function() {
            const dateRange = $('#dateRangePicker').val();
            
            Swal.fire({
                title: 'Loading...',
                text: 'Filtering data for selected date range',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Simulate API call
            setTimeout(() => {
                Swal.close();
                
                // In a real implementation, this would fetch new data from the server
                // and update the analytics section
                Swal.fire({
                    icon: 'success',
                    title: 'Filter Applied',
                    text: 'Data filtered successfully',
                    timer: 1500,
                    showConfirmButton: false
                });
            }, 1000);
        });


        // Add animation to cards on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in');
                }
            });
        }, observerOptions);

        document.querySelectorAll('.modern-card, .stat-card').forEach(card => {
            observer.observe(card);
        });

        // Helper function for random numbers
        function rand(min, max) {
            return Math.floor(Math.random() * (max - min + 1)) + min;
        }
    });
    </script>
