<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Shared\Infrastructure\Monolog\ConfigurableLogHandlerFactory;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\FormattableHandlerInterface;
use Monolog\Handler\HandlerInterface;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use PHPUnit\Framework\TestCase;

final class ConfigurableLogHandlerFactoryTest extends TestCase
{
    public function testDailyChannelUsesRotatingFileHandler(): void
    {
        $handler = $this->factory(channel: 'daily', maxFiles: 7)->create();

        self::assertInstanceOf(RotatingFileHandler::class, $handler);
        self::assertInstanceOf(HandlerInterface::class, $handler);
        self::assertSame(Level::Debug, $handler->getLevel());
    }

    public function testSingleChannelUsesStreamHandler(): void
    {
        $handler = $this->factory(channel: 'single', level: 'warning')->create();

        self::assertInstanceOf(StreamHandler::class, $handler);
        self::assertNotInstanceOf(RotatingFileHandler::class, $handler);
        self::assertSame(Level::Warning, $handler->getLevel());
    }

    public function testStderrChannelUsesJsonFormatter(): void
    {
        $handler = $this->factory(channel: 'stderr', environment: 'prod', level: 'error')->create();

        self::assertInstanceOf(StreamHandler::class, $handler);
        self::assertInstanceOf(FormattableHandlerInterface::class, $handler);
        self::assertInstanceOf(JsonFormatter::class, $handler->getFormatter());
        self::assertSame(Level::Error, $handler->getLevel());
    }

    public function testInvalidChannelIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('LOG_CHANNEL inválido');

        $this->factory(channel: 'slack')->create();
    }

    private function factory(
        string $channel = 'daily',
        string $level = 'debug',
        int $maxFiles = 14,
        string $environment = 'dev',
    ): ConfigurableLogHandlerFactory {
        return new ConfigurableLogHandlerFactory(
            logsDir: sys_get_temp_dir(),
            environment: $environment,
            channel: $channel,
            level: $level,
            maxFiles: $maxFiles,
        );
    }
}
