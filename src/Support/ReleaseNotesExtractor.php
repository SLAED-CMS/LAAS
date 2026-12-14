<?php

declare(strict_types=1);

namespace Laas\Support;

final class ReleaseNotesExtractor
{
    public function extract(string $content, string $tag): ?string
    {
        $tag = trim($tag);
        if ($tag === '') {
            return null;
        }

        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $start = null;
        for ($i = 0, $len = count($lines); $i < $len; $i++) {
            $line = trim($lines[$i]);
            if (preg_match('/^-\\s*(v[^:]+)\\s*:/', $line, $m)) {
                if ($m[1] === $tag) {
                    $start = $i;
                    break;
                }
            }
            if (preg_match('/^##\\s+(v\\S+)/', $line, $m) && $m[1] === $tag) {
                return $this->extractHeadingSection($lines, $i);
            }
        }

        if ($start === null) {
            return null;
        }

        $out = [];
        $out[] = rtrim($lines[$start]);
        for ($i = $start + 1, $len = count($lines); $i < $len; $i++) {
            $raw = $lines[$i];
            $trim = trim($raw);
            if (preg_match('/^-\\s*v[^:]+\\s*:/', $trim)) {
                break;
            }
            if ($trim === '') {
                continue;
            }
            if (str_starts_with($trim, '- ')) {
                $out[] = $trim;
                continue;
            }
            if (str_starts_with($raw, '  -')) {
                $out[] = rtrim($raw);
                continue;
            }
        }

        return implode("\n", $out);
    }

    /**
     * Section of a "## vX.Y.Z — Title" entry: up to the next entry of either format.
     *
     * @param list<string> $lines
     */
    private function extractHeadingSection(array $lines, int $start): string
    {
        $out = [rtrim($lines[$start])];
        for ($i = $start + 1, $len = count($lines); $i < $len; $i++) {
            $trim = trim($lines[$i]);
            if (preg_match('/^##\\s/', $trim) || preg_match('/^-\\s*v[^:]+\\s*:/', $trim)) {
                break;
            }
            if ($trim !== '') {
                $out[] = rtrim($lines[$i]);
            }
        }

        return implode("\n", $out);
    }
}
