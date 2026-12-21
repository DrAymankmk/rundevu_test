<?php

namespace Tests\Unit;

use App\Support\SpamInputGuard;
use PHPUnit\Framework\TestCase;

class SpamInputGuardTest extends TestCase
{
    public function test_allows_normal_clinic_and_person_names()
    {
        $this->assertFalse(SpamInputGuard::containsLinkOrCode('Nile Dental Clinic'));
        $this->assertFalse(SpamInputGuard::containsLinkOrCode('Dr. Ahmed Hassan'));
        $this->assertFalse(SpamInputGuard::containsLinkOrCode('عيادة النور'));
        $this->assertFalse(SpamInputGuard::containsLinkOrCode("St. Mary's Care"));
        $this->assertFalse(SpamInputGuard::containsLinkOrCode('+20 10 1234 5678'));
    }

    public function test_rejects_urls_and_bare_domains()
    {
        $this->assertTrue(SpamInputGuard::containsLinkOrCode('Visit https://spam.example/offer'));
        $this->assertTrue(SpamInputGuard::containsLinkOrCode('www.spam-site.com'));
        $this->assertTrue(SpamInputGuard::containsLinkOrCode('cheap-pills.xyz'));
        $this->assertTrue(SpamInputGuard::containsLinkOrCode('spam [.] com'));
        $this->assertTrue(SpamInputGuard::containsLinkOrCode('bit.ly/offer'));
    }

    public function test_rejects_html_and_script_code()
    {
        $this->assertTrue(SpamInputGuard::containsLinkOrCode('<script>alert(1)</script>'));
        $this->assertTrue(SpamInputGuard::containsLinkOrCode('<a href="https://spam.test">click</a>'));
        $this->assertTrue(SpamInputGuard::containsLinkOrCode('javascript:alert(1)'));
        $this->assertTrue(SpamInputGuard::containsLinkOrCode('<?php echo 1; ?>'));
        $this->assertTrue(SpamInputGuard::containsLinkOrCode('&lt;script&gt;alert(1)&lt;/script&gt;'));
    }

    public function test_allows_plain_email_addresses_when_email_mode_is_on()
    {
        $this->assertFalse(SpamInputGuard::containsLinkOrCode('clinic@example.com', true));
        $this->assertTrue(SpamInputGuard::containsLinkOrCode('clinic@example.com https://spam.test', true));
        $this->assertTrue(SpamInputGuard::containsLinkOrCode('user<script>@example.com', true));
    }
}
