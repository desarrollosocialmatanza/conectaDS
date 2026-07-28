<?php
namespace Circular\Component\Circularchat\Administrator\Service;

defined('_JEXEC') or die;

/**
 * Identidad pública centralizada durante la transición a ConectaDS 1.0.
 * Los identificadores internos se conservan por compatibilidad.
 */
final class ProductIdentity
{
    public const PRODUCT_NAME = 'ConectaDS';
    public const PRODUCT_VERSION = '1.0.0-alpha3.0';
    public const LEGACY_COMPONENT = 'com_circularchat';
    public const LEGACY_DATABASE_PREFIX = '#__circularchat_';
}
