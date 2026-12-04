<?php

namespace Tests\Unit;

use App\Support\LinkClassifier;
use App\Support\Text;
use PHPUnit\Framework\TestCase;

class TextAndLinksTest extends TestCase
{
    public function test_phone_numbers_compare_by_last_ten_digits(): void
    {
        $this->assertSame(Text::norm('phone', '+91 98765 43210'), Text::norm('phone', '098765-43210'));
        $this->assertNotSame(Text::norm('phone', '98765 43210'), Text::norm('phone', '98765 43211'));
    }

    public function test_evidence_quote_must_exist_in_source(): void
    {
        $source = 'Welcome! We are open Monday to Saturday, 9am - 6pm. Call us anytime.';

        $this->assertTrue(Text::contains($source, 'open Monday to Saturday, 9am - 6pm'));
        $this->assertFalse(Text::contains($source, 'open 24 hours every day'));
    }

    public function test_name_score_ignores_company_suffixes(): void
    {
        $this->assertGreaterThan(80, Text::nameScore('Sharma Dental Clinic', 'Sharma Dental Clinic Pvt Ltd'));
        $this->assertLessThan(55, Text::nameScore('Sharma Dental Clinic', 'Gupta Bakery'));
    }

    public function test_links_are_normalized_and_classified(): void
    {
        $this->assertSame('https://instagram.com/shop', LinkClassifier::normalize('instagram.com/shop'));
        $this->assertNull(LinkClassifier::normalize('not a link'));

        $this->assertSame(['social', 'instagram'], LinkClassifier::classify('https://www.instagram.com/shop'));
        $this->assertSame(['gbp', 'google-business'], LinkClassifier::classify('https://maps.app.goo.gl/abc123'));
        $this->assertSame(['gbp', 'google-business'], LinkClassifier::classify('https://www.google.com/maps/place/Shop'));
        $this->assertSame(['link', 'shop.in'], LinkClassifier::classify('https://www.shop.in/about'));
    }
}
