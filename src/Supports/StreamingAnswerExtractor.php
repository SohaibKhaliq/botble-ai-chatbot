<?php

namespace Botble\TrevoraChatbot\Supports;

/**
 * Extracts the "answer" string from a streamed JSON model response,
 * emitting only the newly decoded text as chunks arrive. Tolerates
 * chunk boundaries inside escape sequences and unicode escapes.
 */
class StreamingAnswerExtractor
{
    protected string $buffer = '';

    protected string $emitted = '';

    public function push(string $chunk): string
    {
        $this->buffer .= $chunk;

        $answer = $this->extractAnswerSoFar();

        if ($answer === null || strlen($answer) <= strlen($this->emitted)) {
            return '';
        }

        $delta = substr($answer, strlen($this->emitted));
        $this->emitted = $answer;

        return $delta;
    }

    public function fullText(): string
    {
        return $this->buffer;
    }

    public function emittedText(): string
    {
        return $this->emitted;
    }

    protected function extractAnswerSoFar(): ?string
    {
        $keyPos = strpos($this->buffer, '"answer"');

        if ($keyPos === false) {
            return null;
        }

        $colonPos = strpos($this->buffer, ':', $keyPos + 8);

        if ($colonPos === false) {
            return null;
        }

        $quotePos = strpos($this->buffer, '"', $colonPos + 1);

        if ($quotePos === false) {
            return null;
        }

        $decoded = '';
        $length = strlen($this->buffer);

        for ($i = $quotePos + 1; $i < $length; $i++) {
            $char = $this->buffer[$i];

            if ($char === '"') {
                return $decoded;
            }

            if ($char !== '\\') {
                $decoded .= $char;
                continue;
            }

            // Escape sequence: wait for more data when it is incomplete.
            if ($i + 1 >= $length) {
                break;
            }

            $escape = $this->buffer[$i + 1];

            $simple = [
                '"' => '"',
                '\\' => '\\',
                '/' => '/',
                'b' => "\x08",
                'f' => "\x0c",
                'n' => "\n",
                'r' => "\r",
                't' => "\t",
            ];

            if (isset($simple[$escape])) {
                $decoded .= $simple[$escape];
                $i++;
                continue;
            }

            if ($escape === 'u') {
                if ($i + 5 >= $length) {
                    break;
                }

                $hex = substr($this->buffer, $i + 2, 4);

                if (! ctype_xdigit($hex)) {
                    break;
                }

                $code = hexdec($hex);
                $i += 5;

                // Surrogate pair: combine when the low half is present.
                if ($code >= 0xD800 && $code <= 0xDBFF) {
                    if ($i + 6 < $length && substr($this->buffer, $i + 1, 2) === '\\u') {
                        $lowHex = substr($this->buffer, $i + 3, 4);

                        if (ctype_xdigit($lowHex)) {
                            $low = hexdec($lowHex);

                            if ($low >= 0xDC00 && $low <= 0xDFFF) {
                                $code = 0x10000 + (($code - 0xD800) << 10) + ($low - 0xDC00);
                                $i += 6;
                            }
                        }
                    } else {
                        break;
                    }
                }

                $decoded .= mb_chr($code, 'UTF-8');
                continue;
            }

            // Unknown escape: keep the escaped character literally.
            $decoded .= $escape;
            $i++;
        }

        return $decoded;
    }
}
