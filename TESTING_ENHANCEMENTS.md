# Testing the Scam Detector Enhancements

## Quick Test Guide for Competition Judges

### Prerequisites
1. Ensure database is set up and running
2. Web server is running (Apache/Nginx with PHP)
3. Backend API is accessible

---

## Test 1: Threshold Adjustment (Risk > 50 = Scam)

### Test Cases

#### Test Case 1.1: Low Risk (Should be Safe)
**Message:** "Hello, how are you today?"

**Expected Result:**
- Risk Score: ~0-20
- Safety Score: 80-100%
- Status: **Safe** ✅

#### Test Case 1.2: Medium Risk (Should be Scam - NEW!)
**Message:** "URGENT! Please call me immediately regarding your account."

**Expected Result:**
- Risk Score: ~51-60
- Safety Score: 40-49%
- Status: **Scam** ⚠️ (Previously would have been "Suspicious")

#### Test Case 1.3: High Risk (Should be Scam)
**Message:** "URGENT! Your bank account will be blocked. Click http://fake-bank.com and enter your password NOW!"

**Expected Result:**
- Risk Score: ~80-95
- Safety Score: 5-20%
- Status: **Scam** ⚠️

### How to Test
```bash
# Using curl
curl -X POST http://localhost/backend/api/scam.php \
  -H "Content-Type: application/json" \
  -d '{"message": "YOUR_TEST_MESSAGE_HERE"}'
```

Or use the frontend detector at: `http://localhost/frontend/detector.html`

---

## Test 2: Dynamic AI-Like Suggestions

### Test Cases

#### Test Case 2.1: URL + OTP Detection
**Message:** "URGENT! Click http://fake-bank.com and enter your OTP code immediately!"

**Expected Dynamic Suggestions:**
- ✅ "🔗 The link 'http://fake-bank.com' appears suspicious..."
- ✅ "🔐 Never share OTP codes. Legitimate companies will NEVER ask for your OTP."
- ✅ "⚡ This message combines urgency tactics with financial requests..."

#### Test Case 2.2: Phone Number + Prize Scam
**Message:** "Congratulations! You won $1,000,000. Call +1-555-0123 to claim your prize!"

**Expected Dynamic Suggestions:**
- ✅ "📞 The phone number '+1-555-0123' is requesting contact..."
- ✅ "🎰 'You've won' messages are classic scam tactics..."
- ✅ "💰 Financial scam indicators present..."

#### Test Case 2.3: Government Impersonation
**Message:** "This is the police. You have unpaid taxes. Send payment immediately or face arrest."

**Expected Dynamic Suggestions:**
- ✅ "👮 Government agencies don't threaten via text..."
- ✅ "⚠️ Threatening language detected..."
- ✅ "⏰ Multiple urgency indicators detected..."

#### Test Case 2.4: Banking Details Request
**Message:** "Your account is locked. Please provide your bank account number and CVV to unlock."

**Expected Dynamic Suggestions:**
- ✅ "🏦 Never share banking details via message..."
- ✅ "🔒 Never share your password or PIN..."

### Verification Checklist
- [ ] Suggestions mention **specific** URLs found
- [ ] Suggestions mention **specific** phone numbers found
- [ ] Suggestions mention **specific** email addresses found
- [ ] Suggestions detect OTP/verification code requests
- [ ] Suggestions detect password/PIN requests
- [ ] Suggestions detect bank account/card requests
- [ ] Suggestions detect prize/lottery scams
- [ ] Suggestions detect government impersonation
- [ ] Suggestions use emoji indicators (🔗, 📞, 🔐, etc.)
- [ ] Suggestions are context-aware and actionable

---

## Test 3: Blockchain Integration

### Test Cases

#### Test Case 3.1: First Detection (New Scam)
**Message:** "URGENT! Send money now or account will be blocked!"

**Step 1:** Analyze the message
```bash
curl -X POST http://localhost/backend/api/scam.php \
  -H "Content-Type: application/json" \
  -d '{"message": "URGENT! Send money now or account will be blocked!"}'
```

**Expected Result:**
- Risk Score: > 70 (triggers blockchain storage)
- Blockchain Verification:
  - `verified`: true
  - `verificationCount`: 1
  - `transactionHash`: "0x..." (66 characters)
  - `message`: "⚠️ This scam has been verified 1 times on blockchain"

#### Test Case 3.2: Repeated Detection (Same Scam)
**Step 2:** Analyze the **same** message again

**Expected Result:**
- Blockchain Verification:
  - `verified`: true
  - `verificationCount`: 2 (incremented!)
  - `transactionHash`: Same as before
  - `message`: "⚠️ This scam has been verified 2 times on blockchain"

#### Test Case 3.3: Low-Risk Message (No Blockchain)
**Message:** "Hello, how are you?"

**Expected Result:**
- Risk Score: < 70 (does NOT trigger blockchain storage)
- Blockchain Verification:
  - `verified`: false
  - `verificationCount`: 0
  - `message`: "Not found on blockchain"

### Verification Checklist
- [ ] High-risk scams (score > 70) are stored on blockchain
- [ ] Transaction hash is generated (format: 0x + 64 hex chars)
- [ ] Verification count starts at 1
- [ ] Repeated detections increment verification count
- [ ] Low-risk messages are NOT stored on blockchain
- [ ] Blockchain status is included in API response
- [ ] Verification message is user-friendly

---

## Test 4: Complete Integration Test

### Comprehensive Test Message
```
URGENT ALERT! Your account has been compromised. 
Click http://phishing-site.com and enter your password, 
OTP, and bank account details NOW or your account will 
be permanently blocked! Call +1-800-SCAM immediately!
```

### Expected Complete Response

```json
{
  "success": true,
  "riskScore": 85,
  "safetyScore": 15,
  "confidence": 92,
  "status": "Scam",
  "severity": "critical",
  "threatCategories": ["phishing", "urgency", "financial", "social_engineering"],
  "blockchainVerification": {
    "verified": true,
    "verificationCount": 1,
    "transactionHash": "0x1234567890abcdef...",
    "message": "⚠️ This scam has been verified 1 times on blockchain"
  },
  "dynamicSuggestions": [
    "🔗 The link 'http://phishing-site.com' appears suspicious. Verify the domain 'phishing-site.com' before clicking.",
    "📞 The phone number '+1-800-SCAM' is requesting contact. Verify through official channels first.",
    "🔐 Never share OTP codes. Legitimate companies will NEVER ask for your OTP.",
    "🔒 Never share your password or PIN. No legitimate service will ask for these via message.",
    "🏦 Never share banking details via message. Contact your bank directly through official channels.",
    "⚡ This message combines urgency tactics with financial requests - a common scam pattern. Take time to verify independently.",
    "⏰ Multiple urgency indicators detected. Scammers use pressure tactics to prevent you from thinking clearly.",
    "🛡️ Recommended action: Block this sender and report to authorities immediately.",
    "🚫 Do NOT respond, click links, or share any information.",
    "🎣 Phishing detected: Hover over links to see actual destination before clicking.",
    "💰 Financial scam indicators present. Never send money to unverified contacts.",
    "🧠 Social engineering tactics detected. Take time to think rationally before acting."
  ],
  "analysisTime": "245ms"
}
```

### Verification Checklist
- [ ] Risk score > 50 results in "Scam" status
- [ ] Safety score = 100 - risk score
- [ ] Multiple threat categories identified
- [ ] Blockchain verification present (score > 70)
- [ ] Dynamic suggestions mention specific threats:
  - [ ] Specific URL mentioned
  - [ ] Specific phone number mentioned
  - [ ] OTP warning present
  - [ ] Password warning present
  - [ ] Bank details warning present
  - [ ] Urgency pattern detected
- [ ] Suggestions use emoji indicators
- [ ] Analysis time is reasonable (<500ms)

---

## Manual Testing via Frontend

### Using the Detector Page

1. **Open the detector:**
   ```
   http://localhost/frontend/detector.html
   ```

2. **Test each message type:**
   - Copy test messages from above
   - Paste into the detector
   - Click "Analyze Message"
   - Verify results match expectations

3. **Check for:**
   - Status badge (Safe/Scam)
   - Risk score and safety score
   - Blockchain verification badge
   - Dynamic suggestions list
   - Threat categories
   - Analysis time

---

## Database Verification

### Check Blockchain Registry

```sql
-- View all scams on blockchain
SELECT 
    message_hash,
    risk_score,
    verification_count,
    transaction_hash,
    first_detected_at,
    last_verified_at
FROM blockchain_scam_registry
ORDER BY verification_count DESC;

-- Get blockchain statistics
SELECT 
    COUNT(*) as total_scams,
    SUM(verification_count) as total_verifications,
    AVG(verification_count) as avg_verifications,
    MAX(verification_count) as max_verifications
FROM blockchain_scam_registry;
```

### Check Detection Logs

```sql
-- View recent detections with blockchain data
SELECT 
    detection_id,
    message_preview,
    risk_score,
    status,
    blockchain_verified,
    verification_count,
    blockchain_tx_hash,
    created_at
FROM scam_detections
ORDER BY created_at DESC
LIMIT 10;
```

---

## Performance Testing

### Expected Performance Metrics

- **Analysis Time:** < 500ms
- **Blockchain Lookup:** < 50ms
- **Total Response Time:** < 600ms

### Load Testing (Optional)

```bash
# Test 100 requests
for i in {1..100}; do
  curl -X POST http://localhost/backend/api/scam.php \
    -H "Content-Type: application/json" \
    -d '{"message": "Test message '$i'"}' &
done
wait
```

---

## Success Criteria Summary

### ✅ Enhancement 1: Threshold Adjustment
- [ ] Risk score 0-50 = Safe
- [ ] Risk score 51-100 = Scam
- [ ] No "Suspicious" category
- [ ] Safety score calculated correctly

### ✅ Enhancement 2: Dynamic Suggestions
- [ ] Suggestions mention specific URLs
- [ ] Suggestions mention specific phone numbers
- [ ] Suggestions mention specific emails
- [ ] OTP detection works
- [ ] Password/PIN detection works
- [ ] Bank details detection works
- [ ] Prize/lottery detection works
- [ ] Government impersonation detection works
- [ ] Urgency + money pattern detection works
- [ ] Emoji indicators present
- [ ] Context-aware and actionable

### ✅ Enhancement 3: Blockchain Integration
- [ ] High-risk scams (>70) stored on blockchain
- [ ] Transaction hash generated
- [ ] Verification count tracked
- [ ] Repeated detections increment count
- [ ] Blockchain status in API response
- [ ] Low-risk messages not stored
- [ ] Database tables created
- [ ] Statistics available

---

## Troubleshooting

### Issue: Blockchain table doesn't exist
**Solution:** Run the migration:
```bash
mysql -u root -p staysafe_hub < database/migrations/add_blockchain_fields.sql
```

### Issue: Dynamic suggestions not showing
**Solution:** Check that ScamDetector.php has been updated with the new generateRecommendations() method

### Issue: Status still showing "Suspicious"
**Solution:** Verify RiskScorer.php getStatus() method has been updated

### Issue: Blockchain verification always false
**Solution:** 
1. Check database connection
2. Verify blockchain_scam_registry table exists
3. Check that risk score > 70 for storage

---

## Quick Test Commands

### Test via curl (All Features)
```bash
# High-risk scam with all features
curl -X POST http://localhost/backend/api/scam.php \
  -H "Content-Type: application/json" \
  -d '{
    "message": "URGENT! Click http://fake-bank.com and enter your OTP code NOW!"
  }' | jq .

# Check specific fields
curl -X POST http://localhost/backend/api/scam.php \
  -H "Content-Type: application/json" \
  -d '{"message": "URGENT! Send money now!"}' | jq '.status, .safetyScore, .blockchainVerification, .dynamicSuggestions'
```

### Test via PHP
```bash
php backend/test_enhanced_detector.php
```

---

## Conclusion

All three enhancements are ready for testing:

1. ✅ **Threshold Adjusted** - More aggressive protection
2. ✅ **Dynamic Suggestions** - AI-like, context-aware advice
3. ✅ **Blockchain Integration** - Immutable verification tracking

**Ready for competition evaluation!** 🏆
