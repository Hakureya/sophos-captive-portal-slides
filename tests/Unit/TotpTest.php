<?php
namespace Tests\Unit;

use App\Support\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    public function test_rfc6238_vectors(): void
    {
        $secret = Totp::b32enc('12345678901234567890');
        $this->assertSame('94287082', Totp::code($secret, 59, 8));
        $this->assertSame('07081804', Totp::code($secret, 1111111109, 8));
        $this->assertSame('69279037', Totp::code($secret, 2000000000, 8));
    }

    public function test_verify_accepts_current_and_rejects_wrong_code(): void
    {
        $s = Totp::secret();
        $this->assertTrue(Totp::verify($s, Totp::code($s)));
        $this->assertFalse(Totp::verify($s, 'abcdef'));
    }
}
