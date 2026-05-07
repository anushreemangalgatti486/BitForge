/**
 * Enhanced Scam Detector — Risk UI
 * Matches the design: score panel + category breakdown + detection reasons
 */

/* ── DOM refs ─────────────────────────────────────────────── */
const messageInput    = document.getElementById('messageInput');
const charCount       = document.getElementById('charCount');
const analyzeBtn      = document.getElementById('analyzeBtn');
const resultsBlock    = document.getElementById('resultsBlock');
const screenshotUpload = document.getElementById('screenshotUpload');
const uploadPreview   = document.getElementById('uploadPreview');
const previewImage    = document.getElementById('previewImage');

/* ── Character counter ────────────────────────────────────── */
messageInput.addEventListener('input', () => {
    charCount.textContent = messageInput.value.length;
});

/* ── Screenshot upload ────────────────────────────────────── */
screenshotUpload.addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (ev) => {
        previewImage.src = ev.target.result;
        uploadPreview.style.display = 'block';
    };
    reader.readAsDataURL(file);
});

function removeUpload() {
    screenshotUpload.value = '';
    uploadPreview.style.display = 'none';
    previewImage.src = '';
}

/* ── Analyze button ───────────────────────────────────────── */
analyzeBtn.addEventListener('click', async () => {
    const message = messageInput.value.trim();
    if (!message) {
        alert('Please enter a message to analyze');
        return;
    }

    analyzeBtn.disabled = true;
    analyzeBtn.innerHTML = '<span class="btn-icon">⏳</span> Analyzing…';

    try {
        const result = await analyzeMessage(message);
        displayResults(result);
    } catch (err) {
        console.error(err);
        alert('Analysis failed. Please try again.');
    } finally {
        analyzeBtn.disabled = false;
        analyzeBtn.innerHTML = '<span class="btn-icon">🔍</span> Analyze Message';
    }
});

/* ── Core analysis (client-side engine) ───────────────────── */
function analyzeMessage(message) {
    return new Promise((resolve) => {
        setTimeout(() => {
            const lower = message.toLowerCase();

            /* keyword lists */
            const urgencyWords  = ['urgent','immediately','act now','limited time','expires','hurry','last chance','today only','asap','right now','don\'t miss','final notice','deadline'];
            const moneyWords    = ['prize','winner','claim','payment','refund','bank account','credit card','verify account','suspended account','lottery','inheritance','million','thousand','wire transfer','bitcoin','cryptocurrency','won','congratulations','cash','reward','bonus'];
            const threatWords   = ['suspended','blocked','locked','unauthorized','security alert','verify now','confirm now','account closed','legal action','arrest','police','fraud','investigation','penalty'];
            const requestWords  = ['click here','click link','download','install','update now','verify','confirm','provide','send','share your','enter your','submit'];

            const urls   = message.match(/https?:\/\/[^\s]+/gi) || [];
            const phones = message.match(/(\+?\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/g) || [];

            let score = 0;
            const reasons    = [];
            const keywords   = [];
            const suggestions = [];

            /* ── category scores (for breakdown bars) ── */
            let urgencyPts = 0, moneyPts = 0, threatPts = 0, phishingPts = 0;

            urgencyWords.forEach(w => {
                if (lower.includes(w)) {
                    urgencyPts += 15; score += 15;
                    keywords.push(w);
                }
            });

            moneyWords.forEach(w => {
                if (lower.includes(w)) {
                    moneyPts += 20; score += 20;
                    keywords.push(w);
                }
            });

            threatWords.forEach(w => {
                if (lower.includes(w)) {
                    threatPts += 25; score += 25;
                    keywords.push(w);
                }
            });

            requestWords.forEach(w => {
                if (lower.includes(w)) {
                    score += 10;
                    keywords.push(w);
                }
            });

            if (urls.length > 0) {
                phishingPts += 25 * urls.length;
                score += 25 * urls.length;
                suggestions.push({ icon: '🚫', text: 'Do NOT click on any links. They may lead to fake websites designed to steal your information.' });
            }

            if (phones.length > 0) {
                score += 15 * phones.length;
            }

            if (lower.includes('otp') || lower.includes('password') || lower.includes('pin')) {
                score += 50;
                suggestions.push({ icon: '🔐', text: 'NEVER share your OTP, password, or PIN with anyone. No legitimate bank or company will ever ask for these.' });
            }

            const capsRatio = (message.match(/[A-Z]/g) || []).length / Math.max(message.length, 1);
            if (capsRatio > 0.3 && message.length > 20) score += 15;

            const exclamations = (message.match(/!/g) || []).length;
            if (exclamations > 3) score += 10;

            score = Math.min(score, 100);

            /* ── build reasons list ── */
            if (urgencyPts > 0)  reasons.push({ icon: '⚡', color: 'yellow', text: 'Creates artificial urgency — pressures you to act without thinking' });
            if (moneyPts > 0)    reasons.push({ icon: '💰', color: 'orange', text: 'Contains money-related bait (prize, claim, won)' });
            if (threatPts > 0)   reasons.push({ icon: '🚨', color: 'red',    text: 'Uses threatening language to create fear' });
            if (urls.length > 0) reasons.push({ icon: '🔗', color: 'red',    text: `Contains ${urls.length} suspicious link${urls.length > 1 ? 's' : ''}` });
            if (phones.length > 0) reasons.push({ icon: '📞', color: 'yellow', text: `Contains ${phones.length} phone number${phones.length > 1 ? 's' : ''}` });
            if (lower.includes('otp') || lower.includes('password') || lower.includes('pin'))
                reasons.push({ icon: '🔴', color: 'red', text: 'CRITICAL: Asks for OTP / Password — NEVER share these!' });
            if (capsRatio > 0.3 && message.length > 20)
                reasons.push({ icon: '📢', color: 'yellow', text: `Excessive capitalization (${Math.round(capsRatio * 100)}%)` });
            if (exclamations > 3)
                reasons.push({ icon: '❗', color: 'yellow', text: `Excessive exclamation marks (${exclamations} found)` });

            if (reasons.length === 0) {
                reasons.push({ icon: '✅', color: 'green', text: 'No significant scam indicators detected' });
                reasons.push({ icon: '💡', color: 'green', text: 'Message appears to be legitimate' });
            }

            /* ── suggestions ── */
            if (score > 50) {
                suggestions.push({ icon: '🚨', text: 'HIGH RISK: Do NOT share any information, click any link, or call any number mentioned.' });
                suggestions.push({ icon: '🔍', text: 'Verify the sender\'s identity through official channels before taking any action.' });
                suggestions.push({ icon: '📞', text: 'If this claims to be from your bank, call them directly using the number on their official website.' });
                suggestions.push({ icon: '📝', text: 'Report this message to help protect others from falling victim to this scam.' });
            } else {
                suggestions.push({ icon: '✅', text: 'This message appears safe, but always verify important requests through official channels.' });
            }

            /* ── highlight keywords in message ── */
            let highlighted = message;
            [...new Set(keywords)].forEach(kw => {
                const re = new RegExp(`(${kw.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
                if (urgencyWords.includes(kw.toLowerCase()))
                    highlighted = highlighted.replace(re, '<span class="highlight-urgent">$1</span>');
                else if (moneyWords.includes(kw.toLowerCase()))
                    highlighted = highlighted.replace(re, '<span class="highlight-money">$1</span>');
                else
                    highlighted = highlighted.replace(re, '<span class="highlight-threat">$1</span>');
            });
            urls.forEach(u => {
                highlighted = highlighted.replace(u, `<span class="highlight-link">${u}</span>`);
            });
            highlighted = highlighted.replace(/(otp|password|pin)/gi, '<span class="highlight-otp">$1</span>');

            /* ── category breakdown data ── */
            const categories = [];
            if (urgencyPts > 0) categories.push({ label: 'Urgency',   pts: Math.min(urgencyPts, 100),  color: 'yellow' });
            if (moneyPts > 0)   categories.push({ label: 'Money Bait', pts: Math.min(moneyPts, 100),   color: 'orange' });
            if (threatPts > 0)  categories.push({ label: 'Threat',    pts: Math.min(threatPts, 100),   color: 'red'    });
            if (phishingPts > 0) categories.push({ label: 'Phishing', pts: Math.min(phishingPts, 100), color: 'red'    });

            resolve({
                riskScore: score,
                status: score > 50 ? 'HIGH RISK — SCAM' : 'SAFE',
                colorIndicator: score > 50 ? 'scam' : 'safe',
                highlightedText: highlighted,
                reasons,
                flaggedUrls: urls,
                flaggedKeywords: [...new Set(keywords)],
                suggestions,
                categories,
            });
        }, 1200);
    });
}

/* ── Display results ──────────────────────────────────────── */
function displayResults(r) {
    const isRisk = r.riskScore > 50;

    /* ① Score panel */
    const panel = document.getElementById('scorePanelWrap');
    panel.className = 'score-panel ' + (isRisk ? 'score-panel--risk' : 'score-panel--safe');

    /* animate big number */
    animateValue(document.getElementById('scoreBigNumber'), 0, r.riskScore, 1200);

    document.getElementById('scoreLabel').textContent = isRisk ? 'HIGH RISK — SCAM' : 'SAFE';
    document.getElementById('scoreLabel').className   = 'score-label-text ' + (isRisk ? 'label--risk' : 'label--safe');
    document.getElementById('scoreDesc').textContent  = isRisk
        ? 'This message shows strong scam indicators. Do NOT share any information, click any link, or call any number mentioned.'
        : 'No significant scam indicators detected. Always stay cautious.';

    /* animate bar */
    const fill = document.getElementById('scoreBarFill');
    fill.style.width = '0%';
    fill.className = 'score-bar-fill ' + (isRisk ? 'bar--risk' : 'bar--safe');
    setTimeout(() => { fill.style.width = r.riskScore + '%'; }, 100);

    document.getElementById('scoreBarMid').textContent = `RISK SCORE: ${r.riskScore}/100`;

    /* ② Category breakdown */
    const grid = document.getElementById('categoryGrid');
    if (r.categories.length > 0) {
        grid.innerHTML = r.categories.map(c => `
            <div class="cat-item">
                <div class="cat-header">
                    <span class="cat-label">${c.label}</span>
                    <span class="cat-pts cat-pts--${c.color}">${c.pts}pts</span>
                </div>
                <div class="cat-bar-track">
                    <div class="cat-bar-fill cat-bar--${c.color}" style="width:${Math.min(c.pts, 100)}%"></div>
                </div>
            </div>
        `).join('');
        document.getElementById('indicatorsCard').style.display = 'block';
    } else {
        document.getElementById('indicatorsCard').style.display = 'none';
    }

    /* ③ Detection reasons */
    document.getElementById('reasonsList').innerHTML = r.reasons.map(re => `
        <div class="reason-item reason--${re.color}">
            <span class="reason-icon">${re.icon}</span>
            <span class="reason-text">${re.text}</span>
        </div>
    `).join('');

    /* ④ Highlighted message */
    document.getElementById('highlightedText').innerHTML = r.highlightedText;

    /* ⑤ Suggestions */
    document.getElementById('suggestionsList').innerHTML = r.suggestions.map(s => `
        <div class="suggestion-item">
            <span class="suggestion-icon">${s.icon}</span>
            <span class="suggestion-text">${s.text}</span>
        </div>
    `).join('');

    /* ⑥ Flagged items */
    document.getElementById('urlsList').innerHTML = r.flaggedUrls.length
        ? r.flaggedUrls.map(u => `<li>${u}</li>`).join('')
        : '<li class="empty">None detected</li>';

    document.getElementById('keywordsList').innerHTML = r.flaggedKeywords.length
        ? r.flaggedKeywords.map(k => `<li>${k}</li>`).join('')
        : '<li class="empty">None detected</li>';

    /* show & scroll */
    resultsBlock.style.display = 'block';
    resultsBlock.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/* ── Helpers ──────────────────────────────────────────────── */
function animateValue(el, from, to, duration) {
    let start = null;
    const step = (ts) => {
        if (!start) start = ts;
        const p = Math.min((ts - start) / duration, 1);
        el.textContent = Math.floor(p * (to - from) + from);
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
}

function loadExample(element) {
    const example = element.querySelector('p').getAttribute('data-example');
    messageInput.value = example;
    charCount.textContent = example.length;
    messageInput.scrollIntoView({ behavior: 'smooth' });
    messageInput.focus();
}

function reportMessage() {
    const msg = messageInput.value.trim();
    if (msg) {
        localStorage.setItem('reportMessage', msg);
        window.location.href = 'report.html';
    }
}

function openChatbot() {
    const w = document.getElementById('chatbotWidget');
    if (w) w.classList.add('active');
    else alert('Chatbot feature coming soon!');
}
