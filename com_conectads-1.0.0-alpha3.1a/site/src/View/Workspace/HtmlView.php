<?php
namespace Circular\Component\Circularchat\Site\View\Workspace;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

final class HtmlView extends BaseHtmlView
{
    public object $user;
    public array $summary = [];
    public array $tasks = [];
    public array $conversations = [];

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        $this->user = $app->getIdentity();
        $model = $this->getModel();
        $this->summary = $model->getSummary((int) $this->user->id);
        $this->tasks = $model->getRecentTasks((int) $this->user->id);
        $this->conversations = $model->getRecentConversations((int) $this->user->id);

        $wa = $app->getDocument()->getWebAssetManager();
        $wa->useStyle('com_circularchat.workspace')
            ->useScript('com_circularchat.workspace');

        $app->getDocument()->setTitle('Workspace · ConectaDS');
        parent::display($tpl);
    }
}
