<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\TestAsset\Template;

use Mezzio\Template\TemplatePath;
use Mezzio\Template\TemplateRendererInterface;
use Override;

/**
 * A renderer that records what it was asked to render and returns a fixed body, for version 2 or 3 of
 * mezzio-template.
 */
final class RecordingTemplates implements TemplateRendererInterface
{
    public ?string $name = null;

    /**
     * @var array<array-key, mixed>|object
     */
    public array|object $params = [];

    /**
     * Every template rendered, as its name and its params, in turn.
     *
     * @var list<array{string, array<array-key, mixed>|object}>
     */
    public array $rendered = [];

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
        $this->name       = $name;
        $this->params     = $params;
        $this->rendered[] = [$name, $params];

        return '<p>the cart</p>';
    }
}
