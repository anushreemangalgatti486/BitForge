# Design Document: StaySafe Hub Platform

## Overview

StaySafe Hub is a 3D cyber safety education and scam detection platform built with PHP backend and modern frontend technologies. The system provides an engaging, interactive experience for learning about cyber threats, analyzing suspicious messages in real-time, and guiding scam victims through recovery procedures.

### Core Objectives

1. **Education**: Deliver cyber security awareness through interactive 3D interfaces, articles, videos, and quizzes
2. **Detection**: Analyze messages for scam indicators using pattern matching and keyword analysis algorithms
3. **Protection**: Guide users through recovery procedures and provide real-time threat alerts
4. **Accessibility**: Support multi-language interfaces (English, Hindi, Kannada) with responsive design

### Technology Stack

- **Backend**: PHP 7.4+ with MySQL/MariaDB database
- **Frontend**: HTML5, CSS3 (with 3D transforms and animations), JavaScript
- **3D Framework**: Three.js or CSS 3D transforms for visual effects
- **Authentication**: Session-based with bcrypt password hashing
- **File Upload**: Server-side validation with MIME type checking
- **Security**: CSRF tokens, input sanitization, HTTPS enforcement

### Key Features

- Role-based authentication (User/Admin)
- Real-time scam message analysis with risk scoring
- Interactive 3D UI with dark theme and glassmorphism effects
- AI chatbot for cyber safety guidance
- Fraud reporting system with screenshot uploads
- Administrative content management panel
- Multi-language support with session persistence
- Real-time security alerts

## Architecture

### System Architecture

The platform follows a traditional three-tier architecture:

```
┌─────────────────────────────────────────────────────────────┐
│                     Presentation Layer                       │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │   3D UI      │  │  Language    │  │  Responsive  │      │
│  │  Components  │  │  Switcher    │  │   Layout     │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
└─────────────────────────────────────────────────────────────┘
                            ↕
┌─────────────────────────────────────────────────────────────┐
│                     Application Layer                        │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │     Auth     │  │    Scam      │  │   Report     │      │
│  │   Controller │  │   Detector   │  │   Manager    │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │   Content    │  │    Alert     │  │   Chatbot    │      │
│  │   Manager    │  │   Publisher  │  │   Handler    │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
└─────────────────────────────────────────────────────────────┘
                            ↕
┌─────────────────────────────────────────────────────────────┐
│                       Data Layer                             │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │   Database   │  │  File Store  │  │  Translation │      │
│  │   (MySQL)    │  │  (Uploads)   │  │    Files     │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
└─────────────────────────────────────────────────────────────┘
```

### Component Architecture

#### Authentication System
- **AuthController**: Handles registration, login, logout, password reset
- **SessionManager**: Manages user sessions with 30-minute timeout
- **PasswordHasher**: Bcrypt-based password hashing and verification
- **RoleValidator**: Validates user roles (User/Admin) for access control

#### Scam Detection Engine
- **MessageParser**: Tokenizes and parses input messages
- **PatternMatcher**: Identifies URLs, phone numbers, emails using regex
- **KeywordAnalyzer**: Matches against urgency, money, and threat dictionaries
- **RiskScorer**: Aggregates indicator scores to calculate 0-100 risk score
- **HighlightGenerator**: Marks suspicious terms in analyzed text

#### Content Management System
- **ArticleManager**: CRUD operations for educational articles
- **VideoManager**: CRUD operations for video links
- **AlertPublisher**: Creates and broadcasts security alerts
- **ReportManager**: Stores and retrieves fraud reports

#### Frontend Components
- **3DRenderer**: Manages Three.js or CSS 3D visual effects
- **LanguageSwitcher**: Loads and applies translation files
- **AnimationController**: Handles hover, scroll, and transition animations
- **ResponsiveLayout**: Adapts UI for mobile (<768px) and desktop (≥768px)

### Data Flow

#### Scam Detection Flow
```
User Input → MessageParser → PatternMatcher → KeywordAnalyzer
                                                      ↓
User Display ← HighlightGenerator ← RiskScorer ← Aggregator
```

#### Authentication Flow
```
Login Form → AuthController → PasswordHasher → SessionManager
                                                      ↓
                                              Role Check
                                                      ↓
                                    User Dashboard / Admin Panel
```

#### Alert Publishing Flow
```
Admin Panel → AlertPublisher → Database → Real-time Broadcast
                                                      ↓
                                            Active User Dashboards
```

## Components and Interfaces

### Backend Components

#### AuthController

**Responsibilities**: User authentication and authorization

**Public Methods**:
```php
class AuthController {
    public function register(string $username, string $email, 
                           string $password, string $role): bool
    public function login(string $email, string $password, 
                         string $role): ?User
    public function logout(string $sessionId): bool
    public function requestPasswordReset(string $email): bool
    public function resetPassword(string $token, string $newPassword): bool
    public function validateSession(string $sessionId): ?User
}
```

**Dependencies**: PasswordHasher, SessionManager, Database

#### ScamDetector

**Responsibilities**: Analyze messages for scam indicators

**Public Methods**:
```php
class ScamDetector {
    public function analyzeMessage(string $message): AnalysisResult
    private function parseMessage(string $message): array
    private function detectPatterns(array $tokens): array
    private function calculateRiskScore(array $indicators): int
    private function highlightSuspiciousTerms(string $message, 
                                             array $indicators): string
}

class AnalysisResult {
    public int $riskScore;        // 0-100
    public string $status;         // "Safe", "Suspicious", "Scam"
    public string $highlightedText;
    public array $reasons;         // List of detected indicators
    public array $flaggedUrls;
    public array $flaggedKeywords;
}
```

**Dependencies**: KeywordDictionary, PatternMatcher

#### ReportManager

**Responsibilities**: Handle fraud report submissions

**Public Methods**:
```php
class ReportManager {
    public function submitReport(string $name, string $messageContent,
                                string $scamType, ?UploadedFile $screenshot,
                                int $userId): int
    public function getReportsByUser(int $userId): array
    public function getAllReports(): array
    public function validateUpload(UploadedFile $file): bool
}
```

**Dependencies**: Database, FileUploadHandler

#### ContentManager

**Responsibilities**: Manage educational content

**Public Methods**:
```php
class ContentManager {
    public function addArticle(string $title, string $content, 
                              string $category): int
    public function updateArticle(int $id, string $title, 
                                 string $content): bool
    public function addVideo(string $title, string $url, 
                            string $category): int
    public function updateVideo(int $id, string $title, string $url): bool
    public function getArticles(?string $category = null): array
    public function getVideos(?string $category = null): array
}
```

**Dependencies**: Database

#### AlertPublisher

**Responsibilities**: Create and broadcast security alerts

**Public Methods**:
```php
class AlertPublisher {
    public function createAlert(string $title, string $message, 
                               string $threatType): int
    public function updateAlert(int $id, string $title, 
                               string $message): bool
    public function getRecentAlerts(int $limit = 10): array
    public function broadcastToActiveSessions(Alert $alert): void
}
```

**Dependencies**: Database, SessionManager

### Frontend Components

#### LanguageSwitcher

**Responsibilities**: Handle multi-language support

**Interface**:
```javascript
class LanguageSwitcher {
    constructor(defaultLanguage = 'en')
    async loadTranslations(language)
    switchLanguage(language)
    translate(key)
    getCurrentLanguage()
}
```

**Translation File Structure**:
```json
{
  "nav": {
    "home": "Home",
    "learn": "Learn",
    "detect": "Detect Scam",
    "report": "Report"
  },
  "auth": {
    "login": "Login",
    "register": "Register",
    "logout": "Logout"
  },
  "detector": {
    "analyze": "Analyze Message",
    "safe": "Safe",
    "suspicious": "Suspicious",
    "scam": "Scam"
  }
}
```

#### 3DRenderer

**Responsibilities**: Manage 3D visual effects

**Interface**:
```javascript
class ThreeDRenderer {
    constructor(container)
    initScene()
    addFloatingCard(element)
    addGlowEffect(element)
    applyGlassmorphism(element)
    animateOnScroll(element, animation)
    animateOnHover(element, animation)
    render()
}
```

#### ScamDetectorUI

**Responsibilities**: Frontend interface for scam detection

**Interface**:
```javascript
class ScamDetectorUI {
    constructor(apiEndpoint)
    async analyzeMessage(message)
    displayResults(analysisResult)
    highlightSuspiciousTerms(text, indicators)
    showRiskIndicator(score, status)
}
```

### API Endpoints

#### Authentication Endpoints
```
POST /api/auth/register
  Body: { username, email, password, role }
  Response: { success, userId, message }

POST /api/auth/login
  Body: { email, password, role }
  Response: { success, sessionId, redirectUrl }

POST /api/auth/logout
  Body: { sessionId }
  Response: { success }

POST /api/auth/reset-password-request
  Body: { email }
  Response: { success, message }

POST /api/auth/reset-password
  Body: { token, newPassword }
  Response: { success }
```

#### Scam Detection Endpoints
```
POST /api/scam/analyze
  Body: { message }
  Response: { riskScore, status, highlightedText, reasons, 
              flaggedUrls, flaggedKeywords }
```

#### Report Endpoints
```
POST /api/reports/submit
  Body: FormData { name?, messageContent, scamType, screenshot?, userId }
  Response: { success, reportId }

GET /api/reports/user/{userId}
  Response: { reports: [...] }

GET /api/reports/all (Admin only)
  Response: { reports: [...] }
```

#### Content Endpoints
```
GET /api/content/articles?category={category}
  Response: { articles: [...] }

GET /api/content/videos?category={category}
  Response: { videos: [...] }

POST /api/content/articles (Admin only)
  Body: { title, content, category }
  Response: { success, articleId }

PUT /api/content/articles/{id} (Admin only)
  Body: { title, content }
  Response: { success }
```

#### Alert Endpoints
```
GET /api/alerts/recent?limit={limit}
  Response: { alerts: [...] }

POST /api/alerts/create (Admin only)
  Body: { title, message, threatType }
  Response: { success, alertId }

PUT /api/alerts/{id} (Admin only)
  Body: { title, message }
  Response: { success }
```

## Data Models

### Database Schema

#### users Table
```sql
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_role (role)
);
```

#### sessions Table
```sql
CREATE TABLE sessions (
    session_id VARCHAR(64) PRIMARY KEY,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at)
);
```

#### fraud_reports Table
```sql
CREATE TABLE fraud_reports (
    report_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    name VARCHAR(100) NULL,
    message_content TEXT NOT NULL,
    scam_type VARCHAR(50) NOT NULL,
    screenshot_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_scam_type (scam_type),
    INDEX idx_created_at (created_at)
);
```

#### articles Table
```sql
CREATE TABLE articles (
    article_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    category VARCHAR(50) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id),
    INDEX idx_category (category)
);
```

#### videos Table
```sql
CREATE TABLE videos (
    video_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    url VARCHAR(500) NOT NULL,
    category VARCHAR(50) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id),
    INDEX idx_category (category)
);
```

#### security_alerts Table
```sql
CREATE TABLE security_alerts (
    alert_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    threat_type VARCHAR(50) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id),
    INDEX idx_threat_type (threat_type),
    INDEX idx_created_at (created_at)
);
```

#### user_preferences Table
```sql
CREATE TABLE user_preferences (
    preference_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    language VARCHAR(10) DEFAULT 'en',
    notification_enabled BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);
```

### Domain Models

#### User Model
```php
class User {
    public int $userId;
    public string $username;
    public string $email;
    public string $role;  // 'user' or 'admin'
    public DateTime $createdAt;
    public ?DateTime $lastLogin;
}
```

#### FraudReport Model
```php
class FraudReport {
    public int $reportId;
    public int $userId;
    public ?string $name;
    public string $messageContent;
    public string $scamType;
    public ?string $screenshotPath;
    public DateTime $createdAt;
}
```

#### Article Model
```php
class Article {
    public int $articleId;
    public string $title;
    public string $content;
    public string $category;
    public int $createdBy;
    public DateTime $createdAt;
    public DateTime $updatedAt;
}
```

#### Video Model
```php
class Video {
    public int $videoId;
    public string $title;
    public string $url;
    public string $category;
    public int $createdBy;
    public DateTime $createdAt;
    public DateTime $updatedAt;
}
```

#### SecurityAlert Model
```php
class SecurityAlert {
    public int $alertId;
    public string $title;
    public string $message;
    public string $threatType;
    public int $createdBy;
    public DateTime $createdAt;
    public DateTime $updatedAt;
}
```

### Scam Detection Algorithm

#### Risk Scoring Algorithm

The scam detection engine uses a weighted scoring system to calculate risk:

```php
class RiskScorer {
    private const WEIGHTS = [
        'urgency_keywords' => 15,      // Per keyword found
        'money_keywords' => 20,        // Per keyword found
        'suspicious_urls' => 25,       // Per URL found
        'phone_numbers' => 10,         // Per number found
        'excessive_caps' => 15,        // If >30% uppercase
        'excessive_punctuation' => 10, // If >5 exclamation marks
    ];
    
    public function calculateScore(array $indicators): int {
        $score = 0;
        
        // Urgency keywords
        $score += count($indicators['urgency']) * self::WEIGHTS['urgency_keywords'];
        
        // Money-related keywords
        $score += count($indicators['money']) * self::WEIGHTS['money_keywords'];
        
        // Suspicious URLs
        $score += count($indicators['urls']) * self::WEIGHTS['suspicious_urls'];
        
        // Phone numbers
        $score += count($indicators['phones']) * self::WEIGHTS['phone_numbers'];
        
        // Excessive capitalization
        if ($indicators['caps_ratio'] > 0.3) {
            $score += self::WEIGHTS['excessive_caps'];
        }
        
        // Excessive punctuation
        if ($indicators['exclamation_count'] > 5) {
            $score += self::WEIGHTS['excessive_punctuation'];
        }
        
        // Cap at 100
        return min($score, 100);
    }
}
```

#### Keyword Dictionaries

```php
class KeywordDictionary {
    public const URGENCY_KEYWORDS = [
        'urgent', 'immediately', 'act now', 'limited time', 
        'expires', 'hurry', 'last chance', 'today only',
        'don\'t miss', 'act fast', 'right now', 'asap'
    ];
    
    public const MONEY_KEYWORDS = [
        'prize', 'winner', 'claim', 'payment', 'refund',
        'bank account', 'credit card', 'verify account',
        'suspended account', 'confirm identity', 'tax refund',
        'lottery', 'inheritance', 'million', 'thousand',
        'wire transfer', 'bitcoin', 'cryptocurrency'
    ];
    
    public const THREAT_KEYWORDS = [
        'suspended', 'blocked', 'locked', 'unauthorized',
        'security alert', 'verify now', 'confirm now',
        'account closed', 'legal action', 'arrest'
    ];
}
```

#### Pattern Matching

```php
class PatternMatcher {
    private const URL_PATTERN = '/https?:\/\/[^\s]+/i';
    private const PHONE_PATTERN = '/(\+?\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/';
    private const EMAIL_PATTERN = '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/';
    
    public function findUrls(string $text): array {
        preg_match_all(self::URL_PATTERN, $text, $matches);
        return $matches[0] ?? [];
    }
    
    public function findPhoneNumbers(string $text): array {
        preg_match_all(self::PHONE_PATTERN, $text, $matches);
        return $matches[0] ?? [];
    }
    
    public function findEmails(string $text): array {
        preg_match_all(self::EMAIL_PATTERN, $text, $matches);
        return $matches[0] ?? [];
    }
}
```


## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system—essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Password Validation Rules

*For any* string input to the password validator, the validation result SHALL correctly accept passwords with minimum 8 characters, at least one uppercase letter, one lowercase letter, one number, and one special character, and reject all other inputs.

**Validates: Requirements 3.3**

### Property 2: Risk Score Bounds

*For any* message analyzed by the Scam_Detector, the calculated Risk_Score SHALL be within the range [0, 100] inclusive.

**Validates: Requirements 7.2**

### Property 3: Risk Score to Status Mapping

*For any* Risk_Score value, the status mapping SHALL be: "Safe" for scores [0, 30], "Suspicious" for scores [31, 70], and "Scam" for scores [71, 100].

**Validates: Requirements 7.3, 7.4, 7.5**

### Property 4: URL Detection Completeness

*For any* message containing one or more URLs in standard HTTP/HTTPS format, the Scam_Detector SHALL identify and flag all URLs present in the text.

**Validates: Requirements 7.8, 16.2**

### Property 5: Urgency Keyword Detection

*For any* message containing urgency-related keywords from the defined dictionary ("urgent", "immediately", "act now", "limited time", etc.), the Scam_Detector SHALL identify and flag all occurrences regardless of surrounding text or case variations.

**Validates: Requirements 7.9**

### Property 6: Money Keyword Detection

*For any* message containing money-related keywords from the defined dictionary ("prize", "winner", "claim", "payment", "refund", "bank account", etc.), the Scam_Detector SHALL identify and flag all occurrences regardless of surrounding text or case variations.

**Validates: Requirements 7.10**

### Property 7: Phone Number Detection

*For any* message containing phone numbers in standard formats (with or without country codes, various separators), the Scam_Detector SHALL identify and flag all phone numbers present in the text.

**Validates: Requirements 16.3**

### Property 8: Email Address Detection

*For any* message containing email addresses in standard format, the Scam_Detector SHALL identify and flag all email addresses present in the text.

**Validates: Requirements 16.4**

### Property 9: Analysis Result Structure Completeness

*For any* message analyzed by the Scam_Detector, the returned AnalysisResult SHALL contain all required fields: riskScore, status, highlightedText, reasons, flaggedUrls, and flaggedKeywords.

**Validates: Requirements 16.6**

### Property 10: Score Aggregation Monotonicity

*For any* two messages where message B contains all threat indicators from message A plus additional indicators, the Risk_Score for message B SHALL be greater than or equal to the Risk_Score for message A.

**Validates: Requirements 16.7**

### Property 11: File Upload Validation

*For any* uploaded file, the validation SHALL accept files with JPEG, PNG, or GIF format and size ≤ 5MB, and reject all other files.

**Validates: Requirements 9.5**

### Property 12: SQL Injection Sanitization

*For any* user input containing SQL injection patterns (e.g., "'; DROP TABLE", "OR 1=1", "UNION SELECT"), the sanitization function SHALL escape or remove the malicious patterns before database operations.

**Validates: Requirements 15.4**

### Property 13: XSS Sanitization

*For any* user input containing cross-site scripting patterns (e.g., "<script>", "javascript:", "onerror="), the sanitization function SHALL escape or remove the malicious patterns before rendering.

**Validates: Requirements 15.5**

### Property 14: Translation Completeness

*For any* translation key present in the English language file, the same key SHALL exist with a non-empty value in both Hindi and Kannada language files.

**Validates: Requirements 2.6**

## Error Handling

### Authentication Errors

**Invalid Credentials**
- **Trigger**: User provides incorrect email/password combination
- **Response**: Return error message "Invalid email or password" without revealing which field is incorrect (security best practice)
- **HTTP Status**: 401 Unauthorized
- **User Action**: Display error message, allow retry with rate limiting after 5 failed attempts

**Expired Session**
- **Trigger**: User attempts action with session inactive for >30 minutes
- **Response**: Clear session data, redirect to login page
- **HTTP Status**: 401 Unauthorized
- **User Action**: Display "Session expired, please login again" message

**Duplicate Registration**
- **Trigger**: User attempts to register with existing email or username
- **Response**: Return error message "Email/username already exists"
- **HTTP Status**: 409 Conflict
- **User Action**: Display error message, suggest login or password reset

**Weak Password**
- **Trigger**: User provides password not meeting complexity requirements
- **Response**: Return detailed error listing which requirements are not met
- **HTTP Status**: 400 Bad Request
- **User Action**: Display specific requirements not met, allow correction

### Scam Detection Errors

**Empty Message**
- **Trigger**: User submits empty or whitespace-only message
- **Response**: Return error "Please enter a message to analyze"
- **HTTP Status**: 400 Bad Request
- **User Action**: Display error message, prevent submission

**Message Too Long**
- **Trigger**: User submits message exceeding 5000 characters
- **Response**: Return error "Message exceeds maximum length of 5000 characters"
- **HTTP Status**: 400 Bad Request
- **User Action**: Display character count and error, truncate or edit message

**Analysis Timeout**
- **Trigger**: Analysis takes longer than 5 seconds (should not happen with proper implementation)
- **Response**: Return error "Analysis timed out, please try again"
- **HTTP Status**: 504 Gateway Timeout
- **User Action**: Log error for investigation, allow user to retry

### File Upload Errors

**Invalid File Type**
- **Trigger**: User uploads file not in JPEG, PNG, or GIF format
- **Response**: Return error "Invalid file type. Please upload JPEG, PNG, or GIF"
- **HTTP Status**: 400 Bad Request
- **User Action**: Display error message, allow file reselection

**File Too Large**
- **Trigger**: User uploads file exceeding 5MB
- **Response**: Return error "File size exceeds 5MB limit"
- **HTTP Status**: 413 Payload Too Large
- **User Action**: Display error message with file size, suggest compression

**Upload Failed**
- **Trigger**: Server error during file storage
- **Response**: Return error "Upload failed, please try again"
- **HTTP Status**: 500 Internal Server Error
- **User Action**: Log error details, allow retry, notify admin if persistent

**Malicious File Detected**
- **Trigger**: File contains executable code or suspicious content
- **Response**: Return error "File rejected for security reasons"
- **HTTP Status**: 400 Bad Request
- **User Action**: Log security event, block upload, do not reveal detection method

### Database Errors

**Connection Failure**
- **Trigger**: Cannot establish database connection
- **Response**: Display user-friendly error "Service temporarily unavailable"
- **HTTP Status**: 503 Service Unavailable
- **User Action**: Log detailed error, retry with exponential backoff, alert admin

**Query Failure**
- **Trigger**: Database query fails due to constraint violation or syntax error
- **Response**: Display generic error "An error occurred, please try again"
- **HTTP Status**: 500 Internal Server Error
- **User Action**: Log full error details with query (sanitized), allow retry, alert admin

**Transaction Rollback**
- **Trigger**: Multi-step operation fails partway through
- **Response**: Rollback all changes, return error message
- **HTTP Status**: 500 Internal Server Error
- **User Action**: Log transaction details, ensure data consistency, allow retry

### API Errors

**Rate Limiting**
- **Trigger**: User exceeds API request limits (e.g., 100 requests per minute)
- **Response**: Return error "Too many requests, please try again later"
- **HTTP Status**: 429 Too Many Requests
- **User Action**: Include Retry-After header, display countdown to user

**Invalid Request Format**
- **Trigger**: Request body missing required fields or has invalid JSON
- **Response**: Return error with specific field issues
- **HTTP Status**: 400 Bad Request
- **User Action**: Display validation errors, highlight problematic fields

**Unauthorized Access**
- **Trigger**: User attempts to access admin-only endpoint without admin role
- **Response**: Return error "Access denied"
- **HTTP Status**: 403 Forbidden
- **User Action**: Log unauthorized access attempt, do not reveal endpoint details

### Frontend Errors

**Network Failure**
- **Trigger**: Cannot reach backend API
- **Response**: Display "Connection error, please check your internet"
- **User Action**: Implement retry logic, cache user input, allow offline mode where possible

**Translation Loading Failure**
- **Trigger**: Cannot load language file
- **Response**: Fall back to English, log error
- **User Action**: Display notification "Translation unavailable, using English"

**3D Rendering Failure**
- **Trigger**: Browser does not support WebGL or CSS 3D transforms
- **Response**: Fall back to 2D interface
- **User Action**: Display notification "3D effects disabled for compatibility"

## Testing Strategy

### Overview

The testing strategy employs a dual approach combining property-based testing for algorithmic components with example-based testing for integration points and UI behavior.

### Property-Based Testing

**Framework**: PHPUnit with [phpunit-quickcheck](https://github.com/steos/php-quickcheck) or custom generator implementation

**Configuration**: Minimum 100 iterations per property test

**Test Organization**:
```
tests/
  Properties/
    ScamDetectorPropertiesTest.php
    AuthenticationPropertiesTest.php
    ValidationPropertiesTest.php
    SecurityPropertiesTest.php
    TranslationPropertiesTest.php
```

**Property Test Implementation Pattern**:
```php
/**
 * Feature: staysafe-hub-platform, Property 2: Risk Score Bounds
 * For any message analyzed by the Scam_Detector, the calculated 
 * Risk_Score SHALL be within the range [0, 100] inclusive.
 */
public function testRiskScoreAlwaysWithinBounds() {
    $this->forAll(
        Generator::string(),
        function($message) {
            $detector = new ScamDetector();
            $result = $detector->analyzeMessage($message);
            
            $this->assertGreaterThanOrEqual(0, $result->riskScore);
            $this->assertLessThanOrEqual(100, $result->riskScore);
        }
    )->runs(100);
}
```

**Custom Generators**:
- **MessageGenerator**: Generates random messages with varying lengths, character sets, and embedded patterns
- **PasswordGenerator**: Generates strings with controlled character composition for validation testing
- **FileMetadataGenerator**: Generates file metadata with varying formats and sizes
- **SQLInjectionGenerator**: Generates strings with SQL injection patterns
- **XSSPatternGenerator**: Generates strings with XSS attack patterns
- **TranslationKeyGenerator**: Generates translation keys from actual language files

### Unit Testing

**Framework**: PHPUnit

**Coverage Goals**: 
- 80% code coverage for business logic
- 100% coverage for security-critical functions (authentication, sanitization)

**Test Organization**:
```
tests/
  Unit/
    Controllers/
      AuthControllerTest.php
      ScamDetectorTest.php
      ReportManagerTest.php
      ContentManagerTest.php
      AlertPublisherTest.php
    Services/
      PasswordHasherTest.php
      SessionManagerTest.php
      FileUploadHandlerTest.php
    Utils/
      PatternMatcherTest.php
      KeywordAnalyzerTest.php
      RiskScorerTest.php
```

**Example Unit Tests**:
- Specific scam message examples with known risk scores
- Edge cases: empty messages, extremely long messages, special characters
- Authentication flows: successful login, failed login, password reset
- File upload: valid files, invalid formats, oversized files
- Error conditions: database failures, network timeouts

### Integration Testing

**Framework**: PHPUnit with database fixtures

**Test Database**: Separate MySQL instance with test data

**Test Organization**:
```
tests/
  Integration/
    AuthenticationFlowTest.php
    ReportSubmissionFlowTest.php
    ContentManagementFlowTest.php
    AlertBroadcastFlowTest.php
```

**Integration Test Scenarios**:
- End-to-end user registration and login
- Scam report submission with file upload
- Admin content creation and publication
- Alert creation and real-time broadcast
- Session timeout and cleanup
- Database transaction rollback on errors

### Frontend Testing

**Framework**: Jest for JavaScript, Playwright for E2E

**Test Organization**:
```
tests/
  Frontend/
    Unit/
      LanguageSwitcher.test.js
      ScamDetectorUI.test.js
      ThreeDRenderer.test.js
    E2E/
      authentication.spec.js
      scam-detection.spec.js
      report-submission.spec.js
      admin-panel.spec.js
```

**Frontend Test Coverage**:
- Language switching and translation loading
- Scam detector UI interactions
- Form validation and submission
- Responsive layout breakpoints
- Animation triggers and completion
- Accessibility: keyboard navigation, screen reader labels

### Security Testing

**Static Analysis**: 
- PHPStan for type safety
- Psalm for security-focused static analysis
- ESLint with security plugins for JavaScript

**Dynamic Testing**:
- OWASP ZAP for vulnerability scanning
- SQL injection testing with sqlmap
- XSS testing with XSStrike
- CSRF token validation testing
- Session fixation and hijacking tests

**Manual Security Review**:
- Code review for authentication logic
- Review of password hashing implementation
- Review of input sanitization functions
- Review of file upload validation
- Review of session management

### Performance Testing

**Tools**: Apache JMeter, Lighthouse

**Performance Benchmarks**:
- Page load time: < 2 seconds (Requirement 17.1)
- Scam analysis response: < 1 second (Requirement 17.2)
- Animation completion: < 500ms (Requirement 17.3)
- API endpoint response: < 500ms for 95th percentile
- Database query time: < 100ms for 95th percentile

**Load Testing Scenarios**:
- 100 concurrent users analyzing messages
- 50 concurrent users submitting reports
- Admin publishing alert to 1000 active sessions
- Database connection pool under load

### Accessibility Testing

**Automated Tools**:
- axe-core for WCAG compliance
- Lighthouse accessibility audit
- WAVE browser extension

**Manual Testing**:
- Screen reader testing (NVDA, JAWS)
- Keyboard-only navigation
- Color contrast verification
- Focus indicator visibility
- ARIA label correctness

### Test Data Management

**Fixtures**:
- Sample user accounts (user and admin roles)
- Sample scam messages with known risk scores
- Sample legitimate messages
- Sample articles and videos
- Sample security alerts

**Test Data Generation**:
- Faker library for realistic test data
- Custom generators for domain-specific data
- Seed data scripts for consistent test environments

### Continuous Integration

**CI Pipeline**:
1. Run static analysis (PHPStan, Psalm, ESLint)
2. Run unit tests with coverage report
3. Run property-based tests (100 iterations each)
4. Run integration tests with test database
5. Run frontend unit tests
6. Run E2E tests in headless browser
7. Run security scans
8. Generate coverage report (fail if < 80%)
9. Run performance benchmarks

**CI Tools**: GitHub Actions, GitLab CI, or Jenkins

**Test Execution Time Target**: < 10 minutes for full pipeline

### Test Maintenance

**Property Test Monitoring**:
- Track property test failures and shrinking results
- Maintain library of counterexamples found by property tests
- Update generators when new edge cases are discovered

**Test Review Process**:
- Review tests during code review
- Update tests when requirements change
- Refactor tests to maintain readability
- Remove redundant tests identified during maintenance

