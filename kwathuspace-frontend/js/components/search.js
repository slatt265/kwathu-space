import { api } from '../utils/api.js';
import { helpers } from '../utils/helpers.js';

export function initSearch() {
    // Initialize search functionality
    const searchBtn = document.getElementById('searchBtn');
    const advancedFiltersBtn = document.getElementById('advancedFiltersBtn');
    
    if (searchBtn) {
        searchBtn.addEventListener('click', handleSearch);
    }
    
    if (advancedFiltersBtn) {
        advancedFiltersBtn.addEventListener('click', toggleAdvancedFilters);
    }
    
    // Initialize search from URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('search')) {
        performSearch({
            location: urlParams.get('location'),
            type: urlParams.get('type'),
            price: urlParams.get('price'),
            verifiedOnly: urlParams.get('verified') === 'true'
        });
    }
}

function handleSearch() {
    const location = document.getElementById('locationFilter').value;
    const type = document.getElementById('propertyTypeFilter').value;
    const price = document.getElementById('priceFilter').value;
    const verifiedOnly = document.getElementById('verifiedOnly').checked;

    const filters = {
        location,
        type,
        price,
        verifiedOnly
    };

    // Remove empty filters
    Object.keys(filters).forEach(key => {
        if (!filters[key]) delete filters[key];
    });

    performSearch(filters);
}

async function performSearch(filters) {
    const searchResults = document.getElementById('searchResults');
    const loadingIndicator = document.createElement('div');
    
    if (searchResults) {
        loadingIndicator.className = 'loading-indicator';
        loadingIndicator.innerHTML = '<div class="loading"></div> Searching properties...';
        searchResults.innerHTML = '';
        searchResults.appendChild(loadingIndicator);
    }

    try {
        const result = await api.searchProperties(filters);
        
        if (searchResults) {
            if (result.success && result.data.length > 0) {
                displaySearchResults(result.data, searchResults);
            } else {
                searchResults.innerHTML = `
                    <div class="no-results text-center">
                        <i class="fas fa-search fa-3x" style="color: var(--text-muted); margin-bottom: var(--space-lg);"></i>
                        <h3>No properties found</h3>
                        <p>Try adjusting your search criteria</p>
                    </div>
                `;
            }
        }
        
        // Update URL with search parameters
        const url = new URL(window.location);
        url.searchParams.set('search', 'true');
        Object.keys(filters).forEach(key => {
            if (filters[key]) {
                url.searchParams.set(key, filters[key]);
            }
        });
        window.history.replaceState({}, '', url);
        
    } catch (error) {
        if (searchResults) {
            searchResults.innerHTML = `
                <div class="error-message text-center">
                    <i class="fas fa-exclamation-triangle fa-3x" style="color: #ef4444; margin-bottom: var(--space-lg);"></i>
                    <h3>Search failed</h3>
                    <p>Please try again later</p>
                </div>
            `;
        }
        helpers.showNotification('Search failed. Please try again.', 'error');
    }
}

function displaySearchResults(properties, container) {
    const propertiesHTML = properties.map(property => `
        <div class="listing-card" data-id="${property.id}">
            <div class="listing-image">
                <img src="${property.image}" alt="${property.title}" onerror="this.src='https://images.unsplash.com/photo-1560518883-ce09059eeffa?w=400'">
                ${property.featured ? '<div class="listing-badge featured">Featured</div>' : ''}
                ${property.verified ? '<div class="listing-badge">Verified</div>' : ''}
            </div>
            <div class="listing-content">
                <div class="listing-price">${helpers.formatCurrency(property.price)}</div>
                <h3 class="listing-title">${property.title}</h3>
                <div class="listing-location">
                    <i class="fas fa-map-marker-alt"></i>
                    ${property.location}
                </div>
                ${property.bedrooms ? `
                <div class="listing-features">
                    <div class="feature">
                        <i class="fas fa-bed"></i>
                        ${property.bedrooms} Bed
                    </div>
                    <div class="feature">
                        <i class="fas fa-bath"></i>
                        ${property.bathrooms} Bath
                    </div>
                    <div class="feature">
                        <i class="fas fa-ruler-combined"></i>
                        ${property.area}
                    </div>
                </div>
                ` : ''}
                <div class="agent-info">
                    <div class="agent-avatar">
                        ${property.agent.name.split(' ').map(n => n[0]).join('')}
                    </div>
                    <div class="agent-details">
                        <div class="agent-name">${property.agent.name}</div>
                        ${property.agent.verified ? `
                        <div class="agent-verified">
                            <i class="fas fa-shield-alt"></i>
                            Verified Agent
                        </div>
                        ` : ''}
                    </div>
                </div>
                <div class="listing-actions">
                    <a href="property-details.html?id=${property.id}" class="btn-outline">
                        <i class="fas fa-eye"></i> View Details
                    </a>
                    <a href="tel:${property.agent.phone}" class="btn-outline">
                        <i class="fas fa-phone"></i> Call
                    </a>
                </div>
            </div>
        </div>
    `).join('');

    container.innerHTML = `
        <div class="search-meta mb-6">
            <h3>Found ${properties.length} properties</h3>
        </div>
        <div class="listings-grid">
            ${propertiesHTML}
        </div>
    `;
}

function toggleAdvancedFilters() {
    const advancedFilters = document.getElementById('advancedFilters');
    const button = document.getElementById('advancedFiltersBtn');
    const icon = button.querySelector('i');
    
    if (advancedFilters) {
        advancedFilters.classList.toggle('active');
        icon.classList.toggle('fa-chevron-down');
        icon.classList.toggle('fa-chevron-up');
    }
}