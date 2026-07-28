<?php
namespace Circular\Component\Circularchat\Site\Controller;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Filesystem\File;
use Joomla\CMS\Filesystem\Folder;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use RuntimeException;

final class AjaxController extends BaseController
{
    private function context(): array
    {
        if (!Session::checkToken('post')) throw new RuntimeException('Token de seguridad inválido. Recargue la página.', 403);
        $app=Factory::getApplication(); $user=$app->getIdentity();
        if($user->guest) throw new RuntimeException('Debe iniciar sesión.',401);
        return [$app,$user,Factory::getContainer()->get(DatabaseInterface::class)];
    }
    private function output(callable $callback): void
    {
        try{echo new JsonResponse($callback());}catch(\Throwable $e){echo new JsonResponse($e);} Factory::getApplication()->close();
    }
    public function heartbeat(): void
    {
        $this->output(function(){[, $user,$db]=$this->context();$now=Factory::getDate()->toSql();$sql='INSERT INTO '.$db->quoteName('#__circularchat_user_status').' (user_id,last_seen) VALUES ('.(int)$user->id.','.$db->quote($now).') ON DUPLICATE KEY UPDATE last_seen=VALUES(last_seen)';$db->setQuery($sql)->execute();return ['last_seen'=>$now];});
    }
    public function notifications(): void
    {
        $this->output(function () {
            [, $user, $db] = $this->context();
            $uid = (int) $user->id;
            $this->ensureRoomMemberships($db, $uid);

            $q = $db->getQuery(true)
                ->select([
                    'c.id',
                    'c.type',
                    'c.title',
                    'cm.muted',
                    'u.name AS other_name',
                    'u.username AS other_username',
                    '(SELECT COUNT(*) FROM #__circularchat_messages m WHERE m.conversation_id=c.id AND m.user_id<>' . $uid . ' AND m.id>cm.last_read_message_id AND m.deleted=0) AS unread',
                    '(SELECT MAX(m.id) FROM #__circularchat_messages m WHERE m.conversation_id=c.id AND m.user_id<>' . $uid . ' AND m.id>cm.last_read_message_id AND m.deleted=0) AS last_unread_id',
                    '(SELECT u2.name FROM #__circularchat_messages m2 INNER JOIN #__users u2 ON u2.id=m2.user_id WHERE m2.conversation_id=c.id AND m2.user_id<>' . $uid . ' AND m2.id>cm.last_read_message_id AND m2.deleted=0 ORDER BY m2.id DESC LIMIT 1) AS sender_name',
                    "(SELECT COUNT(*) FROM #__circularchat_messages mx WHERE mx.conversation_id=c.id AND mx.user_id<>" . $uid . " AND mx.id>cm.last_read_message_id AND mx.deleted=0 AND (JSON_SEARCH(mx.metadata, 'one', CAST(" . $uid . " AS CHAR), NULL, '$.mentions[*].id') IS NOT NULL OR mx.reply_to_message_id IN (SELECT own.id FROM #__circularchat_messages own WHERE own.user_id=" . $uid . "))) AS priority_unread",
                    "(SELECT CASE WHEN lm.attachment_name IS NOT NULL AND lm.message=\"\" THEN CONCAT(\"📎 \",lm.attachment_name) WHEN lm.message=\"\" AND JSON_UNQUOTE(JSON_EXTRACT(lm.metadata, '$.type'))='share' THEN \"📋 Caso compartido\" ELSE lm.message END FROM #__circularchat_messages lm WHERE lm.conversation_id=c.id AND lm.deleted=0 ORDER BY lm.id DESC LIMIT 1) AS preview"
                ])
                ->from('#__circularchat_conversations c')
                ->join('INNER', '#__circularchat_members cm ON cm.conversation_id=c.id AND cm.user_id=' . $uid)
                ->join('LEFT', '#__circularchat_members cm2 ON cm2.conversation_id=c.id AND cm2.user_id<>' . $uid . ' AND c.type=' . $db->quote('direct'))
                ->join('LEFT', '#__users u ON u.id=cm2.user_id')
                ->where('c.published=1')
                ->order('c.updated_at DESC');
            $db->setQuery($q, 0, 50);
            $rows = $db->loadAssocList();

            $messageItems = [];
            $messageCount = 0;
            foreach ($rows as $row) {
                $unread = (int) ($row['unread'] ?? 0);
                if ($unread < 1) {
                    continue;
                }
                $messageCount += $unread;
                $label = ($row['type'] ?? '') === 'group'
                    ? '# ' . ((string) ($row['title'] ?? 'Sala'))
                    : ((string) ($row['other_name'] ?: $row['other_username'] ?: 'Conversación'));
                $messageItems[] = [
                    'conversation_id' => (int) $row['id'],
                    'label' => $label,
                    'preview' => (string) ($row['preview'] ?? ''),
                    'unread' => $unread,
                    'last_unread_id' => (int) ($row['last_unread_id'] ?? 0),
                    'sender_name' => (string) ($row['sender_name'] ?? ''),
                    'muted' => (int) ($row['muted'] ?? 0),
                    'priority' => ((int) ($row['priority_unread'] ?? 0)) > 0,
                ];
            }

            $aq = $db->getQuery(true)
                ->select(['a.id', 'a.title'])
                ->from('#__circularchat_announcements a')
                ->join('LEFT', '#__circularchat_announcement_reads ar ON ar.announcement_id=a.id AND ar.user_id=' . $uid)
                ->where('a.published=1')
                ->where('(a.expires_at IS NULL OR a.expires_at>=NOW())')
                ->where('ar.user_id IS NULL')
                ->where('(COALESCE(a.target_type, "all")="all" OR EXISTS (SELECT 1 FROM #__user_usergroup_map gm WHERE gm.user_id=' . $uid . ' AND gm.group_id=a.group_id))')
                ->order('a.created_at DESC');
            $db->setQuery($aq, 0, 20);
            $announcementItems = $db->loadAssocList();

            // Centro de Notificaciones 0.9.10: tareas asignadas, encuestas pendientes
            // y comentarios recientes relacionados con el trabajo del usuario.
            $tq = $db->getQuery(true)
                ->select([
                    't.id','t.conversation_id','t.title','t.priority','t.status','t.due_at','t.updated_at',
                    't.fabrik_title','c.type AS conversation_type','c.title AS conversation_title',
                    'u.name AS creator_name',
                    '(SELECT COUNT(*) FROM #__circularchat_task_comments tc WHERE tc.task_id=t.id) AS comments'
                ])
                ->from('#__circularchat_tasks t')
                ->join('INNER', '#__circularchat_conversations c ON c.id=t.conversation_id')
                ->join('LEFT', '#__users u ON u.id=t.created_by')
                ->where('t.assigned_to=' . $uid)
                ->where('t.status IN (' . $db->quote('pending') . ',' . $db->quote('in_progress') . ')')
                ->order('CASE WHEN t.due_at IS NULL THEN 1 ELSE 0 END, t.due_at ASC, t.updated_at DESC');
            $db->setQuery($tq, 0, 30);
            $taskItems = [];
            $taskOverdue = 0;
            foreach ((array) $db->loadAssocList() as $task) {
                $overdue = !empty($task['due_at']) && strtotime((string) $task['due_at']) < time();
                if ($overdue) $taskOverdue++;
                $taskItems[] = [
                    'id' => (int) $task['id'],
                    'conversation_id' => (int) $task['conversation_id'],
                    'title' => (string) $task['title'],
                    'priority' => (string) $task['priority'],
                    'status' => (string) $task['status'],
                    'due_at' => (string) ($task['due_at'] ?? ''),
                    'updated_at' => (string) ($task['updated_at'] ?? ''),
                    'fabrik_title' => (string) ($task['fabrik_title'] ?? ''),
                    'conversation_label' => ($task['conversation_type'] ?? '') === 'group'
                        ? '# ' . ((string) ($task['conversation_title'] ?: 'Sala'))
                        : 'Chat',
                    'creator_name' => (string) ($task['creator_name'] ?? ''),
                    'comments' => (int) ($task['comments'] ?? 0),
                    'overdue' => $overdue,
                ];
            }

            $pq = $db->getQuery(true)
                ->select(['m.id','m.conversation_id','m.metadata','m.created_at','c.type','c.title','u.name AS creator_name'])
                ->from('#__circularchat_messages m')
                ->join('INNER', '#__circularchat_members cm ON cm.conversation_id=m.conversation_id AND cm.user_id=' . $uid)
                ->join('INNER', '#__circularchat_conversations c ON c.id=m.conversation_id')
                ->join('LEFT', '#__users u ON u.id=m.user_id')
                ->join('LEFT', '#__circularchat_poll_votes pv ON pv.poll_message_id=m.id AND pv.user_id=' . $uid)
                ->where('m.deleted=0')
                ->where("JSON_UNQUOTE(JSON_EXTRACT(m.metadata, '$.type'))='poll'")
                ->where("(JSON_EXTRACT(m.metadata, '$.closed') IS NULL OR JSON_EXTRACT(m.metadata, '$.closed')=false)")
                ->where('pv.user_id IS NULL')
                ->order('m.created_at DESC');
            $db->setQuery($pq, 0, 20);
            $pollItems = [];
            foreach ((array) $db->loadAssocList() as $poll) {
                $meta = json_decode((string) ($poll['metadata'] ?? ''), true) ?: [];
                $pollItems[] = [
                    'message_id' => (int) $poll['id'],
                    'conversation_id' => (int) $poll['conversation_id'],
                    'question' => (string) ($meta['question'] ?? 'Encuesta pendiente'),
                    'created_at' => (string) ($poll['created_at'] ?? ''),
                    'creator_name' => (string) ($poll['creator_name'] ?? ''),
                    'conversation_label' => ($poll['type'] ?? '') === 'group'
                        ? '# ' . ((string) ($poll['title'] ?: 'Sala'))
                        : 'Chat',
                ];
            }

            $cq = $db->getQuery(true)
                ->select(['tc.id','tc.task_id','tc.comment','tc.created_at','t.title AS task_title','t.conversation_id','u.name AS author_name'])
                ->from('#__circularchat_task_comments tc')
                ->join('INNER', '#__circularchat_tasks t ON t.id=tc.task_id')
                ->join('LEFT', '#__users u ON u.id=tc.user_id')
                ->where('t.assigned_to=' . $uid)
                ->where('tc.user_id<>' . $uid)
                ->where('tc.created_at>=DATE_SUB(NOW(), INTERVAL 14 DAY)')
                ->order('tc.created_at DESC');
            $db->setQuery($cq, 0, 15);
            $commentItems = array_map(static function (array $comment): array {
                return [
                    'id' => (int) $comment['id'],
                    'task_id' => (int) $comment['task_id'],
                    'conversation_id' => (int) $comment['conversation_id'],
                    'task_title' => (string) $comment['task_title'],
                    'comment' => (string) $comment['comment'],
                    'created_at' => (string) $comment['created_at'],
                    'author_name' => (string) ($comment['author_name'] ?? ''),
                ];
            }, (array) $db->loadAssocList());

            return [
                'total' => $messageCount + count($announcementItems) + count($taskItems) + count($pollItems),
                'unread_total' => $messageCount + count($announcementItems),
                'messages' => $messageCount,
                'announcements' => count($announcementItems),
                'tasks' => count($taskItems),
                'overdue_tasks' => $taskOverdue,
                'polls' => count($pollItems),
                'comments' => count($commentItems),
                'message_items' => $messageItems,
                'announcement_items' => $announcementItems,
                'task_items' => $taskItems,
                'poll_items' => $pollItems,
                'comment_items' => $commentItems,
            ];
        });
    }

    public function markAllNotificationsRead(): void
    {
        $this->output(function () {
            [, $user, $db] = $this->context();
            $uid = (int) $user->id;
            $this->ensureRoomMemberships($db, $uid);
            $now = Factory::getDate()->toSql();

            $q = $db->getQuery(true)
                ->update('#__circularchat_members AS cm')
                ->set('cm.last_read_message_id=COALESCE((SELECT MAX(m.id) FROM #__circularchat_messages m WHERE m.conversation_id=cm.conversation_id AND m.deleted=0),cm.last_read_message_id)')
                ->where('cm.user_id=' . $uid);
            $db->setQuery($q)->execute();

            $aq = $db->getQuery(true)
                ->select('a.id')
                ->from('#__circularchat_announcements a')
                ->join('LEFT', '#__circularchat_announcement_reads ar ON ar.announcement_id=a.id AND ar.user_id=' . $uid)
                ->where('a.published=1')
                ->where('(a.expires_at IS NULL OR a.expires_at>=NOW())')
                ->where('ar.user_id IS NULL')
                ->where('(COALESCE(a.target_type, "all")="all" OR EXISTS (SELECT 1 FROM #__user_usergroup_map gm WHERE gm.user_id=' . $uid . ' AND gm.group_id=a.group_id))');
            $ids = array_map('intval', (array) $db->setQuery($aq)->loadColumn());
            foreach ($ids as $announcementId) {
                $sql = 'INSERT IGNORE INTO ' . $db->quoteName('#__circularchat_announcement_reads')
                    . ' (announcement_id,user_id,read_at,ip_address) VALUES ('
                    . $announcementId . ',' . $uid . ',' . $db->quote($now) . ',NULL)';
                $db->setQuery($sql)->execute();
            }

            return ['marked' => 1];
        });
    }

    public function users(): void
    {
        $this->output(function(){[$app,$user,$db]=$this->context();$search=trim($app->input->post->getString('search',''));$q=$db->getQuery(true)->select(['u.id','u.name','u.username','s.last_seen'])->from('#__users AS u')->join('LEFT','#__circularchat_user_status AS s ON s.user_id=u.id')->where('u.block=0')->where('u.id<>'.(int)$user->id)->order('u.name');if($search!==''){$like=$db->quote('%'.$db->escape($search,true).'%',false);$q->where('(u.name LIKE '.$like.' OR u.username LIKE '.$like.')');}$db->setQuery($q,0,40);return $db->loadAssocList();});
    }
    public function participants(): void
    {
        $this->output(function(){[$app,$user,$db]=$this->context();$cid=$app->input->post->getInt('conversation_id');$this->assertAccess($db,$cid,(int)$user->id);$q=$db->getQuery(true)->select(['u.id','u.name','u.username'])->from('#__circularchat_members cm')->join('INNER','#__users u ON u.id=cm.user_id')->where('cm.conversation_id='.(int)$cid)->where('u.block=0')->order('u.name ASC');$db->setQuery($q,0,100);return $db->loadAssocList();});
    }
    public function conversations(): void
    {
        $this->output(function(){
            [$app,$user,$db]=$this->context();
            $uid=(int)$user->id;
            $archived=$app->input->post->getBool('archived',false);
            $this->ensureRoomMemberships($db,$uid);
            $q=$db->getQuery(true)->select([
                'c.id','c.type','c.title','c.updated_at','cm.muted','cm.archived','cm.last_read_message_id',
                'u.id AS other_user_id','u.name AS other_name','u.username AS other_username','s.last_seen',
                'r.channel_kind','r.posting_mode','r.moderator_group_id','r.description AS channel_description',
                "(SELECT CASE WHEN m.attachment_name IS NOT NULL AND m.message=\"\" THEN CONCAT(\"📎 \",m.attachment_name) WHEN m.message=\"\" AND JSON_UNQUOTE(JSON_EXTRACT(m.metadata, '$.type'))='share' THEN \"📋 Caso compartido\" ELSE m.message END FROM #__circularchat_messages m WHERE m.conversation_id=c.id AND m.deleted=0 ORDER BY m.id DESC LIMIT 1) AS last_message",
                '(SELECT COUNT(*) FROM #__circularchat_messages m2 WHERE m2.conversation_id=c.id AND m2.user_id<>'.$uid.' AND m2.id>cm.last_read_message_id AND m2.deleted=0) AS unread'
            ])->from('#__circularchat_conversations c')
              ->join('INNER','#__circularchat_members cm ON cm.conversation_id=c.id AND cm.user_id='.$uid)
              ->join('LEFT','#__circularchat_rooms r ON r.conversation_id=c.id')
              ->join('LEFT','#__circularchat_members cm2 ON cm2.conversation_id=c.id AND cm2.user_id<>'.$uid.' AND c.type='.$db->quote('direct'))
              ->join('LEFT','#__users u ON u.id=cm2.user_id')
              ->join('LEFT','#__circularchat_user_status s ON s.user_id=u.id')
              ->where('c.published=1')->where('cm.archived='.($archived?'1':'0'))->order('c.updated_at DESC');
            $db->setQuery($q,0,150);
            $rows=(array)$db->loadAssocList();
            $groups=array_map('intval',(array)$user->getAuthorisedGroups());
            $isAdmin=$user->authorise('core.manage','com_circularchat');
            foreach($rows as &$row){
                $row['channel_kind']=$row['channel_kind']?:'team';
                $row['posting_mode']=$row['posting_mode']?:'members';
                $canPost=true;
                if(($row['type']??'')==='group'){
                    if($row['posting_mode']==='administrators')$canPost=$isAdmin;
                    elseif($row['posting_mode']==='moderators')$canPost=$isAdmin||((int)$row['moderator_group_id']>0&&in_array((int)$row['moderator_group_id'],$groups,true));
                }
                $row['can_post']=$canPost?1:0;
            }
            unset($row);
            return $rows;
        });
    }
    public function myTasks(): void
    {
        $this->output(function(){
            [, $user, $db] = $this->context();
            $uid = (int) $user->id;
            $this->ensureRoomMemberships($db, $uid);
            $q = $db->getQuery(true)
                ->select([
                    't.*',
                    'creator.name AS creator_name',
                    'c.type AS conversation_type',
                    'c.title AS conversation_title',
                    'other.name AS other_name',
                    '(SELECT COUNT(*) FROM #__circularchat_task_comments tc WHERE tc.task_id=t.id) AS comments_count'
                ])
                ->from($db->quoteName('#__circularchat_tasks','t'))
                ->join('INNER', $db->quoteName('#__circularchat_conversations','c') . ' ON c.id=t.conversation_id')
                ->join('INNER', $db->quoteName('#__circularchat_members','mine') . ' ON mine.conversation_id=t.conversation_id AND mine.user_id=' . $uid)
                ->join('INNER', $db->quoteName('#__users','creator') . ' ON creator.id=t.created_by')
                ->join('LEFT', $db->quoteName('#__circularchat_members','om') . ' ON om.conversation_id=t.conversation_id AND om.user_id<>' . $uid . ' AND c.type=' . $db->quote('direct'))
                ->join('LEFT', $db->quoteName('#__users','other') . ' ON other.id=om.user_id')
                ->where('t.assigned_to=' . $uid)
                ->where('c.published=1')
                ->order('CASE WHEN t.status IN (' . $db->quote('completed') . ',' . $db->quote('cancelled') . ') THEN 1 ELSE 0 END ASC')
                ->order('CASE WHEN t.due_at IS NULL THEN 1 ELSE 0 END ASC')
                ->order('t.due_at ASC')
                ->order('t.updated_at DESC');
            $db->setQuery($q, 0, 300);
            $rows = (array) $db->loadAssocList();
            foreach($rows as &$row){
                $row['id']=(int)$row['id'];
                $row['conversation_id']=(int)$row['conversation_id'];
                $row['assigned_to']=$row['assigned_to']===null?null:(int)$row['assigned_to'];
                $row['created_by']=(int)$row['created_by'];
                $row['comments_count']=(int)$row['comments_count'];
                $row['conversation_name']=($row['conversation_type']==='direct')?((string)($row['other_name']??'Conversación')):((string)($row['conversation_title']??'Sala'));
                $row['fabrik_list_id']=(int)($row['fabrik_list_id']??0);
                $row['fabrik_row_id']=(int)($row['fabrik_row_id']??0);
            }
            unset($row);
            return $rows;
        });
    }

    public function messages(): void
    {
        $this->output(function(){[$app,$user,$db]=$this->context();$cid=$app->input->post->getInt('conversation_id');$uid=(int)$user->id;$type=$this->assertAccess($db,$cid,$uid);
            $otherRead=0;if($type==='direct'){$q=$db->getQuery(true)->select('last_read_message_id')->from('#__circularchat_members')->where('conversation_id='.$cid)->where('user_id<>'.$uid);$otherRead=(int)$db->setQuery($q)->loadResult();}
            $q=$db->getQuery(true)->select(['m.id','m.user_id','m.message','m.metadata','m.attachment_path','m.attachment_name','m.attachment_type','m.attachment_size','m.created_at','m.reply_to_message_id','u.name AS user_name','rm.message AS reply_message','rm.metadata AS reply_metadata','rm.attachment_name AS reply_attachment_name','rm.deleted AS reply_deleted','ru.name AS reply_user_name'])->from('#__circularchat_messages m')->join('INNER','#__users u ON u.id=m.user_id')->join('LEFT','#__circularchat_messages rm ON rm.id=m.reply_to_message_id AND rm.conversation_id=m.conversation_id')->join('LEFT','#__users ru ON ru.id=rm.user_id')->where('m.conversation_id='.$cid)->where('m.deleted=0')->order('m.id DESC');$db->setQuery($q,0,150);$rows=array_reverse($db->loadAssocList());
            $this->enrichPollMessages($db, $rows, $uid);
            $this->enrichTaskMessages($db, $rows, $uid, $user);
            $this->enrichFabrikShareTasks($db, $rows, $cid);
            $statusMap=[];if($rows){$ids=array_map('intval',array_column($rows,'id'));$sq=$db->getQuery(true)->select(['s.message_id','s.status','s.user_id','u.name AS user_name'])->from('#__circularchat_message_status s')->join('INNER','#__users u ON u.id=s.user_id')->where('s.message_id IN ('.implode(',',$ids).')')->order('s.created_at ASC');$db->setQuery($sq);foreach($db->loadAssocList() as $sr){$mid=(string)$sr['message_id'];$code=(string)$sr['status'];if(!isset($statusMap[$mid][$code]))$statusMap[$mid][$code]=['status'=>$code,'count'=>0,'active'=>false,'users'=>[]];$statusMap[$mid][$code]['count']++;$statusMap[$mid][$code]['users'][]=(string)$sr['user_name'];if((int)$sr['user_id']===$uid)$statusMap[$mid][$code]['active']=true;}}
            foreach($rows as &$row){$row['quick_statuses']=array_values($statusMap[(string)$row['id']]??[]);}unset($row);
            return ['type'=>$type,'other_last_read'=>$otherRead,'rows'=>$rows];});
    }
    public function searchAuthors(): void
    {
        $this->output(function(){[$app,$user,$db]=$this->context();$cid=$app->input->post->getInt('conversation_id');$this->assertAccess($db,$cid,(int)$user->id);$q=$db->getQuery(true)->select(['DISTINCT u.id','u.name','u.username'])->from('#__circularchat_messages m')->join('INNER','#__users u ON u.id=m.user_id')->where('m.conversation_id='.(int)$cid)->where('m.deleted=0')->order('u.name ASC');$db->setQuery($q,0,100);return $db->loadAssocList();});
    }
    public function searchMessages(): void
    {
        $this->output(function(){
            [$app,$user,$db]=$this->context();
            $cid=$app->input->post->getInt('conversation_id');
            $term=trim($app->input->post->getString('search',''));
            $authorId=$app->input->post->getInt('author_id');
            $type=$app->input->post->getCmd('type','all');
            $dateFrom=trim($app->input->post->getString('date_from',''));
            $dateTo=trim($app->input->post->getString('date_to',''));
            $this->assertAccess($db,$cid,(int)$user->id);
            $hasFilter=$authorId>0||$type!=='all'||$dateFrom!==''||$dateTo!=='';
            if(mb_strlen($term)<2&&!$hasFilter)return [];
            $q=$db->getQuery(true)
                ->select(['m.id','m.message','m.metadata','m.attachment_name','m.created_at','m.reply_to_message_id','u.name AS user_name','rm.message AS reply_message','rm.metadata AS reply_metadata'])
                ->from('#__circularchat_messages m')
                ->join('INNER','#__users u ON u.id=m.user_id')
                ->join('LEFT','#__circularchat_messages rm ON rm.id=m.reply_to_message_id AND rm.conversation_id=m.conversation_id')
                ->where('m.conversation_id='.(int)$cid)->where('m.deleted=0');
            if($term!==''){
                $like=$db->quote('%'.$db->escape($term,true).'%',false);
                $q->where('(m.message LIKE '.$like.' OR m.attachment_name LIKE '.$like.' OR m.metadata LIKE '.$like.' OR u.name LIKE '.$like.' OR u.username LIKE '.$like.' OR rm.message LIKE '.$like.' OR rm.metadata LIKE '.$like.')');
            }
            if($authorId>0)$q->where('m.user_id='.(int)$authorId);
            if($dateFrom!==''&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$dateFrom))$q->where('m.created_at>='.$db->quote($dateFrom.' 00:00:00'));
            if($dateTo!==''&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$dateTo))$q->where('m.created_at<='.$db->quote($dateTo.' 23:59:59'));
            if($type==='text')$q->where("m.message<>'' AND (m.metadata IS NULL OR JSON_UNQUOTE(JSON_EXTRACT(m.metadata, '$.type')) IS NULL)");
            elseif($type==='smart')$q->where("JSON_UNQUOTE(JSON_EXTRACT(m.metadata, '$.type'))='share'");
            elseif($type==='attachment')$q->where('m.attachment_name IS NOT NULL');
            elseif($type==='reply')$q->where('m.reply_to_message_id IS NOT NULL');
            $q->order('m.id DESC');$db->setQuery($q,0,100);$rows=$db->loadAssocList();
            foreach($rows as &$row){
                $meta=json_decode((string)($row['metadata']??''),true)?:[];
                $replyMeta=json_decode((string)($row['reply_metadata']??''),true)?:[];
                if(($meta['type']??'')==='share'){$row['result_type']='smart';$row['excerpt']=trim(implode(' · ',array_filter([$meta['title']??'Caso compartido',$meta['primary']??'',$meta['secondary']??'',$meta['status']??''])));}
                elseif(!empty($row['attachment_name'])){$row['result_type']='attachment';$row['excerpt']='📎 '.$row['attachment_name'];}
                elseif(!empty($row['reply_to_message_id'])){$row['result_type']='reply';$row['excerpt']=$row['message']?:('Respuesta a: '.($row['reply_message']?:($replyMeta['primary']??$replyMeta['title']??'mensaje')));}
                else{$row['result_type']='text';$row['excerpt']=$row['message'];}
                unset($row['metadata'],$row['reply_metadata'],$row['reply_message']);
            }
            unset($row);return $rows;
        });
    }
    public function send(): void
    {
        $this->output(function(){[$app,$user,$db]=$this->context();$recipientId=$app->input->post->getInt('recipient_id');$cid=$app->input->post->getInt('conversation_id');$message=trim($app->input->post->getString('message',''));$replyToMessageId=$app->input->post->getInt('reply_to_message_id');$mentionsRaw=trim($app->input->post->getString('mentions',''));$uid=(int)$user->id;
            $shareProvider=trim($app->input->post->getCmd('share_provider',''));
            $shareListId=$app->input->post->getInt('share_list_id');
            $shareRowId=$app->input->post->getInt('share_row_id');
            $shareUrl=trim($app->input->post->getString('share_url',''));
            $shareTitle=trim($app->input->post->getString('share_title','Caso compartido'));
            $shareProfileId=$app->input->post->getInt('share_profile_id');
            $shareValues=['primary'=>trim($app->input->post->getString('share_primary','')),'secondary'=>trim($app->input->post->getString('share_secondary','')),'tertiary'=>trim($app->input->post->getString('share_tertiary','')),'status'=>trim($app->input->post->getString('share_status','')),'description'=>trim($app->input->post->getString('share_description',''))];
            $isShare=$shareProvider==='com_fabrik' && $shareListId>0 && $shareRowId>0 && $shareUrl!=='';
            if(mb_strlen($message)>1000)throw new RuntimeException('El mensaje supera los 1000 caracteres.',400);$file=$app->input->files->get('attachment');if($message==='' && empty($file['name']) && !$isShare)throw new RuntimeException('Escriba un mensaje, adjunte un archivo o comparta un registro.',400);
            if($isShare){$uri=parse_url($shareUrl);$host=strtolower((string)($uri['host']??''));$currentHost=strtolower((string)$app->input->server->getString('HTTP_HOST',''));if($host!=='' && $host!==$currentHost)throw new RuntimeException('El registro compartido debe pertenecer a Circular.',400);$shareUrl=filter_var($shareUrl,FILTER_SANITIZE_URL);if($shareUrl==='')throw new RuntimeException('URL del registro inválida.',400);}
            $q=$db->getQuery(true)->select('COUNT(*)')->from('#__circularchat_messages')->where('user_id='.$uid)->where('created_at>=DATE_SUB(NOW(),INTERVAL 1 MINUTE)');if((int)$db->setQuery($q)->loadResult()>=20)throw new RuntimeException('Demasiados mensajes. Espere un momento.',429);
            if($cid>0){$this->assertAccess($db,$cid,$uid);$this->assertCanPost($db,$cid,$user);}else{if($recipientId<1||$recipientId===$uid)throw new RuntimeException('Destinatario inválido.',400);$q=$db->getQuery(true)->select('id')->from('#__users')->where('id='.$recipientId)->where('block=0');if(!(int)$db->setQuery($q)->loadResult())throw new RuntimeException('El usuario no está disponible.',404);$cid=$this->findOrCreateDirect($db,$uid,$recipientId);}
            $attachment=$this->storeAttachment($file,$uid);$now=Factory::getDate()->toSql();
            $metadata=['version'=>1,'type'=>'text','provider'=>'com_circularchat'];
            if($isShare){
                $profile=null;
                if($shareProfileId>0){$q=$db->getQuery(true)->select('*')->from('#__circularchat_share_profiles')->where('id='.$shareProfileId)->where('provider='.$db->quote('fabrik'))->where('provider_key='.$db->quote((string)$shareListId))->where('enabled=1');$profile=$db->setQuery($q)->loadAssoc()?:null;}
                // Sprint 2.3 Hotfix 6: resolve the complete Fabrik row first, then map
                // configured element names to real SQL columns.
                if($profile){
                    try{
                        $list=$db->setQuery($db->getQuery(true)->select(['db_table_name','db_primary_key'])->from('#__fabrik_lists')->where('id='.(int)$shareListId),0,1)->loadAssoc();
                        $table=trim((string)($list['db_table_name']??''));
                        $primaryKey=trim((string)($list['db_primary_key']??''));
                        if(str_contains($primaryKey,'.'))$primaryKey=substr($primaryKey,strrpos($primaryKey,'.')+1);
                        if($primaryKey==='')$primaryKey='id';
                        if(preg_match('/^[A-Za-z0-9_]+$/',$table) && preg_match('/^[A-Za-z0-9_]+$/',$primaryKey)){
                            $record=[];$tableCandidates=[$table];
                            if(!str_starts_with($table,$db->getPrefix()))$tableCandidates[]=$db->getPrefix().$table;
                            foreach(array_unique($tableCandidates) as $candidate){
                                try{
                                    $record=$db->setQuery($db->getQuery(true)->select('*')->from($db->quoteName($candidate))->where($db->quoteName($primaryKey).'='.(int)$shareRowId),0,1)->loadAssoc()?:[];
                                    if($record)break;
                                }catch(\Throwable $ignored){$record=[];}
                            }
                            if($record){
                                $recordLower=[];foreach($record as $column=>$value)$recordLower[strtolower((string)$column)]=$value;
                                $fieldMap=['primary'=>'primary_field','secondary'=>'secondary_field','tertiary'=>'tertiary_field','status'=>'status_field','description'=>'description_field'];
                                foreach($fieldMap as $alias=>$profileField){
                                    $configured=trim((string)($profile[$profileField]??''));if($configured==='')continue;
                                    $column=trim((string)preg_replace('/^.*?_{3,}/','',$configured));
                                    $key=strtolower($column);
                                    if($column!=='' && array_key_exists($key,$recordLower))$shareValues[$alias]=$this->normaliseSmartValue($recordLower[$key]);
                                }
                            }
                        }
                    }catch(\Throwable $e){/* Keep values posted by the Fabrik row as fallback. */}
                }
                $metadata=['version'=>3,'type'=>'share','provider'=>'com_fabrik','object_type'=>'record','list_id'=>$shareListId,'row_id'=>$shareRowId,'profile_id'=>(int)($profile['id']??0),'title'=>mb_substr((string)($profile['title']??$shareTitle?:'Caso compartido'),0,160),'url'=>$shareUrl,'icon'=>(string)($profile['icon']??'ⓓ'),'color'=>(string)($profile['color']??'#245784'),'button_text'=>(string)($profile['button_text']??'Abrir registro'),'primary'=>mb_substr($shareValues['primary'],0,300),'secondary'=>mb_substr($shareValues['secondary'],0,300),'tertiary'=>mb_substr($shareValues['tertiary'],0,300),'status'=>mb_substr($shareValues['status'],0,300),'description'=>mb_substr($shareValues['description'],0,1000)];
            }
            $validatedMentions=[];
            if($mentionsRaw!==''){
                $decoded=json_decode($mentionsRaw,true);
                if(!is_array($decoded))throw new RuntimeException('Las menciones enviadas no son válidas.',400);
                $ids=[];foreach(array_slice($decoded,0,20) as $mention){$id=(int)($mention['id']??0);if($id>0&&$id!==$uid)$ids[$id]=$id;}
                if($ids){
                    $q=$db->getQuery(true)->select(['u.id','u.name'])->from('#__circularchat_members cm')->join('INNER','#__users u ON u.id=cm.user_id')->where('cm.conversation_id='.(int)$cid)->where('u.block=0')->where('u.id IN ('.implode(',',array_map('intval',$ids)).')');
                    $db->setQuery($q);foreach($db->loadAssocList() as $mentioned){$token='@'.$mentioned['name'];if(str_contains($message,$token))$validatedMentions[]=['id'=>(int)$mentioned['id'],'name'=>(string)$mentioned['name']];}
                }
            }
            if($validatedMentions)$metadata['mentions']=$validatedMentions;
            if($replyToMessageId>0){
                $replyQuery=$db->getQuery(true)->select('id')->from('#__circularchat_messages')->where('id='.(int)$replyToMessageId)->where('conversation_id='.(int)$cid)->where('deleted=0');
                if(!(int)$db->setQuery($replyQuery)->loadResult()) throw new RuntimeException('El mensaje seleccionado para responder no está disponible en esta conversación.',400);
            }else{$replyToMessageId=null;}
            $row=(object)['conversation_id'=>$cid,'user_id'=>$uid,'message'=>$message,'metadata'=>json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),'reply_to_message_id'=>$replyToMessageId,'attachment_path'=>$attachment['path'],'attachment_name'=>$attachment['name'],'attachment_type'=>$attachment['type'],'attachment_size'=>$attachment['size'],'created_at'=>$now,'deleted'=>0];$db->insertObject('#__circularchat_messages',$row,'id');$db->setQuery($db->getQuery(true)->update('#__circularchat_conversations')->set('updated_at='.$db->quote($now))->where('id='.$cid))->execute();$db->setQuery($db->getQuery(true)->update('#__circularchat_members')->set('archived=0')->where('conversation_id='.$cid))->execute();return ['conversation_id'=>$cid,'message_id'=>(int)$row->id];});
    }
    public function createTask(): void
    {
        $this->output(function () {
            [$app,$user,$db]=$this->context();
            $uid=(int)$user->id;
            $cid=$app->input->post->getInt('conversation_id');
            $this->assertAccess($db,$cid,$uid);
            $this->assertCanPost($db,$cid,$user);
            $title=trim($app->input->post->getString('title',''));
            $description=trim($app->input->post->getString('description',''));
            $assignedTo=$app->input->post->getInt('assigned_to');
            $priority=$app->input->post->getCmd('priority','normal');
            $dueDate=trim($app->input->post->getString('due_date',''));
            $fabrikListId=$app->input->post->getInt('fabrik_list_id');
            $fabrikRowId=$app->input->post->getInt('fabrik_row_id');
            $fabrikUrl=trim($app->input->post->getString('fabrik_url',''));
            $fabrikTitle=trim($app->input->post->getString('fabrik_title',''));
            $fabrikProfileId=$app->input->post->getInt('fabrik_profile_id');
            if(($fabrikListId>0||$fabrikRowId>0||$fabrikUrl!=='')&&!($fabrikListId>0&&$fabrikRowId>0&&$fabrikUrl!==''))throw new RuntimeException('El registro Fabrik vinculado está incompleto.',400);
            if($fabrikUrl!==''&&!str_starts_with($fabrikUrl,Uri::root()))throw new RuntimeException('La URL del registro Fabrik no pertenece a este sitio.',400);
            if($title===''||mb_strlen($title)>240)throw new RuntimeException('Ingrese un título de hasta 240 caracteres.',400);
            if(mb_strlen($description)>1500)throw new RuntimeException('La descripción supera los 1500 caracteres.',400);
            if(!in_array($priority,['low','normal','high','urgent'],true))$priority='normal';
            if($assignedTo>0){
                $q=$db->getQuery(true)->select('COUNT(*)')->from('#__circularchat_members')->where('conversation_id='.$cid)->where('user_id='.$assignedTo);
                if(!(int)$db->setQuery($q)->loadResult())throw new RuntimeException('La persona responsable no pertenece a la conversación.',400);
            }else{$assignedTo=null;}
            $dueAt=null;
            if($dueDate!==''){
                if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$dueDate))throw new RuntimeException('La fecha límite no es válida.',400);
                $dueAt=$dueDate.' 23:59:59';
            }
            $now=Factory::getDate()->toSql();
            $columns=['conversation_id','message_id','title','description','assigned_to','created_by','priority','status','due_at','created_at','updated_at','fabrik_list_id','fabrik_row_id','fabrik_url','fabrik_title','fabrik_profile_id'];
            $values=[$cid,'NULL',$db->quote($title),$db->quote($description),$assignedTo===null?'NULL':(int)$assignedTo,$uid,$db->quote($priority),$db->quote('pending'),$dueAt===null?'NULL':$db->quote($dueAt),$db->quote($now),$db->quote($now),$fabrikListId>0?$fabrikListId:'NULL',$fabrikRowId>0?$fabrikRowId:'NULL',$fabrikUrl!==''?$db->quote($fabrikUrl):'NULL',$fabrikTitle!==''?$db->quote(mb_substr($fabrikTitle,0,240)):'NULL',$fabrikProfileId>0?$fabrikProfileId:'NULL'];
            $q=$db->getQuery(true)->insert('#__circularchat_tasks')->columns($db->quoteName($columns))->values(implode(',',$values));
            $db->setQuery($q)->execute();$taskId=(int)$db->insertid();
            $metadata=json_encode(['version'=>1,'type'=>'task','task_id'=>$taskId],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            $q=$db->getQuery(true)->insert('#__circularchat_messages')->columns($db->quoteName(['conversation_id','user_id','message','metadata','created_at','deleted']))->values($cid.','.$uid.','.$db->quote('').','.$db->quote($metadata).','.$db->quote($now).',0');
            $db->setQuery($q)->execute();$messageId=(int)$db->insertid();
            $q=$db->getQuery(true)->update('#__circularchat_tasks')->set('message_id='.$messageId)->where('id='.$taskId);$db->setQuery($q)->execute();
            $q=$db->getQuery(true)->update('#__circularchat_conversations')->set('updated_at='.$db->quote($now))->where('id='.$cid);$db->setQuery($q)->execute();
            try { (new \Circular\Component\Circularchat\Site\Service\AutomationEngine($db))->runTaskCreated($taskId); } catch (\Throwable $automationError) { /* La creación de la tarea no se interrumpe. */ }
            return ['task_id'=>$taskId,'message_id'=>$messageId,'conversation_id'=>$cid];
        });
    }

    public function updateTask(): void
    {
        $this->output(function () {
            [$app,$user,$db]=$this->context();$uid=(int)$user->id;
            $cid=$app->input->post->getInt('conversation_id');$taskId=$app->input->post->getInt('task_id');
            $status=$app->input->post->getCmd('status','');
            $this->assertAccess($db,$cid,$uid);
            if(!in_array($status,['pending','in_progress','completed','cancelled'],true))throw new RuntimeException('Estado de tarea inválido.',400);
            $q=$db->getQuery(true)->select('*')->from('#__circularchat_tasks')->where('id='.$taskId)->where('conversation_id='.$cid);$task=$db->setQuery($q)->loadAssoc();
            if(!$task)throw new RuntimeException('La tarea no existe.',404);
            $isAdmin=$user->authorise('core.manage','com_circularchat');
            if(!$isAdmin&&(int)$task['created_by']!==$uid&&(int)$task['assigned_to']!==$uid)throw new RuntimeException('No tiene permiso para actualizar esta tarea.',403);
            $now=Factory::getDate()->toSql();
            $sets=['status='.$db->quote($status),'updated_at='.$db->quote($now),'completed_at='.($status==='completed'?$db->quote($now):'NULL')];
            $q=$db->getQuery(true)->update('#__circularchat_tasks')->set($sets)->where('id='.$taskId);$db->setQuery($q)->execute();
            return ['task_id'=>$taskId,'status'=>$status];
        });
    }

    public function addTaskComment(): void
    {
        $this->output(function () {
            [$app,$user,$db]=$this->context();$uid=(int)$user->id;
            $cid=$app->input->post->getInt('conversation_id');$taskId=$app->input->post->getInt('task_id');
            $comment=trim($app->input->post->getString('comment',''));
            $this->assertAccess($db,$cid,$uid);
            if($comment===''||mb_strlen($comment)>1000)throw new RuntimeException('Ingrese un comentario de hasta 1000 caracteres.',400);
            $q=$db->getQuery(true)->select('COUNT(*)')->from('#__circularchat_tasks')->where('id='.$taskId)->where('conversation_id='.$cid);
            if(!(int)$db->setQuery($q)->loadResult())throw new RuntimeException('La tarea no existe.',404);
            $now=Factory::getDate()->toSql();
            $q=$db->getQuery(true)->insert('#__circularchat_task_comments')->columns($db->quoteName(['task_id','user_id','comment','created_at']))->values($taskId.','.$uid.','.$db->quote($comment).','.$db->quote($now));$db->setQuery($q)->execute();$commentId=(int)$db->insertid();
            $q=$db->getQuery(true)->update('#__circularchat_tasks')->set('updated_at='.$db->quote($now))->where('id='.$taskId);$db->setQuery($q)->execute();
            return ['comment_id'=>$commentId,'task_id'=>$taskId];
        });
    }

    private function enrichFabrikShareTasks(DatabaseInterface $db, array &$rows, int $conversationId): void
    {
        $keys=[];
        foreach($rows as $row){
            $meta=json_decode((string)($row['metadata']??''),true);
            if(!is_array($meta)||($meta['type']??'')!=='share'||($meta['provider']??'')!=='com_fabrik')continue;
            $listId=(int)($meta['list_id']??0);$rowId=(int)($meta['row_id']??0);
            if($listId>0&&$rowId>0)$keys[$listId.':'.$rowId]=[$listId,$rowId];
        }
        if(!$keys)return;
        $conditions=[];
        foreach($keys as [$listId,$rowId])$conditions[]='(fabrik_list_id='.$listId.' AND fabrik_row_id='.$rowId.')';
        $q=$db->getQuery(true)->select(['t.id','t.title','t.status','t.priority','t.assigned_to','t.due_at','t.updated_at','t.fabrik_list_id','t.fabrik_row_id','u.name AS assignee_name'])
            ->from($db->quoteName('#__circularchat_tasks','t'))
            ->join('LEFT',$db->quoteName('#__users','u').' ON u.id=t.assigned_to')
            ->where('t.conversation_id='.(int)$conversationId)
            ->where('('.implode(' OR ',$conditions).')')->order('t.created_at DESC');
        $taskMap=[];
        foreach((array)$db->setQuery($q)->loadAssocList() as $task){
            $key=(int)$task['fabrik_list_id'].':'.(int)$task['fabrik_row_id'];
            $taskMap[$key][]=[
                'id'=>(int)$task['id'],
                'title'=>(string)$task['title'],
                'status'=>(string)$task['status'],
                'priority'=>(string)$task['priority'],
                'assigned_to'=>$task['assigned_to']===null?null:(int)$task['assigned_to'],
                'assignee_name'=>(string)($task['assignee_name']??''),
                'due_at'=>$task['due_at']?:null,
                'updated_at'=>$task['updated_at']?:null,
            ];
        }
        foreach($rows as &$row){
            $meta=json_decode((string)($row['metadata']??''),true);
            if(!is_array($meta)||($meta['type']??'')!=='share'||($meta['provider']??'')!=='com_fabrik')continue;
            $key=(int)($meta['list_id']??0).':'.(int)($meta['row_id']??0);
            $meta['linked_tasks']=$taskMap[$key]??[];
            $row['metadata']=json_encode($meta,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        }
        unset($row);
    }

    private function enrichTaskMessages(DatabaseInterface $db, array &$rows, int $uid, $user): void
    {
        $taskIds=[];
        foreach($rows as &$row){$meta=json_decode((string)($row['metadata']??''),true);if(is_array($meta)&&($meta['type']??'')==='task'&&!empty($meta['task_id']))$taskIds[]=(int)$meta['task_id'];}
        unset($row);if(!$taskIds)return;$taskIds=array_values(array_unique($taskIds));
        $q=$db->getQuery(true)->select(['t.*','creator.name AS creator_name','assignee.name AS assignee_name'])->from($db->quoteName('#__circularchat_tasks','t'))->join('INNER',$db->quoteName('#__users','creator').' ON creator.id=t.created_by')->join('LEFT',$db->quoteName('#__users','assignee').' ON assignee.id=t.assigned_to')->where('t.id IN ('.implode(',',$taskIds).')');
        $tasks=[];foreach((array)$db->setQuery($q)->loadAssocList() as $task)$tasks[(int)$task['id']]=$task;
        $q=$db->getQuery(true)->select(['c.id','c.task_id','c.user_id','c.comment','c.created_at','u.name AS user_name'])->from($db->quoteName('#__circularchat_task_comments','c'))->join('INNER',$db->quoteName('#__users','u').' ON u.id=c.user_id')->where('c.task_id IN ('.implode(',',$taskIds).')')->order(['c.task_id ASC','c.created_at ASC','c.id ASC']);
        $comments=[];foreach((array)$db->setQuery($q)->loadAssocList() as $comment)$comments[(int)$comment['task_id']][]=$comment;
        $isAdmin=$user->authorise('core.manage','com_circularchat');
        foreach($rows as &$row){$meta=json_decode((string)($row['metadata']??''),true);$taskId=(int)($meta['task_id']??0);if(!$taskId||!isset($tasks[$taskId]))continue;$task=$tasks[$taskId];$task['comments']=$comments[$taskId]??[];$task['can_update']=$isAdmin||(int)$task['created_by']===$uid||(int)$task['assigned_to']===$uid;$row['task']=$task;}
        unset($row);
    }

    public function recordWorkspace(): void
    {
        $this->output(function () {
            [$app,$user,$db]=$this->context();
            $cid=$app->input->post->getInt('conversation_id');
            $listId=$app->input->post->getInt('list_id');
            $rowId=$app->input->post->getInt('row_id');
            $uid=(int)$user->id;
            $this->assertAccess($db,$cid,$uid);
            if($listId<1||$rowId<1)throw new RuntimeException('Registro Fabrik inválido.',400);

            $shareQ=$db->getQuery(true)
                ->select(['m.id','m.metadata','m.created_at','u.name AS user_name'])
                ->from($db->quoteName('#__circularchat_messages','m'))
                ->join('INNER',$db->quoteName('#__users','u').' ON u.id=m.user_id')
                ->where('m.conversation_id='.(int)$cid)
                ->where('m.deleted=0')
                ->where("JSON_UNQUOTE(JSON_EXTRACT(m.metadata, '$.type'))='share'")
                ->where("CAST(JSON_UNQUOTE(JSON_EXTRACT(m.metadata, '$.list_id')) AS UNSIGNED)=".(int)$listId)
                ->where("CAST(JSON_UNQUOTE(JSON_EXTRACT(m.metadata, '$.row_id')) AS UNSIGNED)=".(int)$rowId)
                ->order('m.id ASC');
            $shares=(array)$db->setQuery($shareQ)->loadAssocList();
            if(!$shares)throw new RuntimeException('El registro no está compartido en esta conversación.',404);
            $recordMeta=json_decode((string)$shares[0]['metadata'],true)?:[];

            $taskQ=$db->getQuery(true)
                ->select(['t.*','creator.name AS creator_name','assignee.name AS assignee_name'])
                ->from($db->quoteName('#__circularchat_tasks','t'))
                ->join('INNER',$db->quoteName('#__users','creator').' ON creator.id=t.created_by')
                ->join('LEFT',$db->quoteName('#__users','assignee').' ON assignee.id=t.assigned_to')
                ->where('t.conversation_id='.(int)$cid)
                ->where('t.fabrik_list_id='.(int)$listId)
                ->where('t.fabrik_row_id='.(int)$rowId)
                ->order('t.created_at DESC');
            $tasks=(array)$db->setQuery($taskQ)->loadAssocList();
            $taskIds=array_map('intval',array_column($tasks,'id'));
            $comments=[];
            if($taskIds){
                $commentQ=$db->getQuery(true)
                    ->select(['c.id','c.task_id','c.comment','c.created_at','u.name AS user_name'])
                    ->from($db->quoteName('#__circularchat_task_comments','c'))
                    ->join('INNER',$db->quoteName('#__users','u').' ON u.id=c.user_id')
                    ->where('c.task_id IN ('.implode(',',$taskIds).')')
                    ->order(['c.created_at ASC','c.id ASC']);
                foreach((array)$db->setQuery($commentQ)->loadAssocList() as $comment)$comments[(int)$comment['task_id']][]=$comment;
            }
            $isAdmin=$user->authorise('core.manage','com_circularchat');
            foreach($tasks as &$task){
                $task['comments']=$comments[(int)$task['id']]??[];
                $task['can_update']=$isAdmin||(int)$task['created_by']===$uid||(int)$task['assigned_to']===$uid;
            }
            unset($task);

            $participantsQ=$db->getQuery(true)
                ->select(['u.id','u.name','u.username'])
                ->from($db->quoteName('#__circularchat_members','cm'))
                ->join('INNER',$db->quoteName('#__users','u').' ON u.id=cm.user_id')
                ->where('cm.conversation_id='.(int)$cid)
                ->where('u.block=0')->order('u.name ASC');
            $participants=(array)$db->setQuery($participantsQ)->loadAssocList();

            $activity=[];
            foreach($shares as $share)$activity[]=['type'=>'shared','label'=>'Registro compartido por '.($share['user_name']?:'Usuario'),'created_at'=>$share['created_at']];
            foreach($tasks as $task){
                $activity[]=['type'=>'task','label'=>'Tarea creada: '.$task['title'],'detail'=>$task['assignee_name']?'Responsable: '.$task['assignee_name']:'Sin responsable','created_at'=>$task['created_at']];
                if($task['updated_at']&&$task['updated_at']!==$task['created_at'])$activity[]=['type'=>'status','label'=>'Tarea actualizada: '.$task['title'],'detail'=>$task['status'],'created_at'=>$task['updated_at']];
                foreach($task['comments'] as $comment)$activity[]=['type'=>'comment','label'=>$comment['user_name'].' comentó en '.$task['title'],'detail'=>$comment['comment'],'created_at'=>$comment['created_at']];
            }
            usort($activity,fn($a,$b)=>strcmp((string)$b['created_at'],(string)$a['created_at']));

            $active=0;$completed=0;$overdue=0;$commentCount=0;$now=time();
            foreach($tasks as $task){
                $closed=in_array($task['status'],['completed','cancelled'],true);
                if($task['status']==='completed')$completed++;
                if(!$closed)$active++;
                if(!$closed&&!empty($task['due_at'])&&strtotime($task['due_at'].' UTC')<$now)$overdue++;
                $commentCount+=count($task['comments']);
            }
            return [
                'record'=>[
                    'list_id'=>$listId,'row_id'=>$rowId,
                    'title'=>(string)($recordMeta['title']??'Registro Fabrik'),
                    'primary'=>(string)($recordMeta['primary']??''),
                    'secondary'=>(string)($recordMeta['secondary']??''),
                    'tertiary'=>(string)($recordMeta['tertiary']??''),
                    'status'=>(string)($recordMeta['status']??''),
                    'description'=>(string)($recordMeta['description']??''),
                    'url'=>(string)($recordMeta['url']??''),
                    'icon'=>(string)($recordMeta['icon']??'📋'),
                    'color'=>(string)($recordMeta['color']??'#2d6a4f'),
                ],
                'summary'=>['tasks'=>count($tasks),'active'=>$active,'completed'=>$completed,'overdue'=>$overdue,'comments'=>$commentCount,'participants'=>count($participants),'shares'=>count($shares)],
                'tasks'=>$tasks,'activity'=>$activity,'participants'=>$participants,
            ];
        });
    }

    public function createPoll(): void
    {
        $this->output(function () {
            [$app, $user, $db] = $this->context();
            $cid = $app->input->post->getInt('conversation_id');
            $uid = (int) $user->id;
            $this->assertAccess($db, $cid, $uid);
            $this->assertCanPost($db, $cid, $user);
            $question = trim($app->input->post->getString('question', ''));
            $options = json_decode($app->input->post->getString('options', '[]'), true);
            $anonymous = $app->input->post->getInt('anonymous', 0) ? 1 : 0;
            if ($question === '' || mb_strlen($question) > 240) throw new RuntimeException('Ingrese una pregunta válida de hasta 240 caracteres.', 400);
            if (!is_array($options)) throw new RuntimeException('Las opciones de la encuesta no son válidas.', 400);
            $clean = [];
            foreach (array_slice($options, 0, 6) as $option) {
                $option = trim((string) $option);
                if ($option !== '' && mb_strlen($option) <= 120 && !in_array(mb_strtolower($option), array_map('mb_strtolower', $clean), true)) $clean[] = $option;
            }
            if (count($clean) < 2) throw new RuntimeException('La encuesta debe tener al menos dos opciones diferentes.', 400);
            $now = Factory::getDate()->toSql();
            $metadata = ['version'=>1,'type'=>'poll','question'=>$question,'options'=>$clean,'anonymous'=>(bool)$anonymous,'closed'=>false,'created_by'=>$uid];
            $row=(object)['conversation_id'=>$cid,'user_id'=>$uid,'message'=>'','metadata'=>json_encode($metadata, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),'reply_to_message_id'=>null,'attachment_path'=>null,'attachment_name'=>null,'attachment_type'=>null,'attachment_size'=>null,'created_at'=>$now,'deleted'=>0];
            $db->insertObject('#__circularchat_messages',$row,'id');
            $db->setQuery($db->getQuery(true)->update('#__circularchat_conversations')->set('updated_at='.$db->quote($now))->where('id='.$cid))->execute();
            return ['conversation_id'=>$cid,'message_id'=>(int)$row->id];
        });
    }

    public function votePoll(): void
    {
        $this->output(function () {
            [$app,$user,$db]=$this->context();
            $cid=$app->input->post->getInt('conversation_id');$mid=$app->input->post->getInt('message_id');$option=$app->input->post->getInt('option_index',-1);$uid=(int)$user->id;
            $this->assertAccess($db,$cid,$uid);
            $row=$db->setQuery($db->getQuery(true)->select(['metadata','deleted'])->from('#__circularchat_messages')->where('id='.$mid)->where('conversation_id='.$cid),0,1)->loadAssoc();
            if(!$row || (int)$row['deleted']===1) throw new RuntimeException('La encuesta ya no está disponible.',404);
            $meta=json_decode((string)$row['metadata'],true);
            if(!is_array($meta) || ($meta['type']??'')!=='poll') throw new RuntimeException('El mensaje no contiene una encuesta.',400);
            if(!empty($meta['closed'])) throw new RuntimeException('La encuesta está cerrada.',409);
            $options=is_array($meta['options']??null)?$meta['options']:[];
            if($option<0 || $option>=count($options)) throw new RuntimeException('Seleccione una opción válida.',400);
            $now=Factory::getDate()->toSql();
            $sql='INSERT INTO '.$db->quoteName('#__circularchat_poll_votes').' (poll_message_id,user_id,option_index,created_at,updated_at) VALUES ('.$mid.','.$uid.','.$option.','.$db->quote($now).',NULL) ON DUPLICATE KEY UPDATE option_index=VALUES(option_index),updated_at=VALUES(created_at)';
            $db->setQuery($sql)->execute();
            return ['message_id'=>$mid,'option_index'=>$option];
        });
    }

    public function closePoll(): void
    {
        $this->output(function () {
            [$app,$user,$db]=$this->context();$cid=$app->input->post->getInt('conversation_id');$mid=$app->input->post->getInt('message_id');$uid=(int)$user->id;
            $this->assertAccess($db,$cid,$uid);
            $row=$db->setQuery($db->getQuery(true)->select(['user_id','metadata'])->from('#__circularchat_messages')->where('id='.$mid)->where('conversation_id='.$cid)->where('deleted=0'),0,1)->loadAssoc();
            if(!$row) throw new RuntimeException('La encuesta no está disponible.',404);
            $meta=json_decode((string)$row['metadata'],true);
            if(!is_array($meta) || ($meta['type']??'')!=='poll') throw new RuntimeException('El mensaje no contiene una encuesta.',400);
            $isAdmin=$user->authorise('core.admin')||$user->authorise('core.manage','com_circularchat');
            if((int)$row['user_id']!==$uid && !$isAdmin) throw new RuntimeException('Solo quien creó la encuesta o un administrador puede cerrarla.',403);
            $meta['closed']=true;$meta['closed_at']=Factory::getDate()->toSql();$meta['closed_by']=$uid;
            $db->setQuery($db->getQuery(true)->update('#__circularchat_messages')->set('metadata='.$db->quote(json_encode($meta,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)))->where('id='.$mid))->execute();
            return ['message_id'=>$mid,'closed'=>1];
        });
    }

    private function enrichPollMessages(DatabaseInterface $db, array &$rows, int $uid): void
    {
        $pollIds=[];
        foreach($rows as &$row){$meta=json_decode((string)($row['metadata']??''),true);if(is_array($meta)&&($meta['type']??'')==='poll'){$pollIds[]=(int)$row['id'];$row['poll']=$meta;}}
        unset($row);
        if(!$pollIds)return;
        $counts=[];$mine=[];$voters=[];
        $q=$db->getQuery(true)->select(['poll_message_id','option_index','COUNT(*) AS total'])->from('#__circularchat_poll_votes')->where('poll_message_id IN ('.implode(',',$pollIds).')')->group(['poll_message_id','option_index']);
        foreach($db->setQuery($q)->loadAssocList() as $v)$counts[(int)$v['poll_message_id']][(int)$v['option_index']]=(int)$v['total'];
        $q=$db->getQuery(true)->select(['poll_message_id','option_index'])->from('#__circularchat_poll_votes')->where('user_id='.$uid)->where('poll_message_id IN ('.implode(',',$pollIds).')');
        foreach($db->setQuery($q)->loadAssocList() as $v)$mine[(int)$v['poll_message_id']]=(int)$v['option_index'];

        // En encuestas no anónimas, devolver los nombres agrupados por opción.
        // La decisión de exponerlos se toma por encuesta más abajo para que las
        // encuestas anónimas nunca incorporen identidades en la respuesta JSON.
        $q=$db->getQuery(true)
            ->select(['v.poll_message_id','v.option_index','v.user_id','u.name'])
            ->from($db->quoteName('#__circularchat_poll_votes','v'))
            ->join('LEFT',$db->quoteName('#__users','u').' ON u.id=v.user_id')
            ->where('v.poll_message_id IN ('.implode(',',$pollIds).')')
            ->order(['v.poll_message_id ASC','v.option_index ASC','COALESCE(u.name, "") ASC','v.user_id ASC']);
        foreach($db->setQuery($q)->loadAssocList() as $v){
            $pollId=(int)$v['poll_message_id'];$option=(int)$v['option_index'];
            $name=trim((string)($v['name']??''));if($name==='')$name='Usuario #'.(int)$v['user_id'];
            $voters[$pollId][$option][]=['id'=>(int)$v['user_id'],'name'=>$name,'mine'=>(int)$v['user_id']===$uid];
        }

        foreach($rows as &$row){
            $id=(int)$row['id'];if(!isset($row['poll']))continue;
            $options=$row['poll']['options']??[];$totals=[];$sum=0;$optionVoters=[];
            foreach($options as $i=>$label){
                $n=$counts[$id][$i]??0;$totals[]=$n;$sum+=$n;
                $optionVoters[]=empty($row['poll']['anonymous'])?($voters[$id][$i]??[]):[];
            }
            $row['poll']['counts']=$totals;
            $row['poll']['total_votes']=$sum;
            $row['poll']['my_vote']=$mine[$id]??null;
            $row['poll']['voters']=$optionVoters;
        }
        unset($row);
    }

    private function normaliseSmartValue(mixed $value): string
    {
        if ($value === null) return '';
        if (is_array($value)) return implode(', ', array_map(fn($item) => $this->normaliseSmartValue($item), $value));
        $text = trim((string) $value);
        if ($text === '') return '';
        $decoded = json_decode($text, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return implode(', ', array_filter(array_map(fn($item) => $this->normaliseSmartValue($item), $decoded), fn($item) => $item !== ''));
        }
        return trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function storeAttachment(?array $file, int $uid): array
    {
        if (!$file || empty($file['name'])) return ['path'=>null,'name'=>null,'type'=>null,'size'=>null];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('No se pudo recibir el archivo.', 400);
        $params = ComponentHelper::getParams('com_circularchat');
        $maxMb = max(1, min(50, (int) $params->get('attachment_max_mb', 10)));
        $configured = strtolower((string) $params->get('attachment_extensions', 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png'));
        $allowed = array_values(array_intersect(
            array_filter(array_map('trim', explode(',', $configured))),
            ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png']
        ));
        if (!$allowed) $allowed = ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png'];
        $size = (int) ($file['size'] ?? 0);
        if ($size < 1 || $size > $maxMb * 1024 * 1024) throw new RuntimeException('El archivo debe pesar como máximo ' . $maxMb . ' MB.', 400);
        $original = basename((string) $file['name']);
        $original = preg_replace('/[\x00-\x1F\x7F]+/u', '', $original) ?: 'archivo';
        $original = trim($original);
        if ($original === '' || $original === '.' || $original === '..') $original = 'archivo';
        if (mb_strlen($original, 'UTF-8') > 240) {
            $rawExt = strtolower(File::getExt($original));
            $base = File::stripExt($original);
            $original = mb_substr($base, 0, 230, 'UTF-8') . ($rawExt !== '' ? '.' . $rawExt : '');
        }
        $ext = strtolower(File::getExt($original));
        if (!in_array($ext, $allowed, true)) throw new RuntimeException('Tipo de archivo no permitido. No se admiten archivos de audio ni video.', 400);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']) ?: 'application/octet-stream';
        $allowedMime = [
            'application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'image/jpeg','image/png','application/zip','application/octet-stream'
        ];
        if (!in_array($mime, $allowedMime, true)) throw new RuntimeException('El contenido del archivo no es válido.', 400);
        $relativeFolder = 'images/conectads/' . date('Y/m');
        $absoluteFolder = JPATH_ROOT . '/' . $relativeFolder;
        if (!Folder::exists($absoluteFolder) && !Folder::create($absoluteFolder)) throw new RuntimeException('No se pudo crear la carpeta de adjuntos.', 500);
        $filename = $uid . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        if (!File::upload((string) $file['tmp_name'], $absoluteFolder . '/' . $filename, false, true)) throw new RuntimeException('No se pudo guardar el archivo.', 500);
        return ['path'=>$relativeFolder.'/'.$filename,'name'=>$original,'type'=>$mime,'size'=>$size];
    }
    public function downloadAttachment(): void
    {
        $app = Factory::getApplication();
        try {
            if (!Session::checkToken('get')) throw new RuntimeException('Token de seguridad inválido. Recargue la página.', 403);
            $user = $app->getIdentity();
            if ($user->guest) throw new RuntimeException('Debe iniciar sesión.', 401);
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $messageId = $app->input->getInt('message_id');
            if ($messageId < 1) throw new RuntimeException('Archivo inválido.', 400);

            $q = $db->getQuery(true)
                ->select(['id','conversation_id','attachment_path','attachment_name','attachment_type','attachment_size'])
                ->from('#__circularchat_messages')
                ->where('id=' . $messageId)
                ->where('deleted=0')
                ->where('attachment_path IS NOT NULL');
            $row = $db->setQuery($q)->loadAssoc();
            if (!$row) throw new RuntimeException('El archivo no existe.', 404);
            $this->assertAccess($db, (int) $row['conversation_id'], (int) $user->id);

            $relative = ltrim(str_replace('\\', '/', (string) $row['attachment_path']), '/');
            $absolute = JPATH_ROOT . '/' . $relative;
            $realRoot = realpath(JPATH_ROOT . '/images/conectads');
            $realFile = realpath($absolute);
            if (!$realRoot || !$realFile || !is_file($realFile) || !str_starts_with($realFile, $realRoot . DIRECTORY_SEPARATOR)) {
                throw new RuntimeException('El archivo no está disponible.', 404);
            }

            $original = trim((string) ($row['attachment_name'] ?? ''));
            if ($original === '') $original = basename($realFile);
            $original = preg_replace('/[\x00-\x1F\x7F"\\\/]+/u', '_', $original) ?: 'archivo';
            $ext = strtolower(File::getExt($original));
            if ($ext === '') {
                $storedExt = strtolower(File::getExt($realFile));
                if ($storedExt !== '') $original .= '.' . $storedExt;
            }

            $mimeMap = [
                'pdf' => 'application/pdf',
                'doc' => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'xls' => 'application/vnd.ms-excel',
                'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            ];
            $ext = strtolower(File::getExt($original));
            $mime = $mimeMap[$ext] ?? (string) ($row['attachment_type'] ?: 'application/octet-stream');
            // Safari/macOS prioriza `filename=` sobre `filename*=`. Por eso enviamos
            // el nombre original UTF-8 también en `filename=` y no un alias genérico.
            // Se eliminan únicamente caracteres incompatibles con cabeceras HTTP.
            $headerName = preg_replace('/[\r\n"\\]/u', '_', $original) ?: ('archivo.' . ($ext ?: 'bin'));
            $encoded = rawurlencode($original);

            while (ob_get_level() > 0) ob_end_clean();
            $app->setHeader('Content-Type', $mime, true);
            $app->setHeader('Content-Disposition', 'attachment; filename="' . $headerName . '"; filename*=UTF-8\'\'' . $encoded, true);
            $app->setHeader('Content-Length', (string) filesize($realFile), true);
            $app->setHeader('Content-Transfer-Encoding', 'binary', true);
            $app->setHeader('X-Content-Type-Options', 'nosniff', true);
            $app->setHeader('Cache-Control', 'private, no-store, max-age=0', true);
            $app->sendHeaders();
            readfile($realFile);
        } catch (\Throwable $e) {
            $app->setHeader('Content-Type', 'text/plain; charset=utf-8', true);
            $app->setHeader('Cache-Control', 'no-store', true);
            $app->sendHeaders();
            echo $e->getMessage();
        }
        $app->close();
    }

    public function attachmentStats(): void
    {
        $this->output(function () {
            [$app, $user, $db] = $this->context();
            $cid = $app->input->post->getInt('conversation_id');
            $this->assertAccess($db, $cid, (int) $user->id);
            $q = $db->getQuery(true)
                ->select(['COUNT(*) AS files', 'COALESCE(SUM(attachment_size),0) AS bytes'])
                ->from('#__circularchat_messages')
                ->where('conversation_id=' . (int) $cid)
                ->where('deleted=0')
                ->where('attachment_path IS NOT NULL');
            $row = (array) $db->setQuery($q)->loadAssoc();
            return ['files'=>(int)($row['files'] ?? 0), 'bytes'=>(int)($row['bytes'] ?? 0)];
        });
    }

    public function announcements(): void
    {
        $this->output(function(){
            [, $user, $db]=$this->context(); $uid=(int)$user->id;
            $now=Factory::getDate()->toSql();
            $q=$db->getQuery(true)
                ->select(['a.id','a.title','a.message','a.created_at','a.expires_at','u.name AS author_name'])
                ->from('#__circularchat_announcements AS a')
                ->join('LEFT','#__users AS u ON u.id=a.created_by')
                ->join('LEFT','#__circularchat_announcement_reads AS ar ON ar.announcement_id=a.id AND ar.user_id='.$uid)
                ->where('a.published=1')
                ->where('(a.expires_at IS NULL OR a.expires_at>='.$db->quote($now).')')
                ->where('ar.user_id IS NULL')
                ->where('(a.target_type='.$db->quote('all').' OR (a.target_type='.$db->quote('group').' AND EXISTS (SELECT 1 FROM #__user_usergroup_map map WHERE map.user_id='.$uid.' AND map.group_id=a.group_id)))')
                ->order('a.id DESC');
            $db->setQuery($q,0,10);
            return $db->loadAssocList();
        });
    }

    public function acknowledgeAnnouncement(): void
    {
        $this->output(function(){
            [$app,$user,$db]=$this->context(); $uid=(int)$user->id;
            $id=$app->input->post->getInt('announcement_id');
            if($id<1) throw new RuntimeException('Comunicado inválido.',400);
            $q=$db->getQuery(true)->select('COUNT(*)')->from('#__circularchat_announcements AS a')
                ->where('a.id='.$id)->where('a.published=1')
                ->where('(a.expires_at IS NULL OR a.expires_at>=NOW())')
                ->where('(a.target_type='.$db->quote('all').' OR (a.target_type='.$db->quote('group').' AND EXISTS (SELECT 1 FROM #__user_usergroup_map map WHERE map.user_id='.$uid.' AND map.group_id=a.group_id)))');
            if(!(int)$db->setQuery($q)->loadResult()) throw new RuntimeException('No tiene acceso a este comunicado.',403);
            $row=(object)['announcement_id'=>$id,'user_id'=>$uid,'read_at'=>Factory::getDate()->toSql(),'ip_address'=>substr((string)$app->input->server->getString('REMOTE_ADDR',''),0,45)];
            try{$db->insertObject('#__circularchat_announcement_reads',$row);}catch(\Throwable $e){
                $db->setQuery($db->getQuery(true)->update('#__circularchat_announcement_reads')->set('read_at='.$db->quote($row->read_at))->set('ip_address='.$db->quote($row->ip_address))->where('announcement_id='.$id)->where('user_id='.$uid))->execute();
            }
            return ['announcement_id'=>$id,'acknowledged'=>1];
        });
    }


    public function toggleQuickStatus(): void
    {
        $this->output(function(){[$app,$user,$db]=$this->context();$cid=$app->input->post->getInt('conversation_id');$messageId=$app->input->post->getInt('message_id');$status=$app->input->post->getCmd('status','');$uid=(int)$user->id;$this->assertAccess($db,$cid,$uid);$allowed=['received','done','review','attention','question','important','pending','progress'];if(!in_array($status,$allowed,true))throw new RuntimeException('Estado rápido inválido.',400);$q=$db->getQuery(true)->select('COUNT(*)')->from('#__circularchat_messages')->where('id='.$messageId)->where('conversation_id='.$cid)->where('deleted=0');if((int)$db->setQuery($q)->loadResult()<1)throw new RuntimeException('Mensaje inválido.',404);$q=$db->getQuery(true)->select('id')->from('#__circularchat_message_status')->where('message_id='.$messageId)->where('user_id='.$uid)->where('status='.$db->quote($status));$id=(int)$db->setQuery($q)->loadResult();if($id){$db->setQuery($db->getQuery(true)->delete('#__circularchat_message_status')->where('id='.$id))->execute();$active=false;}else{$row=(object)['message_id'=>$messageId,'user_id'=>$uid,'status'=>$status,'created_at'=>Factory::getDate()->toSql()];$db->insertObject('#__circularchat_message_status',$row);$active=true;}return ['active'=>$active,'status'=>$status];});
    }

    public function pinnedMessages(): void
    {
        $this->output(function(){
            [$app,$user,$db]=$this->context();
            $cid=$app->input->post->getInt('conversation_id');
            $this->assertAccess($db,$cid,(int)$user->id);
            $q=$db->getQuery(true)
                ->select(['p.message_id','p.pinned_by','p.pinned_at','m.user_id','m.message','m.metadata','m.attachment_name','m.created_at','u.name AS user_name','pu.name AS pinned_by_name'])
                ->from('#__circularchat_message_pins p')
                ->join('INNER','#__circularchat_messages m ON m.id=p.message_id AND m.conversation_id=p.conversation_id AND m.deleted=0')
                ->join('INNER','#__users u ON u.id=m.user_id')
                ->join('INNER','#__users pu ON pu.id=p.pinned_by')
                ->where('p.conversation_id='.(int)$cid)
                ->order('p.pinned_at DESC');
            $db->setQuery($q,0,20);
            $rows=$db->loadAssocList();
            foreach($rows as &$row){
                $meta=json_decode((string)($row['metadata']??''),true)?:[];
                if(($meta['type']??'')==='share')$row['excerpt']='📋 '.($meta['primary']??$meta['title']??'Objeto compartido');
                elseif(!empty($row['attachment_name']))$row['excerpt']='📎 '.$row['attachment_name'];
                else $row['excerpt']=mb_substr(trim(preg_replace('/\s+/u',' ',(string)($row['message']??''))),0,160);
                unset($row['metadata']);
            }
            unset($row);
            return $rows;
        });
    }

    public function togglePin(): void
    {
        $this->output(function(){
            [$app,$user,$db]=$this->context();
            $cid=$app->input->post->getInt('conversation_id');
            $messageId=$app->input->post->getInt('message_id');
            $uid=(int)$user->id;
            $this->assertAccess($db,$cid,$uid);
            if($messageId<1)throw new RuntimeException('Mensaje inválido.',400);
            $q=$db->getQuery(true)->select('id')->from('#__circularchat_messages')->where('id='.(int)$messageId)->where('conversation_id='.(int)$cid)->where('deleted=0');
            if(!(int)$db->setQuery($q)->loadResult())throw new RuntimeException('El mensaje no está disponible en esta conversación.',404);
            $q=$db->getQuery(true)->select('COUNT(*)')->from('#__circularchat_message_pins')->where('conversation_id='.(int)$cid)->where('message_id='.(int)$messageId);
            $exists=(int)$db->setQuery($q)->loadResult()>0;
            if($exists){
                $q=$db->getQuery(true)->delete('#__circularchat_message_pins')->where('conversation_id='.(int)$cid)->where('message_id='.(int)$messageId);
                $db->setQuery($q)->execute();
                return ['message_id'=>$messageId,'pinned'=>0];
            }
            $count=(int)$db->setQuery($db->getQuery(true)->select('COUNT(*)')->from('#__circularchat_message_pins')->where('conversation_id='.(int)$cid))->loadResult();
            if($count>=20)throw new RuntimeException('La conversación alcanzó el máximo de 20 mensajes fijados.',400);
            $row=(object)['conversation_id'=>$cid,'message_id'=>$messageId,'pinned_by'=>$uid,'pinned_at'=>Factory::getDate()->toSql()];
            $db->insertObject('#__circularchat_message_pins',$row);
            return ['message_id'=>$messageId,'pinned'=>1];
        });
    }

    public function markRead(): void
    {
        $this->output(function(){[$app,$user,$db]=$this->context();$cid=$app->input->post->getInt('conversation_id');$uid=(int)$user->id;$this->assertAccess($db,$cid,$uid);$last=(int)$db->setQuery($db->getQuery(true)->select('MAX(id)')->from('#__circularchat_messages')->where('conversation_id='.$cid))->loadResult();$db->setQuery($db->getQuery(true)->update('#__circularchat_members')->set('last_read_message_id='.$last)->where('conversation_id='.$cid)->where('user_id='.$uid))->execute();return ['last_read_message_id'=>$last];});
    }
    public function toggleMute(): void{$this->toggleMemberFlag('muted');}
    public function toggleArchive(): void{$this->toggleMemberFlag('archived');}
    private function toggleMemberFlag(string $field): void
    {
        $this->output(function()use($field){[$app,$user,$db]=$this->context();$cid=$app->input->post->getInt('conversation_id');$uid=(int)$user->id;$this->assertAccess($db,$cid,$uid);$q=$db->getQuery(true)->select($db->quoteName($field))->from('#__circularchat_members')->where('conversation_id='.$cid)->where('user_id='.$uid);$current=(int)$db->setQuery($q)->loadResult();$next=$current?0:1;$db->setQuery($db->getQuery(true)->update('#__circularchat_members')->set($db->quoteName($field).'='.$next)->where('conversation_id='.$cid)->where('user_id='.$uid))->execute();return [$field=>$next];});
    }

    private function assertCanPost(DatabaseInterface $db, int $cid, $user): void
    {
        $room=$db->setQuery($db->getQuery(true)
            ->select(['posting_mode','moderator_group_id'])
            ->from('#__circularchat_rooms')
            ->where('conversation_id='.(int)$cid)
            ->where('published=1'),0,1)->loadAssoc();
        if(!$room)return;
        $mode=(string)($room['posting_mode']??'members');
        if($mode==='members')return;
        if($user->authorise('core.manage','com_circularchat'))return;
        if($mode==='moderators'){
            $groupId=(int)($room['moderator_group_id']??0);
            if($groupId>0&&in_array($groupId,array_map('intval',(array)$user->getAuthorisedGroups()),true))return;
            throw new RuntimeException('Este canal permite publicar únicamente a moderadores y administradores.',403);
        }
        throw new RuntimeException('Este canal es de solo lectura para los integrantes.',403);
    }

    private function ensureRoomMemberships(DatabaseInterface $db,int $uid): void
    {
        $q=$db->getQuery(true)->select(['r.conversation_id'])->from('#__circularchat_rooms r')->join('INNER','#__user_usergroup_map map ON map.group_id=r.joomla_group_id AND map.user_id='.$uid)->where('r.published=1');$ids=$db->setQuery($q)->loadColumn();$now=Factory::getDate()->toSql();foreach($ids as $cid){$sql='INSERT IGNORE INTO '.$db->quoteName('#__circularchat_members').' (conversation_id,user_id,joined_at,last_read_message_id,muted,archived) VALUES ('.(int)$cid.','.$uid.','.$db->quote($now).',0,0,0)';$db->setQuery($sql)->execute();}
    }
    private function assertAccess(DatabaseInterface $db,int $cid,int $uid): string
    {
        if($cid<1)throw new RuntimeException('Conversación inválida.',400);$this->ensureRoomMemberships($db,$uid);$q=$db->getQuery(true)->select('c.type')->from('#__circularchat_conversations c')->join('INNER','#__circularchat_members cm ON cm.conversation_id=c.id AND cm.user_id='.$uid)->where('c.id='.$cid)->where('c.published=1');$type=(string)$db->setQuery($q)->loadResult();if($type==='')throw new RuntimeException('No tiene acceso a esta conversación.',403);return $type;
    }
    private function findOrCreateDirect(DatabaseInterface $db,int $a,int $b): int
    {
        $q=$db->getQuery(true)->select('c.id')->from('#__circularchat_conversations c')->join('INNER','#__circularchat_members a ON a.conversation_id=c.id AND a.user_id='.$a)->join('INNER','#__circularchat_members b ON b.conversation_id=c.id AND b.user_id='.$b)->where('c.type='.$db->quote('direct'))->where('c.published=1');$id=(int)$db->setQuery($q)->loadResult();if($id)return $id;$now=Factory::getDate()->toSql();$c=(object)['type'=>'direct','room_id'=>null,'title'=>'','created_by'=>$a,'created_at'=>$now,'updated_at'=>$now,'published'=>1];$db->insertObject('#__circularchat_conversations',$c,'id');foreach([$a,$b] as $uid){$m=(object)['conversation_id'=>(int)$c->id,'user_id'=>$uid,'joined_at'=>$now,'last_read_message_id'=>0,'muted'=>0,'archived'=>0];$db->insertObject('#__circularchat_members',$m);}return (int)$c->id;
    }
}
