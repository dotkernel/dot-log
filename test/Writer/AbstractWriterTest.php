<?php

declare(strict_types=1);

namespace DotTest\Log\Writer;

use ArrayIterator;
use Dot\Log\Exception\InvalidArgumentException;
use Dot\Log\Exception\RuntimeException;
use Dot\Log\Filter\FilterInterface;
use Dot\Log\Filter\SuppressFilter;
use Dot\Log\Formatter\FormatterInterface;
use Dot\Log\Formatter\Simple;
use Dot\Log\Manager\FilterPluginManager;
use Dot\Log\Manager\FormatterPluginManager;
use Dot\Log\Writer\Noop;
use DotTest\Log\Mock;
use DotTest\Log\MockFilter;
use Exception;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\Attributes\WithoutErrorHandler;
use PHPUnit\Framework\TestCase;
use stdClass;

use function fopen;

class AbstractWriterTest extends TestCase
{
    private function filterPlugins(): FilterPluginManager
    {
        return new FilterPluginManager(new ServiceManager());
    }

    private function formatterPlugins(): FormatterPluginManager
    {
        return new FormatterPluginManager(new ServiceManager());
    }

    /**
     * A plugin manager that accepts anything, so the defensive type guards can be reached.
     */
    private function permissiveFilterPlugins(): FilterPluginManager
    {
        return new class (new ServiceManager()) extends FilterPluginManager {
            public function build(string $name, ?array $options = null): mixed
            {
                return new stdClass();
            }
        };
    }

    private function permissiveFormatterPlugins(): FormatterPluginManager
    {
        return new class (new ServiceManager()) extends FormatterPluginManager {
            public function build(string $name, ?array $options = null): mixed
            {
                return new stdClass();
            }
        };
    }

    public function testWillInstantiateWithTraversableOptions(): void
    {
        $writer = new Mock(new ArrayIterator(['filters' => new SuppressFilter(true)]));

        $writer->write(['message' => 'ignored']);

        $this->assertSame([], $writer->events);
    }

    public function testWillInstantiateWithPluginManagerOptions(): void
    {
        $filters    = $this->filterPlugins();
        $formatters = $this->formatterPlugins();

        $writer = new Mock([
            'filter_manager'    => $filters,
            'formatter_manager' => $formatters,
        ]);

        $this->assertSame($filters, $writer->getFilterPluginManager());
        $this->assertSame($formatters, $writer->getFormatterPluginManager());
    }

    public function testWillInstantiateWithASingleFilter(): void
    {
        $writer = new Mock(['filters' => new MockFilter()]);

        $writer->write(['message' => 'kept']);

        $this->assertCount(1, $writer->events);
    }

    public function testWillInstantiateWithAnArrayOfFilters(): void
    {
        $writer = new Mock(['filters' => [new MockFilter(), new SuppressFilter(true)]]);

        $writer->write(['message' => 'dropped']);

        $this->assertSame([], $writer->events);
    }

    public function testWillInstantiateWithANamedFilter(): void
    {
        $writer = new Mock([
            'filters' => [
                ['name' => 'suppress', 'options' => ['suppress' => true]],
            ],
        ]);

        $writer->write(['message' => 'dropped']);

        $this->assertSame([], $writer->events);
    }

    public function testWillNotInstantiateWithAnUnnamedFilter(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Options must contain a name for the filter');

        new Mock(['filters' => [['options' => []]]]);
    }

    public function testWillInstantiateWithAFormatterInstance(): void
    {
        $formatter = new Simple();

        $writer = new class (['formatter' => $formatter]) extends Mock {
            public function exposeFormatter(): ?FormatterInterface
            {
                return $this->getFormatter();
            }

            public function exposeHasFormatter(): bool
            {
                return $this->hasFormatter();
            }
        };

        $this->assertTrue($writer->exposeHasFormatter());
        $this->assertSame($formatter, $writer->exposeFormatter());
    }

    public function testWillInstantiateWithANamedFormatter(): void
    {
        $writer = new class (['formatter' => ['name' => Simple::class]]) extends Mock {
            public function exposeFormatter(): ?FormatterInterface
            {
                return $this->getFormatter();
            }
        };

        $this->assertInstanceOf(Simple::class, $writer->exposeFormatter());
    }

    public function testHasFormatterIsFalseWithoutAFormatter(): void
    {
        $writer = new class extends Mock {
            public function exposeHasFormatter(): bool
            {
                return $this->hasFormatter();
            }
        };

        $this->assertFalse($writer->exposeHasFormatter());
    }

    public function testWillNotInstantiateWithAnUnnamedFormatter(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Options must contain a name for the formatter');

        new Mock(['formatter' => ['options' => []]]);
    }

    public function testAddFilterConvertsAnIntegerToALevelFilter(): void
    {
        $writer = new Mock();
        $writer->addFilter(1);

        $writer->write(['level' => 7, 'message' => 'too verbose']);

        $this->assertSame([], $writer->events);
    }

    public function testAddFilterRejectsAPluginThatIsNotAFilter(): void
    {
        $writer = new Mock();
        $writer->setFilterPluginManager($this->permissiveFilterPlugins());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Filter must implement Dot\Log\Writer\Filter\FilterInterface; received "stdClass"'
        );

        $writer->addFilter('anything');
    }

    public function testGetFilterPluginManagerCreatesADefault(): void
    {
        $writer = new Mock();

        $this->assertInstanceOf(FilterPluginManager::class, $writer->getFilterPluginManager());
    }

    public function testSetFilterPluginManagerRejectsAWrongClass(): void
    {
        $writer = new Mock();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Writer plugin manager must extend Dot\Log\Manager\FilterPluginManager; received stdClass'
        );

        $writer->setFilterPluginManager(stdClass::class);
    }

    public function testFilterPluginBuildsFromTheManager(): void
    {
        $writer = new Mock();

        $this->assertInstanceOf(FilterInterface::class, $writer->filterPlugin('suppress'));
    }

    public function testGetFormatterPluginManagerCreatesADefault(): void
    {
        $writer = new Mock();

        $this->assertInstanceOf(FormatterPluginManager::class, $writer->getFormatterPluginManager());
    }

    public function testSetFormatterPluginManagerRejectsAWrongClass(): void
    {
        $writer = new Mock();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Writer plugin manager must extend Dot\Log\Manager\FormatterPluginManager; received stdClass'
        );

        $writer->setFormatterPluginManager(stdClass::class);
    }

    public function testFormatterPluginBuildsFromTheManager(): void
    {
        $writer = new Mock();

        $this->assertInstanceOf(FormatterInterface::class, $writer->formatterPlugin('simple'));
    }

    public function testSetFormatterAcceptsAPluginName(): void
    {
        $writer = new class extends Mock {
            public function exposeFormatter(): ?FormatterInterface
            {
                return $this->getFormatter();
            }
        };

        $writer->setFormatter('simple');

        $this->assertInstanceOf(Simple::class, $writer->exposeFormatter());
    }

    public function testSetFormatterRejectsAPluginThatIsNotAFormatter(): void
    {
        $writer = new Mock();
        $writer->setFormatterPluginManager($this->permissiveFormatterPlugins());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Formatter must implement Dot\Log\Writer\Formatter\FormatterInterface; received "stdClass"'
        );

        $writer->setFormatter('anything');
    }

    public function testWriteRecordsTheEvent(): void
    {
        $writer = new Mock();

        $writer->write(['message' => 'written']);

        $this->assertSame([['message' => 'written']], $writer->events);
    }

    public function testWriteRethrowsAnExceptionFromDoWrite(): void
    {
        $writer = new class extends Mock {
            public function doWrite(array $event): void
            {
                throw new Exception('doWrite failed');
            }
        };

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('doWrite failed');

        $writer->write(['message' => 'boom']);
    }

    #[WithoutErrorHandler]
    public function testWriteConvertsAWarningIntoARuntimeException(): void
    {
        $writer = new class extends Mock {
            public function doWrite(array $event): void
            {
                fopen(__DIR__ . '/does/not/exist.log', 'r');
            }
        };

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to write');

        $writer->write(['message' => 'boom']);
    }

    #[WithoutErrorHandler]
    public function testWriteKeepsWarningsWhenConversionIsDisabled(): void
    {
        $writer = new class extends Mock {
            public function doWrite(array $event): void
            {
                @fopen(__DIR__ . '/does/not/exist.log', 'r');
                $this->events[] = $event;
            }
        };
        $writer->setConvertWriteErrorsToExceptions(false);

        $writer->write(['message' => 'written']);

        $this->assertCount(1, $writer->events);
    }

    public function testShutdownDoesNothingByDefault(): void
    {
        $writer = new Noop();
        $writer->shutdown();

        $this->assertInstanceOf(Noop::class, $writer);
    }

    public function testNoopDiscardsTheEvent(): void
    {
        $writer = new Noop();

        $writer->write(['message' => 'discarded']);

        $this->assertInstanceOf(Noop::class, $writer);
    }
}
