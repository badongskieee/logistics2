(function() {
    const loader = document.getElementById('loading-overlay');
    const loaderText = document.getElementById('loader-text');
    
    if (!loader || !loaderText) {
        // Loader elements not found, skip initialization
        return;
    }

    // Professional, company-appropriate loading messages
    const loadingMessages = [
        "Loading system resources...",
        "Establishing secure connection...",
        "Preparing your workspace...",
        "Verifying access permissions...",
        "Almost ready..."
    ];
    let messageIndex = 0;
    let textInterval;

    const MINIMUM_SHOW_TIME = 1500; // Reduced to 1.5 seconds for faster experience

    // Function to cycle through messages
    const cycleText = () => {
        if(loaderText) {
            loaderText.style.opacity = '0.5';
            setTimeout(() => {
                messageIndex = (messageIndex + 1) % loadingMessages.length;
                loaderText.textContent = loadingMessages[messageIndex];
                loaderText.style.opacity = '1';
            }, 300);
        }
    };

    // Function to show loader
    const showLoader = function() {
        loader.classList.remove('loader-hidden');
        if (!textInterval) {
            textInterval = setInterval(cycleText, 1500);
        }
    };
    
    // Function to hide loader
    const hideLoader = function() {
        loader.classList.add('loader-hidden');
        if (textInterval) {
            clearInterval(textInterval);
            textInterval = null;
        }
    };

    // Logic for hiding loader after page load
    const minTimePromise = new Promise(resolve => {
        setTimeout(resolve, MINIMUM_SHOW_TIME);
    });

    const pageLoadedPromise = new Promise(resolve => {
        window.addEventListener('load', resolve);
    });

    // Hide loader when both promises are fulfilled
    Promise.all([pageLoadedPromise, minTimePromise]).then(() => {
        hideLoader();
    });

    // Initialize text
    if (!textInterval) {
        loaderText.textContent = loadingMessages[0];
        textInterval = setInterval(cycleText, 1500);
    }

    // --- Event Listeners for showing loader before navigation ---
    
    // Login form submission
    const loginForm = document.querySelector('form[action*="login.php"]');
    if (loginForm) {
        loginForm.addEventListener('submit', showLoader);
    }

    // Logout link
    const logoutLink = document.getElementById('logout-link');
    if (logoutLink) {
        logoutLink.addEventListener('click', function(e) {
            e.preventDefault();
            showLoader();
            setTimeout(() => {
                window.location.href = this.href;
            }, 300); 
        });
    }
    
    // Other authentication forms
    const otherForms = document.querySelectorAll('form[action*="forgot_password.php"], form[action*="reset_password.php"], form[action*="verify_otp.php"]');
    if (otherForms) {
        otherForms.forEach(form => {
            form.addEventListener('submit', showLoader);
        });
    }

    // Skip loader for dashboard navigation (instant navigation)
    const dashboardLinks = document.querySelectorAll('a[href*="dashboard"]');
    if (dashboardLinks) {
        dashboardLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                // Don't show loader for dashboard links - navigate directly
                // This provides a faster, more professional experience
            });
        });
    }

})();


