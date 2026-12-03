<?php

declare(strict_types=1);

namespace DotTest\Log\Processor;

use Dot\Log\Processor\RequestId;
use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\TestCase;

use function md5;

class RequestIdTest extends TestCase
{
    private RequestId $subject;

    protected function setUp(): void
    {
        $this->subject = new RequestId();
    }

    public function testProcessWithRequestId(): void
    {
        $input = [
            "context" => [
                "requestId" => "something",
            ],
        ];

        $result = $this->subject->process($input);
        $this->assertSame($input, $result);
    }

    public function testProcess(): void
    {
        $input = [];

        $result = $this->subject->process($input);
        $this->assertArrayHasKey("context", $result);
    }

    #[BackupGlobals(true)]
    public function testProcessUsesForwardedForHeader(): void
    {
        $_SERVER['REQUEST_TIME_FLOAT']   = 1_700_000_000.0;
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.7';
        unset($_SERVER['REMOTE_ADDR']);

        $result = $this->subject->process([]);

        $this->assertSame(md5('1700000000203.0.113.7'), $result['context']['requestId']);
    }

    #[BackupGlobals(true)]
    public function testProcessUsesRemoteAddress(): void
    {
        $_SERVER['REQUEST_TIME_FLOAT'] = 1_700_000_000.0;
        unset($_SERVER['HTTP_X_FORWARDED_FOR']);
        $_SERVER['REMOTE_ADDR'] = '198.51.100.3';

        $result = $this->subject->process([]);

        $this->assertSame(md5('1700000000198.51.100.3'), $result['context']['requestId']);
    }

    #[BackupGlobals(true)]
    public function testProcessReusesTheSameIdentifier(): void
    {
        $_SERVER['REQUEST_TIME_FLOAT'] = 1_700_000_000.0;

        $first  = $this->subject->process([])['context']['requestId'];
        $second = $this->subject->process([])['context']['requestId'];

        $this->assertSame($first, $second);
    }
}
