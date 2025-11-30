import { api, auth } from '../utils/api.js';
import { helpers } from '../utils/helpers.js';

export function initDashboard() {
    if (!auth.requireAuth()) return;

    // Initialize dashboard components based on current page
    const path = window.location.pathname;
    
    if (path.includes('dashboard/index.html') || path.endsWith('dashboard/')) {
        initDashboardOverview();
    } else if (path.includes('profile.html')) {
        initProfilePage();
    } else if (path.includes('listings.html')) {
        initListingsPage();
    } else if (path.includes('payments.html')) {
        initPaymentsPage();
    }

    // Common dashboard functionality
    initCommonDashboard();
    initLogoutHandler();
}

function initCommonDashboard() {
    // Initialize sidebar navigation
    initSidebarNavigation();
    
    // Initialize mobile menu for dashboard
    initDashboardMobileMenu();
    
    // Initialize theme toggle for dashboard
    initDashboardThemeToggle();
    
    // Initialize user info display
    displayUserInfo();
}

function initDashboardOverview() {
    // Load dashboard stats
    loadDashboardStats();
    
    // Load recent activity
    loadRecentActivity();
    
    // Initialize quick actions
    initQuickActions();
    
    // Add event listeners for dashboard buttons
    const addListingBtn = document.querySelector('.btn-primary');
    if (addListingBtn) {
        addListingBtn.addEventListener('click', () => {
            window.location.href = 'listings.html?action=add';
        });
    }
}

function initProfilePage() {
    // Initialize profile form
    initProfileForm();
    
    // Initialize document upload
    initDocumentUpload();
    
    // Initialize password change form
    initPasswordChange();
}

function initListingsPage() {
    // Load user listings
    loadUserListings();
    
    // Initialize listing filters
    initListingFilters();
    
    // Initialize search functionality
    initListingSearch();
    
    // Initialize action buttons
    initListingActions();
    
    // Add new listing button
    const addListingBtn = document.querySelector('.btn-primary');
    if (addListingBtn) {
        addListingBtn.addEventListener('click', showAddListingModal);
    }
}

function initPaymentsPage() {
    // Load payment history
    loadPaymentHistory();
    
    // Initialize payment methods
    initPaymentMethods();
    
    // Initialize service purchases
    initServicePurchases();
}

function initSidebarNavigation() {
    const navItems = document.querySelectorAll('.sidebar-nav .nav-item');
    const currentPath = window.location.pathname;
    
    navItems.forEach(item => {
        const href = item.getAttribute('href');
        if (currentPath.includes(href) && href !== 'index.html') {
            item.classList.add('active');
        }
        
        item.addEventListener('click', (e) => {
            navItems.forEach(nav => nav.classList.remove('active'));
            item.classList.add('active');
        });
    });
}

function initDashboardMobileMenu() {
    const mobileToggle = document.getElementById('mobileMenuToggle');
    const sidebar = document.querySelector('.dashboard-sidebar');
    
    if (mobileToggle && sidebar) {
        mobileToggle.addEventListener('click', () => {
            sidebar.classList.toggle('mobile-open');
            mobileToggle.classList.toggle('active');
        });
    }
}

function initDashboardThemeToggle() {
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('kwathuspace-theme', newTheme);
            
            const icon = themeToggle.querySelector('i');
            icon.className = newTheme === 'light' ? 'fas fa-moon' : 'fas fa-sun';
        });
    }
}

function displayUserInfo() {
    const user = auth.getUser();
    if (!user) return;

    // Update user name in sidebar and header
    const userNames = document.querySelectorAll('.user-name, .auth-toggle');
    userNames.forEach(element => {
        if (element.classList.contains('user-name')) {
            element.textContent = user.name || 'User';
        } else if (element.classList.contains('auth-toggle')) {
            const icon = element.querySelector('i');
            element.innerHTML = `${icon ? icon.outerHTML : '<i class="fas fa-user-circle"></i>'} ${user.name || 'User'}`;
        }
    });

    // Update user avatar
    const userAvatar = document.querySelector('.user-avatar');
    if (userAvatar && user.name) {
        userAvatar.textContent = user.name.split(' ').map(n => n[0]).join('').toUpperCase();
    }
}

function initLogoutHandler() {
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', (e) => {
            e.preventDefault();
            handleLogout();
        });
    }
}

async function handleLogout() {
    try {
        api.logoutUser();
        helpers.showNotification('Successfully logged out', 'success');
        
        setTimeout(() => {
            window.location.href = '../../index.html';
        }, 1000);
    } catch (error) {
        console.error('Logout error:', error);
        helpers.showNotification('Error during logout', 'error');
    }
}

// Dashboard Overview Functions
async function loadDashboardStats() {
    try {
        // Simulate API call for dashboard stats
        const stats = {
            totalListings: 12,
            totalViews: 1247,
            totalInquiries: 48,
            verifiedProperties: 8
        };

        updateStatsDisplay(stats);
    } catch (error) {
        console.error('Error loading dashboard stats:', error);
        helpers.showNotification('Failed to load dashboard statistics', 'error');
    }
}

function updateStatsDisplay(stats) {
    const statElements = {
        totalListings: document.querySelector('.stat-number:nth-child(1)'),
        totalViews: document.querySelector('.stat-number:nth-child(2)'),
        totalInquiries: document.querySelector('.stat-number:nth-child(3)'),
        verifiedProperties: document.querySelector('.stat-number:nth-child(4)')
    };

    Object.keys(statElements).forEach(key => {
        if (statElements[key]) {
            // Animate counter
            animateCounter(statElements[key], stats[key]);
        }
    });
}

function animateCounter(element, target) {
    let current = 0;
    const increment = target / 50;
    const timer = setInterval(() => {
        current += increment;
        if (current >= target) {
            element.textContent = target.toLocaleString();
            clearInterval(timer);
        } else {
            element.textContent = Math.floor(current).toLocaleString();
        }
    }, 20);
}

async function loadRecentActivity() {
    try {
        // Mock recent activity data
        const activities = [
            {
                type: 'view',
                property: '3-Bedroom House in Namiwawa',
                count: 24,
                time: '2 hours ago'
            },
            {
                type: 'inquiry',
                property: 'Commercial Plot in Limbe',
                count: 1,
                time: '5 hours ago'
            },
            {
                type: 'verification',
                property: 'Modern Apartment in Area 3',
                count: null,
                time: '1 day ago'
            }
        ];

        displayRecentActivity(activities);
    } catch (error) {
        console.error('Error loading recent activity:', error);
    }
}

function displayRecentActivity(activities) {
    const container = document.querySelector('.activity-list');
    if (!container) return;

    const activityHTML = activities.map(activity => `
        <div class="activity-item">
            <div class="activity-icon">
                <i class="fas fa-${getActivityIcon(activity.type)}"></i>
            </div>
            <div class="activity-content">
                <p><strong>${activity.property}</strong> ${getActivityMessage(activity)}</p>
                <span class="activity-time">${activity.time}</span>
            </div>
        </div>
    `).join('');

    container.innerHTML = activityHTML;
}

function getActivityIcon(type) {
    const icons = {
        view: 'eye',
        inquiry: 'envelope',
        verification: 'check-circle'
    };
    return icons[type] || 'bell';
}

function getActivityMessage(activity) {
    const messages = {
        view: `received ${activity.count} views`,
        inquiry: `received a new inquiry`,
        verification: `was verified`
    };
    return messages[activity.type] || 'has new activity';
}

function initQuickActions() {
    const actionCards = document.querySelectorAll('.action-card');
    actionCards.forEach(card => {
        card.addEventListener('click', (e) => {
            e.preventDefault();
            const action = card.querySelector('span').textContent;
            handleQuickAction(action);
        });
    });
}

function handleQuickAction(action) {
    const actions = {
        'Add Listing': () => window.location.href = 'listings.html?action=add',
        'Manage Listings': () => window.location.href = 'listings.html',
        'Make Payment': () => window.location.href = 'payments.html',
        'Update Profile': () => window.location.href = 'profile.html'
    };

    if (actions[action]) {
        actions[action]();
    }
}

// Profile Page Functions
function initProfileForm() {
    const form = document.querySelector('.profile-content form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        await updateProfile(new FormData(form));
    });
}

async function updateProfile(formData) {
    try {
        // Show loading state
        const submitBtn = document.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<div class="loading"></div> Updating...';
        submitBtn.disabled = true;

        // Simulate API call
        await new Promise(resolve => setTimeout(resolve, 1000));

        helpers.showNotification('Profile updated successfully', 'success');
        
        // Update local storage with new data
        const user = auth.getUser();
        if (user) {
            user.name = formData.get('name') || user.name;
            user.email = formData.get('email') || user.email;
            localStorage.setItem('kwathuspace_user', JSON.stringify(user));
            displayUserInfo();
        }

        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    } catch (error) {
        console.error('Error updating profile:', error);
        helpers.showNotification('Failed to update profile', 'error');
    }
}

function initDocumentUpload() {
    const uploadInputs = document.querySelectorAll('input[type="file"]');
    uploadInputs.forEach(input => {
        input.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                handleDocumentUpload(file, e.target);
            }
        });
    });
}

async function handleDocumentUpload(file, input) {
    try {
        // Validate file type and size
        if (!file.type.includes('pdf') && !file.type.includes('image')) {
            helpers.showNotification('Please upload PDF or image files only', 'error');
            return;
        }

        if (file.size > 5 * 1024 * 1024) { // 5MB limit
            helpers.showNotification('File size must be less than 5MB', 'error');
            return;
        }

        // Show upload progress
        helpers.showNotification(`Uploading ${file.name}...`, 'info');

        // Simulate upload
        await new Promise(resolve => setTimeout(resolve, 2000));

        helpers.showNotification('Document uploaded successfully', 'success');
        
        // Update UI to show uploaded file
        const documentItem = input.closest('.document-item');
        if (documentItem) {
            const status = documentItem.querySelector('.btn-link');
            if (status) {
                status.textContent = 'Uploaded';
                status.style.color = 'var(--secondary-color)';
            }
        }
    } catch (error) {
        console.error('Error uploading document:', error);
        helpers.showNotification('Failed to upload document', 'error');
    }
}

function initPasswordChange() {
    const form = document.querySelector('.card:last-child form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        await changePassword(new FormData(form));
    });
}

async function changePassword(formData) {
    try {
        const currentPassword = formData.get('currentPassword');
        const newPassword = formData.get('newPassword');
        const confirmPassword = formData.get('confirmPassword');

        if (newPassword !== confirmPassword) {
            helpers.showNotification('New passwords do not match', 'error');
            return;
        }

        if (newPassword.length < 6) {
            helpers.showNotification('Password must be at least 6 characters', 'error');
            return;
        }

        // Show loading state
        const submitBtn = document.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<div class="loading"></div> Updating...';
        submitBtn.disabled = true;

        // Simulate API call
        await new Promise(resolve => setTimeout(resolve, 1500));

        helpers.showNotification('Password updated successfully', 'success');
        form.reset();

        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    } catch (error) {
        console.error('Error changing password:', error);
        helpers.showNotification('Failed to change password', 'error');
    }
}

// Listings Page Functions
async function loadUserListings() {
    try {
        // Show loading state
        const container = document.querySelector('.listings-table');
        if (container) {
            container.innerHTML = `
                <div class="loading-indicator text-center p-8">
                    <div class="loading" style="width: 40px; height: 40px; margin: 0 auto var(--space-lg);"></div>
                    <p>Loading your listings...</p>
                </div>
            `;
        }

        // Mock user listings data
        const listings = [
            {
                id: 1,
                title: "3-Bedroom House in Namiwawa",
                location: "Blantyre",
                price: 2500000,
                image: "https://images.unsplash.com/photo-1568605114967-8130f3a36994?w=100",
                status: "verified",
                views: 247,
                inquiries: 12
            },
            {
                id: 2,
                title: "Modern Apartment in Area 3",
                location: "Lilongwe",
                price: 1500000,
                image: "https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=100",
                status: "verified",
                views: 189,
                inquiries: 8
            },
            {
                id: 3,
                title: "Commercial Plot in Limbe",
                location: "Blantyre",
                price: 5000000,
                image: "https://images.unsplash.com/photo-1500382017468-9049fed747ef?w=100",
                status: "pending",
                views: 56,
                inquiries: 3
            }
        ];

        displayUserListings(listings);
    } catch (error) {
        console.error('Error loading user listings:', error);
        helpers.showNotification('Failed to load listings', 'error');
    }
}

function displayUserListings(listings) {
    const container = document.querySelector('.listings-table');
    if (!container) return;

    const tableHTML = `
        <div class="table-header">
            <div>Property</div>
            <div>Status</div>
            <div>Views</div>
            <div>Inquiries</div>
            <div>Actions</div>
        </div>
        ${listings.map(listing => `
            <div class="table-row" data-listing-id="${listing.id}">
                <div class="property-info">
                    <div class="property-image">
                        <img src="${listing.image}" alt="${listing.title}" onerror="this.src='https://images.unsplash.com/photo-1560518883-ce09059eeffa?w=100'">
                    </div>
                    <div>
                        <div class="property-title">${listing.title}</div>
                        <div class="property-location">${listing.location} • ${helpers.formatCurrency(listing.price)}</div>
                    </div>
                </div>
                <div>
                    <span class="status-badge ${listing.status}">${getStatusText(listing.status)}</span>
                </div>
                <div>${listing.views}</div>
                <div>${listing.inquiries}</div>
                <div class="action-buttons">
                    <button class="btn-icon" title="Edit" onclick="editListing(${listing.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-icon" title="View" onclick="viewListing(${listing.id})">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn-icon" title="${listing.status === 'verified' ? 'Boost' : 'Upload Documents'}" onclick="${listing.status === 'verified' ? `boostListing(${listing.id})` : `uploadDocuments(${listing.id})`}">
                        <i class="fas ${listing.status === 'verified' ? 'fa-rocket' : 'fa-upload'}"></i>
                    </button>
                </div>
            </div>
        `).join('')}
    `;

    container.innerHTML = tableHTML;
}

function getStatusText(status) {
    const statusMap = {
        verified: 'Verified',
        pending: 'Pending Review',
        draft: 'Draft'
    };
    return statusMap[status] || status;
}

function initListingFilters() {
    const filterTabs = document.querySelectorAll('.filter-tab');
    filterTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            // Remove active class from all tabs
            filterTabs.forEach(t => t.classList.remove('active'));
            // Add active class to clicked tab
            tab.classList.add('active');
            
            // Filter listings
            const filter = tab.getAttribute('data-filter');
            filterListings(filter);
        });
    });
}

function filterListings(filter) {
    const rows = document.querySelectorAll('.table-row');
    rows.forEach(row => {
        if (row.classList.contains('table-header')) return;
        
        const status = row.querySelector('.status-badge').classList[1];
        if (filter === 'all' || status === filter) {
            row.style.display = 'grid';
        } else {
            row.style.display = 'none';
        }
    });
}

function initListingSearch() {
    const searchInput = document.querySelector('.search-box input');
    if (searchInput) {
        searchInput.addEventListener('input', helpers.debounce((e) => {
            searchListings(e.target.value);
        }, 300));
    }
}

function searchListings(query) {
    const rows = document.querySelectorAll('.table-row');
    rows.forEach(row => {
        if (row.classList.contains('table-header')) return;
        
        const title = row.querySelector('.property-title').textContent.toLowerCase();
        const location = row.querySelector('.property-location').textContent.toLowerCase();
        const searchText = query.toLowerCase();
        
        if (title.includes(searchText) || location.includes(searchText)) {
            row.style.display = 'grid';
        } else {
            row.style.display = 'none';
        }
    });
}

function initListingActions() {
    // Actions are handled via onclick attributes in the HTML
    // These functions are exposed to the global scope
    window.editListing = (id) => {
        helpers.showNotification(`Editing listing ${id}...`, 'info');
        // In a real app, this would open an edit form/modal
    };

    window.viewListing = (id) => {
        window.open(`../../pages/property-details.html?id=${id}`, '_blank');
    };

    window.boostListing = (id) => {
        helpers.showNotification(`Boosting listing ${id}...`, 'info');
        // Redirect to payments page for boosting
        window.location.href = `payments.html?action=boost&listing=${id}`;
    };

    window.uploadDocuments = (id) => {
        helpers.showNotification(`Upload documents for listing ${id}`, 'info');
        // Open document upload modal
    };
}

function showAddListingModal() {
    // Create and show a modal for adding new listing
    const modalHTML = `
        <div class="modal-overlay">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Add New Listing</h3>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <p>Redirecting to listing creation form...</p>
                </div>
                <div class="modal-footer">
                    <button class="btn-secondary" onclick="closeModal()">Cancel</button>
                    <button class="btn-primary" onclick="createNewListing()">Continue</button>
                </div>
            </div>
        </div>
    `;

    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Add close handler
    document.querySelector('.modal-close').addEventListener('click', closeModal);
    document.querySelector('.modal-overlay').addEventListener('click', (e) => {
        if (e.target.classList.contains('modal-overlay')) closeModal();
    });

    window.closeModal = () => {
        document.querySelector('.modal-overlay')?.remove();
    };

    window.createNewListing = () => {
        closeModal();
        // Redirect to detailed listing creation page
        window.location.href = 'create-listing.html';
    };
}

// Payments Page Functions
async function loadPaymentHistory() {
    try {
        // Mock payment history data
        const payments = [
            {
                date: 'Jan 15, 2025',
                description: 'Property Verification - 3-Bedroom House',
                amount: 7500,
                status: 'completed'
            },
            {
                date: 'Jan 10, 2025',
                description: 'Featured Listing Boost - Modern Apartment',
                amount: 25000,
                status: 'completed'
            },
            {
                date: 'Jan 5, 2025',
                description: 'Agent Verification Fee',
                amount: 25000,
                status: 'completed'
            },
            {
                date: 'Dec 28, 2024',
                description: 'Property Verification - Commercial Plot',
                amount: 10000,
                status: 'pending'
            }
        ];

        displayPaymentHistory(payments);
    } catch (error) {
        console.error('Error loading payment history:', error);
    }
}

function displayPaymentHistory(payments) {
    const container = document.querySelector('.transactions-table');
    if (!container) return;

    const tableHTML = `
        <div class="table-header">
            <div>Date</div>
            <div>Description</div>
            <div>Amount</div>
            <div>Status</div>
        </div>
        ${payments.map(payment => `
            <div class="table-row">
                <div>${payment.date}</div>
                <div>${payment.description}</div>
                <div>${helpers.formatCurrency(payment.amount)}</div>
                <div><span class="status-badge ${payment.status}">${payment.status.charAt(0).toUpperCase() + payment.status.slice(1)}</span></div>
            </div>
        `).join('')}
    `;

    container.innerHTML = tableHTML;
}

function initPaymentMethods() {
    const paymentMethods = document.querySelectorAll('.payment-method');
    paymentMethods.forEach(method => {
        method.addEventListener('click', () => {
            // Set as default payment method
            paymentMethods.forEach(m => m.classList.remove('active'));
            method.classList.add('active');
            
            helpers.showNotification('Payment method updated', 'success');
        });
    });

    // Add payment method button
    const addMethodBtn = document.querySelector('.btn-secondary');
    if (addMethodBtn) {
        addMethodBtn.addEventListener('click', showAddPaymentMethodModal);
    }
}

function showAddPaymentMethodModal() {
    helpers.showNotification('Payment method feature coming soon', 'info');
}

function initServicePurchases() {
    const serviceButtons = document.querySelectorAll('.plan-card .btn-primary');
    serviceButtons.forEach(button => {
        button.addEventListener('click', (e) => {
            e.preventDefault();
            const plan = button.closest('.plan-card');
            const service = plan.querySelector('h4').textContent;
            initiateServicePurchase(service);
        });
    });
}

function initiateServicePurchase(service) {
    helpers.showNotification(`Initiating ${service} purchase...`, 'info');
    
    // Redirect to payment processing
    setTimeout(() => {
        window.location.href = `payment-processing.html?service=${encodeURIComponent(service)}`;
    }, 1000);
}

// Export functions for use in other modules
export default {
    initDashboard,
    loadDashboardStats,
    loadUserListings,
    loadPaymentHistory
};