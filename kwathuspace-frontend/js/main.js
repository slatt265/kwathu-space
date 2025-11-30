// Import modules
import { initAuth } from './components/auth.js';
import { initSearch } from './components/search.js';
import { loadFeaturedListings } from './components/listings.js';
import { initDashboard } from './components/dashboard.js';
import { themeManager, mobileMenu, backToTop, helpers } from './utils/helpers.js';

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize theme
    themeManager.init();
    
    // Initialize mobile menu
    mobileMenu.init();
    
    // Initialize back to top button
    backToTop.init();
    
    // Check if we're on a dashboard page
    if (window.location.pathname.includes('/dashboard/')) {
        initDashboard();
    } else {
        // Initialize regular site components
        initAuth();
        initSearch();
        loadFeaturedListings();
    }
    
    // Initialize theme toggle
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            themeManager.toggleTheme();
        });
    }
    
    // Add smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // Add loading states to buttons
    document.querySelectorAll('button[type="submit"]').forEach(button => {
        button.addEventListener('click', function() {
            if (this.form && this.form.checkValidity()) {
                this.classList.add('loading');
            }
        });
    });
    
    console.log('KwathuSpace frontend initialized successfully!');
});

// Global error handler
window.addEventListener('error', function(e) {
    console.error('Global error:', e.error);
    helpers.showNotification('Something went wrong. Please refresh the page.', 'error');
});

// Export for debugging
window.KwathuSpace = {
    themeManager,
    helpers,
    api: import('./utils/api.js')
};