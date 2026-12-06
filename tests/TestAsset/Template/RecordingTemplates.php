<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\TestAsset\Template;

use Mezzio\Template\TemplateRendererInterface;
use Override;

/**
 * A renderer that records what it was asked to render and returns a fixed body.
 */
final class RecordingTemplates implements TemplateRendererInterface
{
    public ?string $name = null;

    /**
     * @var array<mixed>|object
     */
    public array|object $params = [];

    #[Override]
    public function addDefaultParam(string $templateName, string $param, mixed $value): void {}

    #[Override]
    public function render(string $name, array|object $params = []): string
    {
        $this->name   = $name;
        $this->params = $params;

        return '<p>the cart</p>';
    }
}
