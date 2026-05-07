// Article content and modal handling

const articles = {
    phishing: {
        title: "🎣 Understanding Phishing Attacks",
        content: `
            <h2>What is Phishing?</h2>
            <p>Phishing is a cybercrime where attackers impersonate legitimate organizations to trick you into revealing sensitive information like passwords, credit card numbers, or personal data.</p>
            
            <h3>Common Types of Phishing:</h3>
            <ul>
                <li><strong>Email Phishing:</strong> Fake emails that appear to be from banks, government agencies, or popular services</li>
                <li><strong>Spear Phishing:</strong> Targeted attacks aimed at specific individuals or organizations</li>
                <li><strong>Smishing:</strong> Phishing via SMS text messages</li>
                <li><strong>Vishing:</strong> Voice phishing through phone calls</li>
            </ul>
            
            <h3>Warning Signs:</h3>
            <div class="warning-box">
                <p>🚨 <strong>Urgent language:</strong> "Act now!" or "Your account will be closed!"</p>
                <p>🔗 <strong>Suspicious links:</strong> Hover over links to see the real URL</p>
                <p>📧 <strong>Generic greetings:</strong> "Dear Customer" instead of your name</p>
                <p>❌ <strong>Poor grammar:</strong> Spelling mistakes and awkward phrasing</p>
                <p>📎 <strong>Unexpected attachments:</strong> Files you didn't request</p>
            </div>
            
            <h3>How to Protect Yourself:</h3>
            <ol>
                <li>Never click on suspicious links in emails or messages</li>
                <li>Verify the sender's email address carefully</li>
                <li>Type website URLs directly instead of clicking links</li>
                <li>Enable two-factor authentication on all accounts</li>
                <li>Keep your software and antivirus updated</li>
                <li>Report phishing attempts to the relevant authorities</li>
            </ol>
            
            <div class="tip-box">
                <h4>💡 Pro Tip:</h4>
                <p>Legitimate companies will NEVER ask for your password, PIN, or OTP via email or phone. If in doubt, contact the company directly using official contact information.</p>
            </div>
        `
    },
    
    otp: {
        title: "🔢 OTP Scams: Never Share Your OTP",
        content: `
            <h2>What is an OTP?</h2>
            <p>OTP (One-Time Password) is a unique code sent to your phone or email to verify your identity during transactions or logins. It's valid for a short time and should NEVER be shared with anyone.</p>
            
            <h3>Common OTP Scam Tactics:</h3>
            <ul>
                <li><strong>Fake Customer Support:</strong> Scammers pose as bank or service representatives asking for your OTP</li>
                <li><strong>Prize/Lottery Scams:</strong> "You've won! Share OTP to claim your prize"</li>
                <li><strong>Account Verification:</strong> Fake messages claiming your account needs verification</li>
                <li><strong>Refund Scams:</strong> "Enter OTP to receive your refund"</li>
            </ul>
            
            <h3>Real-Life Example:</h3>
            <div class="example-box scam">
                <p><strong>Scammer:</strong> "Hello, this is from XYZ Bank. We've detected suspicious activity. Please share the OTP we just sent to secure your account."</p>
                <p><strong>Reality:</strong> Banks NEVER ask for OTP. The scammer is trying to access your account!</p>
            </div>
            
            <h3>Golden Rules:</h3>
            <div class="rules-box">
                <p>✅ OTP is ONLY for YOU to enter on official websites/apps</p>
                <p>✅ No bank, company, or government agency will EVER ask for your OTP</p>
                <p>✅ If someone asks for OTP, it's 100% a scam</p>
                <p>✅ Don't share OTP even if the caller knows your personal details</p>
            </div>
            
            <h3>What to Do If You've Shared Your OTP:</h3>
            <ol>
                <li><strong>Immediately:</strong> Contact your bank and block your cards</li>
                <li>Change all your passwords</li>
                <li>Enable additional security features</li>
                <li>Monitor your accounts for unauthorized transactions</li>
                <li>Report to cybercrime portal: <a href="https://cybercrime.gov.in" target="_blank">cybercrime.gov.in</a></li>
                <li>File a police complaint</li>
            </ol>
        `
    },
    
    job: {
        title: "💼 Recognizing Fake Job Scams",
        content: `
            <h2>What are Fake Job Scams?</h2>
            <p>Fake job scams involve fraudsters posting fake job listings or impersonating recruiters to steal money or personal information from job seekers.</p>
            
            <h3>Red Flags of Fake Jobs:</h3>
            <ul>
                <li><strong>Upfront Payment:</strong> Asking for registration fees, training costs, or security deposits</li>
                <li><strong>Too Good to Be True:</strong> High salary for minimal work or qualifications</li>
                <li><strong>Vague Job Description:</strong> Unclear about actual responsibilities</li>
                <li><strong>Unprofessional Communication:</strong> Poor grammar, personal email addresses</li>
                <li><strong>Immediate Hiring:</strong> Job offer without proper interview process</li>
                <li><strong>Request for Sensitive Info:</strong> Asking for bank details, Aadhaar, PAN before hiring</li>
            </ul>
            
            <h3>Common Fake Job Scam Types:</h3>
            <div class="scam-types">
                <div class="scam-type">
                    <h4>1. Work-from-Home Scams</h4>
                    <p>"Earn ₹50,000/month working from home! Just pay ₹5,000 registration fee."</p>
                </div>
                <div class="scam-type">
                    <h4>2. Fake Recruitment Agencies</h4>
                    <p>Claiming to have connections with top companies, charging placement fees.</p>
                </div>
                <div class="scam-type">
                    <h4>3. Data Entry Scams</h4>
                    <p>Promising easy money for simple data entry, requiring upfront payment.</p>
                </div>
                <div class="scam-type">
                    <h4>4. Reshipping Scams</h4>
                    <p>Asking you to receive and forward packages (often stolen goods).</p>
                </div>
            </div>
            
            <h3>How to Verify Legitimate Jobs:</h3>
            <ol>
                <li>Research the company thoroughly online</li>
                <li>Check company website and official social media</li>
                <li>Verify recruiter's identity on LinkedIn</li>
                <li>Never pay money for job opportunities</li>
                <li>Be cautious of jobs found only on WhatsApp/Telegram</li>
                <li>Trust your instincts - if it feels wrong, it probably is</li>
            </ol>
            
            <div class="tip-box">
                <h4>💡 Remember:</h4>
                <p>Legitimate employers will NEVER ask you to pay for a job opportunity. They pay YOU, not the other way around!</p>
            </div>
        `
    },
    
    whatsapp: {
        title: "📱 WhatsApp Scams: Stay Alert",
        content: `
            <h2>Common WhatsApp Scams</h2>
            <p>WhatsApp has become a popular platform for scammers due to its widespread use. Here's how to protect yourself.</p>
            
            <h3>Popular WhatsApp Scam Types:</h3>
            <ul>
                <li><strong>Impersonation Scams:</strong> Scammers pretend to be family members or friends in distress</li>
                <li><strong>Lottery/Prize Scams:</strong> Fake messages about winning prizes or lotteries</li>
                <li><strong>Job Offer Scams:</strong> Fake work-from-home opportunities</li>
                <li><strong>Investment Scams:</strong> Promises of high returns on investments</li>
                <li><strong>OTP Scams:</strong> Asking for verification codes</li>
            </ul>
            
            <h3>Real Scam Examples:</h3>
            <div class="example-box scam">
                <p><strong>Example 1:</strong> "Hi Mom, my phone is broken. This is my new number. Can you send me ₹50,000 urgently?"</p>
                <p><strong>Reality:</strong> Scammer pretending to be your child. Always verify by calling the original number!</p>
            </div>
            
            <div class="example-box scam">
                <p><strong>Example 2:</strong> "Congratulations! You've won ₹25 lakhs in KBC lottery. Click here to claim."</p>
                <p><strong>Reality:</strong> KBC doesn't conduct lotteries. This is a phishing link to steal your data!</p>
            </div>
            
            <h3>WhatsApp Safety Tips:</h3>
            <div class="safety-tips">
                <p>✅ Enable two-step verification in WhatsApp settings</p>
                <p>✅ Don't click on suspicious links, even from known contacts</p>
                <p>✅ Verify identity through voice/video call if message seems odd</p>
                <p>✅ Don't share personal information in group chats</p>
                <p>✅ Be skeptical of "too good to be true" offers</p>
                <p>✅ Report and block suspicious numbers</p>
                <p>✅ Don't forward unverified messages</p>
            </div>
            
            <h3>How to Enable Two-Step Verification:</h3>
            <ol>
                <li>Open WhatsApp Settings</li>
                <li>Go to Account → Two-step verification</li>
                <li>Tap "Turn On"</li>
                <li>Enter a 6-digit PIN</li>
                <li>Add your email address (optional but recommended)</li>
            </ol>
            
            <div class="warning-box">
                <h4>⚠️ Important:</h4>
                <p>If someone you know sends a suspicious message, their account might be hacked. Contact them through another method to verify before responding or sending money.</p>
            </div>
        `
    }
};

function showArticle(articleId) {
    const article = articles[articleId];
    if (!article) return;
    
    const modal = document.getElementById('articleModal');
    const content = document.getElementById('articleContent');
    
    content.innerHTML = `
        <h1>${article.title}</h1>
        ${article.content}
        <div class="article-footer">
            <button class="btn-primary" onclick="closeArticle()">Close</button>
            <button class="btn-secondary" onclick="window.location.href='detector.html'">Try Scam Detector</button>
        </div>
    `;
    
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeArticle() {
    const modal = document.getElementById('articleModal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('articleModal');
    if (event.target == modal) {
        closeArticle();
    }
}

// Close modal with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeArticle();
    }
});
