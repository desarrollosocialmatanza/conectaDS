(() => {
  'use strict';
  const initialise = () => {
    const root=document.getElementById('circular-chat'); if(!root||root.dataset.ready==='1')return; root.dataset.ready='1';
    const announcementEl=document.getElementById('cchat-announcements');
    const options=Joomla.getOptions('com_circularchat')||{};
    const state={conversationId:0,recipientId:0,type:'direct',recipientName:'',muted:0,archived:0,showArchived:false,unreadTotal:0,timer:null,pollDelay:4000,lastConversationRows:[],loadedConversationId:0,knownMessageIds:new Set(),replyingTo:null,messageSearch:{term:'',ids:[],index:-1},searchAuthorsLoaded:false,mentions:[],mentionCandidates:[],mentionIndex:-1,mentionRange:null,pinnedIds:new Set(),pinnedRows:[],canPost:1,channelKind:'team',postingMode:'members',linkedFabrik:null,workspace:null,workspaceTab:'summary',primaryView:'chats',myTasks:[]};
    const el=id=>document.getElementById(id);
    const conversations=el('cchat-conversations'),users=el('cchat-users'),searchWrap=el('cchat-search-wrap'),search=el('cchat-search');
    const refreshNotifications=()=>document.dispatchEvent(new CustomEvent('conectads:notifications-refresh'));
    const messages=el('cchat-messages'),header=el('cchat-header'),presence=el('cchat-presence'),form=el('cchat-form'),textarea=el('cchat-message'),status=el('cchat-status'),charCount=el('cchat-char-count'),sendBtn=el('cchat-send');
    const fileInput=el('cchat-attachment'),fileName=el('cchat-file-name'),fileClear=el('cchat-file-clear'),dropzone=el('cchat-dropzone'),attachmentStats=el('cchat-attachment-stats');
    const taskToggle=el('cchat-task-toggle'),taskComposer=el('cchat-task-composer'),taskTitle=el('cchat-task-title'),taskDescription=el('cchat-task-description'),taskAssignee=el('cchat-task-assignee'),taskPriority=el('cchat-task-priority'),taskDue=el('cchat-task-due'),taskCreate=el('cchat-task-create'),taskCancel=el('cchat-task-cancel');
    const pollToggle=el('cchat-poll-toggle'),pollComposer=el('cchat-poll-composer'),pollQuestion=el('cchat-poll-question'),pollOptions=el('cchat-poll-options'),pollAddOption=el('cchat-poll-add-option'),pollAnonymous=el('cchat-poll-anonymous'),pollCreate=el('cchat-poll-create'),pollCancel=el('cchat-poll-cancel');
    const attachmentViewer=el('cchat-attachment-viewer'),viewerTitle=el('cchat-viewer-title'),viewerContent=el('cchat-viewer-content'),viewerDownload=el('cchat-viewer-download');
    const workspace=el('cchat-record-workspace'),workspaceTitle=el('cchat-workspace-title'),workspaceSubtitle=el('cchat-workspace-subtitle'),workspaceOpen=el('cchat-workspace-open-record'),workspaceContent=el('cchat-workspace-content'),workspaceTaskCount=el('cchat-workspace-task-count');
    const tabChats=el('cchat-tab-chats'),tabWork=el('cchat-tab-work'),workPanel=el('cchat-my-work'),workList=el('cchat-work-list'),workSearch=el('cchat-work-search'),workFilter=el('cchat-work-filter'),workSort=el('cchat-work-sort'),workRefresh=el('cchat-work-refresh'),workBadge=el('cchat-work-badge');
    const replyPreview=el('cchat-reply-preview'),replyAuthor=el('cchat-reply-author'),replyText=el('cchat-reply-text'),replyCancel=el('cchat-reply-cancel');
    const mentionMenu=el('cchat-mention-menu');
    const pinnedWrap=el('cchat-pinned'),pinnedToggle=el('cchat-pinned-toggle'),pinnedList=el('cchat-pinned-list'),pinnedSummary=el('cchat-pinned-summary'),pinnedCount=el('cchat-pinned-count');
    const actions=el('cchat-actions'),muteBtn=el('cchat-mute'),archiveBtn=el('cchat-archive'),archivedToggle=el('cchat-archived-toggle');
    const msgSearchToggle=el('cchat-search-messages-toggle'),msgSearchWrap=el('cchat-message-search'),msgSearchInput=el('cchat-message-search-input'),msgSearchResults=el('cchat-message-search-results'),msgSearchCounter=el('cchat-message-search-counter'),msgSearchPrev=el('cchat-message-search-prev'),msgSearchNext=el('cchat-message-search-next'),msgSearchClose=el('cchat-message-search-close'),msgSearchAdvancedToggle=el('cchat-message-search-advanced-toggle'),msgSearchFilters=el('cchat-message-search-filters'),msgSearchAuthor=el('cchat-message-search-author'),msgSearchType=el('cchat-message-search-type'),msgSearchDateFrom=el('cchat-message-search-date-from'),msgSearchDateTo=el('cchat-message-search-date-to'),msgSearchHistory=el('cchat-message-search-history'),msgSearchClearFilters=el('cchat-message-search-clear-filters');
    const escapeHtml=v=>String(v??'').replace(/[&<>'"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[c]));
    const fetchJson=async(url,config,timeout=20000)=>{
      const controller=new AbortController();
      const timer=setTimeout(()=>controller.abort(),timeout);
      try{
        const response=await fetch(url,{...config,signal:controller.signal});
        let json;
        try{json=await response.json();}catch(_){throw new Error('El servidor devolvió una respuesta inválida.');}
        if(!response.ok||json.success===false)throw new Error(json.message||'No se pudo completar la operación.');
        return json.data;
      }catch(error){
        if(error&&error.name==='AbortError')throw new Error('La operación tardó demasiado. Intente nuevamente.');
        if(error instanceof TypeError)throw new Error('No se pudo conectar con ConectaDS. Verifique la conexión.');
        throw error;
      }finally{clearTimeout(timer);}
    };
    const request=async(method,data={})=>{const body=new URLSearchParams({...data,[options.token]:1});return fetchJson(`${options.ajaxBase}${method}&format=json`,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body,credentials:'same-origin'});};
    const uploadRequest=async(method,formData)=>{formData.append(options.token,'1');return fetchJson(`${options.ajaxBase}${method}&format=json`,{method:'POST',body:formData,credentials:'same-origin'},60000);};
    const setStatus=t=>{status.textContent=t||'';};
    const parseUtc=v=>v?new Date(v.replace(' ','T')+'Z'):null;
    const formatDate=v=>{const d=parseUtc(v);return d?d.toLocaleString([],{day:'2-digit',month:'2-digit',hour:'2-digit',minute:'2-digit'}):'';};
    const formatSize=v=>{const n=Number(v||0);if(n<1024)return `${n} B`;if(n<1024*1024)return `${(n/1024).toFixed(1)} KB`;return `${(n/1024/1024).toFixed(1)} MB`;};
    const presenceInfo=v=>{const d=parseUtc(v);if(!d)return{online:false,label:'Sin actividad reciente'};const diff=Date.now()-d.getTime();if(diff<90000)return{online:true,label:'En línea'};return{online:false,label:`Última conexión: ${d.toLocaleString([],{day:'2-digit',month:'2-digit',hour:'2-digit',minute:'2-digit'})}`};};
    const preferenceKey='conectads.notifications.v1';
    const notificationPrefs=()=>{try{return {...{sound:true,browser:false},...JSON.parse(localStorage.getItem(preferenceKey)||'{}')}}catch(_){return{sound:true,browser:false}}};
    const showToast=(title,text,conversationId=0,priority=false)=>{let wrap=document.getElementById('cchat-live-toasts');if(!wrap){wrap=document.createElement('div');wrap.id='cchat-live-toasts';wrap.className='cchat-live-toasts';wrap.setAttribute('aria-live','polite');document.body.appendChild(wrap);}const toast=document.createElement('button');toast.type='button';toast.className=`cchat-live-toast${priority?' priority':''}`;toast.innerHTML=`<strong>${escapeHtml(title)}</strong><span>${escapeHtml(text||'Nuevo mensaje')}</span>`;if(conversationId)toast.addEventListener('click',()=>{const btn=conversations.querySelector(`[data-conversation="${conversationId}"]`);if(btn)btn.click();toast.remove();});wrap.appendChild(toast);setTimeout(()=>toast.classList.add('show'),20);setTimeout(()=>{toast.classList.remove('show');setTimeout(()=>toast.remove(),250);},5500);};
    const browserNotify=(title,body,conversationId=0)=>{const prefs=notificationPrefs();if(!prefs.browser||!('Notification' in window)||Notification.permission!=='granted')return;try{const n=new Notification(title,{body,tag:`conectads-${conversationId}`,renotify:true,icon:'/media/mod_conectads/images/icon.png'});n.onclick=()=>{window.focus();if(conversationId)window.location.hash=`conversation=${conversationId}`;n.close();};}catch(_){}};
    const beep=()=>{try{const AC=window.AudioContext||window.webkitAudioContext;if(!AC)return;const ctx=new AC(),o=ctx.createOscillator(),g=ctx.createGain();o.connect(g);g.connect(ctx.destination);o.frequency.value=740;g.gain.setValueAtTime(.06,ctx.currentTime);g.gain.exponentialRampToValueAtTime(.001,ctx.currentTime+.18);o.start();o.stop(ctx.currentTime+.18);}catch(_){}};
    const updateActions=()=>{actions.hidden=!state.conversationId;muteBtn.textContent=state.muted?'Activar sonido':'Silenciar';archiveBtn.textContent=state.archived?'Desarchivar':'Archivar';};
    const updateComposer=()=>{
      const max=Number(textarea.maxLength||1000);
      if(charCount)charCount.textContent=`${textarea.value.length} ${textarea.value.length===1?'carácter':'caracteres'}`;
      textarea.style.height='auto';
      const computed=window.getComputedStyle(textarea);
      const lineHeight=parseFloat(computed.lineHeight)||24;
      const border=parseFloat(computed.borderTopWidth||0)+parseFloat(computed.borderBottomWidth||0);
      const padding=parseFloat(computed.paddingTop||0)+parseFloat(computed.paddingBottom||0);
      const maxHeight=(lineHeight*8)+padding+border;
      textarea.style.height=`${Math.min(textarea.scrollHeight,maxHeight)}px`;
      textarea.style.overflowY=textarea.scrollHeight>maxHeight?'auto':'hidden';
      const hasContent=textarea.value.trim().length>0||Boolean(fileInput&&fileInput.files&&fileInput.files[0]);
      const blocked=Number(state.canPost)===0;
      textarea.disabled=blocked;
      if(fileInput)fileInput.disabled=blocked;
      if(sendBtn){sendBtn.disabled=blocked||!hasContent;sendBtn.setAttribute('aria-disabled',String(blocked||!hasContent));sendBtn.classList.toggle('is-ready',!blocked&&hasContent);}
      if(blocked){textarea.placeholder='Canal de solo lectura';setStatus(state.postingMode==='administrators'?'Solo los administradores pueden publicar en este canal.':'Solo moderadores y administradores pueden publicar en este canal.');}
      else if(state.type==='group')textarea.placeholder='Escriba un mensaje, use @ para mencionar o comparta un caso…';
    };
    const scrollMessagesToBottom=(smooth=true)=>{messages.scrollTo({top:messages.scrollHeight,behavior:smooth?'smooth':'auto'});};

    const normaliseUrl=raw=>{
      if(/^www\./i.test(raw))return `https://${raw}`;
      return raw;
    };
    const isInternalUrl=url=>{
      try{
        const parsed=new URL(url,window.location.href);
        const host=parsed.hostname.toLowerCase();
        const current=window.location.hostname.toLowerCase();
        return parsed.origin===window.location.origin
          || host===current
          || host==='dslm.ar'
          || host.endsWith('.dslm.ar')
          || host==='desarrollolamatanza.gob.ar'
          || host.endsWith('.desarrollolamatanza.gob.ar');
      }catch(_){return false;}
    };
    const getLinkInfo=(label,href)=>{
      if(/^mailto:/i.test(href)){
        const address=href.replace(/^mailto:/i,'');
        return{kind:'email',icon:'✉',title:'Correo electrónico',detail:address,badge:'Correo',internal:false};
      }
      if(/^tel:/i.test(href)){
        const number=href.replace(/^tel:/i,'');
        return{kind:'phone',icon:'☎',title:'Llamar',detail:number,badge:'Teléfono',internal:false};
      }
      try{
        const parsed=new URL(href,window.location.href);
        const domain=parsed.hostname.replace(/^www\./i,'');
        const internal=isInternalUrl(href);
        return{
          kind:'web',
          icon:internal?'🏛':'🌐',
          title:internal?'Circular':domain,
          detail:label,
          badge:internal?'Enlace interno':'Enlace externo',
          internal
        };
      }catch(_){
        return{kind:'web',icon:'🔗',title:'Enlace',detail:label,badge:'Enlace',internal:false};
      }
    };
    const renderLink=(label,href)=>{
      const info=getLinkInfo(label,href);
      const attrs=info.internal||info.kind!=='web'?'':' target="_blank" rel="noopener noreferrer"';
      const css=`cchat-link-preview cchat-link-${info.internal?'internal':'external'} cchat-link-${info.kind}`;
      return `<a class="${css}" href="${escapeHtml(href)}"${attrs}><span class="cchat-link-icon" aria-hidden="true">${info.icon}</span><span class="cchat-link-content"><strong>${escapeHtml(info.title)}</strong><small>${escapeHtml(info.detail)}</small></span><span class="cchat-link-side"><span class="cchat-link-badge">${escapeHtml(info.badge)}</span><span class="cchat-link-arrow" aria-hidden="true">↗</span></span></a>`;
    };
    const regexEscape=value=>String(value||'').replace(/[.*+?^${}()|[\]\\]/g,'\\$&');
    const renderText=(text,meta={})=>{
      const value=String(text??'');
      const mentions=Array.isArray(meta.mentions)?meta.mentions.filter(item=>item&&item.name):[];
      const mentionMap=new Map(mentions.map(item=>[`@${String(item.name)}`,item]));
      const mentionPattern=[...mentionMap.keys()].sort((a,b)=>b.length-a.length).map(regexEscape).join('|');
      const source=`https?:\/\/[^\s<]+|www\.[^\s<]+|mailto:[^\s<]+|tel:[+\d][\d\s().-]*${mentionPattern?'|'+mentionPattern:''}`;
      const pattern=new RegExp(`(${source})`,'gi');
      let html='',last=0,match;
      while((match=pattern.exec(value))!==null){
        html+=escapeHtml(value.slice(last,match.index));
        let label=match[0];
        const mention=[...mentionMap.entries()].find(([token])=>token.toLocaleLowerCase()===label.toLocaleLowerCase());
        if(mention){
          const item=mention[1];
          html+=`<span class="cchat-mention" data-mentioned-user="${Number(item.id)||0}">@${escapeHtml(item.name)}</span>`;
        }else{
          let trailing='';while(/[),.;!?]$/.test(label)){trailing=label.slice(-1)+trailing;label=label.slice(0,-1);}
          html+=renderLink(label,normaliseUrl(label))+escapeHtml(trailing);
        }
        last=pattern.lastIndex;
      }
      html+=escapeHtml(value.slice(last));
      return html.replace(/\n/g,'<br>');
    };
    const parseMetadata=value=>{try{return value?JSON.parse(value):{};}catch(_){return {};}};
    const renderShareCard=meta=>{
      if(!meta||meta.type!=='share'||meta.provider!=='com_fabrik')return '';
      const title=meta.title||'Caso compartido', color=/^#[0-9a-f]{6}$/i.test(meta.color||'')?meta.color:'#245784';
      const lines=[meta.primary?`<strong class="cchat-shared-primary">${escapeHtml(meta.primary)}</strong>`:'',meta.secondary?`<small>${escapeHtml(meta.secondary)}</small>`:'',meta.tertiary?`<small>${escapeHtml(meta.tertiary)}</small>`:''].filter(Boolean).join('');
      const status=meta.status?`<span class="cchat-shared-status">${escapeHtml(meta.status)}</span>`:'';
      const description=meta.description?`<span class="cchat-shared-description">${escapeHtml(meta.description)}</span>`:'';
      const payload=escapeHtml(JSON.stringify({list_id:Number(meta.list_id)||0,row_id:Number(meta.row_id)||0,url:meta.url||'',title:title,profile_id:Number(meta.profile_id)||0,primary:meta.primary||''}));
      const linkedTasks=Array.isArray(meta.linked_tasks)?meta.linked_tasks:[];
      const now=Date.now();
      const isClosed=t=>['completed','cancelled'].includes(t.status);
      const isOverdue=t=>!isClosed(t)&&t.due_at&&parseUtc(t.due_at).getTime()<now;
      const activeCount=linkedTasks.filter(t=>!isClosed(t)).length;
      const doneCount=linkedTasks.filter(t=>t.status==='completed').length;
      const overdueCount=linkedTasks.filter(isOverdue).length;
      const health=overdueCount?`<span class="cchat-record-health is-alert">🔴 ${overdueCount} vencida${overdueCount===1?'':'s'}</span>`:activeCount?`<span class="cchat-record-health is-pending">🟡 ${activeCount} activa${activeCount===1?'':'s'}</span>`:linkedTasks.length?`<span class="cchat-record-health is-ok">🟢 Todo al día</span>`:'';
      const linkedSummary=linkedTasks.length?`<details class="cchat-linked-tasks"><summary><span>✅ ${activeCount||linkedTasks.length} ${activeCount===1?'tarea activa':activeCount?'tareas activas':linkedTasks.length===1?'tarea vinculada':'tareas vinculadas'}</span><span class="cchat-linked-counts">${overdueCount?`<b class="is-alert">${overdueCount} vencida${overdueCount===1?'':'s'}</b>`:''}${doneCount?`<b>${doneCount} finalizada${doneCount===1?'':'s'}</b>`:''}</span></summary><div class="cchat-linked-task-list">${linkedTasks.slice(0,8).map(t=>{const overdue=isOverdue(t);const due=t.due_at?parseUtc(t.due_at):null;return `<article class="cchat-linked-task status-${escapeHtml(t.status||'pending')} ${overdue?'is-overdue':''}"><span class="cchat-linked-task-dot" aria-hidden="true"></span><span class="cchat-linked-task-main"><b>${escapeHtml(t.title||'Tarea')}</b><small>${escapeHtml(t.assignee_name||'Sin asignar')}${due?` · ${due.toLocaleDateString()}`:''}</small></span><span class="cchat-linked-task-badge">${overdue?'Vencida':escapeHtml(taskStatusLabels[t.status]||t.status||'Pendiente')}</span></article>`}).join('')}${linkedTasks.length>8?`<small class="cchat-linked-more">y ${linkedTasks.length-8} más…</small>`:''}</div></details>`:'';
      return `<div class="cchat-shared-wrap"><a class="cchat-shared-object" href="${escapeHtml(meta.url||'#')}" style="--cchat-object-color:${escapeHtml(color)}"><span class="cchat-shared-icon" aria-hidden="true">${escapeHtml(meta.icon||'ⓓ')}</span><span class="cchat-shared-content"><span class="cchat-shared-heading"><strong>${escapeHtml(title)}</strong><span class="cchat-shared-badge">Fabrik</span></span>${lines||`<small>Lista ${Number(meta.list_id)||0} · Registro #${Number(meta.row_id)||0}</small>`}${status}${description}${health}</span></a><div class="cchat-shared-toolbar"><a class="cchat-shared-open" href="${escapeHtml(meta.url||'#')}">${escapeHtml(meta.button_text||'Abrir registro')} ↗</a><button type="button" class="cchat-link-task" data-fabrik="${payload}">✅ Nueva tarea</button><button type="button" class="cchat-open-workspace" data-fabrik="${payload}">📂 Expediente</button></div>${linkedSummary}</div>`;
    };
    const replyExcerpt=m=>{
      const meta=parseMetadata(m.reply_metadata);
      if(Number(m.reply_deleted)===1)return 'Mensaje eliminado';
      if(m.reply_message)return String(m.reply_message).replace(/\s+/g,' ').trim().slice(0,140);
      if(meta&&meta.type==='share')return `📋 ${meta.primary||meta.title||'Caso compartido'}`;
      if(m.reply_attachment_name)return `📎 ${m.reply_attachment_name}`;
      return 'Mensaje no disponible';
    };
    const cancelReply=()=>{state.replyingTo=null;if(replyPreview)replyPreview.hidden=true;if(replyAuthor)replyAuthor.textContent='Responder mensaje';if(replyText)replyText.textContent='';};
    const beginReply=message=>{
      state.replyingTo={id:Number(message.id),author:message.user_name||'Usuario',excerpt:(message.message||'').replace(/\s+/g,' ').trim().slice(0,140)};
      const meta=parseMetadata(message.metadata);
      if(!state.replyingTo.excerpt&&meta.type==='share')state.replyingTo.excerpt=`📋 ${meta.primary||meta.title||'Caso compartido'}`;
      if(!state.replyingTo.excerpt&&message.attachment_name)state.replyingTo.excerpt=`📎 ${message.attachment_name}`;
      if(replyAuthor)replyAuthor.textContent=`Respondiendo a ${state.replyingTo.author}`;
      if(replyText)replyText.textContent=state.replyingTo.excerpt||'Mensaje';
      if(replyPreview)replyPreview.hidden=false;
      textarea.focus();
    };
    const renderReplyReference=m=>Number(m.reply_to_message_id)>0?`<button type="button" class="cchat-reply-reference" data-reply-target="${Number(m.reply_to_message_id)}"><strong>${escapeHtml(m.reply_user_name||'Mensaje')}</strong><span>${escapeHtml(replyExcerpt(m))}</span></button>`:'';
    const quickStatusCatalog={received:{emoji:'👍',label:'Recibido'},done:{emoji:'✅',label:'Realizado'},review:{emoji:'👀',label:'En revisión'},attention:{emoji:'⚠️',label:'Requiere atención'},question:{emoji:'❓',label:'Requiere aclaración'},important:{emoji:'📌',label:'Importante'},pending:{emoji:'⏳',label:'Pendiente'},progress:{emoji:'🔄',label:'En proceso'}};
    const renderQuickStatuses=m=>{const rows=Array.isArray(m.quick_statuses)?m.quick_statuses:[];const chips=rows.map(row=>{const item=quickStatusCatalog[row.status];if(!item)return '';const names=(row.users||[]).join(', ');return `<button type="button" class="cchat-status-chip ${row.active?'active':''}" data-quick-status="${escapeHtml(row.status)}" title="${escapeHtml(item.label+(names?' · '+names:''))}" aria-label="${escapeHtml(item.label)}: ${Number(row.count)||0}"><span>${item.emoji}</span><b>${Number(row.count)||0}</b></button>`;}).join('');const picker=Object.entries(quickStatusCatalog).map(([code,item])=>`<button type="button" class="cchat-status-option" data-quick-status="${code}" title="${escapeHtml(item.label)}"><span>${item.emoji}</span><small>${escapeHtml(item.label)}</small></button>`).join('');return `<div class="cchat-quick-status">${chips}<details class="cchat-status-picker"><summary aria-label="Agregar estado rápido" title="Agregar estado rápido">＋</summary><div class="cchat-status-menu">${picker}</div></details></div>`;};
    const taskStatusLabels={pending:'Pendiente',in_progress:'En proceso',completed:'Finalizada',cancelled:'Cancelada'};
    const taskPriorityLabels={low:'Baja',normal:'Normal',high:'Alta',urgent:'Urgente'};
    const renderTask=m=>{
      const task=m.task;if(!task)return '';
      const due=task.due_at?parseUtc(task.due_at):null;const overdue=due&&due.getTime()<Date.now()&&!['completed','cancelled'].includes(task.status);
      const comments=Array.isArray(task.comments)?task.comments:[];
      const controls=task.can_update?`<select class="cchat-task-status-select" data-task-id="${task.id}" aria-label="Estado de la tarea">${Object.entries(taskStatusLabels).map(([value,label])=>`<option value="${value}" ${task.status===value?'selected':''}>${label}</option>`).join('')}</select>`:`<span class="cchat-task-status status-${escapeHtml(task.status)}">${escapeHtml(taskStatusLabels[task.status]||task.status)}</span>`;
      const commentList=comments.map(c=>`<div class="cchat-task-comment"><b>${escapeHtml(c.user_name||'Usuario')}</b><span>${escapeHtml(c.comment)}</span><small>${formatDate(c.created_at)}</small></div>`).join('');
      return `<section class="cchat-task-card priority-${escapeHtml(task.priority)} ${overdue?'is-overdue':''}"><header><div><span class="cchat-task-kicker">✅ TAREA</span><h4>${escapeHtml(task.title)}</h4></div>${controls}</header>${task.description?`<p>${escapeHtml(task.description).replace(/\n/g,'<br>')}</p>`:''}<div class="cchat-task-meta"><span>👤 ${escapeHtml(task.assignee_name||'Sin asignar')}</span><span>⚑ ${escapeHtml(taskPriorityLabels[task.priority]||task.priority)}</span>${due?`<span class="${overdue?'overdue':''}">📅 ${due.toLocaleDateString()}${overdue?' · Vencida':''}</span>`:''}</div>${task.fabrik_url?`<a class="cchat-task-fabrik" href="${escapeHtml(task.fabrik_url)}"><span>📋</span><span><small>Registro Fabrik vinculado</small><strong>${escapeHtml(task.fabrik_title||`Lista ${task.fabrik_list_id} · Registro #${task.fabrik_row_id}`)}</strong></span><b>Abrir ↗</b></a>`:''}<details class="cchat-task-comments"><summary>💬 Comentarios <b>${comments.length}</b></summary><div class="cchat-task-comment-list">${commentList||'<small>Sin comentarios todavía.</small>'}</div><form class="cchat-task-comment-form" data-task-id="${task.id}"><input class="form-control form-control-sm" maxlength="1000" placeholder="Agregar comentario"><button class="btn btn-sm btn-outline-secondary" type="submit">Enviar</button></form></details><footer>Creada por ${escapeHtml(task.creator_name||'Usuario')} · ${formatDate(task.created_at)}</footer></section>`;
    };

    const renderPoll=m=>{
      const poll=m.poll||parseMetadata(m.metadata);if(!poll||poll.type!=='poll')return '';
      const counts=Array.isArray(poll.counts)?poll.counts:[];const voters=Array.isArray(poll.voters)?poll.voters:[];const total=Number(poll.total_votes||0);const mine=poll.my_vote===null||poll.my_vote===undefined?null:Number(poll.my_vote);const closed=Boolean(poll.closed);const anonymous=Boolean(poll.anonymous);
      const pollOptionButtons=(poll.options||[]).map((label,index)=>{
        const count=Number(counts[index]||0),pct=total?Math.round(count*100/total):0;
        const optionVoters=Array.isArray(voters[index])?voters[index]:[];
        const voterList=!anonymous&&count>0?`<details class="cchat-poll-voters"><summary><span>👥 Ver quién votó</span><b>${count}</b></summary><div class="cchat-poll-voter-list">${optionVoters.map(v=>`<span class="cchat-poll-voter ${v.mine?'is-me':''}"><span class="cchat-poll-avatar">${escapeHtml(String(v.name||'U').trim().charAt(0).toUpperCase()||'U')}</span><span>${escapeHtml(v.name||'Usuario')}${v.mine?' <small>(vos)</small>':''}</span></span>`).join('')}</div></details>`:'';
        return `<div class="cchat-poll-option"><button type="button" class="cchat-poll-option-button ${mine===index?'active':''}" data-poll-vote="${index}" ${closed?'disabled':''}><span class="cchat-poll-bar" style="width:${pct}%"></span><span>${escapeHtml(label)}${mine===index?' <small class="cchat-poll-my-vote">Tu voto</small>':''}</span><b>${count} · ${pct}%</b></button>${voterList}</div>`;
      }).join('');
      const canClose=Number(m.user_id)===Number(options.userId)||Boolean(options.isAdmin);
      const privacy=anonymous?'<span class="cchat-poll-private" title="Los nombres de quienes votan no son visibles">🔒 Anónima</span>':'<span>Votación visible</span>';
      return `<section class="cchat-poll-card"><h4>📊 ${escapeHtml(poll.question||'Encuesta')}</h4><div class="cchat-poll-options-results">${pollOptionButtons}</div><div class="cchat-poll-footer"><span>${total} voto${total===1?'':'s'} · ${privacy}</span>${closed?'<span class="cchat-poll-closed">Cerrada</span>':canClose?'<button type="button" class="cchat-poll-close">Cerrar encuesta</button>':''}</div></section>`;
    };
    const renderMessage=(m,data)=>{
      const mine=Number(m.user_id)===Number(options.userId);
      const read=mine&&state.type==='direct'&&Number(m.id)<=Number(data.other_last_read);
      const meta=parseMetadata(m.metadata);
      const attachmentUrl=m.attachment_path?`${options.rootUrl}/${String(m.attachment_path).replace(/^\//,'')}`:'';
      const attachmentDownloadUrl=m.attachment_path?`${options.ajaxBase}downloadAttachment&message_id=${encodeURIComponent(m.id)}&${encodeURIComponent(options.token)}=1`:'';
      const attachmentType=String(m.attachment_type||'');
      const isImage=attachmentType.startsWith('image/');
      const isPdf=attachmentType==='application/pdf';
      const attachment=m.attachment_path?(isImage
        ?`<button type="button" class="cchat-attachment cchat-attachment-image" data-attachment-view="image" data-url="${escapeHtml(attachmentUrl)}" data-download-url="${escapeHtml(attachmentDownloadUrl)}" data-name="${escapeHtml(m.attachment_name)}"><img src="${escapeHtml(attachmentUrl)}" alt="${escapeHtml(m.attachment_name)}" loading="lazy"><span><strong>🖼️ ${escapeHtml(m.attachment_name)}</strong><small>${formatSize(m.attachment_size)} · Ver imagen</small></span></button>`
        :isPdf
          ?`<button type="button" class="cchat-attachment" data-attachment-view="pdf" data-url="${escapeHtml(attachmentUrl)}" data-download-url="${escapeHtml(attachmentDownloadUrl)}" data-name="${escapeHtml(m.attachment_name)}"><span class="cchat-file-icon">PDF</span><span><strong>${escapeHtml(m.attachment_name)}</strong><small>${formatSize(m.attachment_size)} · Vista previa</small></span></button>`
          :`<a class="cchat-attachment" href="${escapeHtml(attachmentDownloadUrl)}"><span class="cchat-file-icon">${/spreadsheet|excel/i.test(attachmentType)?'XLS':'DOC'}</span><span><strong>${escapeHtml(m.attachment_name)}</strong><small>${escapeHtml(attachmentType||'Documento')} · ${formatSize(m.attachment_size)}</small></span></a>`):'';
      const body=m.message?`<div class="cchat-message-text">${renderText(m.message,meta)}</div>`:'';
      const shared=renderShareCard(meta);
      const task=renderTask(m);
      const poll=renderPoll(m);
      const replied=renderReplyReference(m);
      const pinned=state.pinnedIds.has(String(m.id));
      return `<div class="cchat-message ${mine?'mine':''} ${pinned?'is-pinned':''}" data-message-id="${m.id}"><div class="cchat-message-cluster"><div class="cchat-message-actions"><button type="button" class="cchat-pin-button ${pinned?'active':''}" aria-label="${pinned?'Desfijar':'Fijar'} este mensaje" title="${pinned?'Desfijar mensaje':'Fijar mensaje'}">📌</button><button type="button" class="cchat-reply-button" aria-label="Responder este mensaje" title="Responder">↩</button></div><div class="cchat-bubble">${replied}${body}${shared}${task}${poll}${attachment}${renderQuickStatuses(m)}<span class="cchat-meta">${escapeHtml(m.user_name)} · ${formatDate(m.created_at)}${pinned?' · <span class="cchat-pin-label">Fijado</span>':''}${mine&&state.type==='direct'?` · <span class="cchat-read ${read?'read':''}">${read?'✓✓':'✓'}</span>`:''}</span></div></div></div>`;
    };

    const closeAttachmentViewer=()=>{if(!attachmentViewer)return;attachmentViewer.hidden=true;attachmentViewer.setAttribute('aria-hidden','true');viewerContent.innerHTML='';document.body.classList.remove('cchat-viewer-open');};
    const openAttachmentViewer=(url,name,type,downloadUrl=url)=>{if(!attachmentViewer)return;viewerTitle.textContent=name||'Vista previa';viewerDownload.href=downloadUrl||url;viewerDownload.setAttribute('download',name||'archivo');viewerContent.innerHTML=type==='image'?`<img src="${escapeHtml(url)}" alt="${escapeHtml(name||'Imagen')}">`:`<iframe src="${escapeHtml(url)}#toolbar=1&navpanes=0" title="${escapeHtml(name||'Documento PDF')}"></iframe>`;attachmentViewer.hidden=false;attachmentViewer.setAttribute('aria-hidden','false');document.body.classList.add('cchat-viewer-open');};
    const allowedAttachmentExtensions=()=>String(options.attachmentExtensions||'pdf,doc,docx,xls,xlsx,jpg,jpeg,png').toLowerCase().split(',').map(v=>v.trim()).filter(v=>['pdf','doc','docx','xls','xlsx','jpg','jpeg','png'].includes(v));
    const validateAttachment=file=>{if(!file)return '';const ext=String(file.name||'').split('.').pop().toLowerCase();if(!allowedAttachmentExtensions().includes(ext))return 'Tipo de archivo no permitido. No se admiten archivos de audio ni video.';const max=Number(options.attachmentMaxMb||10)*1024*1024;if(file.size>max)return `El archivo supera el máximo de ${Number(options.attachmentMaxMb||10)} MB.`;return '';};
    const setAttachmentFile=file=>{if(!file)return;const error=validateAttachment(file);if(error){setStatus(error);return;}const dt=new DataTransfer();dt.items.add(file);fileInput.files=dt.files;fileName.textContent=`${file.name} · ${formatSize(file.size)}`;fileClear.hidden=false;setStatus('');updateComposer();};
    const loadAttachmentStats=async()=>{if(!attachmentStats||!state.conversationId){if(attachmentStats)attachmentStats.textContent='';return;}try{const row=await request('attachmentStats',{conversation_id:state.conversationId});attachmentStats.textContent=row.files?`${row.files} adjunto${row.files===1?'':'s'} · ${formatSize(row.bytes)} utilizados en esta conversación`:'Sin adjuntos en esta conversación';}catch(_){attachmentStats.textContent='';}};

    const closeMentionMenu=()=>{if(mentionMenu){mentionMenu.hidden=true;mentionMenu.innerHTML='';}state.mentionCandidates=[];state.mentionIndex=-1;state.mentionRange=null;};
    const loadMentionCandidates=async()=>{
      if(state.conversationId){return await request('participants',{conversation_id:state.conversationId});}
      return state.recipientId?[{id:state.recipientId,name:state.recipientName,username:''}]:[];
    };
    const renderMentionMenu=rows=>{
      state.mentionCandidates=rows;state.mentionIndex=rows.length?0:-1;
      if(!mentionMenu)return;
      mentionMenu.hidden=!rows.length;
      mentionMenu.innerHTML=rows.map((row,index)=>`<button type="button" class="cchat-mention-option ${index===0?'active':''}" data-index="${index}"><strong>${escapeHtml(row.name)}</strong><small>${escapeHtml(row.username||'Participante')}</small></button>`).join('');
      mentionMenu.querySelectorAll('[data-index]').forEach(btn=>btn.addEventListener('mousedown',event=>{event.preventDefault();selectMention(Number(btn.dataset.index));}));
    };
    const refreshMentionMenu=async()=>{
      const pos=textarea.selectionStart||0,before=textarea.value.slice(0,pos),match=before.match(/(?:^|\s)@([^@\s]{0,40})$/u);
      if(!match){closeMentionMenu();return;}
      const query=(match[1]||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase();
      const start=pos-match[0].length+(match[0].startsWith(' ')?1:0);state.mentionRange={start,end:pos};
      try{const rows=await loadMentionCandidates();const filtered=rows.filter(row=>{const hay=`${row.name||''} ${row.username||''}`.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase();return !query||hay.includes(query);}).slice(0,8);renderMentionMenu(filtered);}catch(_){closeMentionMenu();}
    };
    const selectMention=index=>{
      const row=state.mentionCandidates[index],range=state.mentionRange;if(!row||!range)return;
      const token=`@${row.name}`;textarea.value=textarea.value.slice(0,range.start)+token+' '+textarea.value.slice(range.end);
      const caret=range.start+token.length+1;textarea.setSelectionRange(caret,caret);
      if(!state.mentions.some(item=>Number(item.id)===Number(row.id)))state.mentions.push({id:Number(row.id),name:String(row.name)});
      closeMentionMenu();updateComposer();textarea.focus();
    };
    const cleanMentions=()=>{state.mentions=state.mentions.filter(item=>textarea.value.includes(`@${item.name}`));};
    const pinnedExcerpt=row=>row.excerpt||row.message||row.attachment_name||'Mensaje fijado';
    const renderPinnedMessages=()=>{
      if(!pinnedWrap)return;
      const rows=state.pinnedRows||[];
      pinnedWrap.hidden=!state.conversationId||!rows.length;
      if(pinnedCount)pinnedCount.textContent=String(rows.length);
      if(pinnedSummary)pinnedSummary.textContent=rows.length===1?'1 mensaje fijado':`${rows.length} mensajes fijados`;
      if(pinnedList)pinnedList.innerHTML=rows.map(row=>`<button type="button" class="cchat-pinned-item" data-pinned-target="${Number(row.message_id)}"><span class="cchat-pinned-item-icon" aria-hidden="true">📌</span><span class="cchat-pinned-item-content"><strong>${escapeHtml(row.user_name||'Usuario')}</strong><span>${escapeHtml(pinnedExcerpt(row))}</span><small>Fijado por ${escapeHtml(row.pinned_by_name||'Usuario')} · ${formatDate(row.pinned_at)}</small></span></button>`).join('');
    };
    async function loadPinnedMessages(){
      if(!state.conversationId){state.pinnedIds=new Set();state.pinnedRows=[];renderPinnedMessages();return;}
      try{const rows=await request('pinnedMessages',{conversation_id:state.conversationId});state.pinnedRows=rows;state.pinnedIds=new Set(rows.map(row=>String(row.message_id)));renderPinnedMessages();}catch(e){setStatus(e.message);}
    }
    const goToPinnedMessage=messageId=>{
      const target=messages.querySelector(`[data-message-id="${messageId}"]`);
      if(target){target.scrollIntoView({behavior:'smooth',block:'center'});target.classList.add('highlight');setTimeout(()=>target.classList.remove('highlight'),1800);}
      else setStatus('El mensaje fijado es anterior a los mensajes cargados. Utilice la búsqueda para localizarlo.');
    };


    const myWorkStatusLabels={pending:'Pendiente',in_progress:'En proceso',completed:'Finalizada',cancelled:'Cancelada'};
    const myWorkPriorityLabels={low:'Baja',normal:'Normal',high:'Alta',urgent:'Urgente'};
    const priorityRank={urgent:0,high:1,normal:2,low:3};
    const taskIsClosed=t=>['completed','cancelled'].includes(t.status);
    const taskIsOverdue=t=>{if(!t.due_at||taskIsClosed(t))return false;const due=parseUtc(t.due_at);return Boolean(due&&due.getTime()<Date.now());};
    const updateWorkMetrics=()=>{
      const rows=state.myTasks||[],metrics={pending:0,in_progress:0,overdue:0,completed:0};
      rows.forEach(t=>{if(t.status==='pending')metrics.pending++;if(t.status==='in_progress')metrics.in_progress++;if(t.status==='completed')metrics.completed++;if(taskIsOverdue(t))metrics.overdue++;});
      document.querySelectorAll('[data-work-metric]').forEach(node=>node.textContent=String(metrics[node.dataset.workMetric]||0));
      const active=rows.filter(t=>!taskIsClosed(t)).length;if(workBadge){workBadge.textContent=String(active);workBadge.hidden=active===0;}
    };
    const renderMyTasks=()=>{
      if(!workList)return;const term=String(workSearch?.value||'').trim().toLocaleLowerCase(),filter=workFilter?.value||'active',sort=workSort?.value||'due';
      let rows=[...(state.myTasks||[])];
      if(term)rows=rows.filter(t=>[t.title,t.description,t.conversation_name,t.fabrik_title,t.creator_name].some(v=>String(v||'').toLocaleLowerCase().includes(term)));
      rows=rows.filter(t=>filter==='all'||(filter==='active'&&!taskIsClosed(t))||(filter==='overdue'&&taskIsOverdue(t))||(filter==='urgent'&&t.priority==='urgent')||t.status===filter);
      rows.sort((a,b)=>{if(sort==='priority')return (priorityRank[a.priority]??9)-(priorityRank[b.priority]??9);if(sort==='updated')return String(b.updated_at||'').localeCompare(String(a.updated_at||''));if(sort==='title')return String(a.title||'').localeCompare(String(b.title||''),'es');const ad=a.due_at?parseUtc(a.due_at)?.getTime()??Number.MAX_SAFE_INTEGER:Number.MAX_SAFE_INTEGER,bd=b.due_at?parseUtc(b.due_at)?.getTime()??Number.MAX_SAFE_INTEGER:Number.MAX_SAFE_INTEGER;return ad-bd;});
      if(!rows.length){workList.innerHTML='<p class="cchat-empty">No hay tareas que coincidan con estos filtros.</p>';return;}
      workList.innerHTML=rows.map(t=>{const due=t.due_at?parseUtc(t.due_at):null,overdue=taskIsOverdue(t),linked=Number(t.fabrik_row_id)>0;return `<article class="cchat-work-card ${overdue?'is-overdue':''}" data-work-task="${t.id}"><header><div><small>${escapeHtml(t.conversation_type==='group'?'SALA / CANAL':'CHAT')} · ${escapeHtml(t.conversation_name||'ConectaDS')}</small><h3>${escapeHtml(t.title||'Tarea')}</h3></div><span class="cchat-work-status status-${escapeHtml(t.status||'pending')}">${overdue?'Vencida':escapeHtml(myWorkStatusLabels[t.status]||t.status||'Pendiente')}</span></header>${t.description?`<p>${escapeHtml(t.description)}</p>`:''}<div class="cchat-work-meta"><span>⚑ ${escapeHtml(myWorkPriorityLabels[t.priority]||t.priority||'Normal')}</span>${due?`<span>📅 ${due.toLocaleDateString()}${overdue?' · vencida':''}</span>`:'<span>📅 Sin vencimiento</span>'}<span>💬 ${Number(t.comments_count||0)}</span>${linked?`<span>📋 ${escapeHtml(t.fabrik_title||('Registro #'+t.fabrik_row_id))}</span>`:''}</div><footer><button type="button" class="btn btn-sm btn-primary" data-work-open-chat="${t.conversation_id}">Abrir conversación</button>${linked&&t.fabrik_url?`<a class="btn btn-sm btn-outline-secondary" href="${escapeHtml(t.fabrik_url)}">Abrir registro ↗</a>`:''}</footer></article>`}).join('');
    };
    async function loadMyTasks(){if(!workList)return;try{workRefresh&&(workRefresh.disabled=true);const rows=await request('myTasks');state.myTasks=Array.isArray(rows)?rows:[];updateWorkMetrics();renderMyTasks();}catch(e){workList.innerHTML=`<p class="cchat-empty">${escapeHtml(e.message)}</p>`;}finally{workRefresh&&(workRefresh.disabled=false);}}
    const setPrimaryView=async view=>{state.primaryView=view==='work'?'work':'chats';root.classList.toggle('work-mode',state.primaryView==='work');if(workPanel)workPanel.hidden=state.primaryView!=='work';tabChats?.classList.toggle('active',state.primaryView==='chats');tabWork?.classList.toggle('active',state.primaryView==='work');if(state.primaryView==='work'){searchWrap.hidden=true;await loadMyTasks();}else if(state.conversationId){root.classList.add('conversation-open');}};

    async function loadAnnouncements(){
      if(!announcementEl)return;
      try{
        const rows=await request('announcements');
        announcementEl.hidden=!rows.length;
        announcementEl.innerHTML=rows.map(a=>`<article class="cchat-announcement" data-announcement-id="${a.id}"><div class="cchat-announcement-icon">📢</div><div class="cchat-announcement-body"><strong>${escapeHtml(a.title)}</strong><div>${escapeHtml(a.message).replace(/\n/g,'<br>')}</div><small>Publicado por ${escapeHtml(a.author_name||'ConectaDS')} · ${formatDate(a.created_at)}</small></div><button type="button" class="btn btn-sm btn-primary cchat-acknowledge">Entendido</button></article>`).join('');
        announcementEl.querySelectorAll('.cchat-acknowledge').forEach(btn=>btn.addEventListener('click',async()=>{
          const card=btn.closest('[data-announcement-id]'); if(!card)return;
          btn.disabled=true;
          try{await request('acknowledgeAnnouncement',{announcement_id:card.dataset.announcementId});card.remove();refreshNotifications();if(!announcementEl.children.length)announcementEl.hidden=true;}catch(e){btn.disabled=false;setStatus(e.message);}
        }));
      }catch(e){setStatus(e.message);}
    }

    async function loadConversations(notify=false){
      try{const rows=await request('conversations',{archived:state.showArchived?1:0});const total=rows.reduce((s,r)=>s+Number(r.unread||0),0);if(notify&&total>state.unreadTotal){const previous=new Map(state.lastConversationRows.map(r=>[String(r.id),Number(r.unread||0)]));const increased=rows.filter(r=>Number(r.unread||0)>Number(previous.get(String(r.id))||0));if(notificationPrefs().sound&&increased.some(r=>Number(r.muted)===0))beep();increased.filter(r=>Number(r.muted)===0).slice(0,3).forEach(r=>{const name=r.type==='group'?`# ${r.title}`:(r.other_name||r.other_username||'ConectaDS');showToast(name,r.last_message||'Nuevo mensaje',Number(r.id),false);browserNotify(`ConectaDS · ${name}`,r.last_message||'Nuevo mensaje',Number(r.id));});document.title=`(${total}) ${document.title.replace(/^\(\d+\)\s*/,'')}`;}else if(total===0)document.title=document.title.replace(/^\(\d+\)\s*/,'');state.unreadTotal=total;state.lastConversationRows=rows.map(r=>({id:r.id,unread:r.unread}));
      if(!rows.length)conversations.innerHTML=`<p class="cchat-empty">${state.showArchived?'No hay conversaciones archivadas.':'Todavía no hay conversaciones.'}</p>`;
      else conversations.innerHTML=rows.map(r=>{const group=r.type==='group',institutional=group&&r.channel_kind==='institutional',p=presenceInfo(r.last_seen),name=group?r.title:r.other_name,preview=r.last_message||(institutional?'Canal institucional':(group?'Sala de equipo':r.other_username));return `<button class="cchat-item ${institutional?'institutional ':''}${Number(r.id)===state.conversationId?'active':''}" data-conversation="${r.id}" data-recipient="${r.other_user_id||0}" data-name="${escapeHtml(name)}" data-type="${escapeHtml(r.type)}" data-last-seen="${escapeHtml(r.last_seen||'')}" data-muted="${r.muted}" data-archived="${r.archived}" data-can-post="${r.can_post??1}" data-channel-kind="${escapeHtml(r.channel_kind||'team')}" data-posting-mode="${escapeHtml(r.posting_mode||'members')}"><span class="cchat-item-name"><span>${group?(institutional?'📢 ':'# '):`<i class="cchat-dot ${p.online?'online':''}"></i>`}${escapeHtml(name)}</span>${Number(r.unread)>0?`<span class="cchat-badge">${r.unread}</span>`:''}</span><span class="cchat-item-preview">${escapeHtml(preview)}${Number(r.can_post)===0?' · Solo lectura':''}${Number(r.muted)?' · Silenciado':''}</span></button>`;}).join('');
      conversations.querySelectorAll('[data-conversation]').forEach(btn=>btn.addEventListener('click',()=>{window.location.hash=`conversation=${btn.dataset.conversation}`;openConversation(Number(btn.dataset.conversation),Number(btn.dataset.recipient),btn.dataset.name,btn.dataset.type,btn.dataset.lastSeen,Number(btn.dataset.muted),Number(btn.dataset.archived),Number(btn.dataset.canPost??1),btn.dataset.channelKind||'team',btn.dataset.postingMode||'members');}));}catch(e){setStatus(e.message);}}
    async function loadUsers(){try{const rows=await request('users',{search:search.value});users.innerHTML=rows.length?rows.map(r=>{const p=presenceInfo(r.last_seen);return `<button class="cchat-item" data-user="${r.id}" data-name="${escapeHtml(r.name)}"><span class="cchat-item-name"><span><i class="cchat-dot ${p.online?'online':''}"></i>${escapeHtml(r.name)}</span></span><span class="cchat-item-preview">${escapeHtml(r.username)} · ${escapeHtml(p.label)}</span></button>`;}).join(''):'<p class="cchat-empty">No se encontraron usuarios.</p>';users.querySelectorAll('[data-user]').forEach(btn=>btn.addEventListener('click',()=>startConversation(Number(btn.dataset.user),btn.dataset.name)));}catch(e){setStatus(e.message);}}
    async function openConversation(id,recipientId,name,type,lastSeen,muted,archived,canPost=1,channelKind='team',postingMode='members'){cancelReply();closeMentionMenu();state.mentions=[];if(!msgSearchWrap.hidden)closeMessageSearch();state.conversationId=id;state.recipientId=recipientId;state.recipientName=name;state.type=type;state.muted=muted;state.archived=archived;state.canPost=canPost;state.channelKind=channelKind;state.postingMode=postingMode;state.loadedConversationId=0;state.knownMessageIds=new Set();state.searchAuthorsLoaded=false;const institutional=type==='group'&&channelKind==='institutional';header.textContent=type==='group'?`${institutional?'📢':'#'} ${name}`:name;const p=presenceInfo(lastSeen);presence.textContent=type==='group'?(institutional?(canPost?'Canal institucional':'Canal institucional · Solo lectura'):'Sala del equipo'):p.label;presence.className=`cchat-presence ${type==='direct'&&p.online?'online':''}`;form.hidden=false;searchWrap.hidden=true;msgSearchWrap.hidden=true;updateActions();await loadPinnedMessages();await loadMessages();await request('markRead',{conversation_id:id});await loadConversations();updateComposer();if(canPost)textarea.focus();root.classList.add('conversation-open');}
    function startConversation(recipientId,name){cancelReply();closeMentionMenu();state.mentions=[];state.conversationId=0;state.recipientId=recipientId;state.recipientName=name;state.type='direct';state.muted=0;state.archived=0;state.canPost=1;state.channelKind='team';state.postingMode='members';state.loadedConversationId=0;state.knownMessageIds=new Set();state.pinnedIds=new Set();state.pinnedRows=[];renderPinnedMessages();header.textContent=name;presence.textContent='Nueva conversación';presence.className='cchat-presence';messages.innerHTML='<p class="cchat-empty">Escriba el primer mensaje para iniciar la conversación.</p>';form.hidden=false;searchWrap.hidden=true;actions.hidden=true;updateComposer();textarea.focus();root.classList.add('conversation-open');}
    const captureTaskCommentState=()=>{const drafts={};messages.querySelectorAll('.cchat-task-comment-form').forEach(form=>{const input=form.querySelector('input, textarea');if(!input)return;const taskId=String(form.dataset.taskId||'');if(!taskId)return;drafts[taskId]={value:input.value||'',focused:document.activeElement===input,open:Boolean(form.closest('details')?.open),selectionStart:typeof input.selectionStart==='number'?input.selectionStart:null,selectionEnd:typeof input.selectionEnd==='number'?input.selectionEnd:null};});return drafts;};
    const restoreTaskCommentState=drafts=>{Object.entries(drafts||{}).forEach(([taskId,draft])=>{const form=messages.querySelector(`.cchat-task-comment-form[data-task-id="${CSS.escape(taskId)}"]`);if(!form)return;const input=form.querySelector('input, textarea');const details=form.closest('details');if(details&&draft.open)details.open=true;if(!input)return;input.value=draft.value||'';if(draft.focused){input.focus({preventScroll:true});if(draft.selectionStart!==null&&typeof input.setSelectionRange==='function')input.setSelectionRange(draft.selectionStart,draft.selectionEnd??draft.selectionStart);}});};
    const isEditingTaskComment=()=>{const active=document.activeElement;if(active&&active.closest&&active.closest('.cchat-task-comment-form'))return true;return [...messages.querySelectorAll('.cchat-task-comment-form input, .cchat-task-comment-form textarea')].some(input=>String(input.value||'').trim()!=='');};
    async function loadMessages(optionsLoad={}){if(!state.conversationId)return;if(!optionsLoad.force&&isEditingTaskComment())return;try{const drafts=captureTaskCommentState();const conversationChanged=state.loadedConversationId!==state.conversationId;const nearBottom=conversationChanged||messages.scrollHeight-messages.scrollTop-messages.clientHeight<120;const previousIds=conversationChanged?new Set():new Set(state.knownMessageIds);const data=await request('messages',{conversation_id:state.conversationId});state.type=data.type;state.loadedConversationId=state.conversationId;state.knownMessageIds=new Set(data.rows.map(m=>String(m.id)));messages.innerHTML=data.rows.length?data.rows.map(m=>renderMessage(m,data)).join(''):'<p class="cchat-empty">No hay mensajes.</p>';data.rows.forEach(m=>{const node=messages.querySelector(`[data-message-id="${m.id}"]`);if(node)node._cchatMessage=m;});restoreTaskCommentState(drafts);if(!conversationChanged){data.rows.forEach(m=>{if(!previousIds.has(String(m.id))){const node=messages.querySelector(`[data-message-id="${m.id}"]`);if(node)node.classList.add('is-new');}});}if(nearBottom&&!Object.values(drafts).some(d=>d.focused))scrollMessagesToBottom(!conversationChanged);await loadAttachmentStats();}catch(e){setStatus(e.message);}}
    const clearMessageSearchMarks=()=>{
      messages.querySelectorAll('.cchat-message.search-match,.cchat-message.search-current').forEach(node=>node.classList.remove('search-match','search-current'));
      messages.querySelectorAll('mark.cchat-search-mark').forEach(mark=>{const parent=mark.parentNode;if(parent){parent.replaceChild(document.createTextNode(mark.textContent||''),mark);parent.normalize();}});
      msgSearchResults.querySelectorAll('.active').forEach(node=>node.classList.remove('active'));
    };
    const highlightTerm=(rootNode,term)=>{
      if(!rootNode||!term)return;
      const folded=value=>String(value||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase();
      const needle=folded(term);if(!needle)return;
      const walker=document.createTreeWalker(rootNode,NodeFilter.SHOW_TEXT,{acceptNode(node){if(!node.nodeValue||!node.nodeValue.trim())return NodeFilter.FILTER_REJECT;const parent=node.parentElement;if(!parent||parent.closest('button,a,mark,.cchat-meta'))return NodeFilter.FILTER_REJECT;return folded(node.nodeValue).includes(needle)?NodeFilter.FILTER_ACCEPT:NodeFilter.FILTER_REJECT;}});
      const nodes=[];while(walker.nextNode())nodes.push(walker.currentNode);
      nodes.forEach(node=>{const text=node.nodeValue||'',foldedText=folded(text);let cursor=0,index=foldedText.indexOf(needle);if(index<0)return;const frag=document.createDocumentFragment();while(index>=0){frag.append(document.createTextNode(text.slice(cursor,index)));const mark=document.createElement('mark');mark.className='cchat-search-mark';mark.textContent=text.slice(index,index+term.length);frag.append(mark);cursor=index+term.length;index=foldedText.indexOf(needle,cursor);}frag.append(document.createTextNode(text.slice(cursor)));node.parentNode.replaceChild(frag,node);});
    };
    const searchHistoryKey='conectads.search.history.v1';
    const getSearchHistory=()=>{try{const rows=JSON.parse(localStorage.getItem(searchHistoryKey)||'[]');return Array.isArray(rows)?rows:[];}catch(_){return [];}};
    const saveSearchHistory=term=>{const clean=String(term||'').trim();if(clean.length<2)return;const rows=[clean,...getSearchHistory().filter(item=>item.toLocaleLowerCase()!==clean.toLocaleLowerCase())].slice(0,8);try{localStorage.setItem(searchHistoryKey,JSON.stringify(rows));}catch(_){}renderSearchHistory();};
    const renderSearchHistory=()=>{if(!msgSearchHistory)return;const rows=getSearchHistory();msgSearchHistory.innerHTML='<option value="">Búsquedas recientes</option>'+rows.map(item=>`<option value="${escapeHtml(item)}">${escapeHtml(item)}</option>`).join('');};
    async function loadSearchAuthors(){if(state.searchAuthorsLoaded||!state.conversationId||!msgSearchAuthor)return;try{const rows=await request('searchAuthors',{conversation_id:state.conversationId});msgSearchAuthor.innerHTML='<option value="0">Todos los autores</option>'+rows.map(row=>`<option value="${Number(row.id)}">${escapeHtml(row.name||row.username||'Usuario')}</option>`).join('');state.searchAuthorsLoaded=true;}catch(e){setStatus(e.message);}}
    const hasAdvancedSearchFilters=()=>Number(msgSearchAuthor?.value||0)>0||(msgSearchType?.value||'all')!=='all'||Boolean(msgSearchDateFrom?.value)||Boolean(msgSearchDateTo?.value);
    const resetSearchFilters=()=>{if(msgSearchAuthor)msgSearchAuthor.value='0';if(msgSearchType)msgSearchType.value='all';if(msgSearchDateFrom)msgSearchDateFrom.value='';if(msgSearchDateTo)msgSearchDateTo.value='';};
    const updateMessageSearchCounter=()=>{const total=state.messageSearch.ids.length;msgSearchCounter.textContent=total&&state.messageSearch.index>=0?`${state.messageSearch.index+1} de ${total}`:(state.messageSearch.term.length>=2?'0 resultados':'');msgSearchPrev.disabled=total<2;msgSearchNext.disabled=total<2;};
    const goToMessageSearchResult=(index,smooth=true)=>{
      const total=state.messageSearch.ids.length;if(!total){updateMessageSearchCounter();return;}
      state.messageSearch.index=(index+total)%total;
      messages.querySelectorAll('.cchat-message.search-current').forEach(node=>node.classList.remove('search-current'));
      msgSearchResults.querySelectorAll('.active').forEach(node=>node.classList.remove('active'));
      const id=state.messageSearch.ids[state.messageSearch.index];
      const target=messages.querySelector(`[data-message-id="${id}"]`);
      const result=msgSearchResults.querySelector(`[data-message-id="${id}"]`);if(result)result.classList.add('active');
      if(target){target.classList.add('search-current');target.scrollIntoView({behavior:smooth?'smooth':'auto',block:'center'});}else setStatus('El resultado pertenece a un mensaje anterior que no está cargado en pantalla.');
      updateMessageSearchCounter();
    };
    const closeMessageSearch=()=>{clearMessageSearchMarks();state.messageSearch={term:'',ids:[],index:-1};msgSearchInput.value='';msgSearchResults.innerHTML='';msgSearchWrap.hidden=true;updateMessageSearchCounter();setStatus('');};
    async function searchMessages(){
      const term=msgSearchInput.value.trim();
      const authorId=Number(msgSearchAuthor?.value||0),type=msgSearchType?.value||'all',dateFrom=msgSearchDateFrom?.value||'',dateTo=msgSearchDateTo?.value||'';
      clearMessageSearchMarks();state.messageSearch={term,ids:[],index:-1};
      if(term.length<2&&!hasAdvancedSearchFilters()){msgSearchResults.innerHTML='<p class="cchat-empty">Escriba al menos 2 caracteres o utilice un filtro.</p>';updateMessageSearchCounter();return;}
      try{
        const rows=await request('searchMessages',{conversation_id:state.conversationId,search:term,author_id:authorId,type,date_from:dateFrom,date_to:dateTo});
        if(term.length>=2)saveSearchHistory(term);
        state.messageSearch.ids=rows.map(r=>String(r.id));
        msgSearchResults.innerHTML=rows.length?rows.map(r=>{
          const kind=r.result_type==='smart'?'Objeto Fabrik':r.result_type==='attachment'?'Adjunto':r.result_type==='reply'?'Respuesta':'Mensaje';
          const excerpt=r.excerpt||r.message||r.attachment_name||'Sin texto';
          return `<button type="button" class="cchat-search-result" data-message-id="${r.id}"><strong>${escapeHtml(r.user_name)}</strong><span>${escapeHtml(excerpt)}</span><small><b>${escapeHtml(kind)}</b> · ${formatDate(r.created_at)}</small></button>`;
        }).join(''):'<p class="cchat-empty">No se encontraron mensajes con esos criterios.</p>';
        state.messageSearch.ids.forEach(id=>{const node=messages.querySelector(`[data-message-id="${id}"]`);if(node){node.classList.add('search-match');if(term.length>=2)highlightTerm(node.querySelector('.cchat-bubble'),term);}});
        msgSearchResults.querySelectorAll('[data-message-id]').forEach(btn=>btn.addEventListener('click',()=>goToMessageSearchResult(state.messageSearch.ids.indexOf(String(btn.dataset.messageId)))));
        if(rows.length)goToMessageSearchResult(0,false);else updateMessageSearchCounter();
      }catch(e){setStatus(e.message);updateMessageSearchCounter();}
    }
    messages.addEventListener('click',async event=>{
      const pollVote=event.target.closest('[data-poll-vote]');
      if(pollVote){const node=pollVote.closest('[data-message-id]');if(!node)return;pollVote.disabled=true;try{await request('votePoll',{conversation_id:state.conversationId,message_id:node.dataset.messageId,option_index:pollVote.dataset.pollVote});await loadMessages();refreshNotifications();}catch(e){setStatus(e.message);}return;}
      const pollClose=event.target.closest('.cchat-poll-close');
      if(pollClose){const node=pollClose.closest('[data-message-id]');if(!node||!confirm('¿Cerrar esta encuesta? Después no se podrán registrar más votos.'))return;try{await request('closePoll',{conversation_id:state.conversationId,message_id:node.dataset.messageId});await loadMessages();}catch(e){setStatus(e.message);}return;}
      const statusButton=event.target.closest('[data-quick-status]');
      if(statusButton){const node=statusButton.closest('[data-message-id]');if(!node||!state.conversationId)return;statusButton.disabled=true;try{await request('toggleQuickStatus',{conversation_id:state.conversationId,message_id:node.dataset.messageId,status:statusButton.dataset.quickStatus});await loadMessages();refreshNotifications();}catch(e){setStatus(e.message);}finally{statusButton.disabled=false;}return;}
      const pinButton=event.target.closest('.cchat-pin-button');
      if(pinButton){
        const node=pinButton.closest('[data-message-id]');if(!node||!state.conversationId)return;
        pinButton.disabled=true;
        try{await request('togglePin',{conversation_id:state.conversationId,message_id:node.dataset.messageId});await loadPinnedMessages();await loadMessages();refreshNotifications();}catch(e){setStatus(e.message);}finally{pinButton.disabled=false;}
        return;
      }
      const replyButton=event.target.closest('.cchat-reply-button');
      if(replyButton){
        const node=replyButton.closest('[data-message-id]');
        if(node&&node._cchatMessage)beginReply(node._cchatMessage);
        return;
      }
      const reference=event.target.closest('[data-reply-target]');
      if(reference){
        const target=messages.querySelector(`[data-message-id="${reference.dataset.replyTarget}"]`);
        if(target){
          target.scrollIntoView({behavior:'smooth',block:'center'});
          target.classList.add('highlight');
          setTimeout(()=>target.classList.remove('highlight'),1800);
        }else setStatus('El mensaje original no está cargado.');
      }
    });
    if(pinnedToggle)pinnedToggle.addEventListener('click',()=>{const open=pinnedList.hidden;pinnedList.hidden=!open;pinnedToggle.setAttribute('aria-expanded',String(open));});
    if(pinnedList)pinnedList.addEventListener('click',event=>{const item=event.target.closest('[data-pinned-target]');if(item)goToPinnedMessage(item.dataset.pinnedTarget);});
    if(replyCancel)replyCancel.addEventListener('click',()=>{cancelReply();textarea.focus();});
    document.addEventListener('keydown',event=>{if((event.ctrlKey||event.metaKey)&&event.key.toLowerCase()==='f'&&state.conversationId){event.preventDefault();msgSearchWrap.hidden=false;renderSearchHistory();loadSearchAuthors();msgSearchInput.focus();msgSearchInput.select();return;}if(event.key==='Escape'){if(attachmentViewer&&!attachmentViewer.hidden){closeAttachmentViewer();return;}if(!msgSearchWrap.hidden){closeMessageSearch();return;}if(state.replyingTo)cancelReply();}});
    tabChats?.addEventListener('click',()=>setPrimaryView('chats'));
    tabWork?.addEventListener('click',()=>setPrimaryView('work'));
    workRefresh?.addEventListener('click',loadMyTasks);
    workSearch?.addEventListener('input',renderMyTasks);
    workFilter?.addEventListener('change',renderMyTasks);
    workSort?.addEventListener('change',renderMyTasks);
    workList?.addEventListener('click',event=>{const button=event.target.closest('[data-work-open-chat]');if(!button)return;setPrimaryView('chats').then(()=>{const target=conversations.querySelector(`[data-conversation="${button.dataset.workOpenChat}"]`);if(target)target.click();else{window.location.hash=`conversation=${button.dataset.workOpenChat}`;loadConversations().then(openFromHash);}});});
    el('cchat-new').addEventListener('click',()=>{searchWrap.hidden=!searchWrap.hidden;if(!searchWrap.hidden){search.value='';loadUsers();search.focus();}});
    archivedToggle.addEventListener('click',()=>{state.showArchived=!state.showArchived;archivedToggle.setAttribute('aria-pressed',String(state.showArchived));archivedToggle.classList.toggle('active',state.showArchived);state.conversationId=0;actions.hidden=true;header.textContent=state.showArchived?'Conversaciones archivadas':'Seleccione una conversación';presence.textContent='';form.hidden=true;state.pinnedIds=new Set();state.pinnedRows=[];renderPinnedMessages();messages.innerHTML='<p class="cchat-empty">Seleccione una conversación.</p>';loadConversations();});
    msgSearchToggle.addEventListener('click',()=>{if(!state.conversationId)return;if(msgSearchWrap.hidden){msgSearchWrap.hidden=false;renderSearchHistory();loadSearchAuthors();msgSearchInput.focus();msgSearchInput.select();}else closeMessageSearch();});
    let msgDelay;msgSearchInput.addEventListener('input',()=>{clearTimeout(msgDelay);msgDelay=setTimeout(searchMessages,250);});
    msgSearchPrev.addEventListener('click',()=>goToMessageSearchResult(state.messageSearch.index-1));
    msgSearchNext.addEventListener('click',()=>goToMessageSearchResult(state.messageSearch.index+1));
    msgSearchClose.addEventListener('click',closeMessageSearch);
    if(msgSearchAdvancedToggle)msgSearchAdvancedToggle.addEventListener('click',()=>{const open=msgSearchFilters.hidden;msgSearchFilters.hidden=!open;msgSearchAdvancedToggle.setAttribute('aria-expanded',String(open));if(open)loadSearchAuthors();});
    [msgSearchAuthor,msgSearchType,msgSearchDateFrom,msgSearchDateTo].filter(Boolean).forEach(control=>control.addEventListener('change',searchMessages));
    if(msgSearchHistory)msgSearchHistory.addEventListener('change',()=>{if(!msgSearchHistory.value)return;msgSearchInput.value=msgSearchHistory.value;searchMessages();msgSearchInput.focus();});
    if(msgSearchClearFilters)msgSearchClearFilters.addEventListener('click',()=>{resetSearchFilters();msgSearchInput.value='';clearMessageSearchMarks();state.messageSearch={term:'',ids:[],index:-1};msgSearchResults.innerHTML='<p class="cchat-empty">Filtros limpiados.</p>';updateMessageSearchCounter();msgSearchInput.focus();});
    msgSearchInput.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();goToMessageSearchResult(state.messageSearch.index+(event.shiftKey?-1:1));}else if(event.key==='Escape'){event.preventDefault();closeMessageSearch();}});
    muteBtn.addEventListener('click',async()=>{if(!state.conversationId)return;try{const r=await request('toggleMute',{conversation_id:state.conversationId});state.muted=Number(r.muted);updateActions();await loadConversations();}catch(e){setStatus(e.message);}});
    archiveBtn.addEventListener('click',async()=>{if(!state.conversationId)return;try{const r=await request('toggleArchive',{conversation_id:state.conversationId});state.archived=Number(r.archived);updateActions();await loadConversations();}catch(e){setStatus(e.message);}});
    let searchDelay;search.addEventListener('input',()=>{clearTimeout(searchDelay);searchDelay=setTimeout(loadUsers,250);});textarea.addEventListener('input',()=>{cleanMentions();updateComposer();refreshMentionMenu();});textarea.addEventListener('keydown',event=>{if(!mentionMenu.hidden){if(event.key==='ArrowDown'||event.key==='ArrowUp'){event.preventDefault();const delta=event.key==='ArrowDown'?1:-1;state.mentionIndex=(state.mentionIndex+delta+state.mentionCandidates.length)%state.mentionCandidates.length;mentionMenu.querySelectorAll('[data-index]').forEach((node,i)=>node.classList.toggle('active',i===state.mentionIndex));return;}if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();selectMention(state.mentionIndex);return;}if(event.key==='Escape'){event.preventDefault();closeMentionMenu();return;}}if(event.key==='Enter'&&!event.shiftKey&&!event.isComposing){event.preventDefault();form.requestSubmit();}});updateComposer();
    fileInput.addEventListener('change',()=>{const file=fileInput.files[0];if(!file){fileName.textContent='';fileClear.hidden=true;updateComposer();return;}const error=validateAttachment(file);if(error){fileInput.value='';fileName.textContent='';fileClear.hidden=true;setStatus(error);updateComposer();return;}fileName.textContent=`${file.name} · ${formatSize(file.size)}`;fileClear.hidden=false;setStatus('');updateComposer();});
    fileClear.addEventListener('click',()=>{fileInput.value='';fileName.textContent='';fileClear.hidden=true;updateComposer();textarea.focus();});
    if(dropzone){['dragenter','dragover'].forEach(type=>dropzone.addEventListener(type,event=>{event.preventDefault();dropzone.classList.add('is-dragging');}));['dragleave','drop'].forEach(type=>dropzone.addEventListener(type,event=>{event.preventDefault();dropzone.classList.remove('is-dragging');}));dropzone.addEventListener('drop',event=>setAttachmentFile(event.dataTransfer?.files?.[0]));dropzone.addEventListener('keydown',event=>{if(event.key==='Enter'||event.key===' '){event.preventDefault();fileInput.click();}});}
    const workspaceStatusLabels={pending:'Pendiente',in_progress:'En proceso',completed:'Finalizada',cancelled:'Cancelada'};
    const workspacePriorityLabels={low:'Baja',normal:'Normal',high:'Alta',urgent:'Urgente'};
    const closeWorkspace=()=>{if(!workspace)return;workspace.hidden=true;workspace.setAttribute('aria-hidden','true');document.body.classList.remove('cchat-modal-open');state.workspace=null;};
    const renderWorkspace=()=>{if(!workspaceContent||!state.workspace)return;const data=state.workspace,tab=state.workspaceTab||'summary',sum=data.summary||{},record=data.record||{};document.querySelectorAll('[data-workspace-tab]').forEach(btn=>btn.classList.toggle('active',btn.dataset.workspaceTab===tab));
      if(tab==='summary'){const health=sum.overdue?`<span class="is-alert">🔴 ${sum.overdue} vencida${sum.overdue===1?'':'s'}</span>`:sum.active?`<span class="is-pending">🟡 ${sum.active} activa${sum.active===1?'':'s'}</span>`:'<span class="is-ok">🟢 Todo al día</span>';workspaceContent.innerHTML=`<section class="cchat-workspace-record" style="--cchat-object-color:${escapeHtml(record.color||'#2d6a4f')}"><span class="cchat-workspace-record-icon">${escapeHtml(record.icon||'📋')}</span><div><small>REGISTRO FABRIK</small><h3>${escapeHtml(record.title||'Registro Fabrik')}</h3>${record.primary?`<strong>${escapeHtml(record.primary)}</strong>`:''}${record.secondary?`<span>${escapeHtml(record.secondary)}</span>`:''}${record.status?`<span class="cchat-shared-status">${escapeHtml(record.status)}</span>`:''}</div></section><div class="cchat-workspace-metrics"><article><b>${sum.tasks||0}</b><span>Tareas</span></article><article><b>${sum.comments||0}</b><span>Comentarios</span></article><article><b>${sum.participants||0}</b><span>Participantes</span></article><article><b>${sum.shares||0}</b><span>Veces compartido</span></article></div><div class="cchat-workspace-health">${health}<span>${sum.completed||0} finalizada${sum.completed===1?'':'s'}</span></div><section class="cchat-workspace-note"><strong>Centro de trabajo del registro</strong><p>Las tareas, comentarios y actividad vinculada a este registro quedan reunidos en este expediente colaborativo.</p></section>`;}
      else if(tab==='tasks'){const tasks=Array.isArray(data.tasks)?data.tasks:[];workspaceContent.innerHTML=tasks.length?`<div class="cchat-workspace-task-list">${tasks.map(t=>{const due=t.due_at?parseUtc(t.due_at):null;const overdue=due&&due.getTime()<Date.now()&&!['completed','cancelled'].includes(t.status);return `<article class="cchat-workspace-task ${overdue?'is-overdue':''}"><header><div><small>✅ TAREA</small><h4>${escapeHtml(t.title||'Tarea')}</h4></div><span class="status-${escapeHtml(t.status||'pending')}">${overdue?'Vencida':escapeHtml(workspaceStatusLabels[t.status]||t.status)}</span></header>${t.description?`<p>${escapeHtml(t.description)}</p>`:''}<div class="cchat-workspace-task-meta"><span>👤 ${escapeHtml(t.assignee_name||'Sin asignar')}</span><span>⚑ ${escapeHtml(workspacePriorityLabels[t.priority]||t.priority)}</span>${due?`<span>📅 ${due.toLocaleDateString()}</span>`:''}<span>💬 ${(t.comments||[]).length}</span></div></article>`}).join('')}</div>`:'<p class="cchat-empty">Este registro todavía no tiene tareas vinculadas.</p>';}
      else if(tab==='activity'){const rows=Array.isArray(data.activity)?data.activity:[];workspaceContent.innerHTML=rows.length?`<div class="cchat-workspace-timeline">${rows.map(a=>`<article class="type-${escapeHtml(a.type||'event')}"><span></span><div><strong>${escapeHtml(a.label||'Actividad')}</strong>${a.detail?`<p>${escapeHtml(a.detail)}</p>`:''}<small>${formatDate(a.created_at)}</small></div></article>`).join('')}</div>`:'<p class="cchat-empty">Todavía no hay actividad registrada.</p>';}
      else {const people=Array.isArray(data.participants)?data.participants:[];workspaceContent.innerHTML=people.length?`<div class="cchat-workspace-people">${people.map(p=>`<article><span>${escapeHtml((p.name||p.username||'?').charAt(0).toUpperCase())}</span><div><strong>${escapeHtml(p.name||p.username)}</strong><small>${escapeHtml(p.username||'')}</small></div></article>`).join('')}</div>`:'<p class="cchat-empty">No hay participantes disponibles.</p>';}};
    const openWorkspace=async meta=>{if(!workspace||!state.conversationId)return;workspace.hidden=false;workspace.setAttribute('aria-hidden','false');document.body.classList.add('cchat-modal-open');workspaceContent.innerHTML='<p class="cchat-empty">Cargando expediente…</p>';state.workspaceTab='summary';try{const data=await request('recordWorkspace',{conversation_id:state.conversationId,list_id:Number(meta.list_id)||0,row_id:Number(meta.row_id)||0});state.workspace=data;workspaceTitle.textContent=data.record.title||'Registro Fabrik';workspaceSubtitle.textContent=data.record.primary?` · ${data.record.primary}`:` · #${data.record.row_id}`;workspaceOpen.href=data.record.url||'#';workspaceTaskCount.textContent=String(data.summary.tasks||0);renderWorkspace();}catch(e){workspaceContent.innerHTML=`<p class="cchat-empty">${escapeHtml(e.message)}</p>`;}};
    if(workspace){workspace.addEventListener('click',event=>{if(event.target.closest('[data-workspace-close]')){closeWorkspace();return;}const tab=event.target.closest('[data-workspace-tab]');if(tab){state.workspaceTab=tab.dataset.workspaceTab;renderWorkspace();}});}
    document.addEventListener('keydown',event=>{if(event.key==='Escape'&&workspace&&!workspace.hidden)closeWorkspace();});

    messages.addEventListener('click',async event=>{const workspaceButton=event.target.closest('.cchat-open-workspace');if(workspaceButton){event.preventDefault();try{await openWorkspace(JSON.parse(workspaceButton.dataset.fabrik||'{}'));}catch(e){setStatus(e.message);}return;}const linked=event.target.closest('.cchat-link-task');if(linked){event.preventDefault();try{state.linkedFabrik=JSON.parse(linked.dataset.fabrik||'{}');taskComposer.hidden=false;pollComposer.hidden=true;await loadTaskAssignees();taskTitle.value=state.linkedFabrik.primary?`Gestionar ${state.linkedFabrik.primary}`:`Gestionar ${state.linkedFabrik.title||'registro Fabrik'}`;const box=el('cchat-task-linked-record');if(box){box.hidden=false;box.innerHTML=`<span>📋</span><span><small>Tarea vinculada a Fabrik</small><strong>${escapeHtml(state.linkedFabrik.title||'Registro Fabrik')} · #${Number(state.linkedFabrik.row_id)||0}</strong></span>`;}taskTitle.focus();}catch(e){setStatus('No se pudo vincular el registro.');}return;}const button=event.target.closest('[data-attachment-view]');if(button){event.preventDefault();openAttachmentViewer(button.dataset.url,button.dataset.name,button.dataset.attachmentView,button.dataset.downloadUrl);}});
    if(attachmentViewer){attachmentViewer.querySelectorAll('[data-viewer-close]').forEach(node=>node.addEventListener('click',closeAttachmentViewer));}
    const loadTaskAssignees=async()=>{if(!state.conversationId)return;try{const people=await request('participants',{conversation_id:state.conversationId});taskAssignee.innerHTML='<option value="">Sin asignar</option>'+people.map(p=>`<option value="${p.id}">${escapeHtml(p.name||p.username)}</option>`).join('');}catch(e){setStatus(e.message);}};
    const resetTaskComposer=()=>{taskTitle.value='';taskDescription.value='';taskAssignee.innerHTML='<option value="">Sin asignar</option>';taskPriority.value='normal';taskDue.value='';state.linkedFabrik=null;const linked=el('cchat-task-linked-record');if(linked){linked.hidden=true;linked.innerHTML='';}taskComposer.hidden=true;};
    if(taskToggle)taskToggle.addEventListener('click',async()=>{if(Number(state.canPost)===0)return;taskComposer.hidden=!taskComposer.hidden;if(!taskComposer.hidden){pollComposer.hidden=true;await loadTaskAssignees();taskTitle.focus();}});
    if(taskCancel)taskCancel.addEventListener('click',resetTaskComposer);
    if(taskCreate)taskCreate.addEventListener('click',async()=>{const title=taskTitle.value.trim();if(!title){setStatus('Ingrese el título de la tarea.');return;}taskCreate.disabled=true;try{setStatus('Creando tarea…');await request('createTask',{conversation_id:state.conversationId,title,description:taskDescription.value.trim(),assigned_to:taskAssignee.value,priority:taskPriority.value,due_date:taskDue.value,...(state.linkedFabrik?{fabrik_list_id:state.linkedFabrik.list_id,fabrik_row_id:state.linkedFabrik.row_id,fabrik_url:state.linkedFabrik.url,fabrik_title:state.linkedFabrik.title,fabrik_profile_id:state.linkedFabrik.profile_id||0}:{})});resetTaskComposer();setStatus('');await loadMessages();await loadConversations();refreshNotifications();}catch(e){setStatus(e.message);}finally{taskCreate.disabled=false;}});
    const resetPollComposer=()=>{pollQuestion.value='';pollOptions.innerHTML='<input class="form-control cchat-poll-option" type="text" maxlength="120" placeholder="Opción 1"><input class="form-control cchat-poll-option" type="text" maxlength="120" placeholder="Opción 2">';pollAnonymous.checked=false;pollComposer.hidden=true;};
    if(pollToggle)pollToggle.addEventListener('click',()=>{if(Number(state.canPost)===0)return;pollComposer.hidden=!pollComposer.hidden;if(!pollComposer.hidden){taskComposer.hidden=true;pollQuestion.focus();}});
    if(pollCancel)pollCancel.addEventListener('click',resetPollComposer);
    if(pollAddOption)pollAddOption.addEventListener('click',()=>{const count=pollOptions.querySelectorAll('.cchat-poll-option').length;if(count>=6)return;const input=document.createElement('input');input.className='form-control cchat-poll-option';input.type='text';input.maxLength=120;input.placeholder=`Opción ${count+1}`;pollOptions.appendChild(input);input.focus();});
    if(pollCreate)pollCreate.addEventListener('click',async()=>{const question=pollQuestion.value.trim(),opts=[...pollOptions.querySelectorAll('.cchat-poll-option')].map(i=>i.value.trim()).filter(Boolean);if(!question||opts.length<2){setStatus('Ingrese una pregunta y al menos dos opciones.');return;}pollCreate.disabled=true;try{setStatus('Publicando encuesta…');await request('createPoll',{conversation_id:state.conversationId,question,options:JSON.stringify(opts),anonymous:pollAnonymous.checked?1:0});resetPollComposer();setStatus('');await loadMessages();await loadConversations();refreshNotifications();}catch(e){setStatus(e.message);}finally{pollCreate.disabled=false;}});
    messages.addEventListener('change',async event=>{const taskStatus=event.target.closest('.cchat-task-status-select');if(!taskStatus)return;const taskId=taskStatus.dataset.taskId;taskStatus.disabled=true;try{await request('updateTask',{conversation_id:state.conversationId,task_id:taskId,status:taskStatus.value});await loadMessages();refreshNotifications();}catch(e){setStatus(e.message);await loadMessages();}});
    messages.addEventListener('submit',async event=>{const taskForm=event.target.closest('.cchat-task-comment-form');if(!taskForm)return;event.preventDefault();const input=taskForm.querySelector('input');const comment=input.value.trim();if(!comment)return;const button=taskForm.querySelector('button');button.disabled=true;try{await request('addTaskComment',{conversation_id:state.conversationId,task_id:taskForm.dataset.taskId,comment});input.value='';await loadMessages({force:true});}catch(e){setStatus(e.message);}finally{button.disabled=false;}});
    form.addEventListener('submit',async event=>{event.preventDefault();const text=textarea.value.trim(),file=fileInput.files[0];if(Number(state.canPost)===0||(!text&&!file)||(!state.recipientId&&!state.conversationId))return;try{setStatus('Enviando…');const data=new FormData();data.append('message',text);if(state.conversationId)data.append('conversation_id',state.conversationId);else data.append('recipient_id',state.recipientId);if(file)data.append('attachment',file);if(state.replyingTo)data.append('reply_to_message_id',state.replyingTo.id);if(state.mentions.length)data.append('mentions',JSON.stringify(state.mentions));const result=await uploadRequest('send',data);textarea.value='';state.mentions=[];closeMentionMenu();cancelReply();updateComposer();fileInput.value='';fileName.textContent='';fileClear.hidden=true;state.conversationId=Number(result.conversation_id);setStatus('');await loadMessages();await loadConversations();refreshNotifications();textarea.focus();}catch(e){setStatus(e.message);}});
    const refreshChat=async(notify=true)=>{
      if(document.hidden)return;
      await request('heartbeat').catch(()=>{});
      await loadAnnouncements();
      await loadConversations(notify);
      if(state.primaryView==='work')await loadMyTasks();
      if(state.conversationId&&state.primaryView==='chats'){
        await loadPinnedMessages();
        await loadMessages();
        await request('markRead',{conversation_id:state.conversationId}).catch(()=>{});refreshNotifications();
      }
    };
    const scheduleRefresh=()=>{clearTimeout(state.timer);state.pollDelay=document.hidden?20000:4000;state.timer=setTimeout(async()=>{await refreshChat(true);scheduleRefresh();},state.pollDelay);};
    const openFromHash=()=>{const match=String(window.location.hash||'').match(/conversation=(\d+)/);if(!match)return;const btn=conversations.querySelector(`[data-conversation="${match[1]}"]`);if(btn&&!btn.classList.contains('active'))btn.click();};
    const initialSection=new URLSearchParams(window.location.search).get('section');if(initialSection==='work')setPrimaryView('work');request('heartbeat').catch(()=>{});loadAnnouncements();loadConversations().then(openFromHash);loadMyTasks();
    scheduleRefresh();
    window.addEventListener('hashchange',openFromHash);
    document.addEventListener('visibilitychange',()=>{if(!document.hidden)refreshChat(false);scheduleRefresh();});
  };
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initialise,{once:true});else initialise();
})();
