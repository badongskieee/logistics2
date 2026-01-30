<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: ../../auth/login.php");
    exit;
}
require_once '../../config/db_connect.php';
$message = '';



// --- Fetch Data ---
$behavior_logs = $conn->query("
    SELECT dbl.*, d.name as driver_name, t.trip_code 
    FROM driver_behavior_logs dbl
    JOIN drivers d ON dbl.driver_id = d.id
    LEFT JOIN trips t ON dbl.trip_id = t.id
    ORDER BY dbl.log_date DESC
");

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Behavior | DTPM</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>
    <?php include '../../includes/sidebar.php'; ?>

    <div class="content" id="mainContent">
        <div class="header">
            <div class="hamburger" id="hamburger">☰</div>
            <div>
                <h1>Driver Behavior Report</h1>
            </div>
            <div class="theme-toggle-container">
                <span class="theme-label">Dark Mode</span>
                <label class="theme-switch"><input type="checkbox" id="themeToggle"><span class="slider"></span></label>
            </div>
        </div>

        <?php echo $message; ?>

        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h3>Behavior Log History</h3>
                <button onclick="downloadPDF()" class="btn btn-secondary no-print"
                    style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    Download PDF
                </button>
            </div>
            <p style="margin-bottom: 1.5rem; color: var(--text-muted-dark);">This report shows all recorded incidents.
                Overspeeding is logged automatically from the driver's app, while other incidents are entered by an
                administrator based on verified reports.</p>
            <div class="table-section">
                <div id="report-content">
                    <div class="print-header" style="display: none; text-align: center; margin-bottom: 20px;">
                        <img src="../../assets/images/logo.png" alt="SLATE Logo" style="height: 60px;">
                        <h1 style="color: #000; margin: 10px 0 5px; font-size: 24px;">SLATE LOGISTICS</h1>
                        <p style="color: #555; margin: 0;">Driver Behavior Report</p>
                        <p style="color: #555; margin: 0; font-size: 12px;">Generated on:
                            <?php echo date("F d, Y h:i A"); ?>
                        </p>
                    </div>
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Driver</th>
                                <th>Trip Code</th>
                                <th>Overspeeding</th>
                                <th>Harsh Braking</th>
                                <th>Idle Time</th>
                                <th>Notes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($behavior_logs->num_rows > 0):
                                mysqli_data_seek($behavior_logs, 0); ?>
                                <?php while ($row = $behavior_logs->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['log_date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['driver_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['trip_code'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($row['overspeeding_count']); ?></td>
                                        <td><?php echo htmlspecialchars($row['harsh_braking_count']); ?></td>
                                        <td><?php echo htmlspecialchars($row['idle_duration_minutes']); ?> mins</td>
                                        <td><?php echo htmlspecialchars($row['notes']); ?></td>
                                        <td class="action-buttons">
                                            <?php if (!empty($row['trip_code'])): ?>
                                                <a href="trip_history.php?search=<?php echo urlencode($row['trip_code']); ?>"
                                                    class="btn btn-info btn-sm">View Trip</a>
                                            <?php else: ?>
                                                <span>N/A</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8">No behavior logs found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div> <!-- End report-content -->
            </div>
        </div>
    </div>

    <script src="../../assets/js/dark_mode_handler.js" defer></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        function downloadPDF() {
            const element = document.getElementById('report-content');
            const printHeader = element.querySelector('.print-header');
            const originalDisplay = printHeader.style.display;
            printHeader.style.display = 'block';

            const actionButtons = element.querySelectorAll('.action-buttons, .btn, form');
            actionButtons.forEach(el => el.style.display = 'none');

            const opt = {
                margin: 0.3,
                filename: 'Driver_Behavior_Report_' + new Date().toISOString().slice(0, 10) + '.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true },
                jsPDF: { unit: 'in', format: 'letter', orientation: 'landscape' }
            };

            html2pdf().set(opt).from(element).save().then(() => {
                printHeader.style.display = originalDisplay;
                actionButtons.forEach(el => el.style.display = '');
            });
        }
    </script>
</body>

</html>