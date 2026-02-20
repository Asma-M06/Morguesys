<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

// Check if user is admin
$stmt = $pdo->prepare("SELECT username, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
logAction($pdo, $_SESSION['user_id'], 'view_report_dashboard', 'Accessed the report dashboard');

if ($user['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

// Get report data
$monthly_admissions = $pdo->query("
    SELECT DATE_FORMAT(arrival_date, '%Y-%m') as month, COUNT(*) as count 
    FROM deceased 
    GROUP BY DATE_FORMAT(arrival_date, '%Y-%m') 
    ORDER BY month DESC 
    LIMIT 12
")->fetchAll();

$cause_of_death_stats = $pdo->query("
    SELECT cause_of_death, COUNT(*) as count 
    FROM deceased 
    GROUP BY cause_of_death 
    ORDER BY count DESC 
    LIMIT 10
")->fetchAll();

$gender_distribution = $pdo->query("
    SELECT gender, COUNT(*) as count 
    FROM deceased 
    GROUP BY gender
")->fetchAll();

$status_distribution = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM deceased 
    GROUP BY status
")->fetchAll();

$age_distribution = $pdo->query("
    SELECT 
        CASE 
            WHEN age < 18 THEN '0-17'
            WHEN age BETWEEN 18 AND 30 THEN '18-30'
            WHEN age BETWEEN 31 AND 45 THEN '31-45'
            WHEN age BETWEEN 46 AND 60 THEN '46-60'
            WHEN age > 60 THEN '60+'
            ELSE 'Unknown'
        END as age_group,
        COUNT(*) as count
    FROM deceased
    GROUP BY age_group
    ORDER BY 
        CASE age_group
            WHEN '0-17' THEN 1
            WHEN '18-30' THEN 2
            WHEN '31-45' THEN 3
            WHEN '46-60' THEN 4
            WHEN '60+' THEN 5
            ELSE 6
        END
")->fetchAll();

$monthly_releases = $pdo->query("
    SELECT DATE_FORMAT(release_date, '%Y-%m') as month, COUNT(*) as count 
    FROM deceased 
    WHERE release_date IS NOT NULL
    GROUP BY DATE_FORMAT(release_date, '%Y-%m') 
    ORDER BY month DESC 
    LIMIT 12
")->fetchAll();

$autopsy_stats = $pdo->query("
    SELECT 
        DATE_FORMAT(autopsy_date, '%Y-%m') as month, 
        COUNT(*) as count 
    FROM autopsy_records 
    GROUP BY DATE_FORMAT(autopsy_date, '%Y-%m') 
    ORDER BY month DESC 
    LIMIT 12
")->fetchAll();
// Get detailed autopsy findings data
$autopsy_findings = $pdo->query("
    SELECT 
        cause_of_death_confirmed,
        COUNT(*) as count,
        AVG(DATEDIFF(autopsy_date, (SELECT arrival_date FROM deceased WHERE id = autopsy_records.deceased_id))) as avg_days_to_autopsy
    FROM autopsy_records
    JOIN deceased ON deceased.id = autopsy_records.deceased_id
    GROUP BY cause_of_death_confirmed
    ORDER BY count DESC
    LIMIT 10
")->fetchAll();

$autopsy_timeliness = $pdo->query("
    SELECT 
        CASE 
            WHEN DATEDIFF(autopsy_date, arrival_date) < 1 THEN 'Same day'
            WHEN DATEDIFF(autopsy_date, arrival_date) = 1 THEN '1 day'
            WHEN DATEDIFF(autopsy_date, arrival_date) BETWEEN 2 AND 7 THEN '2-7 days'
            WHEN DATEDIFF(autopsy_date, arrival_date) BETWEEN 8 AND 30 THEN '8-30 days'
            ELSE 'Over 30 days'
        END as timeliness,
        COUNT(*) as count
    FROM autopsy_records
    JOIN deceased ON deceased.id = autopsy_records.deceased_id
    GROUP BY timeliness
    ORDER BY 
        CASE timeliness
            WHEN 'Same day' THEN 1
            WHEN '1 day' THEN 2
            WHEN '2-7 days' THEN 3
            WHEN '8-30 days' THEN 4
            ELSE 5
        END
")->fetchAll();

$autopsy_performers = $pdo->query("
    SELECT 
        u.username as performer,
        COUNT(*) as count,
        AVG(DATEDIFF(autopsy_date, d.arrival_date)) as avg_days_to_autopsy
    FROM autopsy_records a
    JOIN users u ON u.id = a.performed_by
    JOIN deceased d ON d.id = a.deceased_id
    GROUP BY performer
    ORDER BY count DESC
    LIMIT 5
")->fetchAll();
$avg_storage_time = $pdo->query("
    SELECT AVG(DATEDIFF(release_date, arrival_date)) as avg_days 
    FROM deceased 
    WHERE release_date IS NOT NULL
")->fetchColumn();
// Add this with your other queries at the top
$report_types = [
    'monthly' => 'Monthly Admissions',
    'causes' => 'Causes of Death',
    'releases' => 'Monthly Releases',
    'autopsies' => 'Autopsy Reports',
    'inventory' => 'Current Inventory',
    'demographics' => 'Demographics'
];

// // Handle report generation request
// if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_report'])) {
//     $report_type = $_POST['report_type'];
//     $date_from = $_POST['date_from'];
//     $date_to = $_POST['date_to'];
//     $format = $_POST['format'];

//     // Validate dates
//     if (!empty($date_from) && !empty($date_to) && strtotime($date_from) > strtotime($date_to)) {
//         die("Invalid date range: End date must be after start date");
//     }

//     // Generate report based on type
//     switch ($report_type) {
//         case 'monthly':
//             $query = "SELECT DATE_FORMAT(arrival_date, '%Y-%m') as month, COUNT(*) as count 
//                       FROM deceased 
//                       WHERE 1=1";
//             if (!empty($date_from))
//                 $query .= " AND arrival_date >= '$date_from'";
//             if (!empty($date_to))
//                 $query .= " AND arrival_date <= '$date_to 23:59:59'";
//             $query .= " GROUP BY DATE_FORMAT(arrival_date, '%Y-%m') ORDER BY month";
//             $data = $pdo->query($query)->fetchAll();
//             $title = "Monthly Admissions Report";
//             break;

//         case 'causes':
//             $query = "SELECT cause_of_death, COUNT(*) as count 
//                       FROM deceased 
//                       WHERE 1=1";
//             if (!empty($date_from))
//                 $query .= " AND arrival_date >= '$date_from'";
//             if (!empty($date_to))
//                 $query .= " AND arrival_date <= '$date_to 23:59:59'";
//             $query .= " GROUP BY cause_of_death ORDER BY count DESC LIMIT 20";
//             $data = $pdo->query($query)->fetchAll();
//             $title = "Causes of Death Report";
//             break;

//         // Add other report types similarly...

//         default:
//             die("Invalid report type");
//     }

//     // Generate the requested format
//     switch ($format) {
//         case 'pdf':
//             generatePdfReport($title, $data);
//             break;
//         case 'excel':
//             generateExcelReport($title, $data);
//             break;
//         case 'csv':
//             generateCsvReport($title, $data);
//             break;
//         default:
//             die("Invalid format");
//     }
//     exit;
// }

// // Helper functions for report generation
// function generatePdfReport($title, $data)
// {
//     // Implement PDF generation using a library like TCPDF or Dompdf
//     header('Content-Type: application/pdf');
//     header('Content-Disposition: attachment; filename="report.pdf"');
//     // PDF generation code here...
//     echo "PDF generation would be implemented here";
// }

// function generateExcelReport($title, $data)
// {
//     header('Content-Type: application/vnd.ms-excel');
//     header('Content-Disposition: attachment; filename="report.xls"');

//     echo "<table border='1'>";
//     echo "<tr><th colspan='2'>$title</th></tr>";
//     foreach ($data as $row) {
//         echo "<tr>";
//         foreach ($row as $value) {
//             echo "<td>" . htmlspecialchars($value) . "</td>";
//         }
//         echo "</tr>";
//     }
//     echo "</table>";
// }

// function generateCsvReport($title, $data)
// {
//     header('Content-Type: text/csv');
//     header('Content-Disposition: attachment; filename="report.csv"');

//     $output = fopen('php://output', 'w');
//     fputcsv($output, [$title]);
//     if (!empty($data)) {
//         fputcsv($output, array_keys($data[0])); // headers
//         foreach ($data as $row) {
//             fputcsv($output, $row);
//         }
//     }
//     fclose($output);
// }

$total_admissions = $pdo->query("SELECT COUNT(*) FROM deceased")->fetchColumn();
$total_releases = $pdo->query("SELECT COUNT(*) FROM deceased WHERE release_date IS NOT NULL")->fetchColumn();
$total_autopsies = $pdo->query("SELECT COUNT(*) FROM autopsy_records")->fetchColumn();
$current_inventory = $total_admissions - $total_releases;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | Morgue Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>
    <div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>


        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Reports & Analytics</h1>
                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['username']); ?>&background=random"
                        alt="User">
                    <div>
                        <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                        <small><?php echo htmlspecialchars(ucfirst($user['role'])); ?></small>
                    </div>
                </div>
            </div>

            <!-- Key Statistics -->
            <div class="stats-grid">


                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-value"><?php echo round($avg_storage_time, 1); ?> days</div>
                    <div class="stat-label">Avg. Storage Time</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-boxes"></i>
                    </div>
                    <div class="stat-value"><?php echo $current_inventory; ?></div>
                    <div class="stat-label">Current Inventory</div>
                </div>
            </div>

            <!-- Tabs Navigation -->
            <div class="card">
                <div class="tabs">
                    <div class="tab active" data-tab="admissions">Admissions</div>
                    <div class="tab" data-tab="demographics">Demographics</div>
                    <div class="tab" data-tab="releases">Releases</div>
                    <div class="tab" data-tab="autopsies">Autopsies</div>

                </div>

                <div class="card-body">
                    <!-- Admissions Tab -->
                    <div id="admissions-tab" class="tab-content active">
                        <div class="chart-container">
                            <canvas id="monthlyAdmissionsChart"></canvas>
                        </div>
                        <div class="stats-grid">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Top Causes of Death</h3>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container small-chart">
                                        <canvas id="causeOfDeathChart"></canvas>
                                    </div>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Current Status Distribution</h3>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container small-chart">
                                        <canvas id="statusDistributionChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Demographics Tab -->
                    <div id="demographics-tab" class="tab-content">
                        <div class="stats-grid">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Gender Distribution</h3>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="genderDistributionChart"></canvas>
                                    </div>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Age Distribution</h3>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="ageDistributionChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Releases Tab -->
                    <div id="releases-tab" class="tab-content">
                        <div class="chart-container">
                            <canvas id="monthlyReleasesChart"></canvas>
                        </div>
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Release vs Admission Trend</h3>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="admissionReleaseTrendChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Autopsies Tab -->
                    <div id="autopsies-tab" class="tab-content">
                        <div class="stats-grid">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Autopsy Frequency</h3>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="autopsyTrendChart"></canvas>
                                    </div>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Autopsy Timeliness</h3>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container">
                                        <canvas id="autopsyTimelinessChart"></canvas>
                                    </div>
                                    <div style="margin-top: 1rem;">
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle"></i> Time from arrival to autopsy
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Confirmed Causes of Death</h3>
                                <div class="btn-group">
                                    <button class="btn btn-outline-primary btn-sm" id="findingsTableToggle">
                                        <i class="fas fa-table"></i> View as Table
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="autopsyFindingsChart"></canvas>
                                </div>
                                <div id="findingsTable" style="display: none; margin-top: 1.5rem;">
                                    <table class="table" style="width: 100%; border-collapse: collapse;">
                                        <thead>
                                            <tr style="border-bottom: 1px solid #e9ecef;">
                                                <th style="padding: 0.75rem; text-align: left;">Cause of Death</th>
                                                <th style="padding: 0.75rem; text-align: right;">Cases</th>
                                                <th style="padding: 0.75rem; text-align: right;">Avg. Days to Autopsy
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($autopsy_findings as $finding): ?>
                                                <tr style="border-bottom: 1px solid #e9ecef;">
                                                    <td style="padding: 0.75rem;">
                                                        <?php echo htmlspecialchars($finding['cause_of_death_confirmed'] ?: 'Not specified'); ?>
                                                    </td>
                                                    <td style="padding: 0.75rem; text-align: right;">
                                                        <?php echo $finding['count']; ?>
                                                    </td>
                                                    <td style="padding: 0.75rem; text-align: right;">
                                                        <?php echo round($finding['avg_days_to_autopsy'], 1); ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="stats-grid">
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Top Performing Pathologists</h3>
                                </div>
                                <div class="card-body">
                                    <div class="chart-container small-chart">
                                        <canvas id="autopsyPerformersChart"></canvas>
                                    </div>
                                    <div style="margin-top: 1rem;">
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle"></i> Based on number of autopsies performed
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">Findings Summary</h3>
                                </div>
                                <div class="card-body">
                                    <div style="margin-bottom: 1rem;">
                                        <h4 style="font-size: 1rem; color: #4361ee; margin-bottom: 0.5rem;">
                                            <i class="fas fa-file-medical"></i> Most Common Findings
                                        </h4>
                                        <ul style="padding-left: 1.25rem;">
                                            <?php foreach (array_slice($autopsy_findings, 0, 3) as $finding): ?>
                                                <li style="margin-bottom: 0.25rem;">
                                                    <?php echo htmlspecialchars($finding['cause_of_death_confirmed'] ?: 'Not specified'); ?>
                                                    <span style="color: #6c757d; font-size: 0.875rem;">
                                                        (<?php echo $finding['count']; ?> cases)
                                                    </span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                    <div>
                                        <h4 style="font-size: 1rem; color: #4361ee; margin-bottom: 0.5rem;">
                                            <i class="fas fa-clock"></i> Average Processing Time
                                        </h4>
                                        <p style="font-size: 0.875rem;">
                                            <strong><?php echo round($pdo->query("SELECT AVG(DATEDIFF(autopsy_date, arrival_date)) FROM autopsy_records JOIN deceased ON deceased.id = autopsy_records.deceased_id")->fetchColumn(), 1); ?>
                                                days</strong>
                                            from arrival to autopsy
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>


                </div>
            </div>

            <div class="footer">
                <p>Morgue Management System &copy; <?php echo date('Y'); ?> | Version 2.0</p>
            </div>
        </div>
    </div>

    <script>
        // Register the plugin to all charts
        Chart.register(ChartDataLabels);

        // Tab functionality
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', () => {
                // Remove active class from all tabs and content
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));

                // Add active class to clicked tab and corresponding content
                tab.classList.add('active');
                document.getElementById(`${tab.dataset.tab}-tab`).classList.add('active');
            });
        });

        // Monthly Admissions Chart
        const monthlyAdmissionsCtx = document.getElementById('monthlyAdmissionsChart').getContext('2d');
        const monthlyAdmissionsChart = new Chart(monthlyAdmissionsCtx, {
            type: 'line',
            data: {
                labels: [<?php echo implode(',', array_map(function ($item) {
                    return "'" . date('M Y', strtotime($item['month'] . '-01')) . "'";
                }, $monthly_admissions)); ?>],
                datasets: [{
                    label: 'Monthly Admissions',
                    data: [<?php echo implode(',', array_column($monthly_admissions, 'count')); ?>],
                    backgroundColor: 'rgba(67, 97, 238, 0.2)',
                    borderColor: '#4361ee',
                    borderWidth: 2,
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    datalabels: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Cause of Death Chart
        const causeOfDeathCtx = document.getElementById('causeOfDeathChart').getContext('2d');
        const causeOfDeathChart = new Chart(causeOfDeathCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php echo implode(',', array_map(function ($item) {
                    return "'" . addslashes($item['cause_of_death']) . "'";
                }, $cause_of_death_stats)); ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_column($cause_of_death_stats, 'count')); ?>],
                    backgroundColor: [
                        '#4361ee', '#3f37c9', '#4cc9f0', '#f8961e', '#f72585',
                        '#7209b7', '#3a0ca3', '#4895ef', '#b5179e', '#560bad'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                    },
                    datalabels: {
                        color: '#fff',
                        font: {
                            weight: 'bold'
                        },
                        formatter: (value) => {
                            return value > 0 ? value : '';
                        }
                    }
                }
            }
        });

        // Gender Distribution Chart
        const genderDistributionCtx = document.getElementById('genderDistributionChart').getContext('2d');
        const genderDistributionChart = new Chart(genderDistributionCtx, {
            type: 'pie',
            data: {
                labels: [<?php echo implode(',', array_map(function ($item) {
                    return "'" . ucfirst($item['gender']) . "'";
                }, $gender_distribution)); ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_column($gender_distribution, 'count')); ?>],
                    backgroundColor: [
                        '#4361ee', '#f72585', '#4cc9f0'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    datalabels: {
                        formatter: (value, ctx) => {
                            let sum = ctx.chart.data.datasets[0].data.reduce((a, b) => a + b, 0);
                            let percentage = (value * 100 / sum).toFixed(1) + '%';
                            return percentage;
                        },
                        color: '#fff',
                        font: {
                            weight: 'bold'
                        }
                    }
                }
            }
        });

        // Status Distribution Chart
        const statusDistributionCtx = document.getElementById('statusDistributionChart').getContext('2d');
        const statusDistributionChart = new Chart(statusDistributionCtx, {
            type: 'polarArea',
            data: {
                labels: [<?php echo implode(',', array_map(function ($item) {
                    return "'" . ucfirst($item['status']) . "'";
                }, $status_distribution)); ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_column($status_distribution, 'count')); ?>],
                    backgroundColor: [
                        '#4361ee', '#f72585', '#4cc9f0', '#f8961e'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                    },
                    datalabels: {
                        color: '#fff',
                        font: {
                            weight: 'bold'
                        }
                    }
                }
            }
        });

        // Age Distribution Chart
        const ageDistributionCtx = document.getElementById('ageDistributionChart').getContext('2d');
        const ageDistributionChart = new Chart(ageDistributionCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function ($item) {
                    return "'" . $item['age_group'] . "'";
                }, $age_distribution)); ?>],
                datasets: [{
                    label: 'Deceased by Age Group',
                    data: [<?php echo implode(',', array_column($age_distribution, 'count')); ?>],
                    backgroundColor: '#4361ee',
                    borderColor: '#3a56d4',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    datalabels: {
                        anchor: 'end',
                        align: 'top',
                        formatter: (value) => {
                            return value > 0 ? value : '';
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Monthly Releases Chart
        const monthlyReleasesCtx = document.getElementById('monthlyReleasesChart').getContext('2d');
        const monthlyReleasesChart = new Chart(monthlyReleasesCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function ($item) {
                    return "'" . date('M Y', strtotime($item['month'] . '-01')) . "'";
                }, $monthly_releases)); ?>],
                datasets: [{
                    label: 'Monthly Releases',
                    data: [<?php echo implode(',', array_column($monthly_releases, 'count')); ?>],
                    backgroundColor: '#4cc9f0',
                    borderColor: '#3f9ec4',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    datalabels: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Admission vs Release Trend Chart
        const admissionReleaseTrendCtx = document.getElementById('admissionReleaseTrendChart').getContext('2d');
        const admissionReleaseTrendChart = new Chart(admissionReleaseTrendCtx, {
            type: 'line',
            data: {
                labels: [<?php echo implode(',', array_map(function ($item) {
                    return "'" . date('M Y', strtotime($item['month'] . '-01')) . "'";
                }, $monthly_admissions)); ?>],
                datasets: [
                    {
                        label: 'Admissions',
                        data: [<?php echo implode(',', array_column($monthly_admissions, 'count')); ?>],
                        backgroundColor: 'rgba(67, 97, 238, 0.2)',
                        borderColor: '#4361ee',
                        borderWidth: 2,
                        tension: 0.3
                    },
                    {
                        label: 'Releases',
                        data: [<?php
                        // Match release data with admission months
                        $release_data = [];
                        foreach ($monthly_admissions as $admission) {
                            $found = false;
                            foreach ($monthly_releases as $release) {
                                if ($release['month'] === $admission['month']) {
                                    $release_data[] = $release['count'];
                                    $found = true;
                                    break;
                                }
                            }
                            if (!$found) {
                                $release_data[] = 0;
                            }
                        }
                        echo implode(',', $release_data);
                        ?>],
                        backgroundColor: 'rgba(76, 201, 240, 0.2)',
                        borderColor: '#4cc9f0',
                        borderWidth: 2,
                        tension: 0.3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Autopsy Trend Chart
        const autopsyTrendCtx = document.getElementById('autopsyTrendChart').getContext('2d');
        const autopsyTrendChart = new Chart(autopsyTrendCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function ($item) {
                    return "'" . date('M Y', strtotime($item['month'] . '-01')) . "'";
                }, $autopsy_stats)); ?>],
                datasets: [{
                    label: 'Autopsies Performed',
                    data: [<?php echo implode(',', array_column($autopsy_stats, 'count')); ?>],
                    backgroundColor: '#f72585',
                    borderColor: '#d41e74',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    datalabels: {
                        anchor: 'end',
                        align: 'top',
                        formatter: (value) => {
                            return value > 0 ? value : '';
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
        const autopsyFindingsCtx = document.getElementById('autopsyFindingsChart').getContext('2d');
        const autopsyFindingsChart = new Chart(autopsyFindingsCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function ($item) {
                    return "'" . addslashes($item['cause_of_death_confirmed'] ?: 'Not specified') . "'";
                }, $autopsy_findings)); ?>],
                datasets: [{
                    label: 'Confirmed Causes of Death',
                    data: [<?php echo implode(',', array_column($autopsy_findings, 'count')); ?>],
                    backgroundColor: '#4361ee',
                    borderColor: '#3a56d4',
                    borderWidth: 1
                }]
            },
            options: {
                indexAxis: 'y',  // This makes the bar chart horizontal
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    datalabels: {
                        anchor: 'end',
                        align: 'right',
                        formatter: (value) => {
                            return value > 0 ? value : '';
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Autopsy Timeliness Chart
        const autopsyTimelinessCtx = document.getElementById('autopsyTimelinessChart').getContext('2d');
        const autopsyTimelinessChart = new Chart(autopsyTimelinessCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php echo implode(',', array_map(function ($item) {
                    return "'" . $item['timeliness'] . "'";
                }, $autopsy_timeliness)); ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_column($autopsy_timeliness, 'count')); ?>],
                    backgroundColor: [
                        '#4361ee', '#4cc9f0', '#f8961e', '#f72585', '#7209b7'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                    },
                    datalabels: {
                        formatter: (value, ctx) => {
                            let sum = ctx.chart.data.datasets[0].data.reduce((a, b) => a + b, 0);
                            let percentage = (value * 100 / sum).toFixed(1) + '%';
                            return percentage;
                        },
                        color: '#fff',
                        font: {
                            weight: 'bold'
                        }
                    }
                }
            }
        });

        // Autopsy Performers Chart
        const autopsyPerformersCtx = document.getElementById('autopsyPerformersChart').getContext('2d');
        const autopsyPerformersChart = new Chart(autopsyPerformersCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function ($item) {
                    return "'" . addslashes($item['performer']) . "'";
                }, $autopsy_performers)); ?>],
                datasets: [{
                    label: 'Autopsies Performed',
                    data: [<?php echo implode(',', array_column($autopsy_performers, 'count')); ?>],
                    backgroundColor: '#f72585',
                    borderColor: '#d41e74',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    datalabels: {
                        anchor: 'end',
                        align: 'top',
                        formatter: (value) => {
                            return value > 0 ? value : '';
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Toggle between chart and table for findings
        document.getElementById('findingsTableToggle').addEventListener('click', function (e) {
            e.preventDefault();
            const chart = document.getElementById('autopsyFindingsChart');
            const table = document.getElementById('findingsTable');

            if (chart.style.display === 'none') {
                chart.style.display = 'block';
                table.style.display = 'none';
                this.innerHTML = '<i class="fas fa-table"></i> View as Table';
                autopsyFindingsChart.resize(); // Resize chart when showing it again
            } else {
                chart.style.display = 'none';
                table.style.display = 'block';
                this.innerHTML = '<i class="fas fa-chart-bar"></i> View as Chart';
            }
        });

    </script>
</body>

</html>