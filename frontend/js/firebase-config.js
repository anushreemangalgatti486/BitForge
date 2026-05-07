// Firebase Configuration and Initialization
// Real-time database for instant updates

// Firebase configuration (replace with your actual config)
const firebaseConfig = {
    apiKey: "YOUR_API_KEY",
    authDomain: "YOUR_AUTH_DOMAIN",
    projectId: "YOUR_PROJECT_ID",
    storageBucket: "YOUR_STORAGE_BUCKET",
    messagingSenderId: "YOUR_MESSAGING_SENDER_ID",
    appId: "YOUR_APP_ID",
    databaseURL: "YOUR_DATABASE_URL"
};

// Initialize Firebase
let db = null;
let auth = null;
let isFirebaseInitialized = false;

function initializeFirebase() {
    try {
        if (typeof firebase !== 'undefined' && !isFirebaseInitialized) {
            firebase.initializeApp(firebaseConfig);
            db = firebase.firestore();
            auth = firebase.auth();
            isFirebaseInitialized = true;
            console.log('✅ Firebase initialized successfully');
            return true;
        }
    } catch (error) {
        console.error('❌ Firebase initialization failed:', error);
        return false;
    }
    return isFirebaseInitialized;
}

// Firestore helper functions
const FirebaseService = {
    // Check if Firebase is ready
    isReady() {
        return isFirebaseInitialized && db !== null;
    },

    // Store scam report in Firestore (real-time)
    async storeReport(reportData) {
        if (!this.isReady()) {
            throw new Error('Firebase not initialized');
        }

        try {
            const docRef = await db.collection('scamReports').add({
                ...reportData,
                timestamp: firebase.firestore.FieldValue.serverTimestamp(),
                status: 'pending_blockchain',
                blockchainTxHash: null
            });

            console.log('✅ Report stored in Firebase:', docRef.id);
            return docRef.id;
        } catch (error) {
            console.error('❌ Error storing report:', error);
            throw error;
        }
    },

    // Update report with blockchain transaction hash
    async updateReportWithBlockchain(reportId, txHash) {
        if (!this.isReady()) return;

        try {
            await db.collection('scamReports').doc(reportId).update({
                blockchainTxHash: txHash,
                status: 'confirmed',
                blockchainConfirmedAt: firebase.firestore.FieldValue.serverTimestamp()
            });

            console.log('✅ Report updated with blockchain hash:', txHash);
        } catch (error) {
            console.error('❌ Error updating blockchain hash:', error);
        }
    },

    // Listen to real-time updates for reports
    listenToReports(callback) {
        if (!this.isReady()) return null;

        return db.collection('scamReports')
            .orderBy('timestamp', 'desc')
            .limit(50)
            .onSnapshot((snapshot) => {
                const reports = [];
                snapshot.forEach((doc) => {
                    reports.push({ id: doc.id, ...doc.data() });
                });
                callback(reports);
            }, (error) => {
                console.error('❌ Error listening to reports:', error);
            });
    },

    // Store scam detection result
    async storeDetectionResult(detectionData) {
        if (!this.isReady()) {
            throw new Error('Firebase not initialized');
        }

        try {
            const docRef = await db.collection('detections').add({
                ...detectionData,
                timestamp: firebase.firestore.FieldValue.serverTimestamp()
            });

            return docRef.id;
        } catch (error) {
            console.error('❌ Error storing detection:', error);
            throw error;
        }
    },

    // Listen to real-time alerts
    listenToAlerts(callback) {
        if (!this.isReady()) return null;

        return db.collection('alerts')
            .where('active', '==', true)
            .orderBy('createdAt', 'desc')
            .limit(10)
            .onSnapshot((snapshot) => {
                const alerts = [];
                snapshot.forEach((doc) => {
                    alerts.push({ id: doc.id, ...doc.data() });
                });
                callback(alerts);
            }, (error) => {
                console.error('❌ Error listening to alerts:', error);
            });
    },

    // Get user statistics
    async getUserStats(userId) {
        if (!this.isReady()) return null;

        try {
            const reportsSnapshot = await db.collection('scamReports')
                .where('userId', '==', userId)
                .get();

            const detectionsSnapshot = await db.collection('detections')
                .where('userId', '==', userId)
                .get();

            return {
                totalReports: reportsSnapshot.size,
                totalDetections: detectionsSnapshot.size
            };
        } catch (error) {
            console.error('❌ Error getting user stats:', error);
            return null;
        }
    }
};

// Export for use in other files
window.FirebaseService = FirebaseService;
window.initializeFirebase = initializeFirebase;
