<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\TestAsset\Template;

use Mezzio\Template\TemplatePath;
use Mezzio\Template\TemplateRendererInterface;
use Override;
use RuntimeException;

/**
 * A renderer that cannot render anything, for version 2 or 3 of mezzio-template.
 */
final class FailingTemplates implements TemplateRendererInterface
{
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
        throw new RuntimeException("The template {$name} could not be found");
    }
}
