<?php
namespace Circular\Component\Circularchat\Administrator\View\Automations;
\defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Database\DatabaseInterface;
final class HtmlView extends BaseHtmlView
{
 public array $rules=[]; public array $logs=[]; public array $users=[]; public ?array $editRule=null;
 public function display($tpl=null): void {
  $db=Factory::getContainer()->get(DatabaseInterface::class); $app=Factory::getApplication();
  $this->rules=(array)$db->setQuery($db->getQuery(true)->select('r.*,u.name AS author_name,(SELECT COUNT(*) FROM #__circularchat_automation_logs l WHERE l.rule_id=r.id AND l.status='.$db->quote('success').') AS success_count')->from('#__circularchat_automation_rules AS r')->join('LEFT','#__users AS u ON u.id=r.created_by')->order('r.ordering ASC,r.id DESC'))->loadAssocList();
  $this->logs=(array)$db->setQuery($db->getQuery(true)->select('l.*,r.title AS rule_title')->from('#__circularchat_automation_logs AS l')->join('LEFT','#__circularchat_automation_rules AS r ON r.id=l.rule_id')->order('l.id DESC'),0,50)->loadAssocList();
  $this->users=(array)$db->setQuery($db->getQuery(true)->select('id,name,username')->from('#__users')->where('block=0')->order('name'))->loadAssocList();
  $id=$app->input->getInt('edit'); if($id)$this->editRule=$db->setQuery($db->getQuery(true)->select('*')->from('#__circularchat_automation_rules')->where('id='.$id))->loadAssoc()?:null;
  parent::display($tpl);
 }
}
