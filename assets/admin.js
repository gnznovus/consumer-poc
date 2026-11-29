(() => {
  'use strict';
  const cfg = window.SyndaMorphPOC;
  if (!cfg) return;
  const $ = (id) => document.getElementById(id);
  const start = $('smpc-start');
  const refresh = $('smpc-refresh');
  const importBtn = $('smpc-import');
  const status = $('smpc-status');
  const notice = $('smpc-notice');
  let current = null;
  let busy = false;
  const show = (message) => { notice.textContent = message; };
  const buttons = () => {
    start.disabled = busy || !cfg.configured;
    refresh.disabled = busy || !current;
    importBtn.disabled = busy || !current || current.status !== 'completed';
  };
  const request = async (task, args = {}) => {
    const data = new URLSearchParams({action:'smpc_action', nonce:cfg.nonce, task, ...args});
    const response = await fetch(cfg.endpoint, {method:'POST',credentials:'same-origin',body:data});
    const result = await response.json().catch(() => null);
    if (!response.ok || !result?.success) throw Error(result?.data?.message || 'WordPress API request failed');
    return result.data;
  };
  const run = async (action) => {
    if (busy) return;
    busy=true;buttons();show('Working…');
    try {
      if (action==='start') current=await request('start',{
        title:$('smpc-title').value,
        mode:$('smpc-mode').value,
        brief:$('smpc-brief').value,
        source_html:$('smpc-html').value
      });
      if (action==='poll') current=await request('poll',{job_id:current.id});
      if (action==='import') {
        const result=await request('import',{job_id:current.id});
        const a=document.createElement('a');a.href=result.editUrl;a.textContent='Open Gutenberg draft #' + result.postId;
        notice.replaceChildren('Imported successfully. ',a);return;
      }
      status.textContent=JSON.stringify(current,null,2);
      show(current.status==='completed'?'Job completed. Ready to import.':current.status==='failed'?'Job failed: '+(current.error||'unknown_error'):'Job running. Click Refresh job.');
    } catch(e){show(e.message);} finally {busy=false;buttons();}
  };
  $('smpc-mode').addEventListener('change',()=>{start.textContent=$('smpc-mode').value==='ai'?'Run real AI team':$('smpc-mode').value==='html'?'Convert HTML':'Run mock AI team';});
  start.addEventListener('click',()=>run('start'));
  refresh.addEventListener('click',()=>run('poll'));
  importBtn.addEventListener('click',()=>run('import'));
  buttons();
})();
