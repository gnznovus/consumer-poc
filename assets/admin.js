(() => {
  'use strict';
  const cfg = window.SyndaMorphPOC;
  if (!cfg) return;
  const $ = (id) => document.getElementById(id);
  const start = $('smpc-start');
  const refresh = $('smpc-refresh');
  const importBtn = $('smpc-import');
  const inspectBtn = $('smpc-browser-inspect');
  const catalogBtn = $('smpc-catalog');
  const usageBtn = $('smpc-usage');
  const status = $('smpc-status');
  const notice = $('smpc-notice');
  const summary = $('smpc-summary');
  const mode = $('smpc-mode');
  const brief = $('smpc-brief');
  const html = $('smpc-html');
  const PENDING = new Set(['running', 'queued']);
  const POLL_INTERVAL_MS = 2500;
  const POLL_MAX_MS = 180000;
  let current = null;
  let busy = false;
  let pollTimer = null;
  let pollStarted = 0;
  let importedJob = null;

  const stopPolling = () => {
    if (pollTimer !== null) clearTimeout(pollTimer);
    pollTimer = null;
  };
  const show = (message) => { notice.textContent = message; };
  const buttons = () => {
    start.disabled = busy || !cfg.configured;
    refresh.disabled = busy || !current || !cfg.configured;
    if (inspectBtn) inspectBtn.disabled = busy || !cfg.configured;
    if (catalogBtn) catalogBtn.disabled = busy || !cfg.configured;
    if (usageBtn) usageBtn.disabled = busy || !cfg.configured;
    importBtn.disabled = busy || !current || current.status !== 'completed' ||
      !current.result || importedJob === current.id || !cfg.configured;
  };
  const showMode = () => {
    const selected = mode.value;
    start.textContent = selected === 'ai' ? 'Run real AI team (paid)' :
      selected === 'html' ? 'Convert HTML' :
      selected === 'shared' ? 'Run consumer-owned AI (paid)' :
      selected === 'shared-team' ? 'Run consumer-owned four-agent team (paid)' : 'Run mock AI team';
    brief.closest('p').hidden = selected !== 'mock';
    html.closest('p').hidden = selected === 'mock';
  };
  const request = async (task, args = {}) => {
    const data = new URLSearchParams({action: 'smpc_action', nonce: cfg.nonce, task, ...args});
    const response = await fetch(cfg.endpoint, {method: 'POST', credentials: 'same-origin', body: data});
    const result = await response.json().catch(() => null);
    if (!response.ok || !result?.success) throw Error(result?.data?.message || 'WordPress API request failed');
    return result.data;
  };
  const render = () => {
    if (!current) {
      status.textContent = '';
      summary.textContent = 'Start a job to see its results.';
      buttons();
      return;
    }
    status.textContent = JSON.stringify(current, null, 2);
    const entries = current.history || [];
    const usage = current.result?.usage || current.usage || [];
    const input = usage.reduce((n, item) => n + Number(item.inputTokens || 0), 0);
    const output = usage.reduce((n, item) => n + Number(item.outputTokens || 0), 0);
    const rows = [
      'Job: ' + current.id,
      'Status: ' + current.status + ' · ' + (current.phase || 'Queued'),
      'Phases: ' + (entries.length ? entries.map(entry => entry.phase).join(' → ') : 'Queued')
    ];
    if (current.result) {
      rows.push('Engine: ' + (current.result.engine || 'unknown'));
      rows.push('Gutenberg blocks: ' + (current.result.blockCount ?? 'unknown'));
      if (current.result.model) rows.push('Model: ' + current.result.model);
    }
    if (usage.length) rows.push('Provider calls: ' + usage.length +
      ' · Input tokens: ' + input + ' · Output tokens: ' + output);
    if (Number.isFinite(current.result?.estimatedCostUsd)) {
      rows.push('Estimated provider cost: $' + current.result.estimatedCostUsd.toFixed(6) + ' USD');
    }
    if (current.error) rows.push('Failure: ' + current.error);
    summary.textContent = rows.join('\n');
    buttons();
  };
  const poll = async (manual = false) => {
    if (!current || busy) return;
    busy = true;
    buttons();
    let succeeded = false;
    try {
      current = current.mode === 'shared-team' && PENDING.has(current.status)
        ? await request('team_step', {job_id: current.id})
        : await request('poll', {job_id: current.id});
      succeeded = true;
      render();
      if (current.status === 'completed') {
        stopPolling();
        show('Job completed. Review the result, then import an editable Gutenberg draft.');
      } else if (current.status === 'failed') {
        stopPolling();
        show('Job failed: ' + (current.error || 'unknown_error') + '. No draft was imported.');
      } else {
        show(current.mode === 'shared-team'
          ? 'Consumer-owned team: ' + current.history.length + '/4 phases recorded.'
          : 'Job ' + (current.phase || 'running') + ' — waiting for backend completion.');
      }
    } catch (error) {
      stopPolling();
      show('Refresh failed: ' + error.message + '. You can retry with Refresh job.');
    } finally {
      busy = false;
      buttons();
      if (succeeded && current && PENDING.has(current.status) && pollTimer === null && !manual) schedulePoll();
    }
  };
  const schedulePoll = () => {
    stopPolling();
    if (!current || !PENDING.has(current.status)) return;
    if (Date.now() - pollStarted >= POLL_MAX_MS) {
      show('Automatic polling stopped after 3 minutes. Use Refresh job to check progress.');
      return;
    }
    pollTimer = setTimeout(() => {
      pollTimer = null;
      void poll();
    }, POLL_INTERVAL_MS);
  };
  const begin = async () => {
    if (busy) return;
    stopPolling();
    busy = true;
    importedJob = null;
    current = null;
    render();
    show('Submitting job…');
    buttons();
    try {
      current = await request('start', {
        title: $('smpc-title').value,
        mode: mode.value,
        brief: brief.value,
        source_html: html.value
      });
      pollStarted = Date.now();
      render();
      if (PENDING.has(current.status)) {
        show('Job submitted. Waiting for backend execution…');
        schedulePoll();
      } else if (current.status === 'completed') {
        show('Consumer accepted the inference and compiled Gutenberg. Review before importing a draft.');
      } else if (current.status === 'failed') {
        show('Consumer rejected the inference: ' + (current.error || 'unknown_error') + '. No draft was imported.');
      } else {
        show('Job returned status: ' + current.status);
      }
    } catch (error) {
      show('Could not submit job: ' + error.message);
    } finally {
      busy = false;
      buttons();
    }
  };
  const importDraft = async () => {
    if (busy || current?.status !== 'completed' || !current.result || importedJob === current.id) return;
    busy = true;
    buttons();
    show('Importing Gutenberg draft…');
    try {
      const result = await request('import', {job_id: current.id});
      importedJob = current.id;
      const link = document.createElement('a');
      link.href = result.editUrl;
      link.textContent = 'Open Gutenberg draft #' + result.postId;
      notice.replaceChildren(result.existing ? 'Existing draft found. ' : 'Imported successfully. ', link);
    } catch (error) {
      show('Import failed: ' + error.message);
    } finally {
      busy = false;
      buttons();
    }
  };
  mode.addEventListener('change', showMode);
  start.addEventListener('click', () => { void begin(); });
  refresh.addEventListener('click', () => {
    stopPolling();
    if (!current) return;
    pollStarted = Date.now();
    void poll(true);
  });
  importBtn.addEventListener('click', () => { void importDraft(); });
  if (inspectBtn) inspectBtn.addEventListener('click', async () => {
    if (busy) return;
    busy = true;
    buttons();
    show('Requesting isolated Chromium inspection…');
    try {
      const evidence = await request('browser_inspect', {source_html: html.value});
      const imageArea = $('smpc-browser-images');
      imageArea?.replaceChildren();
      const viewports = (evidence.viewports || []).map(v => {
        const {screenshot, ...measurement} = v;
        if (screenshot?.media_type === 'image/png' && typeof screenshot.data === 'string') {
          const img = document.createElement('img');
          img.src = 'data:image/png;base64,' + screenshot.data;
          img.alt = 'Chromium screenshot at ' + v.width + 'px';
          img.style.cssText = 'max-width:100%;width:300px;height:auto;border:1px solid #ddd';
          imageArea?.append(img);
        }
        return {...measurement, screenshot: screenshot ? {
          media_type:screenshot.media_type, encodedBytes:screenshot.data?.length || 0
        } : null};
      });
      status.textContent = JSON.stringify({...evidence, viewports}, null, 2);
      show('Browser capability returned ' + viewports.length +
        ' viewport measurements and visual evidence screenshots.');
    } catch (error) {
      show('Browser inspection failed: ' + error.message);
    } finally {busy = false; buttons();}
  });
  if (catalogBtn) catalogBtn.addEventListener('click', async () => {
    if (busy) return;
    busy = true; buttons();
    show('Fetching server-owned model catalog…');
    try {
      const catalog = await request('model_catalog');
      status.textContent = JSON.stringify(catalog, null, 2);
      show('Provider ' + catalog.provider + ': ' + catalog.models.length +
        ' models returned; selected model ' + (catalog.settings?.model || 'none') +
        '. Prices are server-maintained reference values.');
    } catch (error) {
      show('Model catalog unavailable: ' + error.message);
    } finally { busy = false; buttons(); }
  });
  if (usageBtn) usageBtn.addEventListener('click', async () => {
    if (busy) return;
    busy = true; buttons();
    show('Reading backend usage journal…');
    try {
      const usage = await request('usage_summary');
      status.textContent = JSON.stringify(usage, null, 2);
      show('Backend recorded ' + usage.events + ' inference events; estimated provider cost USD ' +
        Number(usage.estimatedCostUsd || 0).toFixed(6) + '. POC-wide, not per-job billing.');
    } catch (error) {
      show('Usage journal unavailable: ' + error.message);
    } finally { busy = false; buttons(); }
  });
  window.addEventListener('pagehide', stopPolling);
  showMode();
  render();
})();
