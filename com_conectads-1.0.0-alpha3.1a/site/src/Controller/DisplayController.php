<?php
namespace Circular\Component\Circularchat\Site\Controller;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;

final class DisplayController extends BaseController
{
    protected $default_view = 'workspace';

    public function display($cachable = false, $urlparams = []): BaseController
    {
        if (Factory::getApplication()->getIdentity()->guest) {
            Factory::getApplication()->enqueueMessage('Debe iniciar sesión para utilizar ConectaDS.', 'warning');
            Factory::getApplication()->redirect('index.php?option=com_users&view=login');
        }
        return parent::display($cachable, $urlparams);
    }
}
