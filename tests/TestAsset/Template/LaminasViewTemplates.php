<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\TestAsset\Template;

use Laminas\View\Model\ViewModel;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\View\Resolver\TemplateMapResolver;
use Mezzio\Template\TemplatePath;
use Mezzio\Template\TemplateRendererInterface;
use Override;

use function explode;
use function is_array;

/**
 * Renders "namespace::name" templates with laminas-view from the namespace paths a config provider gives, as
 * mezzio-laminasviewrenderer does, without a layout, for version 2 or 3 of mezzio-template.
 */
final readonly class LaminasViewTemplates implements TemplateRendererInterface
{
    /**
     * @param array<string, list<string>> $paths
     */
    public function __construct(
        private array $paths,
    ) {}

    #[Override]
    public function addDefaultParam(string $templateName, string $param, mixed $value): void {}

    /**
     * Version 2 of the interface has it; version 3 doesn't.
     */
    public function addPath(string $path, ?string $namespace = null): void {}

    /**
     * Version 2 of the interface has it; version 3 doesn't.
     *
     * @return list<TemplatePath>
     */
    public function getPaths(): array
    {
        return [];
    }

    #[Override]
    public function render(string $name, $params = []): string
    {
        [$namespace, $template] = explode('::', $name, limit: 2);
        $renderer = new PhpRenderer();
        $renderer->setResolver(new TemplateMapResolver([
            $name => "{$this->paths[$namespace][0]}/{$template}.phtml",
        ]));
        $model = new ViewModel(is_array($params) ? $params : []);
        $model->setTemplate($name);

        return $renderer->render($model);
    }
}
