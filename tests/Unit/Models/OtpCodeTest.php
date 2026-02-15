<?php

namespace Tests\Unit\Models;

use App\Models\OtpCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OtpCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_creates_otp(): void
    {
        $otp = OtpCode::generate('+966501234567', 'registration');

        $this->assertNotNull($otp);
        $this->assertEquals('+966501234567', $otp->phone);
        $this->assertEquals('registration', $otp->purpose);
        $this->assertEquals(6, strlen($otp->code));
        $this->assertEquals(0, $otp->attempts);
        $this->assertFalse($otp->is_used);
        $this->assertTrue($otp->expires_at->isFuture());
    }

    public function test_generate_invalidates_existing_otps(): void
    {
        $otp1 = OtpCode::generate('+966501234567', 'registration');
        $otp2 = OtpCode::generate('+966501234567', 'registration');

        $otp1->refresh();
        $this->assertTrue($otp1->is_used);
        $this->assertFalse($otp2->is_used);
    }

    public function test_verify_correct_code(): void
    {
        $otp = OtpCode::factory()->create(['code' => '123456']);

        $this->assertTrue($otp->verify('123456'));
        $this->assertTrue($otp->is_used);
    }

    public function test_verify_incorrect_code(): void
    {
        $otp = OtpCode::factory()->create(['code' => '123456']);

        $this->assertFalse($otp->verify('654321'));
        $this->assertFalse($otp->is_used);
        $this->assertEquals(1, $otp->attempts);
    }

    public function test_verify_expired_otp(): void
    {
        $otp = OtpCode::factory()->expired()->create(['code' => '123456']);

        $this->assertFalse($otp->verify('123456'));
    }

    public function test_verify_used_otp(): void
    {
        $otp = OtpCode::factory()->used()->create(['code' => '123456']);

        $this->assertFalse($otp->verify('123456'));
    }

    public function test_verify_max_attempts_exceeded(): void
    {
        $otp = OtpCode::factory()->maxAttempts()->create(['code' => '123456']);

        $this->assertFalse($otp->verify('123456'));
    }

    public function test_is_valid(): void
    {
        $validOtp = OtpCode::factory()->create();
        $expiredOtp = OtpCode::factory()->expired()->create();
        $usedOtp = OtpCode::factory()->used()->create();
        $maxAttemptsOtp = OtpCode::factory()->maxAttempts()->create();

        $this->assertTrue($validOtp->isValid());
        $this->assertFalse($expiredOtp->isValid());
        $this->assertFalse($usedOtp->isValid());
        $this->assertFalse($maxAttemptsOtp->isValid());
    }

    public function test_find_valid(): void
    {
        $phone = '+966501234567';
        OtpCode::factory()->expired()->create(['phone' => $phone, 'purpose' => 'registration']);
        $validOtp = OtpCode::factory()->create(['phone' => $phone, 'purpose' => 'registration']);

        $found = OtpCode::findValid($phone, 'registration');
        $this->assertNotNull($found);
        $this->assertEquals($validOtp->id, $found->id);
    }

    public function test_find_valid_returns_null_when_none_exist(): void
    {
        $found = OtpCode::findValid('+966501234567', 'registration');
        $this->assertNull($found);
    }

    public function test_scope_for_phone(): void
    {
        OtpCode::factory()->create(['phone' => '+966501234567']);
        OtpCode::factory()->create(['phone' => '+966509876543']);

        $this->assertEquals(1, OtpCode::forPhone('+966501234567')->count());
    }

    public function test_scope_for_purpose(): void
    {
        OtpCode::factory()->create(['purpose' => 'registration']);
        OtpCode::factory()->forLogin()->create();

        $this->assertEquals(1, OtpCode::forPurpose('login')->count());
    }
}
