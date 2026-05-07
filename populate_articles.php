<?php
require 'backend/bootstrap.php';
require 'backend/Database.php';

use StaySafeHub\Database;

try {
    $db = Database::getInstance();
    
    // Check if articles table exists and has data
    $result = $db->select("SELECT COUNT(*) as count FROM articles");
    
    if ($result[0]['count'] == 0) {
        echo "No articles found. Inserting default articles...\n";
        
        $articles = [
            [
                'title' => 'Understanding Phishing Attacks',
                'category' => 'phishing',
                'content' => '<h2>What is Phishing?</h2>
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
                    <li>Verify sender\'s email address carefully</li>
                    <li>Type website URLs directly</li>
                    <li>Enable two-factor authentication</li>
                    <li>Keep software updated</li>
                </ol>'
            ],
            [
                'title' => 'OTP Scams: Never Share Your OTP',
                'category' => 'otp',
                'content' => '<h2>What is an OTP?</h2>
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
                <p>✅ If someone asks for OTP, it\'s 100% a scam</p>
            </div>
            
            <h3>What to Do If You Shared OTP:</h3>
            <ol>
                <li>Immediately contact your bank and block cards</li>
                <li>Change all passwords</li>
                <li>Monitor accounts for unauthorized transactions</li>
                <li>Report to cybercrime portal</li>
            </ol>'
            ],
            [
                'title' => 'Recognizing Fake Job Scams',
                'category' => 'job',
                'content' => '<h2>What are Fake Job Scams?</h2>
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
            </div>'
            ],
            [
                'title' => 'WhatsApp Scams: Stay Alert',
                'category' => 'whatsapp',
                'content' => '<h2>Common WhatsApp Scams</h2>
            <p>WhatsApp is popular for scammers. Here\'s how to protect yourself.</p>
            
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
                <p>✅ Don\'t click suspicious links</p>
                <p>✅ Verify identity through voice/video call</p>
                <p>✅ Don\'t share personal info in groups</p>
                <p>✅ Report and block suspicious numbers</p>
            </div>
            
            <h3>Enable Two-Step Verification:</h3>
            <ol>
                <li>Open WhatsApp Settings</li>
                <li>Go to Account → Two-step verification</li>
                <li>Tap "Turn On"</li>
                <li>Enter a 6-digit PIN</li>
                <li>Add your email (recommended)</li>
            </ol>'
            ]
        ];
        
        // Ensure admin user exists (id 1)
        $admin = $db->selectOne("SELECT user_id FROM users WHERE role = 'admin' LIMIT 1");
        $adminId = $admin ? $admin['user_id'] : 1;
        
        foreach ($articles as $a) {
            $sql = "INSERT INTO articles (title, content, category, created_by, created_at, updated_at) 
                    VALUES (:title, :content, :category, :created_by, NOW(), NOW())";
            $db->insert($sql, [
                ':title' => $a['title'],
                ':content' => $a['content'],
                ':category' => $a['category'],
                ':created_by' => $adminId
            ]);
        }
        echo "Default articles inserted successfully!\n";
    } else {
        echo "Articles already exist in database (" . $result[0]['count'] . " found).\n";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
