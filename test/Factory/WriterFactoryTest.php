<?php

declare(strict_types=1);

namespace DotTest\Log\Factory;

use Dot\Log\Factory\WriterFactory;
use Dot\Log\Manager\FilterPluginManager;
use Dot\Log\Manager\FormatterPluginManager;
use Dot\Log\Writer\AbstractWriter;
use Dot\Log\Writer\Stream;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

class WriterFactoryTest extends TestCase
{
    private ContainerInterface|Stub $container;

    /**
     * @throws Exception
     */
    protected function setUp(): void
    {
        $this->container = $this->createStub(ContainerInterface::class);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testWillInstantiate(): void
    {
        $factory = (new WriterFactory())(
            $this->container,
            Stream::class,
            ['stream' => __DIR__ . '/../../log/dk.log']
        );

        $this->assertInstanceOf(AbstractWriter::class, $factory);
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testWillResolveNamedManagersFromTheContainer(): void
    {
        $filterManager    = new FilterPluginManager(new ServiceManager());
        $formatterManager = new FormatterPluginManager(new ServiceManager());

        $container = $this->createStub(ContainerInterface::class);
        $container->method('get')->willReturnMap([
            ['MyFilterManager', $filterManager],
            ['MyFormatterManager', $formatterManager],
        ]);

        $writer = (new WriterFactory())($container, Stream::class, [
            'stream'            => __DIR__ . '/../../log/dk.log',
            'filter_manager'    => 'MyFilterManager',
            'formatter_manager' => 'MyFormatterManager',
        ]);

        $this->assertInstanceOf(AbstractWriter::class, $writer);
        $this->assertSame($filterManager, $writer->getFilterPluginManager());
        $this->assertSame($formatterManager, $writer->getFormatterPluginManager());
    }

    /**
     * @throws ContainerExceptionInterface
     */
    public function testWillFallBackToTheDefaultManagerServices(): void
    {
        $filterManager    = new FilterPluginManager(new ServiceManager());
        $formatterManager = new FormatterPluginManager(new ServiceManager());

        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturnMap([
            ['LogFilterManager', true],
            ['LogFormatterManager', true],
        ]);
        $container->method('get')->willReturnMap([
            ['LogFilterManager', $filterManager],
            ['LogFormatterManager', $formatterManager],
        ]);

        $writer = (new WriterFactory())($container, Stream::class, [
            'stream' => __DIR__ . '/../../log/dk.log',
        ]);

        $this->assertSame($filterManager, $writer->getFilterPluginManager());
        $this->assertSame($formatterManager, $writer->getFormatterPluginManager());
    }
}
