// Authentication handling for both login and signup
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    const signupForm = document.getElementById('signupForm');
    
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }
    
    if (signupForm) {
        signupForm.addEventListener('submit', handleSignup);
    }
    
    // Check if user is already logged in
    checkAuthStatus();
});

// Show auth form (login or signup)
function showAuthForm(formType) {
    // Update tab buttons
    const tabButtons = document.querySelectorAll('.tab-btn');
    tabButtons.forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    
    // Show/hide forms
    const forms = document.querySelectorAll('.auth-form');
    forms.forEach(form => form.classList.remove('active'));
    
    const targetForm = formType === 'login' ? document.getElementById('loginForm') : document.getElementById('signupForm');
    if (targetForm) {
        targetForm.classList.add('active');
    }
    
    // Clear any existing messages
    hideAuthMessage();
}

// Toggle year fields based on user type
function toggleYearFields() {
    const userType = document.getElementById('signupUserType').value;
    const graduationYearGroup = document.getElementById('graduationYearGroup');
    
    if (userType === 'alumni') {
        graduationYearGroup.style.display = 'block';
        document.getElementById('graduationYear').required = true;
    } else {
        graduationYearGroup.style.display = 'none';
        document.getElementById('graduationYear').required = false;
    }
}

async function handleLogin(event) {
    event.preventDefault();
    
    const formData = new FormData(event.target);
    const loginData = {
        user_id: formData.get('user_id'),
        password: formData.get('password'),
        user_type: formData.get('user_type')
    };
    
    try {
        showLoading('login');
        
        const response = await fetch('php/auth.php?action=login', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(loginData)
        });
        
        const result = await response.json();
        
        hideLoading('login');
        
        if (result.success) {
            // Store user data in memory during session
            window.currentUser = result.user;
            
            showAuthMessage('Login successful! Redirecting...', 'success');
            
            // Redirect based on user type
            setTimeout(() => {
                if (result.user.user_type === 'alumni') {
                    window.location.href = 'dashboard/alumni_dashboard.html';
                } else if (result.user.user_type === 'student') {
                    window.location.href = 'dashboard/student_dashboard.html';
                } else {
                    window.location.href = 'dashboard/admin_dashboard.html';
                }
            }, 1500);
        } else {
            showAuthMessage(result.error || 'Login failed', 'error');
        }
        
    } catch (error) {
        hideLoading('login');
        showAuthMessage('Network error. Please try again.', 'error');
        console.error('Login error:', error);
    }
}

async function handleSignup(event) {
    event.preventDefault();
    
    // Validate password confirmation
    const password = document.getElementById('signupPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    if (password !== confirmPassword) {
        showAuthMessage('Passwords do not match', 'error');
        return;
    }
    
    const formData = new FormData(event.target);
    const signupData = {
        user_id: formData.get('user_id'),
        password: formData.get('password'),
        email: formData.get('email'),
        first_name: formData.get('first_name'),
        last_name: formData.get('last_name'),
        department: formData.get('department'),
        user_type: formData.get('user_type'),
        batch_year: formData.get('batch_year'),
        graduation_year: formData.get('graduation_year')
    };
    
    try {
        showLoading('signup');
        
        const response = await fetch('php/auth.php?action=register', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(signupData)
        });
        
        const result = await response.json();
        
        hideLoading('signup');
        
        if (result.success) {
            showAuthMessage('Account created successfully! Please login with your credentials.', 'success');
            
            // Switch to login form after successful signup
            setTimeout(() => {
                showAuthForm('login');
                // Pre-fill the login form
                document.getElementById('loginUserId').value = signupData.user_id;
                document.getElementById('loginUserType').value = signupData.user_type;
            }, 2000);
        } else {
            showAuthMessage(result.error || 'Registration failed', 'error');
        }
        
    } catch (error) {
        hideLoading('signup');
        showAuthMessage('Network error. Please try again.', 'error');
        console.error('Signup error:', error);
    }
}

async function logout() {
    try {
        await fetch('php/auth.php?action=logout', { method: 'POST' });
        window.currentUser = null;
        window.location.href = '../index.html';
    } catch (error) {
        console.error('Logout error:', error);
        // Force logout even if request fails
        window.currentUser = null;
        window.location.href = '../index.html';
    }
}

function checkAuthStatus() {
    const currentPath = window.location.pathname;
    
    // If on dashboard pages and not logged in, redirect to login
    if (!window.currentUser && currentPath.includes('dashboard/')) {
        window.location.href = '../index.html';
    }
}

function showAuthMessage(message, type) {
    const messageElement = document.getElementById('authMessage');
    if (messageElement) {
        messageElement.textContent = message;
        messageElement.className = `auth-message ${type}`;
        messageElement.style.display = 'block';
        
        // Hide message after 5 seconds for error messages
        if (type === 'error') {
            setTimeout(() => {
                hideAuthMessage();
            }, 5000);
        }
    }
}

function hideAuthMessage() {
    const messageElement = document.getElementById('authMessage');
    if (messageElement) {
        messageElement.style.display = 'none';
        messageElement.className = 'auth-message';
        messageElement.textContent = '';
    }
}

function showLoading(formType) {
    const submitBtn = formType === 'login' ? 
        document.querySelector('#loginForm button[type="submit"]') :
        document.querySelector('#signupForm button[type="submit"]');
    
    if (submitBtn) {
        submitBtn.disabled = true;
        if (formType === 'login') {
            submitBtn.innerHTML = '<div class="spinner-small"></div> Logging in...';
        } else {
            submitBtn.innerHTML = '<div class="spinner-small"></div> Creating Account...';
        }
    }
}

function hideLoading(formType) {
    const submitBtn = formType === 'login' ? 
        document.querySelector('#loginForm button[type="submit"]') :
        document.querySelector('#signupForm button[type="submit"]');
    
    if (submitBtn) {
        submitBtn.disabled = false;
        if (formType === 'login') {
            submitBtn.innerHTML = 'Login';
        } else {
            submitBtn.innerHTML = 'Create Account';
        }
    }
}

// Utility function to get current user
function getCurrentUser() {
    return window.currentUser || null;
}

// Check if user is authenticated
function isAuthenticated() {
    return getCurrentUser() !== null;
}