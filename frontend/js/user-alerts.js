// Logic for User Device Synchronization and Real-Time Alerts on Dashboard

document.addEventListener('DOMContentLoaded', () => {
    
    const connectDeviceBtn = document.getElementById('connectDeviceBtn');
    const syncModal = document.getElementById('syncModal');
    const closeSyncModal = document.getElementById('closeSyncModal');
    const simulateConnectBtn = document.getElementById('simulateConnectBtn');
    const deviceStatus = document.getElementById('deviceStatus');
    
    const userScamAlertModal = document.getElementById('userScamAlertModal');
    const dismissAlertBtn = document.getElementById('dismissAlertBtn');
    const alertSender = document.getElementById('alertSender');
    const alertMessageContent = document.getElementById('alertMessageContent');
    const alertDetectedUrl = document.getElementById('alertDetectedUrl');
    const userAlertsList = document.getElementById('userAlertsList');

    // Check if device is already connected
    if (localStorage.getItem('deviceConnected') === 'true') {
        showConnectedState();
    }

    // Modal Controls
    if(connectDeviceBtn) {
        connectDeviceBtn.addEventListener('click', () => {
            syncModal.classList.add('active');
            syncModal.style.display = 'flex';
        });
    }

    if(closeSyncModal) {
        closeSyncModal.addEventListener('click', () => {
            syncModal.classList.remove('active');
            syncModal.style.display = 'none';
        });
    }

    if(simulateConnectBtn) {
        simulateConnectBtn.addEventListener('click', () => {
            localStorage.setItem('deviceConnected', 'true');
            syncModal.classList.remove('active');
            syncModal.style.display = 'none';
            showConnectedState();
            
            // Open simulator in new tab automatically
            window.open('mobile-simulator.html', '_blank', 'width=400,height=750,left=200,top=100');
        });
    }

    if(dismissAlertBtn) {
        dismissAlertBtn.addEventListener('click', () => {
            userScamAlertModal.classList.remove('active');
            userScamAlertModal.style.display = 'none';
            document.body.style.overflow = 'auto'; // restore scroll
        });
    }

    function showConnectedState() {
        if(connectDeviceBtn) connectDeviceBtn.style.display = 'none';
        if(deviceStatus) deviceStatus.style.display = 'flex';
    }

    // Add alert to list
    function addAlertToList(data) {
        if(!userAlertsList) return;
        
        const div = document.createElement('div');
        div.className = 'alert-item';
        div.innerHTML = `
            <span class="alert-icon">🚨</span>
            <div class="alert-content">
                <h4 style="color: #ff3366;">${data.type || 'Scam Detected'}</h4>
                <p>"${data.message.substring(0, 50)}..."</p>
                <small>Just now • Sender: ${data.sender}</small>
            </div>
        `;
        userAlertsList.insertBefore(div, userAlertsList.firstChild);
    }

    // Listen for Real-Time Storage Events (Cross-Tab Communication)
    // This perfectly simulates WebSockets/Push Notifications locally!
    window.addEventListener('storage', (e) => {
        if (e.key === 'new_mobile_alert' && e.newValue) {
            
            // Only alert if device is connected
            if (localStorage.getItem('deviceConnected') !== 'true') return;

            const alertData = JSON.parse(e.newValue);
            
            // Populate Modal
            alertSender.textContent = alertData.sender;
            alertMessageContent.textContent = `"${alertData.message}"`;
            
            if(alertData.url) {
                alertDetectedUrl.textContent = `BLOCKED URL: ${alertData.url}`;
                alertDetectedUrl.style.display = 'block';
            } else {
                alertDetectedUrl.style.display = 'none';
            }

            // Show Cinematic Modal
            userScamAlertModal.classList.add('active');
            userScamAlertModal.style.display = 'flex';
            document.body.style.overflow = 'hidden'; // lock scroll

            // Add to recent alerts list
            addAlertToList(alertData);
            
            // Clean up to allow identical consecutive alerts
            localStorage.removeItem('new_mobile_alert');
        }
    });

});
