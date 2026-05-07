// SOC Alerts Dashboard Logic
document.addEventListener('DOMContentLoaded', () => {
    
    // Elements
    const scanBtn = document.getElementById('scanBtn');
    const scannerInput = document.getElementById('scannerInput');
    const activityFeed = document.getElementById('activityFeed');
    const threatMap = document.getElementById('threatMap');
    const activeThreatsCount = document.getElementById('activeThreatsCount');
    const latestBlockHash = document.getElementById('latestBlockHash');
    
    // Modal Elements
    const warningModal = document.getElementById('warningModal');
    const warningDomain = document.getElementById('warningDomain');
    const warningScore = document.getElementById('warningScore');
    const warningMeter = document.getElementById('warningMeter');
    const btnOpenAnyway = document.getElementById('btnOpenAnyway');
    const countdownSpan = document.getElementById('countdown');

    let countdownTimer;

    // Scam Keywords Dictionary
    const scamKeywords = [
        'otp', 'verify account', 'bank blocked', 'click now', 
        'lottery', 'free money', 'kyc expired', 'urgent action',
        'account suspended', 'login immediately'
    ];

    // Generate random map nodes to simulate live traffic
    function spawnMapNode() {
        const node = document.createElement('div');
        node.className = 'map-node';
        
        // Random position within map bounds (avoiding absolute edges)
        const top = Math.floor(Math.random() * 80) + 10;
        const left = Math.floor(Math.random() * 90) + 5;
        
        node.style.top = `${top}%`;
        node.style.left = `${left}%`;
        
        threatMap.appendChild(node);
        
        // Remove node after animation completes
        setTimeout(() => {
            if (threatMap.contains(node)) {
                threatMap.removeChild(node);
            }
        }, 2000);
    }

    // Spawn random nodes occasionally to make the map look alive
    setInterval(() => {
        if (Math.random() > 0.4) spawnMapNode();
    }, 800);

    // Removed dummy feed array and addFeedItem function.

    // Removed dummy feed array and addFeedItem function.

    async function loadAlerts() {
        const res = await fetch("http://localhost/api/get_alerts.php");
        const data = await res.json();

        const feed = document.getElementById("activityFeed");
        feed.innerHTML = "";

        data.forEach(alert => {

            const div = document.createElement("div");
            div.style.padding = "10px";
            div.style.borderBottom = "1px solid rgba(255,255,255,0.1)";

            div.innerHTML = `
                ⚠️ <b>Scam Alert</b><br/>
                ${alert.message.substring(0, 60)}...<br/>
                <span style="color:red;">Risk: ${alert.risk}%</span>
            `;

            feed.appendChild(div);

            // popup for high risk
            if (alert.risk > 70) {
                document.getElementById("warningDomain").innerText = alert.message;
                document.getElementById("warningScore").innerText = alert.risk + "%";
                document.getElementById("warningModal").style.display = "flex";
            }
        });
    }

    // Handle Manual Link Scanner
    scanBtn.addEventListener('click', () => {
        const text = scannerInput.value.trim().toLowerCase();
        if (!text) {
            alert("Please paste an SMS or URL to scan.");
            return;
        }

        scanBtn.textContent = 'Scanning...';
        scanBtn.style.opacity = '0.7';

        // Simulate API delay
        setTimeout(() => {
            analyzeText(text);
            scannerInput.value = '';
            scanBtn.textContent = 'Initialize Scan';
            scanBtn.style.opacity = '1';
        }, 1500);
    });

    function analyzeText(text) {
        // Extract URL
        const urlRegex = /(https?:\/\/[^\s]+)/g;
        const urls = text.match(urlRegex);
        const url = urls ? urls[0] : null;

        // Check keywords
        let riskScore = 0;
        let matchedKeywords = [];
        
        scamKeywords.forEach(keyword => {
            if (text.includes(keyword)) {
                riskScore += 25;
                matchedKeywords.push(keyword);
            }
        });

        if (url) riskScore += 30; // Unknown URLs add risk

        let level = 'low';
        if (riskScore >= 75) level = 'critical';
        else if (riskScore >= 50) level = 'high';
        else if (riskScore >= 25) level = 'medium';

        let type = 'Suspicious Message';
        if (matchedKeywords.includes('bank blocked') || matchedKeywords.includes('kyc')) type = 'Banking Phishing';
        if (matchedKeywords.includes('lottery') || matchedKeywords.includes('free money')) type = 'Lottery/Advance Fee Fraud';

        // Spawn a node on the map
        spawnMapNode();
        spawnMapNode();
        spawnMapNode();

        // Add to feed
        addFeedItem({
            type: type,
            level: level,
            desc: `Detected keywords: ${matchedKeywords.join(', ') || 'None'}.`,
            phone: 'Local Scanner',
            url: url
        }, true);

        // Update stats
        let currentCount = parseInt(activeThreatsCount.textContent);
        activeThreatsCount.textContent = currentCount + 1;

        // Update Blockchain Hash (Simulation)
        latestBlockHash.textContent = '0x' + Math.random().toString(16).substring(2, 10) + '...' + Math.random().toString(16).substring(2, 6);
        latestBlockHash.style.animation = 'blink 0.5s 3';
        setTimeout(() => latestBlockHash.style.animation = '', 1500);

        // If it contains a URL and is high/critical, pop the warning automatically
        if (url && (level === 'critical' || level === 'high')) {
            testLinkClick(url, riskScore > 100 ? 98 : Math.max(riskScore, 85));
        }
    }

    // Expose for inline onclick
    window.testLinkClick = function(url, explicitScore = null) {
        warningDomain.textContent = url;
        
        let score = explicitScore || Math.floor(Math.random() * 20) + 80; // 80-99%
        warningScore.textContent = `${score}%`;
        
        warningModal.classList.add('active');
        
        // Reset countdown
        let timeLeft = 5;
        countdownSpan.textContent = timeLeft;
        btnOpenAnyway.disabled = true;
        btnOpenAnyway.style.opacity = '0.5';
        btnOpenAnyway.innerHTML = `Open Anyway (Wait <span id="countdown">${timeLeft}</span>s)`;

        // Animate meter
        setTimeout(() => {
            warningMeter.style.width = `${score}%`;
        }, 100);

        countdownTimer = setInterval(() => {
            timeLeft--;
            const span = document.getElementById('countdown');
            if(span) span.textContent = timeLeft;
            
            if (timeLeft <= 0) {
                clearInterval(countdownTimer);
                btnOpenAnyway.disabled = false;
                btnOpenAnyway.style.opacity = '1';
                btnOpenAnyway.innerHTML = 'Open Anyway (Not Recommended)';
            }
        }, 1000);
    };

    window.closeWarningModal = function() {
        warningModal.classList.remove('active');
        warningMeter.style.width = '0%';
        hasAlertModalOpen = false;
        if (countdownTimer) clearInterval(countdownTimer);
    };

    btnOpenAnyway.addEventListener('click', () => {
        alert("In a real environment, this would open the link in a sandboxed container. For safety, navigation is disabled.");
        closeWarningModal();
    });

    // Fetch Blockchain Status
    async function updateBlockchainStatus() {
        try {
            const res = await fetch('../backend/api/verify_blockchain.php');
            if (res.ok) {
                const data = await res.json();
                if (data.success && data.block_hash) {
                    latestBlockHash.textContent = data.block_hash;
                    latestBlockHash.style.animation = 'blink 0.5s 3';
                    setTimeout(() => latestBlockHash.style.animation = '', 1500);
                    return;
                }
            }
        } catch (e) {
            // MySQL down, use simulation
        }
        // Fallback simulation
        latestBlockHash.textContent = '0x' + Math.random().toString(16).substring(2, 10) + '...' + Math.random().toString(16).substring(2, 6);
        latestBlockHash.style.animation = 'blink 0.5s 3';
        setTimeout(() => latestBlockHash.style.animation = '', 1500);
    }

    // auto refresh every 5 seconds
    setInterval(loadAlerts, 5000);
    loadAlerts();

});
