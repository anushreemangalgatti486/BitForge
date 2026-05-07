# AI Chatbot Integration Guide

## Overview

The StaySafe Hub platform now includes an **AI-powered chatbot** using **Google Gemini API** to provide intelligent, context-aware cyber safety assistance to users.

## Features

✅ **Real-time AI Responses** - Powered by Google Gemini Pro  
✅ **Conversation Context** - Maintains chat history for coherent conversations  
✅ **Cyber Safety Focus** - Specialized system prompt for security advice  
✅ **Fallback Responses** - Rule-based responses when API is unavailable  
✅ **Typing Indicator** - Visual feedback while AI generates response  
✅ **Error Handling** - Graceful degradation to fallback responses  
✅ **Rate Limiting Ready** - Prepared for production rate limiting  

---

## Configuration

### 1. API Key Setup

Your Google Gemini API key is already configured in `.env`:

```env
GEMINI_API_KEY=AIzaSyArBGxGOuqH4WKGLWIntin2dYtwBXs2BEM
GEMINI_MODEL=gemini-pro
CHATBOT_MAX_TOKENS=500
CHATBOT_TEMPERATURE=0.7
```

### 2. Configuration Options

| Variable | Description | Default |
|----------|-------------|---------|
| `GEMINI_API_KEY` | Your Google Gemini API key | Required |
| `GEMINI_MODEL` | Model to use (gemini-pro, gemini-pro-vision) | gemini-pro |
| `CHATBOT_MAX_TOKENS` | Maximum response length | 500 |
| `CHATBOT_TEMPERATURE` | Creativity level (0.0-1.0) | 0.7 |

**Temperature Guide:**
- `0.0-0.3`: More focused, deterministic responses
- `0.4-0.7`: Balanced creativity and accuracy (recommended)
- `0.8-1.0`: More creative, varied responses

---

## Files Modified/Created

### Backend Files

1. **`backend/api/chatbot.php`** (NEW)
   - Main API endpoint for chatbot
   - Integrates with Google Gemini API
   - Handles conversation history
   - Provides fallback responses

2. **`.env`** (UPDATED)
   - Added Gemini API configuration

3. **`.env.example`** (UPDATED)
   - Added template for API configuration

### Frontend Files

1. **`frontend/js/chatbot.js`** (UPDATED)
   - Converted to class-based architecture
   - Added AI API integration
   - Implemented typing indicator
   - Added conversation history management
   - Enhanced error handling

2. **`frontend/css/style.css`** (UPDATED)
   - Added typing indicator animation
   - Enhanced chatbot styling

---

## How It Works

### 1. User Flow

```
User types message → Frontend sends to backend → Backend calls Gemini API → AI response returned → Display to user
```

### 2. Conversation Context

The chatbot maintains the last **10 exchanges** (20 messages) for context:

```javascript
conversationHistory = [
  { role: 'user', content: 'What is phishing?' },
  { role: 'assistant', content: 'Phishing is...' },
  { role: 'user', content: 'How do I protect myself?' },
  { role: 'assistant', content: 'Here are some tips...' }
]
```

### 3. System Prompt

The chatbot uses a specialized system prompt to focus on cyber safety:

```
You are a helpful cyber safety assistant for StaySafe Hub. Your role is to:
1. Answer questions about cyber security, scams, phishing, and online safety
2. Provide practical advice on protecting personal information
3. Explain common scam tactics and how to identify them
4. Guide users on what to do if they've been scammed
5. Be friendly, clear, and concise in your responses
6. Always prioritize user safety and security
```

### 4. Fallback System

If the AI API fails, the chatbot automatically falls back to rule-based responses:

- OTP/Password questions → Security advice
- Link/URL questions → Link safety tips
- Scam/Fraud questions → Scam detection guidance
- Phishing questions → Phishing identification tips
- Bank/Account questions → Banking security advice
- Help requests → Feature overview

---

## Testing the Chatbot

### 1. Start Your Server

```bash
# Windows (XAMPP)
cd C:\xampp\htdocs\cyber security
start-server.bat

# Or manually start Apache and MySQL in XAMPP Control Panel
```

### 2. Access the Platform

Navigate to: `http://localhost/cyber%20security/frontend/main.html`

### 3. Open the Chatbot

Click the **"Chat Now"** button or the chatbot icon to open the AI assistant.

### 4. Test Questions

Try these example questions:

**Basic Questions:**
- "What is phishing?"
- "How do I protect my password?"
- "What should I do if I clicked a suspicious link?"

**Scam Detection:**
- "I received a message saying I won a lottery. Is it a scam?"
- "Someone is asking for my OTP. Should I share it?"
- "How can I identify a fake job offer?"

**Recovery Guidance:**
- "I think I've been scammed. What should I do?"
- "I shared my bank details with a scammer. Help!"
- "How do I report a scam?"

**Platform Features:**
- "What can this platform do?"
- "How does the scam detector work?"
- "Can you help me learn about cyber security?"

---

## API Response Format

### Success Response

```json
{
  "success": true,
  "response": "Phishing is a type of cyber attack where scammers...",
  "timestamp": "2024-01-15 10:30:45"
}
```

### Fallback Response

```json
{
  "success": true,
  "response": "🔐 Never share your OTP or password...",
  "fallback": true,
  "error": "API timeout"
}
```

### Error Response

```json
{
  "success": false,
  "message": "Message is required"
}
```

---

## Customization

### 1. Change AI Model

To use a different Gemini model, update `.env`:

```env
GEMINI_MODEL=gemini-1.5-pro
```

Available models:
- `gemini-pro` - Standard text model (recommended)
- `gemini-1.5-pro` - Latest version with improved capabilities
- `gemini-pro-vision` - Supports image inputs

### 2. Adjust Response Length

Increase/decrease token limit in `.env`:

```env
CHATBOT_MAX_TOKENS=800  # Longer responses
CHATBOT_MAX_TOKENS=300  # Shorter responses
```

### 3. Modify System Prompt

Edit the system prompt in `frontend/js/chatbot.js`:

```javascript
this.systemPrompt = `Your custom instructions here...`;
```

### 4. Change Conversation History Length

Modify in `frontend/js/chatbot.js`:

```javascript
this.maxHistoryLength = 20; // Keep last 20 exchanges
```

---

## Security Considerations

### 1. API Key Protection

✅ **DO:**
- Store API key in `.env` file
- Add `.env` to `.gitignore`
- Use environment variables in production
- Rotate keys periodically

❌ **DON'T:**
- Commit API keys to version control
- Expose keys in frontend code
- Share keys publicly
- Use same key across environments

### 2. Rate Limiting

The API endpoint should implement rate limiting in production:

```php
// Add to backend/api/chatbot.php
$rateLimiter = new RateLimiter();
if (!$rateLimiter->check($_SERVER['REMOTE_ADDR'], 20, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many requests']);
    exit();
}
```

### 3. Input Validation

The backend validates all inputs:
- Message length limits
- Content sanitization
- JSON validation
- Type checking

---

## Troubleshooting

### Issue: "API request failed"

**Causes:**
- Invalid API key
- Network connectivity issues
- API quota exceeded

**Solutions:**
1. Verify API key in `.env`
2. Check internet connection
3. Check Google Cloud Console for quota limits
4. Review error logs in browser console

### Issue: "Fallback responses only"

**Causes:**
- API endpoint not accessible
- CORS issues
- Server configuration problems

**Solutions:**
1. Check if Apache is running
2. Verify file path: `backend/api/chatbot.php`
3. Check browser console for CORS errors
4. Ensure `bootstrap.php` is accessible

### Issue: "Typing indicator stuck"

**Causes:**
- API timeout
- JavaScript error
- Network interruption

**Solutions:**
1. Check browser console for errors
2. Refresh the page
3. Verify API endpoint is responding
4. Check network tab in DevTools

### Issue: "No conversation context"

**Causes:**
- History not being sent
- Backend not processing history
- Session storage issues

**Solutions:**
1. Check `conversationHistory` array in console
2. Verify history is sent in API request
3. Clear browser cache and cookies

---

## Performance Optimization

### 1. Response Caching

For common questions, implement caching:

```php
// Add to backend/api/chatbot.php
$cacheKey = md5($userMessage);
$cached = $cache->get($cacheKey);
if ($cached) {
    echo json_encode(['success' => true, 'response' => $cached, 'cached' => true]);
    exit();
}
```

### 2. Async Loading

The chatbot loads asynchronously and doesn't block page load.

### 3. History Trimming

Conversation history is automatically trimmed to last 10 exchanges to reduce API payload size.

---

## Future Enhancements

### Planned Features

1. **Multi-language Support** - Detect user language and respond accordingly
2. **Voice Input** - Speech-to-text for accessibility
3. **Suggested Questions** - Quick action buttons for common queries
4. **Conversation Export** - Save chat history for reference
5. **Sentiment Analysis** - Detect user distress and escalate to human support
6. **Image Analysis** - Upload suspicious images for analysis (using gemini-pro-vision)
7. **Scam Database Integration** - Cross-reference with known scam patterns

### Integration Ideas

- **Scam Detector Integration** - Analyze messages directly from chat
- **Report System Integration** - Submit reports via chatbot
- **Learning Module Integration** - Recommend relevant articles
- **Alert System Integration** - Notify about trending scams

---

## API Usage & Costs

### Google Gemini API Pricing

**Free Tier:**
- 60 requests per minute
- 1,500 requests per day
- 1 million tokens per month

**Paid Tier:**
- Pay-as-you-go pricing
- Higher rate limits
- Priority support

### Monitoring Usage

Check your usage in [Google AI Studio](https://makersuite.google.com/app/apikey):
1. Go to API Keys section
2. View usage statistics
3. Set up billing alerts
4. Monitor quota limits

---

## Support & Resources

### Documentation

- [Google Gemini API Docs](https://ai.google.dev/docs)
- [Gemini API Quickstart](https://ai.google.dev/tutorials/quickstart)
- [API Reference](https://ai.google.dev/api/rest)

### Getting Help

1. Check browser console for errors
2. Review `backend/api/chatbot.php` logs
3. Test API directly using Postman
4. Verify `.env` configuration

### Contact

For issues specific to StaySafe Hub integration, check:
- Project documentation
- Code comments in `chatbot.js` and `chatbot.php`
- Error messages in browser console

---

## Conclusion

Your AI chatbot is now fully integrated and ready to provide intelligent cyber safety assistance! The system is production-ready with proper error handling, fallback responses, and security measures.

**Next Steps:**
1. Test the chatbot with various questions
2. Monitor API usage and costs
3. Customize system prompt for your needs
4. Implement rate limiting for production
5. Consider adding advanced features

Happy chatting! 🤖🔒
