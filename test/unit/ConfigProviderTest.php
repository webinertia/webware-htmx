<?php

declare(strict_types=1);

namespace WebwareTest\Htmx;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Htmx\ConfigProvider;
use Webware\Htmx\Http\Middleware\Container\DetectAjaxRequestMiddlewareFactory;
use Webware\Htmx\Http\Middleware\DetectAjaxRequestMiddleware;

use function dirname;
use function realpath;

#[CoversClass(ConfigProvider::class)]
final class ConfigProviderTest extends TestCase
{
    #[Test]
    public function invokeMapsTheDefaultBodyTemplateToItsFile(): void
    {
        $config = new ConfigProvider()();

        $path = $config['templates']['map']['body::default'] ?? null;

        self::assertIsString($path);
        self::assertSame(
            realpath(dirname(
                path  : __DIR__,
                levels: 2,
            )
                . '/templates/default/body/default.phtml'),
            realpath($path),
        );
        self::assertSame('body::default', $config['templates']['body']);
    }

    #[Test]
    public function invokeRegistersTheAjaxDetectionMiddlewareFactory(): void
    {
        $config = new ConfigProvider()();

        self::assertSame(
            DetectAjaxRequestMiddlewareFactory::class,
            $config['dependencies']['factories'][DetectAjaxRequestMiddleware::class] ?? null,
        );
    }
}
