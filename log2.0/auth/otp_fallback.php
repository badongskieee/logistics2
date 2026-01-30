<?php
session_start();
// Check if user is in the verification stage
if (!isset($_SESSION['verification_user_id'])) {
    header("location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Face Verification - SLATE System</title>
    <link rel="stylesheet" href="../assets/css/login-style.css?v=2.1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Biometric Office Theme */
        body.login-page-body {
            display: flex !important;
            justify-content: center !important;
            align-items: center !important;
            min-height: 100vh !important;
            margin: 0 !important;
            background: #1a202c !important; /* Professional Dark Grey */
            font-family: 'Segoe UI', 'Roboto', Helvetica, Arial, sans-serif;
        }

        .main-container {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            height: 100%;
        }

        .login-container { 
            width: 100%; 
            max-width: 380px; /* Compact, like a tablet/terminal */
            margin: 0 auto; 
            background: #ffffff; /* Clean White for contrast, or Dark Mode if preferred. Let's go Dark Mode for 'Tech' feel */
            background: #2d3748;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
            border-top: 5px solid #3182ce; /* Corporate Blue Accent */
            text-align: center;
            position: relative;
        }

        .totp-container {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .totp-icon {
            display: none; /* Remove icon to save space and focus on video */
        }

        .totp-title {
            font-size: 1.25rem; 
            color: #e2e8f0; 
            text-transform: uppercase;
            letter-spacing: 1px; 
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .totp-subtitle { 
            color: #a0aec0; 
            margin-bottom: 20px; 
            font-size: 0.85rem; 
        }

        /* Tech Video Feed */
        .video-wrapper {
            position: relative;
            width: 100%;
            height: 260px; /* Vertical orientation preferred for office face scanners */
            background: #000;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 20px;
            border: 2px solid #4a5568;
            box-shadow: inset 0 0 20px rgba(0,0,0,0.8);
        }
        
        video { 
            width: 100%; 
            height: 100%; 
            object-fit: cover; 
            transform: scaleX(-1); /* Mirror effect for natural feel */
        }
        
        /* Scanning Animation */
        .overlay-scan {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            pointer-events: none;
            background: linear-gradient(to bottom, rgba(49, 130, 206, 0) 0%, rgba(49, 130, 206, 0.5) 50%, rgba(49, 130, 206, 0) 100%);
            background-size: 100% 15%; /* Height of the scan line */
            background-repeat: no-repeat;
            animation: scan-line 3s linear infinite;
            opacity: 0.6;
        }

        @keyframes scan-line {
            0% { background-position: 0 -100%; }
            100% { background-position: 0 200%; }
        }

        /* Corners for 'Viewfinder' look */
        .video-wrapper::before, .video-wrapper::after {
            content: ''; position: absolute; width: 20px; height: 20px;
            border-color: #3182ce; border-style: solid; pointer-events: none; z-index: 10;
        }
        .video-wrapper::before { top: 10px; left: 10px; border-width: 3px 0 0 3px; }
        .video-wrapper::after { bottom: 10px; right: 10px; border-width: 0 3px 3px 0; }

        .status-message {
            margin-bottom: 20px; 
            padding: 8px 12px; 
            border-radius: 6px; 
            font-size: 0.85rem;
            min-height: 30px; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            font-family: 'Courier New', monospace; /* Tech font */
            background: #1a202c;
            color: #63b3ed;
            border: 1px solid #4a5568;
        }
        .status-message.success { color: #68d391; border-color: #68d391; }
        .status-message.error { color: #fc8181; border-color: #fc8181; }

        .verify-btn {
            width: 100%;
            background-color: #3182ce;
            color: #fff; 
            border: none; 
            padding: 12px; 
            font-size: 0.95rem;
            text-transform: uppercase; 
            font-weight: 600; 
            letter-spacing: 1px;
            border-radius: 6px; 
            cursor: pointer; 
            transition: background 0.2s;
        }
        .verify-btn:hover { background-color: #2b6cb0; }
        .verify-btn:disabled { background-color: #4a5568; cursor: not-allowed; opacity: 0.7; }

        .back-link {
            display: inline-block; 
            margin-top: 20px; 
            color: #718096; 
            text-decoration: none; 
            font-size: 0.8rem;
        }
        .back-link:hover { color: #a0aec0; }
    </style>
    <!-- Load Face API -->
    <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
</head>
<body class="login-page-body">

<div class="main-container">
    <div class="login-container">
        <div class="totp-container"> <!-- Reuse container style -->
            
            <div class="totp-icon">
                <i class="fas fa-user-shield"></i>
            </div>
            
            <h1 class="totp-title">Face Verification</h1>
            <p class="totp-subtitle">Alternative to OTP. Use your registered face data.</p>
            
            <div class="video-wrapper">
                <video id="video" autoplay muted></video>
                <div class="overlay-scan" id="scanOverlay"></div>
            </div>

            <div class="status-message info" id="statusMessage">
                Loading AI Models...
            </div>
            
            <button class="verify-btn" id="verifyBtn" disabled>
                <i class="fas fa-camera"></i> Scan Face
            </button>
            
            <a href="totp_verify.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Email OTP
            </a>

        </div>
    </div>
</div>

<script>
    const video = document.getElementById('video');
    const verifyBtn = document.getElementById('verifyBtn');
    const statusDiv = document.getElementById('statusMessage');
    const scanOverlay = document.getElementById('scanOverlay');
    
    let modelsLoaded = false;
    let storedDescriptor = null;

    // Load Models relative to this file's location (auth -> ../models)
    // Using absolute path from web root is safer: /log2.0/models
    const modelPath = '/log2.0/models'; 
    
    Promise.all([
        faceapi.nets.ssdMobilenetv1.loadFromUri(modelPath),
        faceapi.nets.faceLandmark68Net.loadFromUri(modelPath),
        faceapi.nets.faceRecognitionNet.loadFromUri(modelPath)
    ]).then(() => {
        modelsLoaded = true;
        statusDiv.innerText = "Models loaded. Starting camera...";
        statusDiv.className = "status-message info";
        startCamera();
    }).catch(err => {
        console.error(err);
        statusDiv.innerText = "Error loading models: " + err.message + ". Check /log2.0/models/";
        statusDiv.className = "status-message error";
    });

    function startCamera() {
        navigator.mediaDevices.getUserMedia({ video: {} })
            .then(stream => {
                video.srcObject = stream;
                // Once camera is on, fetch the user's face data
                fetchUserFaceData();
            })
            .catch(err => {
                statusDiv.innerText = "Camera access denied.";
                statusDiv.className = "status-message error";
                console.error(err);
            });
    }

    function fetchUserFaceData() {
        statusDiv.innerText = "Fetching your secure face data...";
        
        fetch('get_face_descriptor.php')
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    storedDescriptor = new Float32Array(data.descriptor);
                    statusDiv.innerText = "Ready. Look at the camera and click Scan.";
                    statusDiv.className = "status-message info";
                    if (modelsLoaded) verifyBtn.disabled = false;
                } else {
                    statusDiv.innerText = "Error: " + data.message;
                    statusDiv.className = "status-message error";
                }
            })
            .catch(err => {
                statusDiv.innerText = "Network Error";
                statusDiv.className = "status-message error";
            });
    }

    verifyBtn.addEventListener('click', async () => {
        if (!storedDescriptor) return;
        
        statusDiv.innerText = "Scanning...";
        verifyBtn.disabled = true;

        // Detect
        const detection = await faceapi.detectSingleFace(video).withFaceLandmarks().withFaceDescriptor();

        if (detection) {
            const currentDescriptor = detection.descriptor;
            
            // Compare
            const labeledDescriptors = new faceapi.LabeledFaceDescriptors('User', [storedDescriptor]);
            const faceMatcher = new faceapi.FaceMatcher(labeledDescriptors, 0.6); // 0.6 distance threshold
            const bestMatch = faceMatcher.findBestMatch(currentDescriptor);
            
            console.log("Match:", bestMatch.toString());

            if (bestMatch.label === 'User') {
                statusDiv.innerText = "Verified! logging in...";
                statusDiv.className = "status-message success";
                scanOverlay.style.borderColor = "#1cc88a"; // Green border
                
                // Call server to finalize login
                finalizeLogin();
            } else {
                statusDiv.innerText = "Face not recognized. Try again.";
                statusDiv.className = "status-message error";
                verifyBtn.disabled = false;
            }
        } else {
            statusDiv.innerText = "No face detected in frame.";
            statusDiv.className = "status-message error";
            verifyBtn.disabled = false;
        }
    });

    function finalizeLogin() {
        fetch('face_verify.php', { method: 'POST' })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    // Redirect logic from login.php
                    const role = (data.role || '').toLowerCase().trim();
                    if (role === 'client') {
                        window.location.href = '../modules/client/dashboard.php';
                    } else if (role === 'driver') {
                        window.location.href = '../modules/mfc/mobile_app.php';
                    } else {
                        window.location.href = '../landpage.php';
                    }
                } else {
                    statusDiv.innerText = "Session Error: " + data.message;
                    statusDiv.className = "status-message error";
                }
            })
            .catch(err => {
                 statusDiv.innerText = "Server Error.";
                 statusDiv.className = "status-message error";
            });
    }
</script>

</body>
</html>
