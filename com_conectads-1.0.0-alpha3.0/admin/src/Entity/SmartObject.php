<?php
namespace Circular\Component\Circularchat\Administrator\Entity;
\defined('_JEXEC') or die;

final class SmartObject
{
    public function __construct(
        public readonly string $provider,
        public readonly string $providerKey,
        public readonly string $title,
        public readonly ?string $subtitle = null,
        public readonly ?string $status = null,
        public readonly ?string $description = null,
        public readonly ?string $icon = null,
        public readonly ?string $color = null,
        public readonly ?string $buttonText = null,
        public readonly ?string $url = null,
        public readonly array $metadata = []
    ) {
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
