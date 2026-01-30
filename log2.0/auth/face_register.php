<?php
session_start();
// Security Check
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Face Registration - SLATE System</title>
    <!-- Use existing CSS if possible -->
    <link rel="stylesheet" href="../assets/css/style.css"> 
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f0f2f5;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
        }
        .container {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            text-align: center;
            width: 100%;
            max-width: 500px;
        }
        h2 { margin-bottom: 1.5rem; color: #1a202c; }
        #video-container {
            position: relative;
            width: 100%;
            height: 350px;
            background: #000;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .btn {
            background-color: #3182ce;
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .btn:hover { background-color: #2c5282; }
        .btn:disabled { background-color: #cbd5e0; cursor: not-allowed; }
        #status { margin-top: 1rem; font-size: 0.9rem; color: #4a5568; }
        .back-link { margin-top: 20px; display: block; color: #718096; text-decoration: none; }
    </style>
    <!-- Load face-api.js locally or via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
</head>
<body>

<div class="container">
    <h2>Face Registration</h2>
    <p style="color: #666; font-size: 0.9em; margin-bottom: 20px;">Position your face clearly in the camera view.</p>
    
    <div id="video-container">
        <video id="video" autoplay muted></video>
    </div>
    
    <button id="registerBtn" class="btn" disabled>Loading Models...</button>
    
    <div id="status">Please wait, loading AI models...</div>
    
    <a href="../landpage.php" class="back-link">Back to Dashboard</a>
</div>

<script>
    const video = document.getElementById('video');
    const registerBtn = document.getElementById('registerBtn');
    const statusDiv = document.getElementById('status');
    let modelsLoaded = false;

    // Load models from ../models (relative to auth folder)
    Promise.all([
        faceapi.nets.ssdMobilenetv1.loadFromUri('../models'),
        faceapi.nets.faceLandmark68Net.loadFromUri('../models'),
        faceapi.nets.faceRecognitionNet.loadFromUri('../models')
    ]).then(startVideo).catch(err => {
        console.error(err);
        statusDiv.innerText = "Error loading models. Ensure 'models' folder exists in root (../models).";
    });

    function startVideo() {
        navigator.mediaDevices.getUserMedia({ video: {} })
            .then(stream => {
                video.srcObject = stream;
                modelsLoaded = true;
                statusDiv.innerText = "Models loaded. Ready to scan.";
                registerBtn.innerText = "Register Face";
                registerBtn.disabled = false;
            })
            .catch(err => {
                console.error("Error accessing webcam:", err);
                statusDiv.innerText = "Error accessing webcam.";
            });
    }

    registerBtn.addEventListener('click', async () => {
        if (!modelsLoaded) return;

        registerBtn.disabled = true;
        registerBtn.innerText = "Scanning...";
        statusDiv.innerText = "Detecting face...";

        // Detect face
        const detection = await faceapi.detectSingleFace(video).withFaceLandmarks().withFaceDescriptor();

        if (detection) {
            const descriptor = detection.descriptor;
            const descriptorArray = Array.from(descriptor);
            
            statusDiv.innerText = "Face detected! Saving...";

            // Send to save_face.php in same directory
            fetch('save_face.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ face_descriptor: descriptorArray })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    statusDiv.innerText = "Success! Face registered.";
                    statusDiv.style.color = "green";
                    registerBtn.innerText = "Registered";
                } else {
                    statusDiv.innerText = "Error: " + data.message;
                    statusDiv.style.color = "red";
                    registerBtn.disabled = false;
                    registerBtn.innerText = "Try Again";
                }
            })
            .catch(error => {
                console.error('Error:', error);
                statusDiv.innerText = "Network error.";
                registerBtn.disabled = false;
                registerBtn.innerText = "Try Again";
            });

        } else {
            statusDiv.innerText = "No face detected. Please try again.";
            registerBtn.disabled = false;
            registerBtn.innerText = "Register Face";
        }
    });
</script>

</body>
</html>
