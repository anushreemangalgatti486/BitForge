// API Configuration and Helper Functions

const API_BASE_URL = '../backend/api';

class API {
    static async request(endpoint, options = {}) {
        const url = `${API_BASE_URL}${endpoint}`;
        
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
            },
        };

        const config = { ...defaultOptions, ...options };

        // Add session token if exists
        const sessionId = localStorage.getItem('sessionId');
        if (sessionId) {
            config.headers['Authorization'] = `Bearer ${sessionId}`;
        }

        try {
            const response = await fetch(url, config);
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Request failed');
            }

            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }

    // Authentication endpoints
    static async register(username, email, password, role = 'user') {
        return this.request('/auth/register', {
            method: 'POST',
            body: JSON.stringify({ username, email, password, role }),
        });
    }

    static async login(email, password, role) {
        return this.request('/auth/login', {
            method: 'POST',
            body: JSON.stringify({ email, password, role }),
        });
    }

    static async logout() {
        const sessionId = localStorage.getItem('sessionId');
        return this.request('/auth/logout', {
            method: 'POST',
            body: JSON.stringify({ sessionId }),
        });
    }

    // Scam detection
    static async analyzeMessage(message) {
        return this.request('/scam/analyze', {
            method: 'POST',
            body: JSON.stringify({ message }),
        });
    }

    // Reports
    static async submitReport(formData) {
        return this.request('/reports/submit', {
            method: 'POST',
            body: formData,
            headers: {}, // Let browser set Content-Type for FormData
        });
    }

    static async getUserReports(userId) {
        return this.request(`/reports/user/${userId}`);
    }

    // Content
    static async getArticles(category = null) {
        const query = category ? `?category=${category}` : '';
        return this.request(`/content/articles${query}`);
    }

    static async getVideos(category = null) {
        const query = category ? `?category=${category}` : '';
        return this.request(`/content/videos${query}`);
    }

    // Alerts
    static async getRecentAlerts(limit = 10) {
        return this.request(`/alerts/recent?limit=${limit}`);
    }

    // Real-time Stream Setup
    static subscribeToStream(onMessageCallback, onErrorCallback) {
        const sessionId = localStorage.getItem('sessionId');
        if (!sessionId) return null;

        const url = `${API_BASE_URL}/stream.php?token=${sessionId}`;
        const eventSource = new EventSource(url);

        eventSource.onmessage = function(event) {
            try {
                const data = JSON.parse(event.data);
                if (onMessageCallback) onMessageCallback(data);
            } catch (e) {
                console.error("Error parsing stream data", e);
            }
        };

        eventSource.onerror = function(error) {
            console.error("Stream error", error);
            if (onErrorCallback) onErrorCallback(error);
        };

        return eventSource;
    }
}

// Export for use in other scripts
window.API = API;
