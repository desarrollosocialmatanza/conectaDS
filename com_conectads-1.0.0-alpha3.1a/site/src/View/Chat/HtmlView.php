<?php
namespace Circular\Component\Circularchat\Site\View\Chat;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

final class HtmlView extends BaseHtmlView
{
    public int $userId;
    public string $tokenName;
    public string $ajaxUrl;

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        $this->userId = (int) $app->getIdentity()->id;
        $this->tokenName = Session::getFormToken();
        $this->ajaxUrl = Route::_('index.php?option=com_circularchat&task=ajax.', false);

        $wa = $app->getDocument()->getWebAssetManager();
        $wa->useStyle('com_circularchat.chat');
        $wa->useScript('com_circularchat.chat');

        $params = ComponentHelper::getParams('com_circularchat');
        $app->getDocument()->addScriptOptions('com_circularchat', [
            'userId' => $this->userId,
            'token' => $this->tokenName,
            'ajaxBase' => $this->ajaxUrl,
            'rootUrl' => rtrim(Uri::root(), '/'),
            'attachmentMaxMb' => max(1, min(50, (int) $params->get('attachment_max_mb', 10))),
            'attachmentExtensions' => (string) $params->get('attachment_extensions', 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png'),
        ]);

        parent::display($tpl);
    }
}
