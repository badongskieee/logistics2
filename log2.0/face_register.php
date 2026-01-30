<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Face Registration</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f0f2f5;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
        }
        .container {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            text-align: center;
            width: 100%;
            max-width: 500px;
        }
        h2 {
            margin-bottom: 1.5rem;
            color: #1a202c;
        }
        #video-container {
            position: relative;
            width: 100%;
            height: 300px;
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
        .btn:hover {
            background-color: #2c5282;
        }
        .btn:disabled {
            background-color: #cbd5e0;
            cursor: not-allowed;
        }
        #status {
            margin-top: 1rem;
            font-size: 0.9rem;
            color: #4a5568;
        }
    </style>
    <!-- Load face-api.js from CDN for this example, or use your local copy -->
    <script defer src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
</head>
<body>

<div class="container">
    <h2>Face Registration</h2>
    <div id="video-container">
        <video id="video" autoplay muted></video>
    </div>
    <button id="registerBtn" class="btn" disabled>Loading Models...</button>
    <div id="status">Please wait, loading AI models...</div>
</div>

<script>
    const video = document.getElementById('video');
    const registerBtn = document.getElementById('registerBtn');
    const statusDiv = document.getElementById('status');
    let modelsLoaded = false;

    // Load models
    // Assuming models are in './models' directory relative to this file
    Promise.all([
        faceapi.nets.ssdMobilenetv1.loadFromUri('./models'),
        faceapi.nets.faceLandmark68Net.loadFromUri('./models'),
        faceapi.nets.faceRecognitionNet.loadFromUri('./models')
    ]).then(startVideo).catch(err => {
        console.error(err);
        statusDiv.innerText = "Error loading models. Check console.";
    });

    function startVideo() {
        navigator.mediaDevices.getUserMedia({ video: {} })
            .then(stream => {
                video.srcObject = stream;
                modelsLoaded = true;
                statusDiv.innerText = "Models loaded. Position your face in the camera.";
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
        // We use SSD MobileNet V1 for better accuracy than TinyFaceDetector
        const detection = await faceapi.detectSingleFace(video).withFaceLandmarks().withFaceDescriptor();

        if (detection) {
            const descriptor = detection.descriptor;
            // Convert Float32Array to standard Array
            const descriptorArray = Array.from(descriptor);
            
            statusDiv.innerText = "Face detected! Saving...";

            // Send to PHP
            fetch('save_face.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    face_descriptor: descriptorArray
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    statusDiv.innerText = "Success! Face registered successfully.";
                    statusDiv.style.color = "green";
                } else {
                    statusDiv.innerText = "Error saving face: " + data.message;
                    statusDiv.style.color = "red";
                    registerBtn.disabled = false;
                    registerBtn.innerText = "Try Again";
                }
            })
            .catch(error => {
                console.error('Error:', error);
                statusDiv.innerText = "Network error occurred.";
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
