<?php

namespace App\Support\LiveTranscription;

final class TranscriptFileParser
{
    /**
     * @return array{content: string, segments: array<int, array{start: float|null, end: float|null, text: string}>}
     */
    public function parse(string $content, string $extension): array
    {
        $content = $this->normalizeEncoding($content);
        $content = ltrim($content, "\xEF\xBB\xBF");
        $content = trim($content);

        if ($content === '') {
            return ['content' => '', 'segments' => []];
        }

        if (strtolower($extension) === 'srt') {
            return $this->parseSrt($content);
        }

        $content = (string) preg_replace("/\r\n?/", "\n", $content);

        return ['content' => trim($content), 'segments' => []];
    }

    /**
     * @return array{content: string, segments: array<int, array{start: float|null, end: float|null, text: string}>}
     */
    private function parseSrt(string $content): array
    {
        $normalized = (string) preg_replace("/\r\n?/", "\n", $content);
        $blocks = preg_split('/\n{2,}/', trim($normalized)) ?: [];
        $segments = [];
        $textLines = [];

        foreach ($blocks as $block) {
            $lines = array_values(array_filter(
                array_map('trim', explode("\n", $block)),
                static fn (string $line): bool => $line !== '',
            ));

            if ($lines === []) {
                continue;
            }

            $timeIndex = null;
            $timeLine = null;

            foreach ($lines as $index => $line) {
                if (str_contains($line, '-->')) {
                    $timeIndex = $index;
                    $timeLine = $line;
                    break;
                }
            }

            if ($timeLine === null || $timeIndex === null) {
                foreach ($lines as $line) {
                    if (! ctype_digit($line)) {
                        $textLines[] = $line;
                    }
                }

                continue;
            }

            $rawText = trim(implode("\n", array_slice($lines, $timeIndex + 1)));
            $text = $this->cleanSubtitleText($rawText);

            if ($text === '') {
                continue;
            }

            $segments[] = [
                'start' => $this->parseTime($timeLine, 1),
                'end' => $this->parseTime($timeLine, 2),
                'text' => $text,
            ];

            $textLines[] = $text;
        }

        $plainText = trim(implode("\n", $textLines));

        return [
            'content' => $plainText !== '' ? $plainText : trim($content),
            'segments' => $segments,
        ];
    }

    private function parseTime(string $timeLine, int $group): ?float
    {
        $pattern = '/^(\d{1,2}):(\d{2}):(\d{2})[,.](\d{3})\s*-->\s*(\d{1,2}):(\d{2}):(\d{2})[,.](\d{3})/';

        if (preg_match($pattern, trim($timeLine), $matches) !== 1) {
            return null;
        }

        $offset = $group === 1 ? 0 : 4;
        $hours = (int) $matches[$offset + 1];
        $minutes = (int) $matches[$offset + 2];
        $seconds = (int) $matches[$offset + 3];
        $milliseconds = (int) $matches[$offset + 4];

        return ($hours * 3600) + ($minutes * 60) + $seconds + ($milliseconds / 1000);
    }

    private function cleanSubtitleText(string $text): string
    {
        $text = str_ireplace(['<br>', '<br/>', '<br />'], "\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim($text);
    }

    private function normalizeEncoding(string $content): string
    {
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252, ISO-8859-1');
        }

        return $content;
    }
}
