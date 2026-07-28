<?php
namespace Circular\Component\Circularchat\Administrator\Service;
\defined('_JEXEC') or die;

use Circular\Component\Circularchat\Administrator\Provider\AbstractProvider;
use Circular\Component\Circularchat\Administrator\Provider\FabrikProvider;
use RuntimeException;

final class ProviderManager
{
    /** @var array<string, AbstractProvider> */
    private array $providers = [];

    public function __construct()
    {
        $this->register(new FabrikProvider());
    }

    public function register(AbstractProvider $provider): void
    {
        $this->providers[$provider->getName()] = $provider;
    }

    public function get(string $name): AbstractProvider
    {
        if (!isset($this->providers[$name])) {
            throw new RuntimeException('Proveedor Smart Object no registrado: ' . $name);
        }

        return $this->providers[$name];
    }

    public function all(): array
    {
        return $this->providers;
    }
}
