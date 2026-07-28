<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Circular\Plugin\System\Conectadsshare\Extension\Conectadsshare;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, static function (Container $container) {
            $plugin = new Conectadsshare(
                $container->get('dispatcher'),
                (array) PluginHelper::getPlugin('system', 'conectadsshare')
            );
            $plugin->setApplication(Factory::getApplication());
            return $plugin;
        });
    }
};
