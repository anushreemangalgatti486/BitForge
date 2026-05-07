# 🤖 AI Chatbot - Quick Start Guide

## ✅ What's Been Added

Your StaySafe Hub now has a **fully functional AI-powered chatbot** using Google Gemini API!

### New Files Created:
1. ✅ `backend/api/chatbot.php` - AI API endpoint
2. ✅ `test-chatbot-api.html` - API testing tool
3. ✅ `AI_CHATBOT_SETUP.md` - Complete documentation
4. ✅ `CHATBOT_QUICK_START.md` - This guide

### Files Updated:
1. ✅ `frontend/js/chatbot.js` - Enhanced with AI integration
2. ✅ `frontend/css/style.css` - Added typing indicator animation
3. ✅ `.env` - Added Gemini API configuration
4. ✅ `.env.example` - Added API key template

---

## 🚀 Quick Test (3 Steps)

### Step 1: Start Your Server
```bash
# Make sure Apache is running in XAMPP Control Panel
```

### Step 2: Test the API
Open in browser:
```
http://localhost/cyber%20security/test-chatbot-api.html
```

Click **"Test Connection"** to verify the API is working.

### Step 3: Try the Chatbot
Open the main platform:
```
http://localhost/cyber%20security/frontend/main.html
```

Click **"Chat Now"** and ask a question like:
- "What is phishing?"
- "Should I share my OTP?"
- "I clicked a suspicious link. Help!"

---

## 🎯 Key Features

### 1. AI-Powered Responses
- Uses Google Gemini Pro model
- Context-aware conversations
- Specialized in cyber safety

### 2. Smart Fallback
- If AI fails, uses rule-based responses
- No downtime for users
- Seamless experience

### 3. Conversation Memory
- Remembers last 10 exchanges
- Maintains context
- Natural conversations

### 4. Visual Feedback
- Typing indicator while AI thinks
- Smooth animations
- Professional UI

---

## 🔧 Configuration

Your API key is already set in `.env`:
```env
GEMINI_API_KEY=AIzaSyArBGxGOuqH4WKGLWIntin2dYtwBXs2BEM
```

### Adjust AI Behavior:

**More Creative Responses:**
```env
CHATBOT_TEMPERATURE=0.9
```

**More Focused Responses:**
```env
CHATBOT_TEMPERATURE=0.3
```

**Longer Responses:**
```env
CHATBOT_MAX_TOKENS=800
```

**Shorter Responses:**
```env
CHATBOT_MAX_TOKENS=300
```

---

## 📝 Example Questions to Test

### Basic Cyber Safety:
- "What is phishing?"
- "How do I create a strong password?"
- "What is two-factor authentication?"

### Scam Detection:
- "I received a message saying I won a lottery. Is it a scam?"
- "Someone is asking for my bank details. What should I do?"
- "How can I identify a fake job offer?"

### Emergency Help:
- "I think I've been scammed. What should I do?"
- "I clicked a suspicious link. Help!"
- "I shared my OTP with someone. What now?"

### Platform Features:
- "What can this platform do?"
- "How does the scam detector work?"
- "Can you help me learn about cyber security?"

---

## 🐛 Troubleshooting

### Problem: "Connection failed"
**Solution:**
1. Check if Apache is running in XAMPP
2. Verify file exists: `backend/api/chatbot.php`
3. Check browser console (F12) for errors

### Problem: "Only getting fallback responses"
**Solution:**
1. Check your internet connection
2. Verify API key in `.env`
3. Check Google Cloud Console for quota limits
4. Look for errors in browser console

### Problem: "Typing indicator stuck"
**Solution:**
1. Refresh the page
2. Check browser console for JavaScript errors
3. Verify API endpoint is responding

### Problem: "No response at all"
**Solution:**
1. Open browser console (F12)
2. Check for CORS errors
3. Verify `bootstrap.php` exists in backend folder
4. Check Apache error logs

---

## 📊 API Usage Limits

### Free Tier (Current):
- ✅ 60 requests per minute
- ✅ 1,500 requests per day
- ✅ 1 million tokens per month

**This is more than enough for testing and small deployments!**

### Monitor Usage:
Visit: https://makersuite.google.com/app/apikey

---

## 🎨 Customization

### Change System Prompt
Edit `frontend/js/chatbot.js` line 8:
```javascript
this.systemPrompt = `Your custom instructions here...`;
```

### Change Conversation History Length
Edit `frontend/js/chatbot.js` line 5:
```javascript
this.maxHistoryLength = 20; // Keep last 20 exchanges
```

### Change API Endpoint
Edit `frontend/js/chatbot.js` line 4:
```javascript
this.apiEndpoint = '/your/custom/endpoint.php';
```

---

## 🔒 Security Notes

### ✅ Good Practices:
- API key is in `.env` (not in code)
- `.env` is in `.gitignore`
- Backend validates all inputs
- Fallback system for reliability

### ⚠️ For Production:
1. Add rate limiting
2. Implement user authentication
3. Monitor API usage
4. Set up error logging
5. Use HTTPS only

---

## 📚 Full Documentation

For complete details, see: **`AI_CHATBOT_SETUP.md`**

Includes:
- Detailed architecture
- API reference
- Advanced customization
- Performance optimization
- Future enhancements

---

## 🎉 You're All Set!

Your AI chatbot is ready to use! Try it out and see how it helps users with cyber safety questions.

**Next Steps:**
1. ✅ Test the chatbot with various questions
2. ✅ Customize the system prompt if needed
3. ✅ Monitor API usage
4. ✅ Add more features as needed

**Need Help?**
- Check `AI_CHATBOT_SETUP.md` for detailed docs
- Use `test-chatbot-api.html` to debug issues
- Check browser console for errors

---

## 💡 Pro Tips

1. **Test with real scam messages** - The AI is trained to identify threats
2. **Ask follow-up questions** - It remembers conversation context
3. **Use natural language** - No need for specific commands
4. **Check the fallback responses** - They work even without internet
5. **Monitor your API quota** - Free tier is generous but has limits

Happy chatting! 🚀🔒
