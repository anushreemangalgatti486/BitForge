// Pages that shouldn't have a back button
const hiddenPages = ['index.html', 'login.html', 'register.html', 'admin.html', 'welcome.html'];

// Get current filename
let currentPath = window.location.pathname.split('/').pop() || 'index.html';

// Don't show back button on root/auth pages
if (!hiddenPages.includes(currentPath)) {
    // Create the button
    const backBtn = document.createElement('a');
    backBtn.href = 'javascript:history.back()';
    backBtn.className = 'floating-back-btn';
    backBtn.title = 'Go Back';
    
    // SVG Arrow Icon
    backBtn.innerHTML = `
        <svg viewBox="0 0 24 24">
            <path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/>
        </svg>
    `;
    
    // Inject into body
    document.body.appendChild(backBtn);
}
