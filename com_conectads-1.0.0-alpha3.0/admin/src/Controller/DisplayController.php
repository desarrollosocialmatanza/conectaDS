<?php
namespace Circular\Component\Circularchat\Administrator\Controller;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;

final class DisplayController extends BaseController
{
    protected $default_view = 'dashboard';

    private function requireManage(): void
    {
        if (!Factory::getApplication()->getIdentity()->authorise('core.manage', 'com_circularchat')) {
            throw new \RuntimeException('Sin permisos.', 403);
        }
    }

    private function dashboardRedirect(array $query = []): string
    {
        return Route::_('index.php?' . http_build_query(array_merge(['option' => 'com_circularchat'], $query)), false);
    }

    public function repairInstallation(): void
    {
        Session::checkToken() or jexit('Token inválido');
        $this->requireManage();

        $app = Factory::getApplication();

        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $sqlFile = JPATH_ADMINISTRATOR . '/components/com_circularchat/sql/install.mysql.utf8.sql';

            if (!is_file($sqlFile) || !is_readable($sqlFile)) {
                throw new \RuntimeException('No se encontró el esquema SQL del componente.');
            }

            $queries = $db->splitSql((string) file_get_contents($sqlFile));
            $executed = 0;

            foreach ($queries as $query) {
                $query = trim($query);
                if ($query === '') {
                    continue;
                }

                $db->setQuery($db->replacePrefix($query))->execute();
                $executed++;
            }

            // El plugin del paquete debe permanecer habilitado después de una reparación.
            $enablePlugin = $db->getQuery(true)
                ->update($db->quoteName('#__extensions'))
                ->set($db->quoteName('enabled') . ' = 1')
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = ' . $db->quote('system'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('conectadsshare'));
            $db->setQuery($enablePlugin)->execute();

            $app->enqueueMessage('Reparación completada. Se verificaron ' . $executed . ' definiciones del esquema sin eliminar datos existentes.', 'success');
        } catch (\Throwable $e) {
            $app->enqueueMessage('No fue posible reparar la instalación: ' . $e->getMessage(), 'error');
        }

        $this->setRedirect(Route::_('index.php?option=com_circularchat&view=diagnostics', false));
    }

    public function createRoom(): void
    {
        Session::checkToken() or jexit('Token inválido');
        $this->requireManage();
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        $title = trim($app->input->post->getString('title'));
        $groupId = $app->input->post->getInt('joomla_group_id');
        $description = trim($app->input->post->getString('description'));
        $channelKind = $app->input->post->getCmd('channel_kind', 'team');
        $postingMode = $app->input->post->getCmd('posting_mode', 'members');
        $moderatorGroupId = $app->input->post->getInt('moderator_group_id') ?: null;
        if (!in_array($channelKind, ['team', 'institutional'], true)) $channelKind = 'team';
        if (!in_array($postingMode, ['members', 'moderators', 'administrators'], true)) $postingMode = 'members';
        if ($title === '' || $groupId < 1) {
            $app->enqueueMessage('Complete el nombre y el grupo de Joomla.', 'warning');
            $this->setRedirect($this->dashboardRedirect()); return;
        }
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $exists = (int) $db->setQuery($db->getQuery(true)->select('COUNT(*)')->from('#__circularchat_rooms')->where('joomla_group_id=' . $groupId))->loadResult();
        if ($exists) {
            $app->enqueueMessage('Ese grupo ya tiene una sala activa.', 'warning');
            $this->setRedirect($this->dashboardRedirect()); return;
        }
        $now = Factory::getDate()->toSql();
        $conversation = (object)['type'=>'group','room_id'=>null,'title'=>$title,'created_by'=>(int)$user->id,'created_at'=>$now,'updated_at'=>$now,'published'=>1];
        $db->insertObject('#__circularchat_conversations', $conversation, 'id');
        $room = (object)['title'=>$title,'description'=>$description,'joomla_group_id'=>$groupId,'conversation_id'=>(int)$conversation->id,'published'=>1,'archived'=>0,'channel_kind'=>$channelKind,'posting_mode'=>$postingMode,'moderator_group_id'=>$moderatorGroupId,'created_by'=>(int)$user->id,'created_at'=>$now];
        $db->insertObject('#__circularchat_rooms', $room, 'id');
        $db->setQuery($db->getQuery(true)->update('#__circularchat_conversations')->set('room_id=' . (int)$room->id)->where('id=' . (int)$conversation->id))->execute();
        $app->enqueueMessage('Sala creada correctamente.', 'success');
        $this->setRedirect($this->dashboardRedirect());
    }

    public function saveRoom(): void
    {
        Session::checkToken() or jexit('Token inválido');
        $this->requireManage();
        $app = Factory::getApplication();
        $id = $app->input->post->getInt('id');
        $title = trim($app->input->post->getString('title'));
        $groupId = $app->input->post->getInt('joomla_group_id');
        $description = trim($app->input->post->getString('description'));
        $channelKind = $app->input->post->getCmd('channel_kind', 'team');
        $postingMode = $app->input->post->getCmd('posting_mode', 'members');
        $moderatorGroupId = $app->input->post->getInt('moderator_group_id') ?: null;
        if (!in_array($channelKind, ['team', 'institutional'], true)) $channelKind = 'team';
        if (!in_array($postingMode, ['members', 'moderators', 'administrators'], true)) $postingMode = 'members';
        if ($id < 1 || $title === '' || $groupId < 1) {
            $app->enqueueMessage('No se pudo editar la sala: faltan datos obligatorios.', 'warning');
            $this->setRedirect($this->dashboardRedirect()); return;
        }
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $duplicate = (int)$db->setQuery($db->getQuery(true)->select('COUNT(*)')->from('#__circularchat_rooms')->where('joomla_group_id=' . $groupId)->where('id<>' . $id))->loadResult();
        if ($duplicate) {
            $app->enqueueMessage('Ese grupo ya está asociado a otra sala activa.', 'warning');
            $this->setRedirect($this->dashboardRedirect(['edit_room'=>$id])); return;
        }
        $room = (object)['id'=>$id,'title'=>$title,'description'=>$description,'joomla_group_id'=>$groupId,'channel_kind'=>$channelKind,'posting_mode'=>$postingMode,'moderator_group_id'=>$moderatorGroupId];
        $db->updateObject('#__circularchat_rooms', $room, 'id');
        $conversationId = (int)$db->setQuery($db->getQuery(true)->select('conversation_id')->from('#__circularchat_rooms')->where('id=' . $id))->loadResult();
        if ($conversationId) {
            $db->setQuery($db->getQuery(true)->update('#__circularchat_conversations')->set('title=' . $db->quote($title))->set('updated_at=' . $db->quote(Factory::getDate()->toSql()))->where('id=' . $conversationId))->execute();
        }
        $app->enqueueMessage('Sala actualizada correctamente.', 'success');
        $this->setRedirect($this->dashboardRedirect());
    }

    public function archiveRoom(): void
    {
        Session::checkToken() or jexit('Token inválido');
        $this->requireManage();
        $app = Factory::getApplication();
        $id = $app->input->post->getInt('id');
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $row = $db->setQuery($db->getQuery(true)->select(['conversation_id','archived'])->from('#__circularchat_rooms')->where('id=' . $id))->loadAssoc();
        if ($row) {
            $archived = (int)$row['archived'] ? 0 : 1;
            $db->setQuery($db->getQuery(true)->update('#__circularchat_rooms')->set('archived=' . $archived)->set('published=' . ($archived ? 0 : 1))->where('id=' . $id))->execute();
            $db->setQuery($db->getQuery(true)->update('#__circularchat_conversations')->set('published=' . ($archived ? 0 : 1))->where('id=' . (int)$row['conversation_id']))->execute();
            $app->enqueueMessage($archived ? 'Sala archivada. El historial se conserva.' : 'Sala reactivada.', 'message');
        }
        $this->setRedirect($this->dashboardRedirect(['show_archived_rooms'=>$app->input->post->getInt('return_archived',0)]));
    }

    public function deleteRoom(): void
    {
        Session::checkToken() or jexit('Token inválido');
        $this->requireManage();
        $app = Factory::getApplication();
        $id = $app->input->post->getInt('id');
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $room = $db->setQuery($db->getQuery(true)->select(['conversation_id','title'])->from('#__circularchat_rooms')->where('id=' . $id))->loadAssoc();
        if (!$room) {
            $app->enqueueMessage('La sala no existe.', 'warning');
            $this->setRedirect($this->dashboardRedirect()); return;
        }
        $messages = (int)$db->setQuery($db->getQuery(true)->select('COUNT(*)')->from('#__circularchat_messages')->where('conversation_id=' . (int)$room['conversation_id'])->where('deleted=0'))->loadResult();
        if ($messages > 0) {
            $app->enqueueMessage('La sala no puede eliminarse porque contiene mensajes. Archivala para conservar el historial.', 'warning');
            $this->setRedirect($this->dashboardRedirect()); return;
        }
        $db->setQuery($db->getQuery(true)->delete('#__circularchat_members')->where('conversation_id=' . (int)$room['conversation_id']))->execute();
        $db->setQuery($db->getQuery(true)->delete('#__circularchat_rooms')->where('id=' . $id))->execute();
        $db->setQuery($db->getQuery(true)->delete('#__circularchat_conversations')->where('id=' . (int)$room['conversation_id']))->execute();
        $app->enqueueMessage('Sala eliminada definitivamente.', 'message');
        $this->setRedirect($this->dashboardRedirect());
    }

    public function createAnnouncement(): void
    {
        Session::checkToken() or jexit('Token inválido');
        $this->requireManage();
        $app=Factory::getApplication(); $user=$app->getIdentity();
        $title=trim($app->input->post->getString('title'));
        $message=trim($app->input->post->getString('message'));
        $targetType=$app->input->post->getCmd('target_type','all');
        $groupId=$app->input->post->getInt('group_id');
        $expiresRaw=trim($app->input->post->getString('expires_at'));
        if($title===''||$message===''){
            $app->enqueueMessage('Complete el título y el contenido del comunicado.','warning');
            $this->setRedirect($this->dashboardRedirect()); return;
        }
        if(!in_array($targetType,['all','group'],true)) $targetType='all';
        if($targetType==='group'&&$groupId<2){
            $app->enqueueMessage('Seleccione un grupo de Joomla.','warning');
            $this->setRedirect($this->dashboardRedirect()); return;
        }
        $expiresAt=null;
        if($expiresRaw!==''){ try{$expiresAt=Factory::getDate($expiresRaw)->toSql();}catch(\Throwable $e){$expiresAt=null;} }
        $db=Factory::getContainer()->get(DatabaseInterface::class);
        $row=(object)['title'=>$title,'message'=>$message,'target_type'=>$targetType,'group_id'=>$targetType==='group'?$groupId:null,'created_by'=>(int)$user->id,'created_at'=>Factory::getDate()->toSql(),'expires_at'=>$expiresAt,'published'=>1,'archived'=>0];
        $announcementColumns=$db->getTableColumns($db->replacePrefix('#__circularchat_announcements'),false);
        if(isset($announcementColumns['body'])) $row->body=$message;
        if(isset($announcementColumns['target_group_id'])) $row->target_group_id=$targetType==='group'?$groupId:null;
        $db->insertObject('#__circularchat_announcements',$row,'id');
        $app->enqueueMessage('Comunicado publicado correctamente.','success');
        $this->setRedirect($this->dashboardRedirect());
    }

    public function toggleAnnouncement(): void
    {
        Session::checkToken() or jexit('Token inválido');
        $this->requireManage();
        $app=Factory::getApplication();
        $id=$app->input->post->getInt('id');
        $db=Factory::getContainer()->get(DatabaseInterface::class);
        $current=(int)$db->setQuery($db->getQuery(true)->select('published')->from('#__circularchat_announcements')->where('id='.$id))->loadResult();
        $db->setQuery($db->getQuery(true)->update('#__circularchat_announcements')->set('published='.($current?0:1))->where('id='.$id))->execute();
        $app->enqueueMessage($current?'Comunicado desactivado.':'Comunicado reactivado.','message');
        $this->setRedirect($this->dashboardRedirect());
    }

    public function archiveAnnouncement(): void
    {
        Session::checkToken() or jexit('Token inválido');
        $this->requireManage();
        $app = Factory::getApplication();
        $id = $app->input->post->getInt('id');
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $current=(int)$db->setQuery($db->getQuery(true)->select('archived')->from('#__circularchat_announcements')->where('id='.$id))->loadResult();
        $archived = $current ? 0 : 1;
        $db->setQuery($db->getQuery(true)->update('#__circularchat_announcements')->set('archived='.$archived)->set('published=' . ($archived ? 0 : 1))->where('id='.$id))->execute();
        $app->enqueueMessage($archived ? 'Comunicado archivado.' : 'Comunicado restaurado y reactivado.', 'message');
        $this->setRedirect($this->dashboardRedirect(['show_archived_announcements'=>$app->input->post->getInt('return_archived',0)]));
    }

    public function saveProfile(): void
    {
        Session::checkToken() or jexit('Token inválido');
        $this->requireManage();
        $app = Factory::getApplication(); $user = $app->getIdentity();
        $id = $app->input->post->getInt('id');
        $title = trim($app->input->post->getString('title'));
        $provider = strtolower(trim($app->input->post->getCmd('provider', 'fabrik')));
        $providerKey = trim($app->input->post->getString('provider_key'));
        if ($title === '' || $providerKey === '') {
            $app->enqueueMessage('Completá el nombre y la clave del proveedor/lista.', 'warning');
            $this->setRedirect(Route::_('index.php?option=com_circularchat&view=smartobjects' . ($id ? '&edit=' . $id : ''), false)); return;
        }
        if (!in_array($provider, ['fabrik'], true)) $provider = 'fabrik';
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $duplicateQuery = $db->getQuery(true)->select([$db->quoteName('id'),$db->quoteName('title')])->from($db->quoteName('#__circularchat_share_profiles'))->where($db->quoteName('provider').'='.$db->quote($provider))->where($db->quoteName('provider_key').'='.$db->quote($providerKey));
        if ($id > 0) $duplicateQuery->where($db->quoteName('id').'<>'.(int)$id);
        $duplicate = $db->setQuery($duplicateQuery,0,1)->loadAssoc();
        if ($duplicate) {
            $app->enqueueMessage('La lista seleccionada ya está vinculada al perfil “'.($duplicate['title'] ?: ('#'.$duplicate['id'])).'”.','warning');
            $this->setRedirect(Route::_('index.php?option=com_circularchat&view=smartobjects'.($id?'&edit='.$id:''),false)); return;
        }
        $now=Factory::getDate()->toSql();
        $row=(object)['id'=>$id,'title'=>$title,'provider'=>$provider,'provider_key'=>$providerKey,'enabled'=>$app->input->post->getInt('enabled',0)?1:0,'icon'=>trim($app->input->post->getString('icon')),'color'=>trim($app->input->post->getString('color')),'button_text'=>trim($app->input->post->getString('button_text')),'primary_field'=>trim($app->input->post->getString('primary_field')),'secondary_field'=>trim($app->input->post->getString('secondary_field')),'tertiary_field'=>trim($app->input->post->getString('tertiary_field')),'status_field'=>trim($app->input->post->getString('status_field')),'description_field'=>trim($app->input->post->getString('description_field')),'ordering'=>max(0,$app->input->post->getInt('ordering')),'modified'=>$now,'modified_by'=>(int)$user->id];
        try {
            if($id>0){$db->updateObject('#__circularchat_share_profiles',$row,'id');$message='Perfil Smart Object actualizado correctamente.';} else {unset($row->id);$row->created=$now;$row->created_by=(int)$user->id;$db->insertObject('#__circularchat_share_profiles',$row,'id');$message='Perfil Smart Object creado correctamente.';}
            $app->enqueueMessage($message,'success');
            $this->setRedirect(Route::_('index.php?option=com_circularchat&view=smartobjects',false));
        } catch(\Throwable $e){$app->enqueueMessage('No se pudo guardar el perfil. Revisá los datos ingresados.','error');$this->setRedirect(Route::_('index.php?option=com_circularchat&view=smartobjects'.($id?'&edit='.$id:''),false));}
    }

    public function toggleProfile(): void
    {
        Session::checkToken() or jexit('Token inválido');
        $this->requireManage();
        $app=Factory::getApplication(); $id=$app->input->post->getInt('id');
        $db=Factory::getContainer()->get(DatabaseInterface::class);
        $current=(int)$db->setQuery($db->getQuery(true)->select('enabled')->from('#__circularchat_share_profiles')->where('id='.$id))->loadResult();
        $db->setQuery($db->getQuery(true)->update('#__circularchat_share_profiles')->set('enabled='.($current?0:1))->where('id='.$id))->execute();
        $app->enqueueMessage($current?'Perfil desactivado.':'Perfil activado.','message');
        $this->setRedirect(Route::_('index.php?option=com_circularchat&view=smartobjects',false));
    }

    public function deleteProfile(): void
    {
        Session::checkToken() or jexit('Token inválido');
        $app=Factory::getApplication();
        if(!$app->getIdentity()->authorise('core.delete','com_circularchat')&&!$app->getIdentity()->authorise('core.manage','com_circularchat')) throw new \RuntimeException('Sin permisos.',403);
        $id=$app->input->post->getInt('id');
        if($id>0){$db=Factory::getContainer()->get(DatabaseInterface::class);$db->setQuery($db->getQuery(true)->delete('#__circularchat_share_profiles')->where('id='.$id))->execute();}
        $app->enqueueMessage('Perfil eliminado.','message');
        $this->setRedirect(Route::_('index.php?option=com_circularchat&view=smartobjects',false));
    }
}
