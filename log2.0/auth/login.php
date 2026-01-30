<?php
session_start();

// 1. Check kung naka-login na (Redirection Fix)
// Ito ang sisiguro na kung tapos na sila sa QR at naka-login na, dadalhin sila sa tamang page.
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
  // Normalization: Gawing lowercase at trim para sigurado ang matching
  $role = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';

  if ($role === 'client') {
    // Fix: Client -> Client Dashboard
    header("Location: ../modules/client/dashboard.php");
  } elseif ($role === 'driver') {
    // Fix: Driver -> Mobile App
    header("Location: ../modules/mfc/mobile_app.php");
  } else {
    // Fix: Admin/Staff -> Landpage
    header("Location: ../landpage.php");
  }
  exit();
}

require_once '../config/db_connect.php';

$username = "";
$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $username = trim($_POST["username"]);
  $password = trim($_POST["password"]);

  if (empty($username) || empty($password)) {
    $error_message = "Please enter both username and password.";
  } else {
    $sql = "SELECT id, username, password, role, failed_login_attempts, lockout_until FROM users WHERE username = ?";

    if ($stmt = $conn->prepare($sql)) {
      $stmt->bind_param("s", $username);

      if ($stmt->execute()) {
        $stmt->store_result();

        if ($stmt->num_rows == 1) {
          $stmt->bind_result($id, $db_username, $hashed_password, $role, $failed_attempts, $lockout_until);
          if ($stmt->fetch()) {

            // Check lockout status
            if ($lockout_until !== null) {
              $now = new DateTime();
              $lockout_time = new DateTime($lockout_until);
              if ($now < $lockout_time) {
                $error_message = "Account is locked. Please try again later.";
              }
            }

            if (empty($error_message)) {
              if (password_verify($password, $hashed_password)) {
                // Reset failed login attempts
                $reset_stmt = $conn->prepare("UPDATE users SET failed_login_attempts = 0, lockout_until = NULL WHERE id = ?");
                $reset_stmt->bind_param("i", $id);
                $reset_stmt->execute();
                $reset_stmt->close();

                // --- LOGIC PARA SA REDIRECTION (UPDATED) ---

                // Check role for redirection
                if (strtolower(trim($role)) === 'client') {
                  // CLIENT: Diretso sa Dashboard (Bypass QR)
                  // Kailangan i-set ang session variables dito kasi hindi na dadaan sa verify_qr
                  $_SESSION['loggedin'] = true;
                  $_SESSION['id'] = $id;
                  $_SESSION['user_id'] = $id;
                  $_SESSION['username'] = $db_username;
                  $_SESSION['role'] = $role;

                  $_SESSION['verification_user_id'] = $id;
                  $_SESSION['verification_role'] = strtolower(trim($role));

                  header("Location: ../modules/client/dashboard.php");
                  exit;
                } else {
                  // ADMIN / STAFF / DRIVER: Dadaan pa rin sa QR Verification
                  $_SESSION['verification_user_id'] = $id;
                  $_SESSION['verification_role'] = strtolower(trim($role));

                  header("Location: totp_verify.php");
                  exit;
                }
                // --- END LOGIC ---

              } else {
                // Handle failed login attempts
                $failed_attempts++;
                $max_attempts = 5;
                if ($failed_attempts >= $max_attempts) {
                  $lockout_until_time = (new DateTime())->add(new DateInterval("PT15M"))->format('Y-m-d H:i:s');
                  $lock_stmt = $conn->prepare("UPDATE users SET failed_login_attempts = ?, lockout_until = ? WHERE id = ?");
                  $lock_stmt->bind_param("isi", $failed_attempts, $lockout_until_time, $id);
                  $lock_stmt->execute();
                  $lock_stmt->close();
                  $error_message = "Account locked for 15 minutes due to too many failed attempts.";
                } else {
                  $update_stmt = $conn->prepare("UPDATE users SET failed_login_attempts = ? WHERE id = ?");
                  $update_stmt->bind_param("ii", $failed_attempts, $id);
                  $update_stmt->execute();
                  $update_stmt->close();
                  $error_message = "Invalid username or password.";
                }
              }
            }
          }
        } else {
          $error_message = "Invalid username or password.";
        }
      } else {
        $error_message = "Oops! Something went wrong.";
      }
      $stmt->close();
    }
  }
  $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login - SLATE System</title>
  <link rel="stylesheet" href="../assets/css/login-style.css?v=1.9">
  <link rel="stylesheet" href="../assets/css/loader.css">
  <!-- Added FontAwesome for QR Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body class="login-page-body">

  <div id="loading-overlay">
    <div class="loader-content">
      <img src="../assets/images/logo.png" alt="SLATE Logo" class="loader-logo-main">
      <div class="road"></div>
      <p id="loader-text">Loading system...</p>
    </div>
  </div>

  <div class="main-container">
    <div class="login-container">
      <div class="welcome-panel">
        <div class="animation-container">
          <div class="road-line"></div>
          <div class="road-line" style="bottom: 65%; opacity: 0.3;"></div>

          <!-- Professional accent elements -->
          <div class="predictive-route"></div>
          <div class="data-trail"><span></span><span></span><span></span></div>
        </div>
      </div>
      <div class="login-panel">
        <div class="login-box">
          <img src="../assets/images/logo.png" alt="SLATE Logo">
          <h2>SLATE Login</h2>
          <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="input-group">
              <input type="text" name="username" placeholder="Username" required value="">
            </div>
            <div class="password-wrapper">
              <input type="password" name="password" id="password" placeholder="Password" required value="">
              <span class="toggle-password" id="togglePassword"></span>
            </div>
            <div class="forgot-password">
              <a href="forgot_password.php">Forgot Password?</a>
            </div>

            <button type="submit">Log In</button>


            <?php if (!empty($error_message)) {
              echo '<div class="error-message">' . $error_message . '</div>';
            } ?>
          </form>


        </div>
      </div>
    </div>
  </div>
  <footer>
    © <?php echo date("Y"); ?> SLATE Freight Management System. All rights reserved. &nbsp;|&nbsp;
    <a href="../terms.php" target="_blank">Terms & Conditions</a> &nbsp;|&nbsp;
    <a href="../privacy.php" target="_blank">Privacy Policy</a>
  </footer>

  <script src="../assets/js/loader.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const togglePassword = document.querySelector('#togglePassword');
      const password = document.querySelector('#password');

      const eyeIcon = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" width="20" height="20"><path d="M10 12.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z" /><path fill-rule="evenodd" d="M.664 10.59a1.651 1.651 0 010-1.18l3.25-3.25a1.651 1.651 0 012.333 0L10 9.899l3.753-3.753a1.651 1.651 0 012.333 0l3.25 3.25a1.651 1.651 0 010 1.18l-3.25 3.25a1.651 1.651 0 01-2.333 0L10 10.101l-3.753 3.753a1.651 1.651 0 01-2.333 0l-3.25-3.25z" clip-rule="evenodd" /></svg>`;
      const eyeSlashIcon = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" width="20" height="20"><path fill-rule="evenodd" d="M3.707 2.293a1 1 0 00-1.414 1.414l14 14a1 1 0 001.414-1.414l-1.473-1.473A10.014 10.014 0 0019.542 10C18.268 5.943 14.478 3 10 3a9.958 9.958 0 00-4.512 1.074l-1.78-1.781z" clip-rule="evenodd" /><path d="M2 10C3.268 5.943 7.022 3 10 3a9.958 9.958 0 014.512 1.074l-1.78 1.781a7.006 7.006 0 00-2.732 0l-4.044 4.044a3.5 3.5 0 005.173 5.173l1.78 1.781A9.958 9.958 0 0110 17c-4.97 0-9.268-4.057-10.458-9.943a1.052 1.052 0 01.023-.112zM10 12.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z" /></svg>`;

      togglePassword.innerHTML = eyeIcon;

      togglePassword.addEventListener('click', function (e) {
        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
        password.setAttribute('type', type);
        this.innerHTML = type === 'password' ? eyeIcon : eyeSlashIcon;
      });
    });
  </script>
</body>

</html>