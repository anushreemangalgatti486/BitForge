// Recovery guide content

const recoveryGuides = {
    money: {
        title: "💰 Lost Money - Recovery Steps",
        content: `
            <h2>Immediate Actions (Do This NOW!):</h2>
            <div class="urgent-steps">
                <div class="step-card urgent">
                    <span class="step-number">1</span>
                    <div class="step-content">
                        <h3>Contact Your Bank Immediately</h3>
                        <p>Call your bank's fraud department right now. Have your account details ready.</p>
                        <button class="btn-primary" onclick="window.location.href='tel:1800'">Call Bank</button>
                    </div>
                </div>

                <div class="step-card urgent">
                    <span class="step-number">2</span>
                    <div class="step-content">
                        <h3>Block Your Cards</h3>
                        <p>Request immediate blocking of all affected cards to prevent further transactions.</p>
                    </div>
                </div>

                <div class="step-card urgent">
                    <span class="step-number">3</span>
                    <div class="step-content">
                        <h3>Request Chargeback</h3>
                        <p>If payment was made via card, request a chargeback within 24 hours.</p>
                    </div>
                </div>
            </div>

            <h2>Next Steps (Within 24 Hours):</h2>
            <div class="recovery-steps">
                <div class="step-item">
                    <h4>📝 File Police Complaint</h4>
                    <p>Visit your nearest police station and file an FIR. Get a copy for your records.</p>
                </div>
                <div class="step-item">
                    <h4>🌐 Report to Cybercrime Portal</h4>
                    <p>File online complaint at <a href="https://cybercrime.gov.in" target="_blank">cybercrime.gov.in</a></p>
                    <button class="btn-secondary" onclick="window.open('https://cybercrime.gov.in', '_blank')">Report Online</button>
                </div>
                <div class="step-item">
                    <h4>📞 Call Cybercrime Helpline</h4>
                    <p>Contact 1930 for immediate assistance and guidance.</p>
                    <button class="btn-secondary" onclick="window.location.href='tel:1930'">Call 1930</button>
                </div>
                <div class="step-item">
                    <h4>📧 Collect Evidence</h4>
                    <p>Save all messages, emails, screenshots, and transaction details.</p>
                </div>
            </div>

            <div class="warning-box">
                <h4>⚠️ Important:</h4>
                <p>Act fast! The sooner you report, the higher the chance of recovery. Most banks have a 24-hour window for chargebacks.</p>
            </div>
        `
    },
    account: {
        title: "🔐 Account Hacked - Recovery Steps",
        content: `
            <h2>Immediate Actions:</h2>
            <div class="urgent-steps">
                <div class="step-card urgent">
                    <span class="step-number">1</span>
                    <div class="step-content">
                        <h3>Change All Passwords</h3>
                        <p>Immediately change passwords for the hacked account and any accounts using the same password.</p>
                    </div>
                </div>

                <div class="step-card urgent">
                    <span class="step-number">2</span>
                    <div class="step-content">
                        <h3>Enable Two-Factor Authentication</h3>
                        <p>Turn on 2FA for all your accounts to add extra security.</p>
                    </div>
                </div>

                <div class="step-card urgent">
                    <span class="step-number">3</span>
                    <div class="step-content">
                        <h3>Check for Unauthorized Access</h3>
                        <p>Review recent login activity and active sessions. Log out all devices.</p>
                    </div>
                </div>
            </div>

            <h2>Recovery Checklist:</h2>
            <div class="checklist">
                <label class="check-item">
                    <input type="checkbox">
                    <span>Changed password to a strong, unique one</span>
                </label>
                <label class="check-item">
                    <input type="checkbox">
                    <span>Enabled two-factor authentication</span>
                </label>
                <label class="check-item">
                    <input type="checkbox">
                    <span>Logged out of all devices/sessions</span>
                </label>
                <label class="check-item">
                    <input type="checkbox">
                    <span>Checked for unauthorized transactions</span>
                </label>
                <label class="check-item">
                    <input type="checkbox">
                    <span>Notified contacts about the hack</span>
                </label>
                <label class="check-item">
                    <input type="checkbox">
                    <span>Scanned device for malware</span>
                </label>
                <label class="check-item">
                    <input type="checkbox">
                    <span>Reported to the platform/service</span>
                </label>
            </div>

            <div class="tip-box">
                <h4>💡 Password Tips:</h4>
                <p>Use a password manager to create and store unique, strong passwords for each account. Never reuse passwords!</p>
            </div>
        `
    },
    data: {
        title: "📄 Shared Personal Info - What to Do",
        content: `
            <h2>What Information Did You Share?</h2>
            <div class="info-types">
                <div class="info-card">
                    <h4>🆔 Aadhaar/PAN/ID</h4>
                    <p><strong>Action:</strong> File complaint at cybercrime portal. Monitor for identity theft.</p>
                </div>
                <div class="info-card">
                    <h4>💳 Card Details</h4>
                    <p><strong>Action:</strong> Block card immediately. Request new card from bank.</p>
                </div>
                <div class="info-card">
                    <h4>🏦 Bank Account Info</h4>
                    <p><strong>Action:</strong> Inform bank. Enable transaction alerts. Change net banking password.</p>
                </div>
                <div class="info-card">
                    <h4>📧 Email/Phone</h4>
                    <p><strong>Action:</strong> Change passwords. Enable 2FA. Be alert for phishing attempts.</p>
                </div>
            </div>

            <h2>Immediate Steps:</h2>
            <div class="recovery-steps">
                <div class="step-item">
                    <h4>1. Assess the Damage</h4>
                    <p>List exactly what information was shared and to whom.</p>
                </div>
                <div class="step-item">
                    <h4>2. Secure Your Accounts</h4>
                    <p>Change passwords for all related accounts immediately.</p>
                </div>
                <div class="step-item">
                    <h4>3. Monitor Activity</h4>
                    <p>Watch for suspicious activity on your accounts and credit report.</p>
                </div>
                <div class="step-item">
                    <h4>4. Report the Incident</h4>
                    <p>File complaints with cybercrime portal and relevant authorities.</p>
                </div>
            </div>

            <div class="warning-box">
                <h4>⚠️ Stay Vigilant:</h4>
                <p>Scammers may use your information for future attacks. Be extra cautious of suspicious calls, emails, or messages.</p>
            </div>
        `
    },
    otp: {
        title: "🔢 Shared OTP/Password - Emergency Actions",
        content: `
            <h2>CRITICAL - Act Within Minutes!</h2>
            <div class="urgent-steps">
                <div class="step-card critical">
                    <span class="step-number">⚡</span>
                    <div class="step-content">
                        <h3>Call Your Bank NOW</h3>
                        <p>Every second counts! Call your bank's fraud helpline immediately.</p>
                        <button class="btn-primary" onclick="window.location.href='tel:1800'">Call Bank Now</button>
                    </div>
                </div>

                <div class="step-card critical">
                    <span class="step-number">⚡</span>
                    <div class="step-content">
                        <h3>Block All Cards</h3>
                        <p>Request immediate blocking of all debit and credit cards.</p>
                    </div>
                </div>

                <div class="step-card critical">
                    <span class="step-number">⚡</span>
                    <div class="step-content">
                        <h3>Change Passwords</h3>
                        <p>Change passwords for net banking, UPI apps, and all financial accounts.</p>
                    </div>
                </div>
            </div>

            <h2>Next 30 Minutes:</h2>
            <div class="timeline">
                <div class="timeline-item">
                    <span class="time">0-5 min</span>
                    <p>Call bank, block cards, freeze accounts</p>
                </div>
                <div class="timeline-item">
                    <span class="time">5-15 min</span>
                    <p>Change all passwords, enable 2FA</p>
                </div>
                <div class="timeline-item">
                    <span class="time">15-30 min</span>
                    <p>File online complaint at cybercrime.gov.in</p>
                </div>
            </div>

            <h2>Report Immediately:</h2>
            <div class="report-buttons">
                <button class="btn-primary" onclick="window.location.href='tel:1930'">Call 1930</button>
                <button class="btn-secondary" onclick="window.open('https://cybercrime.gov.in', '_blank')">Report Online</button>
                <button class="btn-secondary" onclick="window.location.href='report.html'">File Report Here</button>
            </div>

            <div class="critical-box">
                <h4>🚨 CRITICAL:</h4>
                <p>If you shared OTP, scammers can access your account RIGHT NOW. Don't wait - act immediately!</p>
            </div>
        `
    }
};

function showRecovery(type) {
    const guide = recoveryGuides[type];
    const modal = document.getElementById('recoveryModal');
    const content = document.getElementById('recoveryContent');
    
    content.innerHTML = `
        <h1>${guide.title}</h1>
        ${guide.content}
        <div class="modal-footer">
            <button class="btn-primary" onclick="closeRecoveryModal()">Close</button>
            <button class="btn-secondary" onclick="window.location.href='report.html'">File Report</button>
        </div>
    `;
    
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeRecoveryModal() {
    const modal = document.getElementById('recoveryModal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
}

window.onclick = function(event) {
    const modal = document.getElementById('recoveryModal');
    if (event.target == modal) {
        closeRecoveryModal();
    }
};

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeRecoveryModal();
    }
});
