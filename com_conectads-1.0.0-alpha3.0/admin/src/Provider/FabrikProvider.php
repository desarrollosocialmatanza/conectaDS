<?php
namespace Circular\Component\Circularchat\Administrator\Provider;
\defined('_JEXEC') or die;

use Circular\Component\Circularchat\Administrator\Entity\SmartObject;
use RuntimeException;

final class FabrikProvider extends AbstractProvider
{
    public function getName(): string
    {
        return 'fabrik';
    }

    public function supports(string $providerKey): bool
    {
        return $providerKey !== '';
    }

    public function build(string $providerKey, mixed $record, array $configuration = []): SmartObject
    {
        if (!is_array($record) && !is_object($record)) {
            throw new RuntimeException('El registro de Fabrik debe ser un array u objeto.');
        }

        $data = (array) $record;
        $read = static fn (?string $field): ?string => $field && array_key_exists($field, $data)
            ? trim((string) $data[$field])
            : null;

        $title = $read($configuration['primary_field'] ?? null) ?: ('Registro ' . $providerKey);

        return new SmartObject(
            provider: $this->getName(),
            providerKey: $providerKey,
            title: $title,
            subtitle: $read($configuration['secondary_field'] ?? null),
            status: $read($configuration['status_field'] ?? null),
            description: $read($configuration['description_field'] ?? null),
            icon: $configuration['icon'] ?? 'icon-database',
            color: $configuration['color'] ?? null,
            buttonText: $configuration['button_text'] ?? 'Ver registro',
            url: $configuration['url'] ?? null,
            metadata: ['source' => 'fabrik', 'provider_key' => $providerKey]
        );
    }
}
