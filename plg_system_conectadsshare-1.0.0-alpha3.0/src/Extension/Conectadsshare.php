<?php
namespace Circular\Plugin\System\Conectadsshare\Extension;
\defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;

final class Conectadsshare extends CMSPlugin
{
    protected $autoloadLanguage = true;
    public function onBeforeCompileHead(): void
    {
        $app=$this->getApplication(); if(!$app->isClient('site')||$app->getIdentity()->guest)return;
        $input=$app->getInput(); if($input->getCmd('option')!=='com_fabrik')return;
        $document=$app->getDocument(); if(!method_exists($document,'getWebAssetManager'))return;
        $listId=$input->getInt('listid',$input->getInt('list_id',0));
        $profile=null;
        if($listId>0){try{$db=Factory::getContainer()->get(DatabaseInterface::class);$q=$db->getQuery(true)->select('*')->from('#__circularchat_share_profiles')->where('provider='.$db->quote('fabrik'))->where('provider_key='.$db->quote((string)$listId))->where('enabled=1')->order('ordering ASC,id ASC');$profile=$db->setQuery($q,0,1)->loadAssoc()?:null;}catch(\Throwable $e){$profile=null;}}
        $wa=$document->getWebAssetManager();
        $wa->registerAndUseStyle('plg_system_conectadsshare.style','plg_system_conectadsshare/share.css',['version'=>'0.9.6']);
        $wa->registerAndUseScript('plg_system_conectadsshare.script','plg_system_conectadsshare/share.js',['version'=>'0.9.6'],['defer'=>true],['core']);
        $document->addScriptOptions('plg_system_conectadsshare',[
          'ajaxBase'=>Route::_('index.php?option=com_circularchat&task=ajax.',false),'token'=>Session::getFormToken(),'rootUrl'=>rtrim(Uri::root(),'/'),'listId'=>$listId,'label'=>'Compartir mediante ConectaDS','profile'=>$profile
        ]);
    }
}
