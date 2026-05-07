// Learning content and premium real-time modal handling

const articlesData = [
    {
        article_id: 1,
        title: 'Understanding Phishing Attacks',
        category: 'phishing',
        created_at: '2024-01-15T10:00:00Z',
        video_url: 'https://www.youtube.com/embed/XBkzBrXlle0',
        content: `<h2>What is Phishing?</h2>
        <p>Phishing is a cybercrime where attackers impersonate legitimate organizations to trick you into revealing sensitive information like passwords, credit card numbers, or personal data.</p>
        
        <h3>Common Types:</h3>
        <ul>
            <li><strong>Email Phishing:</strong> Fake emails from banks or services</li>
            <li><strong>Spear Phishing:</strong> Targeted attacks on specific individuals</li>
            <li><strong>Smishing:</strong> Phishing via SMS messages</li>
            <li><strong>Vishing:</strong> Voice phishing through phone calls</li>
        </ul>
        
        <h3>Warning Signs:</h3>
        <div class="warning-box">
            <p>🚨 Urgent language: "Act now!" or "Account will be closed!"</p>
            <p>🔗 Suspicious links: Hover to see real URL</p>
            <p>📧 Generic greetings: "Dear Customer" instead of your name</p>
            <p>❌ Poor grammar and spelling mistakes</p>
        </div>
        
        <h3>How to Protect Yourself:</h3>
        <ol>
            <li>Never click suspicious links in emails</li>
            <li>Verify sender's email address carefully</li>
            <li>Type website URLs directly</li>
            <li>Enable two-factor authentication</li>
            <li>Keep software updated</li>
        </ol>`
    },
    {
        article_id: 2,
        title: 'OTP Scams: Never Share Your OTP',
        category: 'otp',
        created_at: '2024-02-02T14:30:00Z',
        video_url: 'https://www.youtube.com/embed/VS7_CiqTV34',
        content: `<h2>What is an OTP?</h2>
        <p>OTP (One-Time Password) is a unique code sent to verify your identity. It should NEVER be shared with anyone.</p>
        
        <h3>Common OTP Scam Tactics:</h3>
        <ul>
            <li><strong>Fake Customer Support:</strong> Scammers pose as bank representatives</li>
            <li><strong>Prize Scams:</strong> "Share OTP to claim your prize"</li>
            <li><strong>Account Verification:</strong> Fake messages claiming verification needed</li>
        </ul>
        
        <h3>Golden Rules:</h3>
        <div class="rules-box">
            <p>✅ OTP is ONLY for YOU to enter on official websites/apps</p>
            <p>✅ No bank or company will EVER ask for your OTP</p>
            <p>✅ If someone asks for OTP, it's 100% a scam</p>
        </div>
        
        <h3>What to Do If You Shared OTP:</h3>
        <ol>
            <li>Immediately contact your bank and block cards</li>
            <li>Change all passwords</li>
            <li>Monitor accounts for unauthorized transactions</li>
            <li>Report to cybercrime portal</li>
        </ol>`
    },
    {
        article_id: 3,
        title: 'Recognizing Fake Job Scams',
        category: 'job',
        created_at: '2024-03-10T09:15:00Z',
        video_url: 'https://www.youtube.com/embed/4qz3gw4uuRU',
        content: `<h2>What are Fake Job Scams?</h2>
        <p>Fraudsters post fake job listings to steal money or personal information from job seekers.</p>
        
        <h3>Red Flags:</h3>
        <ul>
            <li><strong>Upfront Payment:</strong> Asking for registration or training fees</li>
            <li><strong>Too Good to Be True:</strong> High salary for minimal work</li>
            <li><strong>Vague Description:</strong> Unclear about responsibilities</li>
            <li><strong>Immediate Hiring:</strong> No proper interview process</li>
        </ul>
        
        <h3>How to Verify Legitimate Jobs:</h3>
        <ol>
            <li>Research the company thoroughly online</li>
            <li>Check official website and social media</li>
            <li>Verify recruiter on LinkedIn</li>
            <li>Never pay money for job opportunities</li>
            <li>Trust your instincts</li>
        </ol>
        
        <div class="tip-box">
            <h4>💡 Remember:</h4>
            <p>Legitimate employers will NEVER ask you to pay for a job. They pay YOU!</p>
        </div>`
    },
    {
        article_id: 4,
        title: 'WhatsApp Scams: Stay Alert',
        category: 'whatsapp',
        created_at: '2024-04-05T16:45:00Z',
        video_url: 'https://www.youtube.com/embed/terOfyOoRAg',
        content: `<h2>Common WhatsApp Scams</h2>
        <p>WhatsApp is popular for scammers. Here's how to protect yourself.</p>
        
        <h3>Popular Scam Types:</h3>
        <ul>
            <li><strong>Impersonation:</strong> Pretending to be family/friends</li>
            <li><strong>Lottery Scams:</strong> Fake prize messages</li>
            <li><strong>Job Offers:</strong> Fake work-from-home opportunities</li>
            <li><strong>Investment Scams:</strong> High return promises</li>
        </ul>
        
        <h3>WhatsApp Safety Tips:</h3>
        <div class="safety-tips">
            <p>✅ Enable two-step verification</p>
            <p>✅ Don't click suspicious links</p>
            <p>✅ Verify identity through voice/video call</p>
            <p>✅ Don't share personal info in groups</p>
            <p>✅ Report and block suspicious numbers</p>
        </div>
        
        <h3>Enable Two-Step Verification:</h3>
        <ol>
            <li>Open WhatsApp Settings</li>
            <li>Go to Account → Two-step verification</li>
            <li>Tap "Turn On"</li>
            <li>Enter a 6-digit PIN</li>
            <li>Add your email (recommended)</li>
        </ol>`
    }
];

let loadedArticles = [];

// Initialize real-time articles on page load
document.addEventListener('DOMContentLoaded', () => {
    loadStaticArticles();
    
    // Add scroll listener for reading progress bar
    const premiumContent = document.getElementById('modalContent');
    if (premiumContent) {
        premiumContent.addEventListener('scroll', updateReadingProgress);
    }
});

function loadStaticArticles() {
    loadedArticles = articlesData;
    renderArticles(loadedArticles);
}

function renderArticles(articles) {
    const grid = document.getElementById('dynamicArticlesGrid');
    if (!articles || articles.length === 0) {
        grid.innerHTML = '<p style="color:rgba(255,255,255,0.5); text-align:center; padding:2rem;">No articles available yet.</p>';
        return;
    }
    
    // Map categories to icons
    const icons = { 'phishing': '🎣', 'otp': '🔢', 'job': '💼', 'whatsapp': '📱' };
    
    grid.innerHTML = articles.map(a => `
        <div class="learn-card" onclick="openPremiumArticle(${a.article_id})">
            <div class="learn-icon">${icons[a.category] || '📖'}</div>
            <h3>${escapeHtml(a.title)}</h3>
            <p style="color: rgba(0, 255, 136, 0.8); font-size: 0.85rem; margin-top: 5px;">⭐ Premium Article</p>
            <span class="learn-arrow">→</span>
        </div>
    `).join('');
}

function openPremiumArticle(id) {
    const article = loadedArticles.find(a => a.article_id === id);
    if (!article) return;
    
    const modal = document.getElementById('contentModal');
    const modalContent = document.getElementById('modalContent');
    const progressBar = document.getElementById('readingProgressBar');
    
    // Reset progress
    if(progressBar) progressBar.style.width = '0%';
    
    // Format Date
    const dateStr = new Date(article.created_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
    
    let videoHtml = '';
    if (article.video_url) {
        videoHtml = `
            <div style="margin: 20px 0; position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                <iframe 
                    style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: none;"
                    src="${article.video_url}" 
                    frameborder="0" 
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                    allowfullscreen>
                </iframe>
            </div>
            <h3 style="margin-top: 30px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 10px;">Or Read Detailed Description Below</h3>
        `;
    }
    
    modalContent.innerHTML = `
        <h1 class="article-title-premium">${escapeHtml(article.title)}</h1>
        <div class="article-meta">
            <span>📅 ${dateStr}</span>
            <span>🏷️ ${escapeHtml(article.category).toUpperCase()}</span>
            <span>⏱️ ${Math.max(1, Math.ceil(article.content.length / 800))} min read</span>
        </div>
        ${videoHtml}
        <div class="article-body" style="margin-top: 20px;">
            ${article.content}
        </div>
        <div class="article-footer" style="margin-top: 40px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px;">
            <button class="btn-primary" onclick="closeModal()">Finish Reading</button>
            <button class="btn-secondary" onclick="window.location.href='detector.html'">Try Scam Detector</button>
        </div>
    `;
    
    modal.style.display = 'block';
    // Small delay to trigger CSS transition
    setTimeout(() => {
        modal.classList.add('show');
    }, 10);
    
    document.body.style.overflow = 'hidden';
}

function updateReadingProgress() {
    const content = document.getElementById('modalContent');
    const progressBar = document.getElementById('readingProgressBar');
    if (!content || !progressBar) return;
    
    const scrollableHeight = content.scrollHeight - content.clientHeight;
    if (scrollableHeight > 0) {
        const scrolled = (content.scrollTop / scrollableHeight) * 100;
        progressBar.style.width = scrolled + '%';
    } else {
        progressBar.style.width = '100%';
    }
}

// Keep existing video functionality
const videos = {
    scam: { title: "How to Spot a Scam", url: "https://www.youtube.com/embed/dQw4w9WgXcQ" },
    data: { title: "Protecting Your Data", url: "https://www.youtube.com/embed/dQw4w9WgXcQ" },
    tips: { title: "Cyber Safety Tips", url: "https://www.youtube.com/embed/dQw4w9WgXcQ" }
};

function showVideo(videoId) {
    const video = videos[videoId];
    const modal = document.getElementById('contentModal');
    const modalContent = document.getElementById('modalContent');
    
    modalContent.innerHTML = `
        <h1 class="article-title-premium" style="margin-bottom: 20px;">${video.title}</h1>
        <div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
            <iframe 
                style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: none;"
                src="${video.url}" 
                frameborder="0" 
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                allowfullscreen>
            </iframe>
        </div>
        <div class="article-footer" style="margin-top: 30px;">
            <button class="btn-primary" onclick="closeModal()">Close Video</button>
        </div>
    `;
    
    modal.style.display = 'block';
    setTimeout(() => modal.classList.add('show'), 10);
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    const modal = document.getElementById('contentModal');
    modal.classList.remove('show');
    
    // Wait for animation to finish before hiding and clearing
    setTimeout(() => {
        modal.style.display = 'none';
        document.getElementById('modalContent').innerHTML = '';
        document.body.style.overflow = 'auto';
    }, 400); // Matches the 0.4s CSS transition
}

window.onclick = function(event) {
    const modal = document.getElementById('contentModal');
    if (event.target == modal) {
        closeModal();
    }
};

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeModal();
    }
});

function escapeHtml(unsafe) {
    return (unsafe||'').toString()
         .replace(/&/g, "&amp;")
         .replace(/</g, "&lt;")
         .replace(/>/g, "&gt;")
         .replace(/"/g, "&quot;")
         .replace(/'/g, "&#039;");
}
