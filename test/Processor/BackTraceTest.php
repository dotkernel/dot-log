<?php

declare(strict_types=1);

namespace DotTest\Log\Processor;

use Dot\Log\Processor\Backtrace;
use PHPUnit\Framework\TestCase;

class BackTraceTest extends TestCase
{
    private Backtrace $subject;

    protected function setUp(): void
    {
        $this->subject = new Backtrace();
    }

    public function testWillInstantiate(): void
    {
        $this->assertSame(Backtrace::class, $this->subject::class);
    }

    public function testProcess(): void
    {
        $result = $this->subject->process([]);
        $this->assertArrayHasKey('context', $result);
    }

    public function testGetIgnoredNamespaces(): void
    {
        $result = $this->subject->getIgnoredNamespaces();
        $this->assertIsArray($result);
    }

    public function testWillInstantiateWithIgnoredNamespaces(): void
    {
        $subject = new Backtrace(['ignoredNamespaces' => 'DotTest\\Log']);

        $this->assertContains('DotTest\\Log', $subject->getIgnoredNamespaces());
        $this->assertContains('Laminas\\Log', $subject->getIgnoredNamespaces());
    }

    public function testProcessSkipsFramesInIgnoredNamespaces(): void
    {
        $subject = new Backtrace(['ignoredNamespaces' => 'DotTest\\Log']);

        $result = $subject->process([]);

        $this->assertArrayHasKey('context', $result);
        $this->assertNotSame(self::class, $result['context']['class']);
    }

    public function testProcessMergesTheExistingContext(): void
    {
        $result = $this->subject->process(['context' => ['keep' => 'me']]);

        $this->assertSame('me', $result['context']['keep']);
        $this->assertArrayHasKey('file', $result['context']);
    }
}
