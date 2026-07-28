(() => {
  'use strict';
  const init = () => {
    const options = Joomla.getOptions('plg_system_conectadsshare') || {};
    if (!options.ajaxBase || document.documentElement.dataset.conectadsShareReady === '1') return;
    document.documentElement.dataset.conectadsShareReady = '1';

    const escapeHtml = value => String(value ?? '').replace(/[&<>'"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[char]));
    const request = async (method, data = {}) => {
      const body = new URLSearchParams({...data, [options.token]: 1});
      const response = await fetch(`${options.ajaxBase}${method}&format=json`, {
        method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'}, body, credentials:'same-origin'
      });
      const json = await response.json();
      if (!response.ok || json.success === false) throw new Error(json.message || 'No se pudo completar la operación.');
      return json.data;
    };

    const findListId = table => {
      if (Number(options.listId) > 0) return Number(options.listId);
      const candidates = [table.id, table.closest('[id]')?.id, document.querySelector('form[id*="listform"]')?.id].filter(Boolean).join(' ');
      const match = candidates.match(/(?:listform_|fabrik_list_|list_)(\d+)/i);
      return match ? Number(match[1]) : 0;
    };
    const parseRecord = row => {
      const links = [...row.querySelectorAll('a[href]')];
      const recordLink = links.find(a => /(?:view=(?:details|form)|\/details\/|\/form\/)/i.test(a.href));
      if (!recordLink) return null;
      const url = new URL(recordLink.href, window.location.href);
      let rowId = Number(url.searchParams.get('rowid') || url.searchParams.get('row_id') || 0);
      if (!rowId) {
        const match = url.pathname.match(/\/(?:details|form)\/\d+\/(\d+)(?:\/|$)/i) || url.pathname.match(/\/(\d+)(?:\/[^/]*)?$/);
        rowId = match ? Number(match[1]) : 0;
      }
      if (!rowId) {
        const idLink = row.querySelector('a[href*="rowid="]');
        if (idLink) rowId = Number(new URL(idLink.href, window.location.href).searchParams.get('rowid') || 0);
      }
      return rowId > 0 ? {rowId, url: url.href} : null;
    };
    const findActionCell = row => {
      const cells = [...row.children].filter(node => node.tagName === 'TD');
      return cells.find(cell => cell.querySelector('a[href*="view=form"],a[href*="view=details"],a[href*="/details/"],a[href*="/form/"],.fabrik_edit,.fabrik_view')) || null;
    };
    const titleFor = (row, rowId) => {
      const visible = [...row.querySelectorAll('td')].map(td => td.textContent.trim()).filter(text => text && text.length < 90);
      const meaningful = visible.find(text => !/^\d+$/.test(text) && !/editar|ver|eliminar/i.test(text));
      return meaningful ? `Caso: ${meaningful}` : `Caso compartido #${rowId}`;
    };


    const cellValue = (row, field) => {
      if (!field) return '';
      const short = String(field).split('___').pop();
      const selectors = [`.${CSS.escape(field)}`, `[data-element="${field}"]`, `[data-element-name="${field}"]`, `.${CSS.escape(short)}`];
      for (const selector of selectors) { const node=row.querySelector(selector); if(node){const text=(node.textContent||'').trim(); if(text)return text;} }
      return '';
    };
    const smartDataFor = row => {
      const p=options.profile||{}; if(!p||!p.id)return {};
      return {profile_id:Number(p.id)||0,profile_title:p.title||'',icon:p.icon||'ⓓ',color:p.color||'#245784',button_text:p.button_text||'Ver registro',primary:cellValue(row,p.primary_field),secondary:cellValue(row,p.secondary_field),tertiary:cellValue(row,p.tertiary_field),status:cellValue(row,p.status_field),description:cellValue(row,p.description_field)};
    };

    let modal;
    const createModal = () => {
      modal = document.createElement('div'); modal.className = 'cds-share-modal'; modal.hidden = true;
      modal.innerHTML = `<div class="cds-share-backdrop" data-close></div><section class="cds-share-dialog" role="dialog" aria-modal="true" aria-labelledby="cds-share-title"><header><div><span class="cds-share-logo">DS</span><div><strong id="cds-share-title">Compartir mediante ConectaDS</strong><small id="cds-share-record"></small></div></div><button type="button" class="cds-share-close" data-close aria-label="Cerrar">×</button></header><div class="cds-share-body"><div class="cds-share-tabs" role="tablist"><button type="button" data-destination="users" class="is-active">Personas</button><button type="button" data-destination="rooms">Salas de equipo</button><button type="button" data-destination="channels">Canales</button></div><label for="cds-share-search">Destinatario</label><input id="cds-share-search" class="form-control" type="search" placeholder="Buscar persona…" autocomplete="off"><div id="cds-share-users" class="cds-share-users"></div><div id="cds-share-selected" class="cds-share-selected" hidden></div><label for="cds-share-message">Mensaje <span>(opcional)</span></label><textarea id="cds-share-message" class="form-control" rows="4" maxlength="1000" placeholder="Necesito que revisen este registro."></textarea><p class="cds-share-note">Se compartirá una tarjeta vinculada al registro. ConectaDS no modifica los permisos de acceso definidos en Joomla y Fabrik.</p><div id="cds-share-status" class="cds-share-status" role="status"></div></div><footer><button type="button" class="btn btn-outline-secondary" data-close>Cancelar</button><button type="button" id="cds-share-submit" class="btn btn-primary" disabled>Compartir</button></footer></section>`;
      document.body.appendChild(modal);
      modal.querySelectorAll('[data-close]').forEach(btn => btn.addEventListener('click', closeModal));
      modal.querySelector('#cds-share-search').addEventListener('input', debounce(loadDestinations, 250));
      modal.querySelectorAll('[data-destination]').forEach(btn => btn.addEventListener('click', () => setDestinationType(btn.dataset.destination)));
      modal.querySelector('#cds-share-submit').addEventListener('click', submitShare);
      document.addEventListener('keydown', event => { if (event.key === 'Escape' && !modal.hidden) closeModal(); });
    };
    const state = {listId:0,rowId:0,url:'',title:'',destinationType:'users',recipientId:0,conversationId:0,recipientName:'',smart:{},conversationRows:null};
    const debounce = (fn, delay) => { let timer; return (...args) => { clearTimeout(timer); timer = setTimeout(() => fn(...args), delay); }; };
    const destinationLabels = {users:'persona',rooms:'sala de equipo',channels:'canal institucional'};
    const destinationIcons = {users:'👤',rooms:'👥',channels:'📢'};
    const openModal = data => {
      if (!modal) createModal();
      Object.assign(state, data, {destinationType:'users',recipientId:0,conversationId:0,recipientName:'',conversationRows:null});
      modal.querySelector('#cds-share-record').textContent = `${state.title} · Registro #${state.rowId}`;
      modal.querySelector('#cds-share-message').value = '';
      modal.querySelector('#cds-share-status').textContent = '';
      modal.hidden = false; document.body.classList.add('cds-share-open');
      setDestinationType('users');
      setTimeout(() => modal.querySelector('#cds-share-search').focus(), 30);
    };
    function closeModal(){ if (!modal) return; modal.hidden = true; document.body.classList.remove('cds-share-open'); }
    function setDestinationType(type){
      state.destinationType = ['users','rooms','channels'].includes(type) ? type : 'users';
      state.recipientId=0; state.conversationId=0; state.recipientName='';
      modal.querySelectorAll('[data-destination]').forEach(btn => btn.classList.toggle('is-active', btn.dataset.destination===state.destinationType));
      const search=modal.querySelector('#cds-share-search'); search.value='';
      search.placeholder=state.destinationType==='users'?'Buscar persona por nombre o usuario…':state.destinationType==='rooms'?'Buscar sala de equipo…':'Buscar canal institucional…';
      modal.querySelector('#cds-share-selected').hidden=true;
      modal.querySelector('#cds-share-submit').disabled=true;
      loadDestinations();
    }
    async function getConversations(){
      if (Array.isArray(state.conversationRows)) return state.conversationRows;
      state.conversationRows = await request('conversations', {archived:0});
      return state.conversationRows;
    }
    async function loadDestinations(){
      const list = modal.querySelector('#cds-share-users'); list.innerHTML='<p>Cargando destinos…</p>';
      const term=modal.querySelector('#cds-share-search').value.trim().toLocaleLowerCase();
      try {
        let rows=[];
        if(state.destinationType==='users'){
          rows=await request('users',{search:term});
          list.innerHTML=rows.length?rows.map(user=>destinationButton({id:Number(user.id),name:user.name||user.username,detail:user.username||'',icon:'👤',kind:'user'})).join(''):'<p>No se encontraron personas.</p>';
        }else{
          const conversations=await getConversations();
          rows=conversations.filter(row=>{
            if(row.type!=='group'||Number(row.can_post)!==1)return false;
            const kind=(row.channel_kind||'team');
            if(state.destinationType==='rooms'&&kind!=='team')return false;
            if(state.destinationType==='channels'&&kind==='team')return false;
            return !term||String(row.title||'').toLocaleLowerCase().includes(term)||String(row.channel_description||'').toLocaleLowerCase().includes(term);
          });
          const empty=state.destinationType==='rooms'?'No se encontraron salas disponibles.':'No se encontraron canales disponibles o no tenés permiso para publicar.';
          list.innerHTML=rows.length?rows.map(row=>destinationButton({id:Number(row.id),name:row.title||'Sin título',detail:row.channel_description||destinationLabels[state.destinationType],icon:destinationIcons[state.destinationType],kind:'conversation'})).join(''):`<p>${empty}</p>`;
        }
        list.querySelectorAll('[data-destination-id]').forEach(button=>button.addEventListener('click',()=>selectDestination(Number(button.dataset.destinationId),button.dataset.destinationName,button.dataset.destinationKind)));
      }catch(error){list.innerHTML=`<p class="text-danger">${escapeHtml(error.message)}</p>`;}
    }
    function destinationButton(item){
      return `<button type="button" data-destination-id="${item.id}" data-destination-name="${escapeHtml(item.name)}" data-destination-kind="${item.kind}"><span class="cds-share-avatar cds-share-avatar--destination">${item.icon}</span><span><strong>${escapeHtml(item.name)}</strong><small>${escapeHtml(item.detail)}</small></span></button>`;
    }
    function selectDestination(id,name,kind){
      state.recipientName=name;
      if(kind==='user'){state.recipientId=id;state.conversationId=0;}else{state.conversationId=id;state.recipientId=0;}
      const selected=modal.querySelector('#cds-share-selected');
      selected.innerHTML=`<span class="cds-share-avatar cds-share-avatar--destination">${destinationIcons[state.destinationType]}</span><span><strong>${escapeHtml(name)}</strong><small>${escapeHtml(destinationLabels[state.destinationType])} seleccionado</small></span><button type="button" aria-label="Quitar">×</button>`;
      selected.hidden=false; modal.querySelector('#cds-share-users').innerHTML=''; modal.querySelector('#cds-share-submit').disabled=false;
      selected.querySelector('button').addEventListener('click',()=>{state.recipientId=0;state.conversationId=0;selected.hidden=true;modal.querySelector('#cds-share-submit').disabled=true;loadDestinations();});
    }
    async function submitShare(){
      if(!state.recipientId&&!state.conversationId)return;
      const submit=modal.querySelector('#cds-share-submit'),status=modal.querySelector('#cds-share-status');
      submit.disabled=true;status.textContent='Compartiendo…';
      try{
        await request('send',{
          recipient_id:state.recipientId,conversation_id:state.conversationId,
          message:modal.querySelector('#cds-share-message').value.trim(),
          share_provider:'com_fabrik',share_list_id:state.listId,share_row_id:state.rowId,
          share_url:state.url,share_title:state.title,share_profile_id:state.smart.profile_id||0,
          share_primary:state.smart.primary||'',share_secondary:state.smart.secondary||'',share_tertiary:state.smart.tertiary||'',share_status:state.smart.status||'',share_description:state.smart.description||''
        });
        status.textContent=`Compartido en ${state.recipientName}.`;setTimeout(closeModal,700);
      }catch(error){status.textContent=error.message;submit.disabled=false;}
    }

    const enhance = root => {
      const tables = root.querySelectorAll ? root.querySelectorAll('table') : [];
      tables.forEach(table => {
        if (!table.querySelector('tbody tr')) return;
        const listId = findListId(table);
        if (!listId) return;
        table.querySelectorAll('tbody tr').forEach(row => {
          if (row.dataset.conectadsShare === '1') return;
          const record = parseRecord(row), cell = findActionCell(row);
          if (!record || !cell) return;
          row.dataset.conectadsShare = '1';
          const button = document.createElement('button');
          button.type = 'button'; button.className = 'cds-share-row-button'; button.innerHTML = '<span aria-hidden="true">DS</span>';
          button.title = options.label || 'Compartir mediante ConectaDS';
          button.setAttribute('aria-label', button.title);
          button.addEventListener('click', event => {event.preventDefault();event.stopPropagation();openModal({listId,rowId:record.rowId,url:record.url,title:(options.profile&&options.profile.title)||titleFor(row,record.rowId),smart:smartDataFor(row)});});
          cell.appendChild(button);
        });
      });
    };
    enhance(document);
    const observer = new MutationObserver(mutations => mutations.forEach(mutation => mutation.addedNodes.forEach(node => {if(node.nodeType===1)enhance(node);}))); 
    observer.observe(document.body,{childList:true,subtree:true});
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once:true}); else init();
})();
