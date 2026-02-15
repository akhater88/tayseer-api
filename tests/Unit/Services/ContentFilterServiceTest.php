<?php

namespace Tests\Unit\Services;

use App\Services\ContentFilterService;
use PHPUnit\Framework\TestCase;

class ContentFilterServiceTest extends TestCase
{
    // ==================== containsContactInfo ====================

    public function test_detects_phone_numbers(): void
    {
        $this->assertTrue(ContentFilterService::containsContactInfo('+966501234567'));
        $this->assertTrue(ContentFilterService::containsContactInfo('اتصل بي 0501234567'));
        $this->assertTrue(ContentFilterService::containsContactInfo('my number is 1234567890'));
    }

    public function test_detects_emails(): void
    {
        $this->assertTrue(ContentFilterService::containsContactInfo('email me at test@example.com'));
        $this->assertTrue(ContentFilterService::containsContactInfo('user.name@domain.co.uk'));
    }

    public function test_detects_urls(): void
    {
        $this->assertTrue(ContentFilterService::containsContactInfo('visit https://example.com'));
        $this->assertTrue(ContentFilterService::containsContactInfo('check www.example.com'));
    }

    public function test_detects_social_media_handles(): void
    {
        $this->assertTrue(ContentFilterService::containsContactInfo('follow me @username'));
    }

    public function test_detects_arabic_social_keywords(): void
    {
        $this->assertTrue(ContentFilterService::containsContactInfo('تواصل معي على واتساب'));
        $this->assertTrue(ContentFilterService::containsContactInfo('حسابي انستقرام'));
        $this->assertTrue(ContentFilterService::containsContactInfo('أضفني سناب'));
        $this->assertTrue(ContentFilterService::containsContactInfo('whatsapp me'));
        $this->assertTrue(ContentFilterService::containsContactInfo('my telegram'));
    }

    public function test_allows_clean_text(): void
    {
        $this->assertFalse(ContentFilterService::containsContactInfo('مرحبا أنا شخص طيب'));
        $this->assertFalse(ContentFilterService::containsContactInfo('I am a kind person looking for a partner'));
    }

    // ==================== filterContactInfo ====================

    public function test_filters_phone_numbers(): void
    {
        $result = ContentFilterService::filterContactInfo('call me at +966501234567');
        $this->assertStringContainsString('[رقم محذوف]', $result);
        $this->assertStringNotContainsString('+966501234567', $result);
    }

    public function test_filters_emails(): void
    {
        $result = ContentFilterService::filterContactInfo('email: test@example.com');
        $this->assertStringContainsString('[بريد محذوف]', $result);
    }

    public function test_filters_social_handles(): void
    {
        $result = ContentFilterService::filterContactInfo('follow @myaccount');
        $this->assertStringContainsString('[حساب محذوف]', $result);
    }

    // ==================== containsProfanity ====================

    public function test_detects_english_profanity(): void
    {
        $this->assertTrue(ContentFilterService::containsProfanity('this is shit'));
        $this->assertTrue(ContentFilterService::containsProfanity('what the fuck'));
    }

    public function test_detects_arabic_profanity(): void
    {
        $this->assertTrue(ContentFilterService::containsProfanity('يا حمار'));
        $this->assertTrue(ContentFilterService::containsProfanity('أنت غبي'));
    }

    public function test_allows_clean_text_no_profanity(): void
    {
        $this->assertFalse(ContentFilterService::containsProfanity('مرحبا أنا إنسان محترم'));
        $this->assertFalse(ContentFilterService::containsProfanity('Hello I am a respectful person'));
    }

    // ==================== validateBioText ====================

    public function test_validates_bio_length_minimum(): void
    {
        $result = ContentFilterService::validateBioText('short', 50, 500);
        $this->assertFalse($result['valid']);
        $this->assertNotEmpty($result['errors']);
    }

    public function test_validates_bio_length_maximum(): void
    {
        $longText = str_repeat('a', 501);
        $result = ContentFilterService::validateBioText($longText, 50, 500);
        $this->assertFalse($result['valid']);
    }

    public function test_validates_bio_with_contact_info(): void
    {
        $text = str_repeat('أنا شخص طيب ', 10) . ' test@email.com';
        $result = ContentFilterService::validateBioText($text, 10, 500);
        $this->assertFalse($result['valid']);
    }

    public function test_validates_bio_with_profanity(): void
    {
        $text = str_repeat('أنا شخص ', 10) . ' حمار';
        $result = ContentFilterService::validateBioText($text, 10, 500);
        $this->assertFalse($result['valid']);
    }

    public function test_validates_clean_bio(): void
    {
        $text = 'أنا شخص محترم وطيب أبحث عن شريكة حياة مناسبة تكون ملتزمة وعلى خلق';
        $result = ContentFilterService::validateBioText($text, 10, 500);
        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['errors']);
    }
}
