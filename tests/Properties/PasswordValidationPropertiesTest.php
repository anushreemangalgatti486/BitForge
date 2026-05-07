<?php

namespace StaySafeHub\Tests\Properties;

use PHPUnit\Framework\TestCase;
use StaySafeHub\PasswordHasher;

/**
 * Property-based tests for password validation
 */
class PasswordValidationPropertiesTest extends TestCase
{
    private PasswordHasher $hasher;

    protected function setUp(): void
    {
        $this->hasher = new PasswordHasher();
    }

    /**
     * Feature: staysafe-hub-platform, Property 1: Password Validation Rules
     * **Validates: Requirements 3.3**
     * 
     * For any string input to the password validator, the validation result SHALL 
     * correctly accept passwords with minimum 8 characters, at least one uppercase 
     * letter, one lowercase letter, one number, and one special character, and 
     * reject all other inputs.
     * 
     * @dataProvider validPasswordProvider
     */
    public function testValidPasswordsAreAccepted(string $password): void
    {
        $this->assertTrue(
            $this->hasher->validatePasswordStrength($password),
            "Valid password '$password' should be accepted"
        );
    }

    /**
     * @dataProvider invalidPasswordProvider
     */
    public function testInvalidPasswordsAreRejected(string $password, string $reason): void
    {
        $this->assertFalse(
            $this->hasher->validatePasswordStrength($password),
            "Invalid password should be rejected: $reason"
        );
    }

    /**
     * Property: All valid passwords must have at least 8 characters
     */
    public function testValidPasswordsMustHaveMinimum8Characters(): void
    {
        $validPasswords = [
            'Abcd123!',
            'Test@123',
            'Secure#1',
            'MyPass1!',
        ];

        foreach ($validPasswords as $password) {
            $this->assertGreaterThanOrEqual(
                8,
                strlen($password),
                "Valid password must have at least 8 characters"
            );
            $this->assertTrue($this->hasher->validatePasswordStrength($password));
        }
    }

    /**
     * Property: Passwords shorter than 8 characters must be rejected
     */
    public function testPasswordsShorterThan8CharactersAreRejected(): void
    {
        $shortPasswords = [
            'Ab1!',      // 4 chars
            'Test1!',    // 6 chars
            'Abc12!',    // 6 chars
            'Pass1!',    // 6 chars
        ];

        foreach ($shortPasswords as $password) {
            $this->assertLessThan(8, strlen($password));
            $this->assertFalse(
                $this->hasher->validatePasswordStrength($password),
                "Password '$password' with less than 8 characters should be rejected"
            );
        }
    }

    /**
     * Property: Passwords without uppercase letters must be rejected
     */
    public function testPasswordsWithoutUppercaseAreRejected(): void
    {
        $noUppercasePasswords = [
            'abcd1234!',
            'test@123',
            'mypass1!',
        ];

        foreach ($noUppercasePasswords as $password) {
            $this->assertFalse(
                $this->hasher->validatePasswordStrength($password),
                "Password without uppercase should be rejected"
            );
        }
    }

    /**
     * Property: Passwords without lowercase letters must be rejected
     */
    public function testPasswordsWithoutLowercaseAreRejected(): void
    {
        $noLowercasePasswords = [
            'ABCD1234!',
            'TEST@123',
            'MYPASS1!',
        ];

        foreach ($noLowercasePasswords as $password) {
            $this->assertFalse(
                $this->hasher->validatePasswordStrength($password),
                "Password without lowercase should be rejected"
            );
        }
    }

    /**
     * Property: Passwords without numbers must be rejected
     */
    public function testPasswordsWithoutNumbersAreRejected(): void
    {
        $noNumberPasswords = [
            'Abcdefgh!',
            'Test@test',
            'MyPass!!',
        ];

        foreach ($noNumberPasswords as $password) {
            $this->assertFalse(
                $this->hasher->validatePasswordStrength($password),
                "Password without numbers should be rejected"
            );
        }
    }

    /**
     * Property: Passwords without special characters must be rejected
     */
    public function testPasswordsWithoutSpecialCharsAreRejected(): void
    {
        $noSpecialCharPasswords = [
            'Abcd1234',
            'Test1234',
            'MyPass12',
        ];

        foreach ($noSpecialCharPasswords as $password) {
            $this->assertFalse(
                $this->hasher->validatePasswordStrength($password),
                "Password without special characters should be rejected"
            );
        }
    }

    /**
     * Property: Validation errors should accurately describe missing requirements
     */
    public function testValidationErrorsDescribeMissingRequirements(): void
    {
        $testCases = [
            ['password' => 'short', 'expectedErrorCount' => 5], // All requirements missing
            ['password' => 'Abcd123!', 'expectedErrorCount' => 0], // Valid
            ['password' => 'abcd123!', 'expectedErrorCount' => 1], // Missing uppercase
            ['password' => 'ABCD123!', 'expectedErrorCount' => 1], // Missing lowercase
            ['password' => 'Abcdefg!', 'expectedErrorCount' => 1], // Missing number
            ['password' => 'Abcd1234', 'expectedErrorCount' => 1], // Missing special char
        ];

        foreach ($testCases as $testCase) {
            $errors = $this->hasher->getValidationErrors($testCase['password']);
            $this->assertCount(
                $testCase['expectedErrorCount'],
                $errors,
                "Password '{$testCase['password']}' should have {$testCase['expectedErrorCount']} errors"
            );
        }
    }

    public function validPasswordProvider(): array
    {
        return [
            ['Abcd123!'],
            ['Test@123'],
            ['Secure#1'],
            ['MyPass1!'],
            ['Complex$Pass123'],
            ['Str0ng!Password'],
            ['Valid#Pass1'],
            ['Good@Pass2'],
            ['P@ssw0rd'],
            ['Qwerty123!'],
            ['Admin@123'],
            ['User#Pass1'],
        ];
    }

    public function invalidPasswordProvider(): array
    {
        return [
            ['short', 'too short'],
            ['Ab1!', 'less than 8 characters'],
            ['abcd1234!', 'no uppercase'],
            ['ABCD1234!', 'no lowercase'],
            ['Abcdefgh!', 'no number'],
            ['Abcd1234', 'no special character'],
            ['', 'empty string'],
            ['       ', 'only spaces'],
            ['NoSpecial123', 'missing special character'],
            ['nouppercas3!', 'missing uppercase'],
        ];
    }
}
