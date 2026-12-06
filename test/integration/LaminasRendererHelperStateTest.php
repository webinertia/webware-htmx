<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Htmx;

use Laminas\ServiceManager\Factory\InvokableFactory;
use Laminas\ServiceManager\ServiceManager;
use Laminas\View\HelperPluginManager;
use Laminas\View\HelperPluginManagerInterface;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\View\Resolver\TemplateMapResolver;
use Mezzio\LaminasView\LayoutHelper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Htmx\View\LaminasRenderer;

#[CoversClass(LaminasRenderer::class)]
final class LaminasRendererHelperStateTest extends TestCase
{
    private const string TEMPLATES = __DIR__ . '/templates';

    #[Test]
    public function renderResetsTheHelperStateAfterTheBodyLayer(): void
    {
        $helpers = $this->createMock(HelperPluginManagerInterface::class);
        $helpers->expects(self::once())->method('resetState');
        $helpers->method('get')->willReturn(new LayoutHelper());

        $renderer = new LaminasRenderer($this->createRenderer(), $helpers, null, 'body::default');

        self::assertSame('<body>Hello World</body>', $renderer->render('page::home', ['name' => 'World']));
    }

    #[Test]
    public function renderResetsTheHelperStateWhenTheBodyLayerIsSkipped(): void
    {
        $helpers = $this->createMock(HelperPluginManagerInterface::class);
        $helpers->expects(self::once())->method('resetState');
        $helpers->method('get')->willReturn(new LayoutHelper());

        $renderer = new LaminasRenderer($this->createRenderer(), $helpers, null, 'body::default');

        self::assertSame('Hello World', $renderer->render('page::home', ['name' => 'World', 'body' => false]));
    }

    private function createRenderer(): PhpRenderer
    {
        $helpers = new HelperPluginManager(new ServiceManager(), [
            'factories' => [LayoutHelper::class => InvokableFactory::class],
        ]);

        $map = [
            'page::home'    => self::TEMPLATES . '/page/home.phtml',
            'body::default' => self::TEMPLATES . '/body/default.phtml',
        ];

        return new PhpRenderer($helpers, new TemplateMapResolver($map), false);
    }
}
