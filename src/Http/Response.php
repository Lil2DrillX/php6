<?php
declare(strict_types=1);
namespace Course\Http;

final readonly class Response
{
    public function __construct(public int $status, public string $body, public array $headers = []) {}
    public static function html(string $body, int $status = 200): self
    {
        return new self($status, $body, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
    public static function redirect(string $path): self { return new self(303, '', ['Location' => $path]); }
    public function withHeader(string $name, string $value): self { return new self($this->status, $this->body, [$name => $value] + $this->headers); }
    public function send(string $method): void
    {
        http_response_code($this->status);

        $headers = $this->headers;
        $hasRequestId = false;
        foreach (array_keys($headers) as $headerName) {
            if (strcasecmp($headerName, 'X-Request-Id') === 0) {
                $hasRequestId = true;
                break;
            }
        }
        if (!$hasRequestId) {
            $headers['X-Request-Id'] = bin2hex(random_bytes(8));
        }

        foreach ($headers as $name => $value) {
            header($name . ': ' . $value, true);
        }

        if (strtoupper($method) !== 'HEAD') {
            echo $this->body;
        }
    }
}