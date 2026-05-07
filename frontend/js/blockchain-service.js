// Blockchain Service - Ethereum Integration with ethers.js
// Non-blocking, async operations with proper error handling

const BlockchainService = {
    provider: null,
    signer: null,
    contract: null,
    isInitialized: false,
    
    // Contract ABI (simplified for scam reporting)
    contractABI: [
        "function reportScam(string memory scamType, string memory messageHash, uint256 riskScore) public returns (uint256)",
        "function getReport(uint256 reportId) public view returns (string memory, string memory, uint256, address, uint256)",
        "function getTotalReports() public view returns (uint256)",
        "event ScamReported(uint256 indexed reportId, address indexed reporter, string scamType, uint256 timestamp)"
    ],
    
    // Contract address (replace with your deployed contract)
    contractAddress: "0x0000000000000000000000000000000000000000", // Placeholder
    
    // Initialize blockchain connection (non-blocking)
    async initialize() {
        try {
            // Check if MetaMask is installed
            if (typeof window.ethereum === 'undefined') {
                console.warn('⚠️ MetaMask not installed - blockchain features disabled');
                return false;
            }

            // Create provider (Sepolia testnet)
            this.provider = new ethers.providers.Web3Provider(window.ethereum);
            
            // Request account access (non-blocking)
            await window.ethereum.request({ method: 'eth_requestAccounts' });
            
            this.signer = this.provider.getSigner();
            
            // Initialize contract
            if (this.contractAddress !== "0x0000000000000000000000000000000000000000") {
                this.contract = new ethers.Contract(
                    this.contractAddress,
                    this.contractABI,
                    this.signer
                );
            }
            
            this.isInitialized = true;
            console.log('✅ Blockchain service initialized');
            
            // Get network info
            const network = await this.provider.getNetwork();
            console.log('📡 Connected to network:', network.name);
            
            return true;
        } catch (error) {
            console.error('❌ Blockchain initialization failed:', error);
            this.isInitialized = false;
            return false;
        }
    },
    
    // Check if blockchain is available
    isAvailable() {
        return this.isInitialized && this.contract !== null;
    },
    
    // Store scam report on blockchain (async, non-blocking)
    async storeReportOnChain(reportData) {
        if (!this.isAvailable()) {
            throw new Error('Blockchain not available');
        }

        try {
            // Create hash of message content (for privacy)
            const messageHash = ethers.utils.keccak256(
                ethers.utils.toUtf8Bytes(reportData.messageContent)
            );

            console.log('📤 Sending transaction to blockchain...');

            // Send transaction (this is async and non-blocking)
            const tx = await this.contract.reportScam(
                reportData.scamType,
                messageHash,
                reportData.riskScore || 0
            );

            console.log('⏳ Transaction sent, waiting for confirmation...');
            console.log('Transaction hash:', tx.hash);

            // Wait for confirmation (non-blocking)
            const receipt = await tx.wait();

            console.log('✅ Transaction confirmed!');
            console.log('Block number:', receipt.blockNumber);

            return {
                success: true,
                txHash: tx.hash,
                blockNumber: receipt.blockNumber,
                gasUsed: receipt.gasUsed.toString()
            };

        } catch (error) {
            console.error('❌ Blockchain transaction failed:', error);
            
            // Parse error message
            let errorMessage = 'Transaction failed';
            if (error.code === 4001) {
                errorMessage = 'Transaction rejected by user';
            } else if (error.code === -32603) {
                errorMessage = 'Insufficient funds for gas';
            }

            return {
                success: false,
                error: errorMessage,
                details: error.message
            };
        }
    },
    
    // Get report from blockchain
    async getReportFromChain(reportId) {
        if (!this.isAvailable()) {
            throw new Error('Blockchain not available');
        }

        try {
            const report = await this.contract.getReport(reportId);
            return {
                scamType: report[0],
                messageHash: report[1],
                riskScore: report[2].toNumber(),
                reporter: report[3],
                timestamp: report[4].toNumber()
            };
        } catch (error) {
            console.error('❌ Error fetching report from blockchain:', error);
            throw error;
        }
    },
    
    // Get total reports count
    async getTotalReports() {
        if (!this.isAvailable()) {
            return 0;
        }

        try {
            const total = await this.contract.getTotalReports();
            return total.toNumber();
        } catch (error) {
            console.error('❌ Error getting total reports:', error);
            return 0;
        }
    },
    
    // Listen to blockchain events
    listenToEvents(callback) {
        if (!this.isAvailable()) {
            return null;
        }

        try {
            const filter = this.contract.filters.ScamReported();
            
            this.contract.on(filter, (reportId, reporter, scamType, timestamp, event) => {
                callback({
                    reportId: reportId.toNumber(),
                    reporter,
                    scamType,
                    timestamp: timestamp.toNumber(),
                    txHash: event.transactionHash
                });
            });

            return () => this.contract.removeAllListeners(filter);
        } catch (error) {
            console.error('❌ Error setting up event listener:', error);
            return null;
        }
    },
    
    // Get current account
    async getCurrentAccount() {
        if (!this.isInitialized) {
            return null;
        }

        try {
            return await this.signer.getAddress();
        } catch (error) {
            console.error('❌ Error getting account:', error);
            return null;
        }
    },
    
    // Get account balance
    async getBalance() {
        if (!this.isInitialized) {
            return '0';
        }

        try {
            const address = await this.signer.getAddress();
            const balance = await this.provider.getBalance(address);
            return ethers.utils.formatEther(balance);
        } catch (error) {
            console.error('❌ Error getting balance:', error);
            return '0';
        }
    },
    
    // Switch to Sepolia testnet
    async switchToSepolia() {
        try {
            await window.ethereum.request({
                method: 'wallet_switchEthereumChain',
                params: [{ chainId: '0xaa36a7' }], // Sepolia chainId
            });
            return true;
        } catch (error) {
            // Chain not added, try to add it
            if (error.code === 4902) {
                try {
                    await window.ethereum.request({
                        method: 'wallet_addEthereumChain',
                        params: [{
                            chainId: '0xaa36a7',
                            chainName: 'Sepolia Testnet',
                            nativeCurrency: {
                                name: 'Sepolia ETH',
                                symbol: 'ETH',
                                decimals: 18
                            },
                            rpcUrls: ['https://sepolia.infura.io/v3/'],
                            blockExplorerUrls: ['https://sepolia.etherscan.io/']
                        }]
                    });
                    return true;
                } catch (addError) {
                    console.error('❌ Error adding Sepolia network:', addError);
                    return false;
                }
            }
            console.error('❌ Error switching network:', error);
            return false;
        }
    }
};

// Export for use in other files
window.BlockchainService = BlockchainService;
