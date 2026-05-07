// AI-Powered Chatbot functionality
class AIChatbot {
    constructor() {
        this.conversationHistory = [];
        this.apiEndpoint = '../backend/api/chatbot.php'; // Backend proxy for AI API
        this.isTyping = false;
        this.maxHistoryLength = 10; // Keep last 10 messages for context
        
        this.systemPrompt = `You are a helpful cyber safety assistant for StaySafe Hub. Your role is to:
1. Answer questions about cyber security, scams, phishing, and online safety
2. Provide practical advice on protecting personal information
3. Explain common scam tactics and how to identify them
4. Guide users on what to do if they've been scammed
5. Be friendly, clear, and concise in your responses
6. Always prioritize user safety and security

Keep responses under 150 words and use simple language. If users describe a suspicious message, encourage them to use the Scam Detector tool.`;
    }

    init() {
        this.chatbotWidget = document.getElementById('chatbotWidget');
        this.openChatbot = document.getElementById('openChatbot');
        this.closeChatbot = document.getElementById('closeChatbot');
        this.sendMessage = document.getElementById('sendMessage');
        this.chatbotInput = document.getElementById('chatbotInput');
        this.chatbotMessages = document.getElementById('chatbotMessages');

        this.setupEventListeners();
    }

    setupEventListeners() {
        // Open chatbot
        if (this.openChatbot) {
            this.openChatbot.addEventListener('click', (e) => {
                e.preventDefault();
                this.chatbotWidget.classList.add('active');
            });
        }

        // Close chatbot
        if (this.closeChatbot) {
            this.closeChatbot.addEventListener('click', () => {
                this.chatbotWidget.classList.remove('active');
            });
        }

        // Send message
        if (this.sendMessage && this.chatbotInput) {
            this.sendMessage.addEventListener('click', () => this.sendChatMessage());
            this.chatbotInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.sendChatMessage();
                }
            });
        }
    }

    async sendChatMessage() {
        const message = this.chatbotInput.value.trim();
        if (!message || this.isTyping) return;

        // Add user message
        this.addMessage(message, 'user');
        this.chatbotInput.value = '';
        
        // Add to conversation history
        this.conversationHistory.push({
            role: 'user',
            content: message
        });

        // Show typing indicator
        this.showTypingIndicator();
        this.isTyping = true;

        try {
            // Get AI response
            const response = await this.getAIResponse(message);
            
            // Remove typing indicator
            this.removeTypingIndicator();
            
            // Add bot response
            this.addMessage(response, 'bot');
            
            // Add to conversation history
            this.conversationHistory.push({
                role: 'assistant',
                content: response
            });

            // Trim history if too long
            if (this.conversationHistory.length > this.maxHistoryLength * 2) {
                this.conversationHistory = this.conversationHistory.slice(-this.maxHistoryLength * 2);
            }
        } catch (error) {
            console.error('Chatbot error:', error);
            this.removeTypingIndicator();
            
            // Fallback to rule-based response
            const fallbackResponse = this.getFallbackResponse(message);
            this.addMessage(fallbackResponse, 'bot');
        } finally {
            this.isTyping = false;
        }
    }

    async getAIResponse(message) {
        try {
            const response = await fetch(this.apiEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    message: message,
                    history: this.conversationHistory,
                    systemPrompt: this.systemPrompt
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            
            if (data.success && data.response) {
                return data.response;
            } else {
                throw new Error(data.message || 'Failed to get AI response');
            }
        } catch (error) {
            console.error('AI API error:', error);
            throw error;
        }
    }

    getFallbackResponse(message) {
        const lowerMessage = message.toLowerCase();
        
        if (lowerMessage.includes('otp') || lowerMessage.includes('password')) {
            return '🔐 Never share your OTP or password with anyone. Legitimate companies will never ask for this information via phone, email, or text message.';
        } else if (lowerMessage.includes('link') || lowerMessage.includes('url')) {
            return '🔗 Be cautious with links! Always verify the sender before clicking. Hover over links to see the actual URL. If it looks suspicious, don\'t click it.';
        } else if (lowerMessage.includes('scam') || lowerMessage.includes('fraud')) {
            return '🚨 If you suspect a scam, use our Scam Detector tool to analyze the message. You can also report it to help protect others in the community.';
        } else if (lowerMessage.includes('phishing')) {
            return '🎣 Phishing is when scammers pretend to be legitimate organizations to steal your information. Always verify the sender\'s identity and never click suspicious links.';
        } else if (lowerMessage.includes('bank') || lowerMessage.includes('account')) {
            return '🏦 Banks will never ask for your full password, PIN, or OTP. If you receive such a request, it\'s likely a scam. Contact your bank directly using official channels.';
        } else if (lowerMessage.includes('help') || lowerMessage.includes('what can you')) {
            return '👋 I can help you with cyber safety questions! Ask me about:\n• OTPs and passwords\n• Suspicious links and emails\n• Common scam tactics\n• What to do if you\'ve been scammed\n• Online safety tips';
        } else if (lowerMessage.includes('scammed') || lowerMessage.includes('victim')) {
            return '🆘 If you\'ve been scammed:\n1. Don\'t panic\n2. Contact your bank immediately if money was involved\n3. Change your passwords\n4. Report the scam using our Report feature\n5. Check our Recovery Guide for detailed steps';
        } else {
            return '💡 That\'s a great question! I\'m here to help with cyber safety. You can also:\n• Use our Scam Detector to analyze suspicious messages\n• Check the Learning section for detailed articles\n• Report scams to help the community';
        }
    }

    addMessage(text, type) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `${type}-message`;
        
        // Format the message with line breaks
        const formattedText = text.replace(/\n/g, '<br>');
        messageDiv.innerHTML = `<p>${formattedText}</p>`;
        
        this.chatbotMessages.appendChild(messageDiv);
        this.chatbotMessages.scrollTop = this.chatbotMessages.scrollHeight;
    }

    showTypingIndicator() {
        const typingDiv = document.createElement('div');
        typingDiv.className = 'bot-message typing-indicator';
        typingDiv.id = 'typingIndicator';
        typingDiv.innerHTML = `
            <div class="typing-dots">
                <span></span>
                <span></span>
                <span></span>
            </div>
        `;
        this.chatbotMessages.appendChild(typingDiv);
        this.chatbotMessages.scrollTop = this.chatbotMessages.scrollHeight;
    }

    removeTypingIndicator() {
        const typingIndicator = document.getElementById('typingIndicator');
        if (typingIndicator) {
            typingIndicator.remove();
        }
    }

    clearHistory() {
        this.conversationHistory = [];
        this.chatbotMessages.innerHTML = `
            <div class="bot-message">
                <p>Hello! How can I help you stay safe online today?</p>
            </div>
        `;
    }
}

// Initialize chatbot when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    const chatbot = new AIChatbot();
    chatbot.init();
    
    // Make chatbot globally accessible for debugging
    window.chatbot = chatbot;
});
