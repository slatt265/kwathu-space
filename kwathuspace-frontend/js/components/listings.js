import { api } from '../utils/api.js';
import { helpers } from '../utils/helpers.js';

export async function loadFeaturedListings() {
    const featuredListingsContainer = document.getElementById('featuredListings');
    const testimonialsContainer = document.getElementById('testimonialsCarousel');
    
    if (featuredListingsContainer) {
        try {
            // Show loading state
            featuredListingsContainer.innerHTML = `
                <div class="loading-indicator text-center">
                    <div class="loading" style="width: 40px; height: 40px; margin: 0 auto var(--space-lg);"></div>
                    <p>Loading featured properties...</p>
                </div>
            `;
            
            const result = await api.getFeaturedListings();
            
            if (result.success && result.data.length > 0) {
                displayFeaturedListings(result.data, featuredListingsContainer);
            } else {
                featuredListingsContainer.innerHTML = `
                    <div class="no-listings text-center">
                        <i class="fas fa-home fa-3x" style="color: var(--text-muted); margin-bottom: var(--space-lg);"></i>
                        <h3>No featured properties available</h3>
                        <p>Check back later for new listings</p>
                    </div>
                `;
            }
        } catch (error) {
            featuredListingsContainer.innerHTML = `
                <div class="error-message text-center">
                    <i class="fas fa-exclamation-triangle fa-3x" style="color: #ef4444; margin-bottom: var(--space-lg);"></i>
                    <h3>Failed to load properties</h3>
                    <p>Please refresh the page</p>
                </div>
            `;
        }
    }
    
    if (testimonialsContainer) {
        await loadTestimonials(testimonialsContainer);
    }
}

function displayFeaturedListings(properties, container) {
    const listingsHTML = properties.map(property => `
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
                    <a href="pages/property-details.html?id=${property.id}" class="btn-outline">
                        <i class="fas fa-eye"></i> View Details
                    </a>
                    <a href="tel:${property.agent.phone}" class="btn-outline">
                        <i class="fas fa-phone"></i> Call
                    </a>
                </div>
            </div>
        </div>
    `).join('');

    container.innerHTML = listingsHTML;
    
    // Add click handlers for property cards
    container.querySelectorAll('.listing-card').forEach(card => {
        card.addEventListener('click', function(e) {
            if (!e.target.closest('.listing-actions')) {
                const propertyId = this.getAttribute('data-id');
                window.location.href = `pages/property-details.html?id=${propertyId}`;
            }
        });
    });
}

async function loadTestimonials(container) {
    try {
        const result = await api.getTestimonials();
        
        if (result.success && result.data.length > 0) {
            const testimonialsHTML = result.data.map(testimonial => `
                <div class="testimonial-card">
                    <div class="testimonial-content">
                        ${testimonial.content}
                    </div>
                    <div class="testimonial-author">
                        <div class="author-image">
                            ${testimonial.avatar}
                        </div>
                        <div class="author-info">
                            <h4>${testimonial.name}</h4>
                            <p>${testimonial.role}</p>
                        </div>
                    </div>
                </div>
            `).join('');
            
            container.innerHTML = testimonialsHTML;
        } else {
            container.innerHTML = `
                <div class="no-testimonials text-center">
                    <i class="fas fa-comment fa-3x" style="color: var(--text-muted); margin-bottom: var(--space-lg);"></i>
                    <h3>No testimonials yet</h3>
                    <p>Be the first to share your experience</p>
                </div>
            `;
        }
    } catch (error) {
        container.innerHTML = `
            <div class="error-message text-center">
                <i class="fas fa-exclamation-triangle fa-3x" style="color: #ef4444; margin-bottom: var(--space-lg);"></i>
                <h3>Failed to load testimonials</h3>
                <p>Please try again later</p>
            </div>
        `;
    }
}