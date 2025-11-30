// Mock API service
const API_BASE_URL = 'https://api.kwathuspace.com/v1';

// Mock data for demonstration
const mockData = {
    featuredListings: [
        {
            id: 1,
            title: "3-Bedroom House in Namiwawa",
            price: 2500000,
            location: "Namiwawa, Blantyre",
            type: "house",
            bedrooms: 3,
            bathrooms: 2,
            area: "1200 sq ft",
            featured: true,
            verified: true,
            image: "https://images.unsplash.com/photo-1568605114967-8130f3a36994?w=400",
            agent: {
                name: "John Banda",
                verified: true,
                phone: "+265 991 234 567"
            }
        },
        {
            id: 2,
            title: "Modern Apartment in Area 3",
            price: 1500000,
            location: "Area 3, Lilongwe",
            type: "apartment",
            bedrooms: 2,
            bathrooms: 1,
            area: "800 sq ft",
            featured: true,
            verified: true,
            image: "https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=400",
            agent: {
                name: "Sarah Mwale",
                verified: true,
                phone: "+265 992 345 678"
            }
        },
        {
            id: 3,
            title: "Commercial Plot in Limbe",
            price: 5000000,
            location: "Limbe, Blantyre",
            type: "land",
            area: "0.5 acres",
            featured: true,
            verified: true,
            image: "https://images.unsplash.com/photo-1500382017468-9049fed747ef?w=400",
            agent: {
                name: "Mike Phiri",
                verified: true,
                phone: "+265 993 456 789"
            }
        }
    ],

    testimonials: [
        {
            id: 1,
            name: "John Banda",
            role: "Verified Agent",
            content: "KwathuSpace verification helped me gain trust with clients. My listings get 3x more views and serious inquiries since I got verified.",
            avatar: "JB"
        },
        {
            id: 2,
            name: "Sarah Mwale",
            role: "Property Owner",
            content: "As a property owner, KwathuSpace made it easy to list and verify my properties. The verification badge gives buyers confidence.",
            avatar: "SM"
        },
        {
            id: 3,
            name: "David Kachingwe",
            role: "Home Buyer",
            content: "Found my dream home through KwathuSpace. The verification system ensured I was dealing with legitimate sellers.",
            avatar: "DK"
        }
    ]
};

export const api = {
    // Property endpoints
    async getFeaturedListings() {
        // Simulate API delay
        await new Promise(resolve => setTimeout(resolve, 1000));
        return {
            success: true,
            data: mockData.featuredListings
        };
    },

    async searchProperties(filters = {}) {
        await new Promise(resolve => setTimeout(resolve, 800));
        
        let results = [...mockData.featuredListings];
        
        // Apply filters
        if (filters.location) {
            results = results.filter(property => 
                property.location.toLowerCase().includes(filters.location.toLowerCase())
            );
        }
        
        if (filters.type) {
            results = results.filter(property => property.type === filters.type);
        }
        
        if (filters.verifiedOnly) {
            results = results.filter(property => property.verified);
        }

        return {
            success: true,
            data: results,
            total: results.length
        };
    },

    async getProperty(id) {
        await new Promise(resolve => setTimeout(resolve, 600));
        const property = mockData.featuredListings.find(p => p.id === parseInt(id));
        return {
            success: !!property,
            data: property
        };
    },

    // User authentication
    async loginUser(credentials) {
        await new Promise(resolve => setTimeout(resolve, 1000));
        
        // Mock validation
        if (credentials.email && credentials.password) {
            const token = 'mock_jwt_token_' + Date.now();
            localStorage.setItem('kwathuspace_token', token);
            localStorage.setItem('kwathuspace_user', JSON.stringify({
                id: 1,
                name: 'Demo User',
                email: credentials.email,
                type: 'buyer'
            }));
            
            return {
                success: true,
                data: { token, user: { id: 1, name: 'Demo User', email: credentials.email } }
            };
        }
        
        return {
            success: false,
            error: 'Invalid credentials'
        };
    },

    async registerUser(userData) {
        await new Promise(resolve => setTimeout(resolve, 1000));
        
        if (userData.email && userData.password) {
            const token = 'mock_jwt_token_' + Date.now();
            localStorage.setItem('kwathuspace_token', token);
            localStorage.setItem('kwathuspace_user', JSON.stringify({
                id: Date.now(),
                ...userData
            }));
            
            return {
                success: true,
                data: { token, user: userData }
            };
        }
        
        return {
            success: false,
            error: 'Registration failed'
        };
    },

    async getCurrentUser() {
        const user = localStorage.getItem('kwathuspace_user');
        return user ? JSON.parse(user) : null;
    },

    logoutUser() {
        localStorage.removeItem('kwathuspace_token');
        localStorage.removeItem('kwathuspace_user');
        return { success: true };
    },

    // Testimonials
    async getTestimonials() {
        await new Promise(resolve => setTimeout(resolve, 800));
        return {
            success: true,
            data: mockData.testimonials
        };
    },

    // Payment integration
    async initiatePayment(paymentData) {
        await new Promise(resolve => setTimeout(resolve, 1500));
        
        // Mock payment processing
        const paymentId = 'pay_' + Date.now();
        
        return {
            success: true,
            data: {
                paymentId,
                status: 'pending',
                gatewayUrl: '#', // In real app, this would be the payment gateway URL
                ...paymentData
            }
        };
    }
};

// Check authentication status
export const auth = {
    isAuthenticated() {
        return !!localStorage.getItem('kwathuspace_token');
    },

    getUser() {
        const user = localStorage.getItem('kwathuspace_user');
        return user ? JSON.parse(user) : null;
    },

    requireAuth(redirectUrl = 'pages/login.html') {
        if (!this.isAuthenticated()) {
            window.location.href = redirectUrl;
            return false;
        }
        return true;
    }
};