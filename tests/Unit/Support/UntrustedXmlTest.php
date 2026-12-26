<?php

namespace Tests\Unit\Support;

use App\Support\UntrustedXml;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class UntrustedXmlTest extends TestCase
{
    private function file(string $xml): string
    {
        $path = tempnam(sys_get_temp_dir(), 'xml');
        file_put_contents($path, $xml);

        return $path;
    }

    #[Test]
    public function it_loads_a_plain_document(): void
    {
        $dom = UntrustedXml::load($this->file('<xliff version="1.2"><file/></xliff>'));

        $this->assertSame('xliff', $dom?->documentElement->localName);
    }

    #[Test]
    public function it_refuses_documents_with_a_doctype_or_no_root(): void
    {
        $secret = $this->file('top secret');
        $external = <<<XML
            <?xml version="1.0"?>
            <!DOCTYPE xliff [<!ENTITY x SYSTEM "file://{$secret}">]>
            <xliff><file>&x;</file></xliff>
            XML;

        $this->assertNull(UntrustedXml::load($this->file($external)));
        $this->assertNull(UntrustedXml::load($this->file('not xml at all <')));
        $this->assertNull(UntrustedXml::load($this->file('')));
    }
}
