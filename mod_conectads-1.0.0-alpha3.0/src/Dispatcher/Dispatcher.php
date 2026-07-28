<?php
namespace Circular\Module\Conectads\Site\Dispatcher;
\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Factory;
use Joomla\CMS\Session\Session;

final class Dispatcher extends AbstractModuleDispatcher
{
    protected function getLayoutData(): array
    {
        $data = parent::getLayoutData();
        $app = Factory::getApplication();
        $data['guest'] = $app->getIdentity()->guest;
        $data['tokenName'] = Session::getFormToken();
        $data['endpoint'] = 'index.php?option=com_circularchat&task=ajax.notifications&format=json';
        $data['chatUrl'] = 'index.php?option=com_circularchat';
        return $data;
    }
}
