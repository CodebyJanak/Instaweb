<?php

namespace Tests\Unit;

use App\Services\Generation\Guard;
use PHPUnit\Framework\TestCase;

class GuardTest extends TestCase
{
    public function test_numbers_found_in_facts_are_allowed(): void
    {
        $facts = 'Sharma Dental Mumbai +91 98765 43210 Established 2010 Root canal - Rs 3,500';
        $text = 'Call 9876543210. Serving patients since 2010. Root canal from Rs 3,500.';

        $this->assertSame([], Guard::unsupported($text, $facts));
    }

    public function test_invented_number_is_flagged(): void
    {
        $facts = 'Sharma Dental Mumbai Established 2010';
        $bad = Guard::unsupported('We have treated 5000 happy patients since 2010.', $facts);

        $this->assertSame(['5000'], $bad);
    }

    public function test_small_numbers_do_not_match_inside_bigger_ones(): void
    {
        $bad = Guard::unsupported('Open 7 days a week.', 'Hours Mon-Fri 9-6, phone 98765 43210');

        $this->assertContains('7', $bad);
    }

    public function test_invented_email_and_url_are_flagged(): void
    {
        $bad = Guard::unsupported('Mail hello@example.com or visit https://example.com', 'Sharma Dental Mumbai');

        $this->assertContains('hello@example.com', $bad);
        $this->assertContains('https://example.com', $bad);
    }

    public function test_email_from_facts_is_allowed(): void
    {
        $bad = Guard::unsupported('Write to info@sharma.in', 'Email: info@sharma.in');

        $this->assertSame([], $bad);
    }

    public function test_scrub_removes_only_the_offending_sentence(): void
    {
        $out = Guard::scrub(
            ['body' => 'We are friendly. We have 500 happy customers. Visit us today.', 'fact_ids' => [1, 2]],
            ['500'],
        );

        $this->assertSame('We are friendly. Visit us today.', $out['body']);
        $this->assertSame([1, 2], $out['fact_ids']);
    }
}
