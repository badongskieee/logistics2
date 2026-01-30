<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: ../../auth/login.php");
    exit;
}
require_once '../../config/db_connect.php';
$message = '';



// Fetch Data
$trip_costs = $conn->query("SELECT tc.*, t.trip_code, v.type, v.model 
                            FROM trip_costs tc 
                            JOIN trips t ON tc.trip_id = t.id
                            JOIN vehicles v ON t.vehicle_id = v.id
                            ORDER BY tc.id DESC");

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Per-Trip Costs | TCAO</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>
    <?php include '../../includes/sidebar.php'; ?>

    <div class="content" id="mainContent">
        <div class="header">
            <div class="hamburger" id="hamburger">☰</div>
            <div>
                <h1>Per-Trip Cost Report</h1>
            </div>
            <div class="theme-toggle-container">
                <span class="theme-label">Dark Mode</span>
                <label class="theme-switch"><input type="checkbox" id="themeToggle"><span class="slider"></span></label>
            </div>
        </div>

        <?php echo $message; ?>

        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h3>Per-Trip Cost Breakdown</h3>
                <button onclick="downloadPDF()" class="btn btn-secondary no-print" style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    Download PDF
                </button>
            </div>

            <div class="table-section">
            <div id="report-content">
                <div class="print-header" style="display: none; text-align: center; margin-bottom: 20px;">
                    <img src="../../assets/images/logo.png" alt="SLATE Logo" style="height: 60px;">
                    <h1 style="color: #000; margin: 10px 0 5px; font-size: 24px;">SLATE LOGISTICS</h1>
                    <p style="color: #555; margin: 0;">Per-Trip Cost Report</p>
                    <p style="color: #555; margin: 0; font-size: 12px;">Generated on: <?php echo date("F d, Y h:i A"); ?></p>
                </div>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th>Trip Code</th>
                            <th>Vehicle</th>
                            <th>Fuel Cost</th>
                            <th>Labor Cost</th>
                            <th>Tolls</th>
                            <th>Other</th>
                            <th>Total Cost</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($trip_costs->num_rows > 0):
                            mysqli_data_seek($trip_costs, 0); ?>
                            <?php while ($row = $trip_costs->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['trip_code']); ?></td>
                                    <td><?php echo htmlspecialchars($row['type'] . ' ' . $row['model']); ?></td>
                                    <td>₱<?php echo number_format($row['fuel_cost'], 2); ?></td>
                                    <td>₱<?php echo number_format($row['labor_cost'], 2); ?></td>
                                    <td>₱<?php echo number_format($row['tolls_cost'], 2); ?></td>
                                    <td>₱<?php echo number_format($row['other_cost'], 2); ?></td>
                                    <td><strong>₱<?php echo number_format($row['total_cost'], 2); ?></strong></td>
                                    <td class="action-buttons">
                                        <a href="../dtpm/trip_history.php?search=<?php echo urlencode($row['trip_code']); ?>"
                                            class="btn btn-info btn-sm">View Trip</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8">No per-trip cost data found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
        });
    </script>
    <script src="../../assets/js/dark_mode_handler.js" defer></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        function downloadPDF() {
            const element = document.getElementById('report-content');
            const printHeader = element.querySelector('.print-header');
            const originalDisplay = printHeader.style.display;
            printHeader.style.display = 'block';
            
            // Hide buttons inside table if any (like View Trip)
            const actionButtons = element.querySelectorAll('.action-buttons, .btn');
            actionButtons.forEach(el => el.style.display = 'none');

            const opt = {
                margin:       0.3,
                filename:     'Trip_Costs_Report_' + new Date().toISOString().slice(0,10) + '.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true },
                jsPDF:        { unit: 'in', format: 'letter', orientation: 'landscape' }
            };

            html2pdf().set(opt).from(element).save().then(() => {
                printHeader.style.display = originalDisplay;
                actionButtons.forEach(el => el.style.display = '');
            });
        }
    </script>
</body>

</html>