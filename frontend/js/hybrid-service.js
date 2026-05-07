// Hybrid Service - Combines Firebase (real-time) + Blockchain (immutable storage)
// Non-blocking architecture with proper error handling

const HybridService = {
    // Submit scam report (hybrid approach)
    async submitReport(reportData, onProgress) {
        const result = {
            firebaseId: null,
            blockchainTxHash: null,
            success: false,
            errors: []
        };

        try {
            // STEP 1: Store in Firebase immediately (real-time)
            onProgress?.({ stage: 'firebase', status: 'processing', message: 'Saving report...' });
            
            try {
                result.firebaseId = await FirebaseService.storeReport(reportData);
                onProgress?.({ stage: 'firebase', status: 'success', message: 'Report saved!' });
            } catch (firebaseError) {
                result.errors.push({ service: 'firebase', error: firebaseError.message });
                onProgress?.({ stage: 'firebase', status: 'error', message: 'Failed to save report' });
                
                // Store locally as fallback
                this.storeLocally(reportData);
                throw new Error('Firebase storage failed');
            }

            // STEP 2: Store on blockchain (async, non-blocking)
            if (BlockchainService.isAvailable()) {
                onProgress?.({ stage: 'blockchain', status: 'processing', message: 'Storing on blockchain...' });
                
                // Run blockchain operation in background (non-blocking)
                this.storeOnBlockchainAsync(result.firebaseId, reportData, onProgress)
                    .then(blockchainResult => {
                        if (blockchainResult.success) {
                            result.blockchainTxHash = blockchainResult.txHash;
                            onProgress?.({ 
                                stage: 'blockchain', 
                                status: 'success', 
                                message: 'Stored on blockchain!',
                                txHash: blockchainResult.txHash
                            });
                        }
                    })
                    .catch(blockchainError => {
                        console.error('Blockchain storage failed:', blockchainError);
                        onProgress?.({ 
                            stage: 'blockchain', 
                            status: 'error', 
                            message: 'Blockchain unavailable, data saved locally' 
                        });
                    });
            } else {
                onProgress?.({ 
                    stage: 'blockchain', 
                    status: 'skipped', 
                    message: 'Blockchain not available' 
                });
            }

            result.success = true;
            return result;

        } catch (error) {
            console.error('❌ Report submission failed:', error);
            result.errors.push({ service: 'general', error: error.message });
            return result;
        }
    },

    // Store on blockchain asynchronously (non-blocking)
    async storeOnBlockchainAsync(firebaseId, reportData, onProgress) {
        try {
            const blockchainResult = await BlockchainService.storeReportOnChain(reportData);
            
            if (blockchainResult.success) {
                // Update Firebase with blockchain transaction hash
                await FirebaseService.updateReportWithBlockchain(
                    firebaseId, 
                    blockchainResult.txHash
                );
                
                return blockchainResult;
            } else {
                throw new Error(blockchainResult.error);
            }
        } catch (error) {
            console.error('❌ Async blockchain storage failed:', error);
            throw error;
        }
    },

    // Store locally as fallback
    storeLocally(reportData) {
        try {
            const localReports = JSON.parse(localStorage.getItem('pendingReports') || '[]');
            localReports.push({
                ...reportData,
                timestamp: new Date().toISOString(),
                status: 'pending_sync'
            });
            localStorage.setItem('pendingReports', JSON.stringify(localReports));
            console.log('📦 Report stored locally');
        } catch (error) {
            console.error('❌ Local storage failed:', error);
        }
    },

    // Sync pending local reports
    async syncPendingReports() {
        try {
            const localReports = JSON.parse(localStorage.getItem('pendingReports') || '[]');
            
            if (localReports.length === 0) {
                return { synced: 0, failed: 0 };
            }

            let synced = 0;
            let failed = 0;

            for (const report of localReports) {
                try {
                    await FirebaseService.storeReport(report);
                    synced++;
                } catch (error) {
                    failed++;
                    console.error('Failed to sync report:', error);
                }
            }

            // Clear synced reports
            if (synced > 0) {
                const remaining = localReports.slice(synced);
                localStorage.setItem('pendingReports', JSON.stringify(remaining));
            }

            return { synced, failed };
        } catch (error) {
            console.error('❌ Sync failed:', error);
            return { synced: 0, failed: 0 };
        }
    },

    // Real-time scam detection with debouncing
    createRealtimeDetector(callback, debounceMs = 500) {
        let timeoutId = null;
        let lastAnalysis = null;

        return async (message) => {
            // Clear previous timeout
            if (timeoutId) {
                clearTimeout(timeoutId);
            }

            // Debounce the analysis
            timeoutId = setTimeout(async () => {
                try {
                    // Perform analysis (use your existing ScamDetector logic)
                    const analysis = await this.analyzeMessage(message);
                    
                    // Only callback if result changed
                    if (JSON.stringify(analysis) !== JSON.stringify(lastAnalysis)) {
                        lastAnalysis = analysis;
                        callback(analysis);
                        
                        // Store detection result in Firebase (optional)
                        if (FirebaseService.isReady() && analysis.riskScore > 30) {
                            await FirebaseService.storeDetectionResult({
                                message: message.substring(0, 100), // Store only first 100 chars
                                riskScore: analysis.riskScore,
                                status: analysis.status
                            });
                        }
                    }
                } catch (error) {
                    console.error('❌ Detection failed:', error);
                    callback({ error: 'Analysis failed', riskScore: 0 });
                }
            }, debounceMs);
        };
    },

    // Analyze message (placeholder - integrate with your existing logic)
    async analyzeMessage(message) {
        // This should call your existing ScamDetector logic
        // For now, returning a simple analysis
        const urgencyKeywords = ['urgent', 'immediately', 'act now', 'limited time'];
        const moneyKeywords = ['prize', 'winner', 'claim', 'payment', 'refund'];
        
        let score = 0;
        const lowerMessage = message.toLowerCase();
        
        urgencyKeywords.forEach(keyword => {
            if (lowerMessage.includes(keyword)) score += 15;
        });
        
        moneyKeywords.forEach(keyword => {
            if (lowerMessage.includes(keyword)) score += 20;
        });
        
        // URL detection
        const urlPattern = /https?:\/\/[^\s]+/gi;
        const urls = message.match(urlPattern) || [];
        score += urls.length * 25;
        
        score = Math.min(score, 100);
        
        let status = 'Safe';
        if (score > 70) status = 'Scam';
        else if (score > 30) status = 'Suspicious';
        
        return {
            riskScore: score,
            status,
            flaggedUrls: urls,
            timestamp: new Date().toISOString()
        };
    },

    // Initialize all services
    async initializeAll() {
        const results = {
            firebase: false,
            blockchain: false
        };

        // Initialize Firebase
        try {
            results.firebase = initializeFirebase();
        } catch (error) {
            console.error('Firebase initialization failed:', error);
        }

        // Initialize Blockchain (non-blocking)
        try {
            results.blockchain = await BlockchainService.initialize();
        } catch (error) {
            console.error('Blockchain initialization failed:', error);
        }

        // Sync pending reports if Firebase is ready
        if (results.firebase) {
            const syncResult = await this.syncPendingReports();
            if (syncResult.synced > 0) {
                console.log(`✅ Synced ${syncResult.synced} pending reports`);
            }
        }

        return results;
    }
};

// Export for use in other files
window.HybridService = HybridService;
