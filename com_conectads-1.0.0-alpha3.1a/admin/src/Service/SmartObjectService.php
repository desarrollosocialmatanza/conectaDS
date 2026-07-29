<?php
namespace Circular\Component\Circularchat\Administrator\Service;
\defined('_JEXEC') or die;

use Circular\Component\Circularchat\Administrator\Entity\SmartObject;
use Joomla\Database\DatabaseInterface;
use RuntimeException;

final class SmartObjectService
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly ProviderManager $providerManager = new ProviderManager()
    ) {
    }

    public function findProfile(int $id): ?array
    {
        $query = $this->db->getQuery(true)
            ->select('*')
            ->from($this->db->quoteName('#__circularchat_share_profiles'))
            ->where($this->db->quoteName('id') . ' = ' . $id);

        return $this->db->setQuery($query)->loadAssoc() ?: null;
    }

    public function buildFromProfile(int $profileId, mixed $record): SmartObject
    {
        $profile = $this->findProfile($profileId);

        if (!$profile || !(int) $profile['enabled']) {
            throw new RuntimeException('El perfil Smart Object no existe o está desactivado.');
        }

        $configuration = json_decode((string) ($profile['extra_config'] ?? ''), true) ?: [];
        foreach (['primary_field','secondary_field','tertiary_field','status_field','description_field','icon','color','button_text'] as $field) {
            if (isset($profile[$field])) {
                $configuration[$field] = $profile[$field];
            }
        }

        return $this->providerManager
            ->get((string) $profile['provider'])
            ->build((string) $profile['provider_key'], $record, $configuration);
    }
}
