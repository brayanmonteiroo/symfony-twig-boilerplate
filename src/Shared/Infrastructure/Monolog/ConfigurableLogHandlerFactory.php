<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Monolog;

use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\HandlerInterface;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class ConfigurableLogHandlerFactory
{
    private const array CHANNELS = ['single', 'daily', 'stderr'];
    private const array LEVELS = ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'];

    public function __construct(
        #[Autowire('%kernel.logs_dir%')]
        private string $logsDir,
        #[Autowire('%kernel.environment%')]
        private string $environment,
        #[Autowire('%env(LOG_CHANNEL)%')]
        private string $channel,
        #[Autowire('%env(LOG_LEVEL)%')]
        private string $level,
        #[Autowire('%env(int:LOG_MAX_FILES)%')]
        private int $maxFiles,
    ) {
    }

    public function create(): HandlerInterface
    {
        $channel = strtolower(trim($this->channel));
        if (!\in_array($channel, self::CHANNELS, true)) {
            throw new \InvalidArgumentException(\sprintf('LOG_CHANNEL inválido: "%s". Use single, daily ou stderr.', $this->channel));
        }

        $levelName = strtolower(trim($this->level));
        if (!\in_array($levelName, self::LEVELS, true)) {
            throw new \InvalidArgumentException(\sprintf('LOG_LEVEL inválido: "%s". Use debug, info, notice, warning, error, critical, alert ou emergency.', $this->level));
        }

        if ($this->maxFiles < 0) {
            throw new \InvalidArgumentException('LOG_MAX_FILES deve ser 0 (sem limite) ou um número positivo de dias.');
        }

        $level = Level::fromName($levelName);
        $handler = match ($channel) {
            'single' => new StreamHandler($this->logFile(), $level),
            'daily' => new RotatingFileHandler($this->logFile(), $this->maxFiles, $level),
            'stderr' => new StreamHandler('php://stderr', $level),
        };

        if ('prod' === $this->environment || 'stderr' === $channel) {
            $handler->setFormatter(new JsonFormatter());
        }

        return $handler;
    }

    private function logFile(): string
    {
        return $this->logsDir.'/'.$this->environment.'.log';
    }
}
