/********** SESSION TIMEOUT SYSTEM **********/

let sessionCheckInterval = null;

let lastActivity = Date.now();

let sessionTimeRemaining = null;

let serverLastActivity = null;

let isLoggingOut = false; // Flag to track intentional logout

// Circuit breaker to prevent infinite retry loops
let consecutiveFailures = 0;
let isCircuitOpen = false;
const MAX_CONSECUTIVE_FAILURES = 3; // Stop after 3 consecutive failures
const CIRCUIT_RESET_TIME = 60000; // Reset circuit after 60 seconds
let circuitOpenTime = null;

let isWarningShown = false; 
let warningShownTime = null;

// Session timeout settings (in milliseconds) 
const SESSION_TIMEOUT = 10 * 60 * 1000; // 5 minutes
const WARNING_TIME = 5 * 60 * 1000; // 3 minutes before timeout
const CHECK_INTERVAL = 30 * 1000; // Check every 30 seconds
const INACTIVE_THRESHOLD = 10 * 1000; // Consider inactive after 10 seconds of no activity

// =========================================================
// !!! NEW DEBOUNCING LOGIC !!!
// =========================================================

/**
 * Utility function for debouncing
 * Ensures a function is only called after a specified delay has passed
 * without any further calls.
 */
function debounce(func, delay) {
    let timeoutId;
    return function() {
        const context = this;
        const args = arguments;
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => {
            func.apply(context, args);
        }, delay);
    };
}

// ----------------------------------------------------
// The core function that handles user activity:
// 1. Resets the client-side activity timestamp.
// 2. Updates the server-side LAST_ACTIVITY.
// 3. Clears and restarts the periodic session status check interval.
// ----------------------------------------------------
function handleUserActivity() {
    // Don't update timers on auth pages
    if (isAuthPage()) {
        return;
    }

    // 1. Reset client-side activity timestamp
    lastActivity = Date.now(); 

    // 2. Update server-side activity (sends the request)
    updateServerActivity(); 

    // 3. Clear existing interval and restart the check system
    if (sessionCheckInterval) {
        clearInterval(sessionCheckInterval);
    }
    startSessionWarning();
}

// Create a DEBOUNCED version of the activity handler.
// This is the key change to prevent excessive requests from 'mousemove'.
const DEBOUNCE_DELAY = 500; // 0.5 seconds delay after the last event before sending the request
const debouncedActivityHandler = debounce(handleUserActivity, DEBOUNCE_DELAY);

// =========================================================
// !!! END DEBOUNCING LOGIC !!!
// =========================================================


function initializeSessionWarning() {

    // Stop any existing intervals first (in case of navigation)
    stopSessionWarning();
    
    // Don't initialize on auth pages (login, logout, etc.)
    if (isAuthPage()) {
        return;
    }
    
    // Attach the DEBOUNCED handler to user activity events
    document.addEventListener('click', debouncedActivityHandler);
    document.addEventListener('keypress', debouncedActivityHandler);
    document.addEventListener('mousemove', debouncedActivityHandler);
    document.addEventListener('scroll', debouncedActivityHandler);
    
    // Detect logout link clicks and stop session warning system
    document.addEventListener('click', handleLogoutClick);
    
    // Start the warning system
    startSessionWarning();
}


/**
 * The old 'resetSessionTimers' logic is now handled by the debouncedActivityHandler.
 * We remove the old function completely to prevent confusion and bugs.
 */


// Async function to update server-side activity
// NOTE: The internal throttling logic has been REMOVED as the external
// 'debouncedActivityHandler' now manages the request frequency.
async function updateServerActivity() {
    // Don't make requests if circuit is open
    if (isCircuitOpen) {
        return;
    }

    // Direct request execution, as the debounce function handled the timing.
    try {
        // Call the session timeout endpoint with update parameter to reset LAST_ACTIVITY
        const response = await fetch('core/get_session_timeout.php?update=1&_t=' + Date.now(), {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-cache'
        });
        
        if (response.ok) {
            const data = await response.json();
            if (data.success) {
                // Use server's actual timestamp (converted to milliseconds) for accurate countdown
                serverLastActivity = data.lastActivity * 1000;
                sessionTimeRemaining = data.timeRemaining;
                // Reset failure counter on success
                consecutiveFailures = 0;
                isCircuitOpen = false;
                circuitOpenTime = null;
            }
        } else {
            // Track failure
            handleRequestFailure();
        }
    } catch (error) {
        // Track failure
        handleRequestFailure();
    }
}


// Handle request failures with circuit breaker pattern
function handleRequestFailure() {
    consecutiveFailures++;
    
    if (consecutiveFailures >= MAX_CONSECUTIVE_FAILURES) {
        isCircuitOpen = true;
        circuitOpenTime = Date.now();
        // Stop all session checking to prevent infinite retry loop
        stopSessionWarning();
        console.warn('Session warning system paused due to network issues. Will retry in 60 seconds.');
        
        // Attempt to reset circuit after delay
        setTimeout(() => {
            if (isCircuitOpen && circuitOpenTime && (Date.now() - circuitOpenTime) >= CIRCUIT_RESET_TIME) {
                consecutiveFailures = 0;
                isCircuitOpen = false;
                circuitOpenTime = null;
                // Only restart if not on auth page and not logging out
                if (!isAuthPage() && !isLoggingOut) {
                    startSessionWarning();
                }
            }
        }, CIRCUIT_RESET_TIME);
    }
}


function startSessionWarning() {
    // Don't start if circuit is open
    if (isCircuitOpen) {
        return;
    }
    
    // Check session status immediately
    checkSessionStatus();
    
    // Set up periodic checking
    sessionCheckInterval = setInterval(checkSessionStatus, CHECK_INTERVAL);
}


// Handle logout link clicks to prevent session warning during intentional logout
function handleLogoutClick(event) {
    const target = event.target.closest('a');
    if (target && target.href) {
        const href = target.href.toLowerCase();
        // Check if the link points to logout
        if (href.includes('/logout') || href.includes('core/logout')) {
            isLoggingOut = true;
            stopSessionWarning();
            // Don't prevent default - let the logout proceed normally
        }
    }
    
    // Also check for buttons or elements that might trigger logout
    const button = event.target.closest('button');
    if (button) {
        const onclick = button.getAttribute('onclick') || '';
        const dataAction = button.getAttribute('data-action') || '';
        if (onclick.toLowerCase().includes('logout') || 
            dataAction.toLowerCase().includes('logout') ||
            button.textContent.toLowerCase().includes('logout')) {
            // Check if this button is in a form or has a logout-related action
            const form = button.closest('form');
            if (form && (form.action.includes('logout') || form.action.includes('core/logout'))) {
                isLoggingOut = true;
                stopSessionWarning();
            }
        }
    }
}


// Monitor for programmatic logout (e.g., via AJAX calls to logout endpoint)
// Override fetch to detect logout calls
(function() {
    const originalFetch = window.fetch;
    window.fetch = function(...args) {
        let url = '';
        let method = 'GET';
        
        // Handle different fetch call patterns
        if (typeof args[0] === 'string') {
            url = args[0];
            method = args[1]?.method || 'GET';
        } else if (args[0] instanceof Request) {
            url = args[0].url;
            method = args[0].method || 'GET';
            // If options are provided, they override Request method
            if (args[1]?.method) {
                method = args[1].method;
            }
        } else if (args[0]?.url) {
            url = args[0].url;
            method = args[0].method || args[1]?.method || 'GET';
        }
        
        // Detect POST/PUT/DELETE requests to logout endpoint
        if (url && (url.toLowerCase().includes('/logout') || url.toLowerCase().includes('core/logout'))) {
            if (method.toUpperCase() === 'POST' || method.toUpperCase() === 'PUT' || method.toUpperCase() === 'DELETE') {
                isLoggingOut = true;
                stopSessionWarning();
            }
        }
        
        return originalFetch.apply(this, args);
    };
})();


// Check if we're on a page where session warnings shouldn't show
function isAuthPage() {
    const path = window.location.pathname.toLowerCase();
    return path.includes('/login') || 
           path.includes('/logout') || 
           path.includes('/session-expired') ||
           path.includes('/forget-password') ||
           path.includes('/verify-email');
}


// Stop all session checking activities (useful when navigating to auth pages)
function stopSessionWarning() {
    if (sessionCheckInterval) {
        clearInterval(sessionCheckInterval);
        sessionCheckInterval = null;
    }
    // Note: The 'activityUpdateThrottle' variable and logic was removed.
}


// Reset logout flag (useful when user logs back in)
function resetLogoutFlag() {
    isLoggingOut = false;
}


async function checkSessionStatus() {
    // Don't check session status on login/logout pages
    if (isAuthPage()) {
        stopSessionWarning();
        return;
    }
    
    // Don't check or show warnings if user is intentionally logging out
    if (isLoggingOut) {
        stopSessionWarning();
        return;
    }
    
    // Don't check if circuit is open
    if (isCircuitOpen) {
        return;
    }
    
    try {
        const response = await fetch('core/get_session_timeout.php', {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-cache'
        });
        
        if (!response.ok) {
            handleRequestFailure();
            return;
        }
        
        const data = await response.json();
        
        if (!data.success || data.isExpired) {
            // Only show warning if we're not already on an auth page
            // and user is not intentionally logging out
            if (!isAuthPage() && !isLoggingOut) {
                showFinalWarning();
            }
            return;
        }
        
        // Update session info
        sessionTimeRemaining = data.timeRemaining; // This is the remaining time in SECONDS
        // Update serverLastActivity from server response
        serverLastActivity = data.lastActivity * 1000; // Convert to milliseconds
        
        // Reset failure counter on success
        consecutiveFailures = 0;
        isCircuitOpen = false;
        circuitOpenTime = null;

        // Show warning if we have 3 minutes (180 seconds) or less remaining
        // WARNING_TIME (3 min) is 180,000ms. Divide by 1000 to get seconds (180s).
        const WARNING_TIME_SECONDS = WARNING_TIME / 1000;
        if (sessionTimeRemaining <= WARNING_TIME_SECONDS && !isWarningShown) {
            showSessionWarning();
        }
        
    } catch (error) {
        // Error checking session status - use circuit breaker to prevent infinite retries
        handleRequestFailure();
    }
}

function showSessionWarning() {
    isWarningShown = true;
    warningShownTime = Date.now(); // Track when warning was shown
    sessionToast("⚠️ You will be logged out in 3 minutes due to inactivity. Click anywhere to stay logged in.", 10000);
}

function showFinalWarning() {
    // Don't show warning if user is intentionally logging out
    if (isLoggingOut) {
        return;
    }
    
    // Clear the interval to prevent multiple calls
    if (sessionCheckInterval) {
        clearInterval(sessionCheckInterval);
        sessionCheckInterval = null;
    }
    
    // Set a flag to bypass navigation guards during session expiration
    window.sessionExpired = true;
    
    // Auto-redirect to timeout landing page with NProgress
    if (typeof NProgress !== "undefined") {
        NProgress.start();
        setTimeout(() => NProgress.set(0.7), 300);
        setTimeout(() => {
            NProgress.done();
            // Force redirect without triggering navigation guards
            window.location.replace("session-expired?timeout=1");
        }, 1200);
    } else {
        // Fallback without NProgress - use replace to bypass navigation guards
        window.location.replace("session-expired?timeout=1");
    }
}

////////// TOAST HELPER (Responsive) //////////
function sessionToast(message, duration = 5000) {
    let toast = document.getElementById("sessionWarningToast");
    if (!toast) {
        toast = document.createElement("div");
        toast.id = "sessionWarningToast";
        toast.style.position = "fixed";
        toast.style.top = "20px";
        toast.style.left = "50%";
        toast.style.transform = "translateX(-50%) translateY(-100px)";
        toast.style.background = "#dc3545";
        toast.style.color = "#fff";
        toast.style.padding = "12px 20px";
        toast.style.borderRadius = "8px";
        toast.style.zIndex = "99999";
        toast.style.maxWidth = "90%";
        toast.style.wordWrap = "break-word";
        toast.style.textAlign = "center";
        toast.style.fontSize = "clamp(14px, 2vw, 18px)";
        toast.style.opacity = "0";
        toast.style.transition = "all 0.5s ease";
        toast.style.boxShadow = "0 4px 12px rgba(0,0,0,0.3)";
        document.body.appendChild(toast);
    }
   
    toast.textContent = message;

    requestAnimationFrame(() => {
        toast.style.opacity = "1";
        toast.style.transform = "translateX(-50%) translateY(0)";
    });

    setTimeout(() => {
        toast.style.opacity = "0";
        toast.style.transform = "translateX(-50%) translateY(-100px)";
    }, duration);
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeSessionWarning();
});