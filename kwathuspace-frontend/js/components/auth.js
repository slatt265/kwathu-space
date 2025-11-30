import { api, auth } from '../utils/api.js';
import { helpers } from '../utils/helpers.js';

export function initAuth() {
    // Check if user is logged in and update UI
    updateAuthUI();
    
    // Handle list property button
    const listPropertyBtn = document.getElementById('listPropertyBtn');
    if (listPropertyBtn) {
        listPropertyBtn.addEventListener('click', function() {
            if (auth.isAuthenticated()) {
                window.location.href = 'pages/dashboard/listings.html';
            } else {
                window.location.href = 'pages/signup.html';
            }
        });
    }

    // Handle login form
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }

    // Handle signup form
    const signupForm = document.getElementById('signupForm');
    if (signupForm) {
        signupForm.addEventListener('submit', handleSignup);
        
        // Handle user type selection
        const userTypeRadios = document.querySelectorAll('input[name="userType"]');
        userTypeRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                updateSignupForm(this.value);
            });
        });
    }
}

function updateAuthUI() {
    const authToggle = document.querySelector('.auth-toggle');
    const user = auth.getUser();
    
    if (user && authToggle) {
        authToggle.innerHTML = `
            <i class="fas fa-user-circle"></i>
            ${user.name}
        `;
        
        // Update dropdown menu for logged-in user
        const dropdownMenu = document.querySelector('.dropdown-menu');
        if (dropdownMenu) {
            dropdownMenu.innerHTML = `
                <a href="pages/dashboard/"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="#" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            `;
            
            const logoutBtn = document.getElementById('logoutBtn');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', handleLogout);
            }
        }
    }
}

async function handleLogin(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const credentials = {
        email: formData.get('email'),
        password: formData.get('password')
    };

    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    // Show loading state
    submitBtn.innerHTML = '<div class="loading"></div> Signing In...';
    submitBtn.disabled = true;

    try {
        const result = await api.loginUser(credentials);
        
        if (result.success) {
            helpers.showNotification('Successfully logged in!', 'success');
            setTimeout(() => {
                // Redirect to dashboard or previous page
                const urlParams = new URLSearchParams(window.location.search);
                const redirect = urlParams.get('redirect') || 'pages/dashboard/';
                window.location.href = redirect;
            }, 1000);
        } else {
            helpers.showNotification(result.error || 'Login failed', 'error');
        }
    } catch (error) {
        helpers.showNotification('An error occurred during login', 'error');
    } finally {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }
}

async function handleSignup(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const userData = {
        name: formData.get('name'),
        email: formData.get('email'),
        phone: formData.get('phone'),
        password: formData.get('password'),
        userType: formData.get('userType')
    };

    // Additional fields based on user type
    if (userData.userType === 'agent') {
        userData.agency = formData.get('agency');
        userData.license = formData.get('license');
    } else if (userData.userType === 'owner') {
        userData.idNumber = formData.get('idNumber');
    }

    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    // Show loading state
    submitBtn.innerHTML = '<div class="loading"></div> Creating Account...';
    submitBtn.disabled = true;

    try {
        const result = await api.registerUser(userData);
        
        if (result.success) {
            helpers.showNotification('Account created successfully!', 'success');
            setTimeout(() => {
                window.location.href = 'pages/dashboard/';
            }, 1500);
        } else {
            helpers.showNotification(result.error || 'Registration failed', 'error');
        }
    } catch (error) {
        helpers.showNotification('An error occurred during registration', 'error');
    } finally {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }
}

function handleLogout(e) {
    e.preventDefault();
    
    api.logoutUser();
    helpers.showNotification('Successfully logged out', 'success');
    
    setTimeout(() => {
        window.location.href = 'index.html';
    }, 1000);
}

function updateSignupForm(userType) {
    const additionalFields = document.getElementById('additionalFields');
    if (!additionalFields) return;

    let fieldsHTML = '';

    switch (userType) {
        case 'agent':
            fieldsHTML = `
                <div class="form-group">
                    <label class="form-label">Agency Name</label>
                    <input type="text" class="form-input" name="agency" required>
                </div>
                <div class="form-group">
                    <label class="form-label">License Number</label>
                    <input type="text" class="form-input" name="license" required>
                </div>
            `;
            break;
            
        case 'owner':
            fieldsHTML = `
                <div class="form-group">
                    <label class="form-label">National ID Number</label>
                    <input type="text" class="form-input" name="idNumber" required>
                </div>
            `;
            break;
            
        case 'buyer':
            fieldsHTML = `
                <div class="form-group">
                    <label class="form-label">Preferred Locations</label>
                    <select class="form-select" name="preferredLocations" multiple>
                        <option value="blantyre">Blantyre</option>
                        <option value="lilongwe">Lilongwe</option>
                        <option value="mzuzu">Mzuzu</option>
                        <option value="zomba">Zomba</option>
                    </select>
                </div>
            `;
            break;
    }

    additionalFields.innerHTML = fieldsHTML;
}