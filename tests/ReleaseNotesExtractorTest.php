<?php
declare(strict_types=1);

use Laas\Support\ReleaseNotesExtractor;
use PHPUnit\Framework\TestCase;

final class ReleaseNotesExtractorTest extends TestCase
{
    public function testExtractsSectionByTag(): void
    {
        $content = <<<MD
# LAAS Versions

- v1.12.0: CI / QA
  - CI workflows
  - ops:check command
- v1.11.2: Backup
  - Inspect command
MD;

        $extractor = new ReleaseNotesExtractor();
        $notes = $extractor->extract($content, 'v1.12.0');

        $this->assertNotNull($notes);
        $this->assertStringContainsString('v1.12.0', $notes);
        $this->assertStringContainsString('CI workflows', $notes);
        $this->assertStringNotContainsString('v1.11.2', $notes);
    }

    public function testExtractsHeadingSectionByTag(): void
    {
        $content = <<<MD
# LAAS Versions

## v4.0.105 — Pages: editor uploads hardening (2026-01-27)
- Add toast UX for editor image uploads
### Upgrade notes
- Ensure media.upload permission is granted
### Breaking changes (None)

## v4.0.104 — Pages: Toast UI image upload (2026-01-27)
- Wire Toast UI markdown image upload

## v4.0.10 — Older entry (2026-01-20)
- Must not match the tag v4.0.105 by prefix

- v4.0.1: Old format
  - First
MD;

        $extractor = new ReleaseNotesExtractor();
        $notes = $extractor->extract($content, 'v4.0.105');

        $this->assertNotNull($notes);
        $this->assertStringStartsWith('## v4.0.105', $notes);
        $this->assertStringContainsString('Add toast UX', $notes);
        $this->assertStringContainsString('### Upgrade notes', $notes);
        $this->assertStringContainsString('### Breaking changes (None)', $notes);
        $this->assertStringNotContainsString('v4.0.104', $notes);

        $older = $extractor->extract($content, 'v4.0.10');
        $this->assertNotNull($older);
        $this->assertStringContainsString('Must not match', $older);
        $this->assertStringNotContainsString('Old format', $older);

        $old = $extractor->extract($content, 'v4.0.1');
        $this->assertNotNull($old);
        $this->assertStringStartsWith('- v4.0.1: Old format', $old);
    }

    public function testMissingTagReturnsNull(): void
    {
        $content = "- v1.0.0: Init\n  - First\n";
        $extractor = new ReleaseNotesExtractor();
        $this->assertNull($extractor->extract($content, 'v2.0.0'));
    }
}
