<?php

namespace Botble\TrevoraChatbot\Services\Ai\Concerns;

use Illuminate\Http\Client\Response;

/**
 * Reads a Server-Sent Events HTTP response line by line and hands each
 * "data:" payload to a parser callback as it arrives.
 */
trait ReadsSseStream
{
    protected function readSse(Response $response, callable $onData): void
    {
        $body = $response->toPsrResponse()->getBody();
        $buffer = '';

        while (! $body->eof()) {
            $chunk = $body->read(8192);

            if ($chunk === '') {
                break;
            }

            $buffer .= $chunk;

            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $pos));
                $buffer = substr($buffer, $pos + 1);
                $this->handleSseLine($line, $onData);
            }
        }

        if (trim($buffer) !== '') {
            $this->handleSseLine(trim($buffer), $onData);
        }
    }

    protected function handleSseLine(string $line, callable $onData): void
    {
        if ($line === '' || str_starts_with($line, ':') || str_starts_with($line, 'event:')) {
            return;
        }

        if (str_starts_with($line, 'data:')) {
            $data = trim(substr($line, 5));

            if ($data !== '') {
                $onData($data);
            }
        }
    }
}
