<?php

declare(strict_types=1);

namespace DotTest\Log\Formatter;

use ArrayIterator;
use DateTime;
use Dot\Log\Formatter\Base;
use Dot\Log\Formatter\FormatterInterface;
use PHPUnit\Framework\TestCase;
use stdClass;

use function fclose;
use function fopen;

class BaseTest extends TestCase
{
    private Base $subject;

    protected function setUp(): void
    {
        $this->subject = new Base();
    }

    public function testWillInstantiate(): void
    {
        $this->assertSame(Base::class, $this->subject::class);
    }

    public function testFormat(): void
    {
        $input  = ['value'];
        $result = $this->subject->format($input);
        $this->assertSame($input, $result);
    }

    public function testGetDatetimeFormat(): void
    {
        $result = $this->subject->getDateTimeFormat();
        $this->assertSame(FormatterInterface::DEFAULT_DATETIME_FORMAT, $result);
    }

    public function testSetDatetimeFormat(): void
    {
        $result = $this->subject->setDateTimeFormat('Y-m-d H:i:s');
        $this->assertSame(Base::class, $result::class);
    }

    public function testWillInstantiateWithTraversableDateTimeFormat(): void
    {
        $subject = new Base(new ArrayIterator(['dateTimeFormat' => 'Y-m-d']));

        $this->assertSame('Y-m-d', $subject->getDateTimeFormat());
    }

    public function testWillInstantiateWithArrayDateTimeFormat(): void
    {
        $subject = new Base(['dateTimeFormat' => 'Y-m-d']);

        $this->assertSame('Y-m-d', $subject->getDateTimeFormat());
    }

    public function testFormatKeepsExtraAsAnArray(): void
    {
        $result = $this->subject->format(['extra' => ['key' => 'value']]);

        $this->assertIsArray($result['extra']);
        $this->assertSame('value', $result['extra']['key']);
    }

    public function testFormatNormalizesADateTime(): void
    {
        $subject = new Base('Y-m-d');

        $result = $subject->format(['when' => new DateTime('2026-01-02 03:04:05')]);

        $this->assertSame('2026-01-02', $result['when']);
    }

    public function testFormatNormalizesATraversable(): void
    {
        $result = $this->subject->format(['value' => new ArrayIterator(['a' => 1])]);

        $this->assertSame('{"a":1}', $result['value']);
    }

    public function testFormatNormalizesAnArrayOutsideExtra(): void
    {
        $result = $this->subject->format(['value' => ['a' => 1]]);

        $this->assertSame('{"a":1}', $result['value']);
    }

    public function testFormatNormalizesAnObjectWithoutToString(): void
    {
        $result = $this->subject->format(['value' => new stdClass()]);

        $this->assertSame('object(stdClass) {}', $result['value']);
    }

    public function testFormatNormalizesAnObjectWithToString(): void
    {
        $value = new class {
            public function __toString(): string
            {
                return 'printed';
            }
        };

        $result = $this->subject->format(['value' => $value]);

        $this->assertSame('printed', $result['value']);
    }

    public function testFormatNormalizesAResource(): void
    {
        $handle = fopen('php://memory', 'r');

        $result = $this->subject->format(['value' => $handle]);
        fclose($handle);

        $this->assertSame('resource(stream)', $result['value']);
    }

    public function testFormatNormalizesAClosedResource(): void
    {
        $handle = fopen('php://memory', 'r');
        fclose($handle);

        $result = $this->subject->format(['value' => $handle]);

        $this->assertSame('resource (closed)', $result['value']);
    }
}
