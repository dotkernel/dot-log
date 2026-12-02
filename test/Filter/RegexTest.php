<?php

declare(strict_types=1);

namespace DotTest\Log\Filter;

use ArrayIterator;
use Dot\Log\Exception\InvalidArgumentException;
use Dot\Log\Filter\Regex;
use ErrorException;
use PHPUnit\Framework\Attributes\WithoutErrorHandler;
use PHPUnit\Framework\TestCase;

class RegexTest extends TestCase
{
    private Regex $subject;

    /**
     * @throws ErrorException
     */
    public function setUp(): void
    {
        $this->subject = new Regex(['regex' => '/(a)(b)*(c)/']);
    }

    public function testWillInstantiate(): void
    {
        $this->assertSame(Regex::class, $this->subject::class);
    }

    public function testFilterWillAcceptMessage(): void
    {
        $input = ['message' => 'ac'];

        $result = $this->subject->filter($input);

        $this->assertTrue($result);
    }

    public function testFilterWillNotAcceptMessage(): void
    {
        $input = ['message' => 'What a wonderful day to write tests'];

        $result = $this->subject->filter($input);

        $this->assertFalse($result);
    }

    /**
     * @throws ErrorException
     */
    public function testWillInstantiateWithTraversable(): void
    {
        $result = new Regex(new ArrayIterator(['regex' => '/(a)(b)*(c)/']));

        $this->assertSame(Regex::class, $result::class);
    }

    /**
     * @throws ErrorException
     */
    #[WithoutErrorHandler]
    public function testWillNotInstantiateWithInvalidRegex(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid regular expression "/(unclosed/"');
        new Regex(['regex' => '/(unclosed/']);
    }

    public function testFilterWillExportAnArrayMessage(): void
    {
        $input = ['message' => ['ac']];

        $result = $this->subject->filter($input);

        $this->assertTrue($result);
    }
}
