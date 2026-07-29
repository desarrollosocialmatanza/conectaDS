<?php
namespace Circular\Component\Circularchat\Site\Service;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

final class AutomationEngine
{
    public function __construct(private DatabaseInterface $db) {}

    public function runScheduled(?int $ruleId = null, int $limit = 100): array
    {
        $q = $this->db->getQuery(true)
            ->select('*')->from('#__circularchat_automation_rules')
            ->where('enabled=1')->where("trigger_type IN ('task_overdue','task_due_soon')")
            ->order('ordering ASC,id ASC');
        if ($ruleId) $q->where('id=' . (int) $ruleId);
        $rules = (array) $this->db->setQuery($q)->loadAssocList();
        $result = ['rules'=>count($rules),'matched'=>0,'executed'=>0,'skipped'=>0,'errors'=>0];
        foreach ($rules as $rule) {
            $condition = json_decode((string) $rule['conditions'], true) ?: [];
            $hours = max(1, min(720, (int) ($condition['hours'] ?? 24)));
            $statusSql = "t.status IN ('pending','in_progress')";
            $dateSql = $rule['trigger_type'] === 'task_overdue'
                ? 't.due_at IS NOT NULL AND t.due_at < NOW()'
                : 't.due_at IS NOT NULL AND t.due_at >= NOW() AND t.due_at <= DATE_ADD(NOW(), INTERVAL ' . $hours . ' HOUR)';
            $tasks = (array) $this->db->setQuery(
                $this->db->getQuery(true)
                    ->select(['t.*','u.name AS assignee_name','c.title AS conversation_title'])
                    ->from('#__circularchat_tasks AS t')
                    ->join('LEFT','#__users AS u ON u.id=t.assigned_to')
                    ->join('LEFT','#__circularchat_conversations AS c ON c.id=t.conversation_id')
                    ->where($statusSql)->where($dateSql)->order('t.due_at ASC'), 0, $limit
            )->loadAssocList();
            foreach ($tasks as $task) {
                $result['matched']++;
                $dedup = 'task:' . (int)$task['id'] . ':' . $rule['trigger_type'];
                if ($this->alreadyExecuted((int)$rule['id'], $dedup)) { $result['skipped']++; continue; }
                try {
                    $this->executeActions($rule, $task, $dedup);
                    $result['executed']++;
                } catch (\Throwable $e) {
                    $this->log((int)$rule['id'], $dedup, 'error', $e->getMessage(), ['task_id'=>(int)$task['id']]);
                    $result['errors']++;
                }
            }
            $this->touchRule((int)$rule['id']);
        }
        return $result;
    }

    public function runTaskCreated(int $taskId): void
    {
        $task = $this->db->setQuery(
            $this->db->getQuery(true)->select(['t.*','u.name AS assignee_name','c.title AS conversation_title'])
                ->from('#__circularchat_tasks AS t')->join('LEFT','#__users AS u ON u.id=t.assigned_to')
                ->join('LEFT','#__circularchat_conversations AS c ON c.id=t.conversation_id')->where('t.id='.(int)$taskId)
        )->loadAssoc();
        if (!$task) return;
        $rules = (array)$this->db->setQuery($this->db->getQuery(true)->select('*')->from('#__circularchat_automation_rules')->where('enabled=1')->where("trigger_type='task_created'")->order('ordering ASC,id ASC'))->loadAssocList();
        foreach ($rules as $rule) {
            $condition = json_decode((string)$rule['conditions'], true) ?: [];
            if (!empty($condition['priority']) && $condition['priority'] !== 'any' && $condition['priority'] !== $task['priority']) continue;
            if (!empty($condition['only_fabrik']) && empty($task['fabrik_row_id'])) continue;
            $dedup = 'task:' . $taskId . ':created';
            if ($this->alreadyExecuted((int)$rule['id'], $dedup)) continue;
            try { $this->executeActions($rule, $task, $dedup); }
            catch (\Throwable $e) { $this->log((int)$rule['id'],$dedup,'error',$e->getMessage(),['task_id'=>$taskId]); }
            $this->touchRule((int)$rule['id']);
        }
    }

    private function executeActions(array $rule, array $task, string $dedup): void
    {
        $actions = json_decode((string)$rule['actions'], true) ?: [];
        $executed = [];
        if (!empty($actions['set_priority']) && in_array($actions['set_priority'], ['low','normal','high','urgent'], true)) {
            $this->db->setQuery($this->db->getQuery(true)->update('#__circularchat_tasks')->set('priority='.$this->db->quote($actions['set_priority']))->set('updated_at='.$this->db->quote(Factory::getDate()->toSql()))->where('id='.(int)$task['id']))->execute();
            $executed[] = 'priority';
        }
        if (!empty($actions['assign_user_id'])) {
            $uid=(int)$actions['assign_user_id'];
            $member=(int)$this->db->setQuery($this->db->getQuery(true)->select('COUNT(*)')->from('#__circularchat_members')->where('conversation_id='.(int)$task['conversation_id'])->where('user_id='.$uid))->loadResult();
            if ($member) {
                $this->db->setQuery($this->db->getQuery(true)->update('#__circularchat_tasks')->set('assigned_to='.$uid)->set('updated_at='.$this->db->quote(Factory::getDate()->toSql()))->where('id='.(int)$task['id']))->execute();
                $executed[]='assign';
            }
        }
        if (!empty($actions['post_message'])) {
            $message = $this->render((string)$actions['post_message'], $task);
            $metadata = json_encode(['version'=>1,'type'=>'automation','rule_id'=>(int)$rule['id'],'task_id'=>(int)$task['id']], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            $now=Factory::getDate()->toSql();
            $creator=(int)($rule['created_by'] ?: $task['created_by']);
            $q=$this->db->getQuery(true)->insert('#__circularchat_messages')->columns($this->db->quoteName(['conversation_id','user_id','message','metadata','created_at','deleted']))->values((int)$task['conversation_id'].','.$creator.','.$this->db->quote($message).','.$this->db->quote($metadata).','.$this->db->quote($now).',0');
            $this->db->setQuery($q)->execute();
            $this->db->setQuery($this->db->getQuery(true)->update('#__circularchat_conversations')->set('updated_at='.$this->db->quote($now))->where('id='.(int)$task['conversation_id']))->execute();
            $executed[]='message';
        }
        $this->log((int)$rule['id'],$dedup,'success','Acciones ejecutadas: '.implode(', ',$executed),['task_id'=>(int)$task['id'],'actions'=>$executed]);
    }

    private function render(string $text, array $task): string
    {
        $replace=['{tarea}'=>(string)$task['title'],'{responsable}'=>(string)($task['assignee_name'] ?: 'Sin asignar'),'{vencimiento}'=>(string)($task['due_at'] ?: 'Sin fecha'),'{prioridad}'=>(string)$task['priority'],'{conversacion}'=>(string)($task['conversation_title'] ?: ('Conversación #'.$task['conversation_id']))];
        return mb_substr(strtr($text,$replace),0,4000);
    }

    private function alreadyExecuted(int $ruleId, string $key): bool
    { return (bool)$this->db->setQuery($this->db->getQuery(true)->select('COUNT(*)')->from('#__circularchat_automation_logs')->where('rule_id='.$ruleId)->where('dedup_key='.$this->db->quote($key))->where("status='success'"))->loadResult(); }
    private function touchRule(int $id): void
    { $this->db->setQuery($this->db->getQuery(true)->update('#__circularchat_automation_rules')->set('last_run_at='.$this->db->quote(Factory::getDate()->toSql()))->where('id='.$id))->execute(); }
    private function log(int $ruleId,string $key,string $status,string $message,array $context=[]): void
    { $now=Factory::getDate()->toSql(); $q=$this->db->getQuery(true)->insert('#__circularchat_automation_logs')->columns($this->db->quoteName(['rule_id','dedup_key','status','message','context','created_at']))->values($ruleId.','.$this->db->quote($key).','.$this->db->quote($status).','.$this->db->quote(mb_substr($message,0,1000)).','.$this->db->quote(json_encode($context,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)).','.$this->db->quote($now)); $this->db->setQuery($q)->execute(); }
}
