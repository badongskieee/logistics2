<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: ../../auth/login.php");
    exit;
}

// RBAC check - Admin at Staff lang ang pwedeng pumasok dito
if (!in_array($_SESSION['role'], ['admin', 'staff'])) {
    if ($_SESSION['role'] === 'driver') {
        header("location: ../mfc/mobile_app.php");
    } else {
        header("location: ../../landpage.php");
    }
    exit;
}

require_once '../../config/db_connect.php';
$message = '';
$current_user_id = $_SESSION['id'];

// --- Fetch Available Vehicles from Local DB ---
// We treat Active and Idle as Available
$av_sql = "SELECT * FROM vehicles WHERE status IN ('Active', 'Idle')";
$av_result = $conn->query($av_sql);
$available_vehicles = [];

if ($av_result && $av_result->num_rows > 0) {
    while ($row = $av_result->fetch_assoc()) {
        $available_vehicles[] = [
            'id' => $row['id'],
            'asset_name' => $row['model'],
            'asset_type' => $row['type'],
            'status' => 'Operational',
            'asset_classification' => 'Owned',
            'usage_frequency' => 'Regular',
            'image_path' => $row['image_url']
        ];
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Vehicles | VRDS</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>
    <?php include '../../includes/sidebar.php'; ?>

    <div class="content" id="mainContent">
        <div class="header">
            <div class="hamburger" id="hamburger">☰</div>
            <div>
                <h1>Available Vehicles for Reservation</h1>
            </div>
            <div class="theme-toggle-container">
                <span class="theme-label">Dark Mode</span>
                <label class="theme-switch"><input type="checkbox" id="themeToggle"><span class="slider"></span></label>
            </div>
        </div>

        <?php echo $message; ?>

        <div class="card">
            <h3>Vehicle Fleet</h3>
            <p>This is a view-only list of all available vehicles. To create a new reservation, please go to the <a
                    href="reservation_booking.php">Reservation Booking</a> page.</p>
            <div class="vehicle-gallery" style="margin-top: 1.5rem;">
                <?php if (!empty($available_vehicles)): ?>
                    <?php foreach ($available_vehicles as $vehicle):
                        // Get image from API or use placeholder
                        if (!empty($vehicle['image_path'])) {
                            $image = 'http://192.168.1.31/logistics1/' . $vehicle['image_path'];
                        } else {
                            $image = 'https://placehold.co/400x300/e2e8f0/64748b?text=' . urlencode($vehicle['asset_type']);
                        }
                        ?>
                        <div class="vehicle-card">
                            <img src="<?php echo htmlspecialchars($image); ?>"
                                alt="<?php echo htmlspecialchars($vehicle['asset_type']); ?>" class="vehicle-image"
                                onerror="this.src='https://placehold.co/400x300/e2e8f0/64748b?text=No+Image'">
                            <div class="vehicle-details">
                                <div>
                                    <div class="vehicle-title">
                                        <?php echo htmlspecialchars($vehicle['asset_type'] . ' - ' . $vehicle['asset_name']); ?>
                                    </div>
                                    <div class="vehicle-info">
                                        <strong>Classification:</strong>
                                        <?php echo htmlspecialchars($vehicle['asset_classification'] ?? 'N/A'); ?>
                                    </div>
                                    <div class="vehicle-info">
                                        <strong>Usage:</strong>
                                        <?php echo htmlspecialchars($vehicle['usage_frequency'] ?? 'N/A'); ?>
                                    </div>
                                    <div class="vehicle-info">
                                        <strong>Status:</strong> <span
                                            class="status-badge status-operational"><?php echo htmlspecialchars($vehicle['status']); ?></span>
                                    </div>
                                </div>
                                <a href="../fvm/vehicle_list.php?query=<?php echo urlencode($vehicle['asset_name']); ?>"
                                    class="btn btn-info" style="margin-top: 1rem; width: 100%;">View in FVM</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No vehicles are currently available from the API.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../../assets/js/dark_mode_handler.js" defer></script>
</body>

</html>