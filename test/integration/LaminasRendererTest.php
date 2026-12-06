<?php

declare(strict_types=1);

namespace WebwareTestIntegration\Htmx;

use Laminas\ServiceManager\Factory\InvokableFactory;
use Laminas\ServiceManager\ServiceManager;
use Laminas\View\HelperPluginManager;
use Laminas\View\Model\ModelInterface;
use Laminas\View\Model\ViewModel;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\View\Resolver\TemplateMapResolver;
use Mezzio\LaminasView\LayoutHelper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\Htmx\View\LaminasRenderer;

#[CoversClass(LaminasRenderer::class)]
final class LaminasRendererTest extends TestCase
{
    private const string TEMPLATES = __DIR__ . '/templates';

    #[Test]
    public function renderFallsBackToTheDefaultLayoutWhenTheProvidedLayoutIsEmpty(): void
    {
        $renderer = $this->createRenderer(
            body  : 'body::default',
            layout: 'layout::default',
        );

        $model = new ViewModel(['name' => 'World'], 'page::home');
        $model->setVariable('layout', '');

        self::assertSame('<html><body>Hello World</body></html>', $renderer->render('page::home', $model));
    }

    #[Test]
    public function renderFallsBackToTheDefaultLayoutWhenTheProvidedModelHasNoTemplate(): void
    {
        $renderer = $this->createRenderer(
            body  : 'body::default',
            layout: 'layout::default',
        );

        $model = new ViewModel(['name' => 'World'], 'page::home');
        $model->setVariable('layout', new ViewModel([], ''));

        self::assertSame('<html><body>Hello World</body></html>', $renderer->render('page::home', $model));
    }

    #[Test]
    public function renderMergesTheDefaultLayoutVariablesWithTheHelperVariables(): void
    {
        $renderer = $this->createRenderer(
            body  : 'body::default',
            layout: new ViewModel(['marker' => 'm1'], 'layout::vars'),
        );

        self::assertSame(
            '<html data-marker="m1"><body>Hello World</body></html>',
            $renderer->render('page::home', ['name' => 'World']),
        );
    }

    #[Test]
    public function renderMergesTheProvidedLayoutVariablesWithTheHelperVariables(): void
    {
        // The helper's variables win on a shared key, and the provided layout's own
        // keys survive: neither operand can be dropped from the merge.
        $layoutHelper = new LayoutHelper();
        // Invoking with no template hands back the layout view model the helper keeps,
        // which is where prepareLayout() reads its variables from.
        $layoutHelper()->setVariables(['marker' => 'from-helper']);

        $helpers = new HelperPluginManager(new ServiceManager(), [
            'services' => [LayoutHelper::class => $layoutHelper],
        ]);
        $php = new PhpRenderer(
            $helpers,
            new TemplateMapResolver([
                'page::home'  => self::TEMPLATES . '/page/home.phtml',
                'layout::two' => self::TEMPLATES . '/layout/two.phtml',
            ]),
            false,
        );
        $renderer = new LaminasRenderer($php, $helpers, null, 'body::default');

        $model = new ViewModel(['name' => 'World'], 'page::home');
        $model->setVariable('body', false);
        $model->setVariable('layout', new ViewModel(
            ['marker' => 'from-model', 'extra' => 'kept'],
            'layout::two',
        ));

        self::assertSame(
            '<html data-marker="from-helper" data-extra="kept">Hello World</html>',
            $renderer->render('page::home', $model),
        );
    }

    #[Test]
    public function renderSkipsTheBodyLayerWhenDisabled(): void
    {
        $renderer = $this->createRenderer(
            body: 'body::default',
        );

        self::assertSame(
            'Hello World',
            $renderer->render('page::home', ['name' => 'World', 'body' => false]),
        );
    }

    #[Test]
    public function renderWrapsPageContentInTheConfiguredBodyLayer(): void
    {
        $renderer = $this->createRenderer(
            body: 'body::default',
        );

        self::assertSame(
            '<body>Hello World</body>',
            $renderer->render('page::home', ['name' => 'World']),
        );
    }

    #[Test]
    public function renderWrapsTheBodyInAModelLayoutRequestedByTheModel(): void
    {
        $renderer = $this->createRenderer(
            body: 'body::default',
        );

        $model = new ViewModel(['name' => 'World'], 'page::home');
        $model->setVariable('body', false);
        $model->setVariable('layout', new ViewModel([], 'layout::default'));

        self::assertSame('<html>Hello World</html>', $renderer->render('page::home', $model));
    }

    #[Test]
    public function renderWrapsTheBodyInAStringLayoutRequestedByTheModel(): void
    {
        // With the body layer disabled the page model itself reaches the layout
        // resolution, so the template name it carries is what wraps the output. No
        // default layout is configured.
        $renderer = $this->createRenderer(
            body: 'body::default',
        );

        $model = new ViewModel(['name' => 'World'], 'page::home');
        $model->setVariable('body', false);
        $model->setVariable('layout', 'layout::default');

        self::assertSame('<html>Hello World</html>', $renderer->render('page::home', $model));
    }

    #[Test]
    public function renderWrapsTheBodyInTheConfiguredLayout(): void
    {
        $renderer = $this->createRenderer(
            body  : 'body::default',
            layout: 'layout::default',
        );

        self::assertSame(
            '<html><body>Hello World</body></html>',
            $renderer->render('page::home', ['name' => 'World']),
        );
    }

    private function createRenderer(?string $body, ModelInterface|string|null $layout = null): LaminasRenderer
    {
        $map = [
            'page::home'      => self::TEMPLATES . '/page/home.phtml',
            'body::default'   => self::TEMPLATES . '/body/default.phtml',
            'layout::default' => self::TEMPLATES . '/layout/default.phtml',
            'layout::vars'    => self::TEMPLATES . '/layout/vars.phtml',
        ];

        $helpers = new HelperPluginManager(new ServiceManager(), [
            'factories' => [LayoutHelper::class => InvokableFactory::class],
        ]);
        $php = new PhpRenderer($helpers, new TemplateMapResolver($map), false);

        return new LaminasRenderer($php, $helpers, $layout, $body);
    }
}
