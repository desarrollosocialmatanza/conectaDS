<?php
namespace Circular\Component\Circularchat\Administrator\Controller;
\defined('_JEXEC') or die;
use Circular\Component\Circularchat\Site\Service\AutomationEngine;
use Joomla\CMS\Factory; use Joomla\CMS\MVC\Controller\BaseController; use Joomla\CMS\Router\Route; use Joomla\CMS\Session\Session; use Joomla\Database\DatabaseInterface;
final class AutomationsController extends BaseController
{
 private function guard(): array { Session::checkToken() or jexit('Token inválido'); $app=Factory::getApplication(); $user=$app->getIdentity(); if(!$user->authorise('core.manage','com_circularchat')) throw new \RuntimeException('Sin permisos.',403); return [$app,$user,Factory::getContainer()->get(DatabaseInterface::class)]; }
 private function go(): string { return Route::_('index.php?option=com_circularchat&view=automations',false); }
 public function save(): void { [$app,$user,$db]=$this->guard(); $id=$app->input->post->getInt('id'); $title=trim($app->input->post->getString('title')); $trigger=$app->input->post->getCmd('trigger_type'); if($title===''||!in_array($trigger,['task_created','task_overdue','task_due_soon'],true)){ $app->enqueueMessage('Complete el nombre y seleccione un disparador válido.','warning'); $this->setRedirect($this->go()); return; }
  $conditions=['priority'=>$app->input->post->getCmd('condition_priority','any'),'only_fabrik'=>$app->input->post->getInt('only_fabrik',0),'hours'=>max(1,$app->input->post->getInt('hours',24))];
  $actions=['post_message'=>trim($app->input->post->getString('post_message')),'set_priority'=>$app->input->post->getCmd('set_priority',''),'assign_user_id'=>$app->input->post->getInt('assign_user_id',0)];
  if($actions['post_message']===''&&$actions['set_priority']===''&&$actions['assign_user_id']<1){$app->enqueueMessage('Configure al menos una acción.','warning');$this->setRedirect($this->go());return;}
  $now=Factory::getDate()->toSql(); $obj=(object)['title'=>$title,'description'=>trim($app->input->post->getString('description')),'trigger_type'=>$trigger,'conditions'=>json_encode($conditions,JSON_UNESCAPED_UNICODE),'actions'=>json_encode($actions,JSON_UNESCAPED_UNICODE),'enabled'=>$app->input->post->getInt('enabled',1),'ordering'=>$app->input->post->getInt('ordering',0),'modified_at'=>$now,'modified_by'=>(int)$user->id];
  if($id){$obj->id=$id;$db->updateObject('#__circularchat_automation_rules',$obj,'id');}else{$obj->created_at=$now;$obj->created_by=(int)$user->id;$db->insertObject('#__circularchat_automation_rules',$obj,'id');}
  $app->enqueueMessage($id?'Regla actualizada.':'Regla creada.','success');$this->setRedirect($this->go()); }
 public function toggle(): void {[$app,$user,$db]=$this->guard();$id=$app->input->post->getInt('id');$db->setQuery($db->getQuery(true)->update('#__circularchat_automation_rules')->set('enabled=1-enabled')->where('id='.$id))->execute();$app->enqueueMessage('Estado de la regla actualizado.','message');$this->setRedirect($this->go());}
 public function delete(): void {[$app,$user,$db]=$this->guard();$id=$app->input->post->getInt('id');$db->setQuery($db->getQuery(true)->delete('#__circularchat_automation_rules')->where('id='.$id))->execute();$app->enqueueMessage('Regla eliminada.','message');$this->setRedirect($this->go());}
 public function run(): void {[$app,$user,$db]=$this->guard();$id=$app->input->post->getInt('id')?:null;$r=(new AutomationEngine($db))->runScheduled($id);$app->enqueueMessage('Ejecución finalizada: '.$r['executed'].' acciones, '.$r['skipped'].' omitidas y '.$r['errors'].' errores.',$r['errors']?'warning':'success');$this->setRedirect($this->go());}
}
