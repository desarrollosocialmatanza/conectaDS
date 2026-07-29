<?php
\defined('_JEXEC') or die;

use Circular\Component\Circularchat\Administrator\Extension\CircularchatComponent;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('Circular\\Component\\Circularchat'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('Circular\\Component\\Circularchat'));
        $container->set(ComponentInterface::class, static function (Container $container): ComponentInterface {
            $component = new CircularchatComponent($container->get(ComponentDispatcherFactoryInterface::class));
            $component->setMVCFactory($container->get(MVCFactoryInterface::class));
            return $component;
        });
    }
};
