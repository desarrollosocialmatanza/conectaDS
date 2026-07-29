<?php
namespace Circular\Component\Circularchat\Administrator\Provider;
\defined('_JEXEC') or die;

use Circular\Component\Circularchat\Administrator\Entity\SmartObject;

abstract class AbstractProvider
{
    abstract public function getName(): string;

    abstract public function supports(string $providerKey): bool;

    abstract public function build(string $providerKey, mixed $record, array $configuration = []): SmartObject;
}
