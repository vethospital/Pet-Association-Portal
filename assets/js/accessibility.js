(function () {
  'use strict';

  var KEY = 'gycy_bf_prefs_v2';
  var DEFAULTS = {
    active: false,
    speech: true, volume: 1, rate: 1, mode: 'hover', theme: 0, zoom: 100,
    cursor: false, cross: false, caption: false, plain: false, fixed: true, screen: false
  };
  var RATES = [0.75, 1, 1.35];
  var RATE_LABELS = ['慢', '正常', '快'];
  // 浏览器没有本地中文语音（如 Chrome 仅带需联网的 Google 语音）时，改用服务端语音代理
  var TTS_URL = '/tts.php';
  var forceCloud = false;
  var THEMES = [
    { cls: '', label: '原色' },
    { cls: 'bf-t-black', label: '黑底' },
    { cls: 'bf-t-white', label: '白底' },
    { cls: 'bf-t-yellow', label: '黑黄' }
  ];
  var state = {};
  for (var dk in DEFAULTS) state[dk] = DEFAULTS[dk];
  try {
    var saved = JSON.parse(localStorage.getItem(KEY) || 'null');
    if (saved && typeof saved === 'object') {
      for (var k in DEFAULTS) if (k in saved) state[k] = saved[k];
    }
  } catch (e) {}
  if (typeof state.rate !== 'number' || state.rate < 0 || state.rate > 2) state.rate = 1;
  if (typeof state.volume !== 'number' || state.volume < 0 || state.volume > 1) state.volume = 1;
  if (typeof state.theme !== 'number' || state.theme < 0 || state.theme >= THEMES.length) state.theme = 0;
  if (typeof state.zoom !== 'number' || state.zoom < 80 || state.zoom > 200) state.zoom = 100;

  var open = false;
  var synth = ('speechSynthesis' in window) ? window.speechSynthesis : null;
  var voice = null;
  var lastHoverEl = null;
  var hoverTimer = null;

  function svg(inner) {
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + inner + '</svg>';
  }

  var ICONS = {
    speech: svg('<path d="M4 9v6h4l5 4V5L8 9H4z"/><path d="M16.5 8.5a5 5 0 0 1 0 7"/><path d="M19 6a8.5 8.5 0 0 1 0 12"/>'),
    volDown: svg('<path d="M4 9v6h4l5 4V5L8 9H4z"/><path d="M16 12h4"/>'),
    volUp: svg('<path d="M4 9v6h4l5 4V5L8 9H4z"/><path d="M16.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 12h4M20.5 10v4"/>'),
    screen: svg('<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/><path d="M7 8h10M7 11h6"/>'),
    help: svg('<circle cx="12" cy="12" r="9"/><path d="M9.6 9.2a2.6 2.6 0 1 1 3.6 2.4c-.8.4-1.2.9-1.2 1.8"/><circle cx="12" cy="17" r="1" fill="currentColor" stroke="none"/>'),
    rate: svg('<circle cx="12" cy="13" r="7.5"/><path d="M12 13l3.5-3.5"/><path d="M9.5 3.5h5"/><path d="M12 3.5V6"/>'),
    mode: svg('<path d="M4 5h6a3 3 0 0 1 3 3v11a2.5 2.5 0 0 0-2-2H4z"/><path d="M20 5h-6a3 3 0 0 0-3 3v11a2.5 2.5 0 0 1 2-2h7z"/>'),
    theme: svg('<path d="M12 3a9 9 0 1 0 0 18c1.4 0 2.2-.9 2.2-2 0-.6-.2-1-.5-1.4-.3-.4-.5-.8-.5-1.3 0-1 .8-1.8 1.8-1.8H17a4 4 0 0 0 4-4c0-4.2-4-7.5-9-7.5z"/><circle cx="7.5" cy="11" r="1.1" fill="currentColor" stroke="none"/><circle cx="10.5" cy="7.5" r="1.1" fill="currentColor" stroke="none"/><circle cx="14.5" cy="7.5" r="1.1" fill="currentColor" stroke="none"/>'),
    zoomIn: svg('<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/><path d="M11 8v6M8 11h6"/>'),
    zoomOut: svg('<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/><path d="M8 11h6"/>'),
    cursor: svg('<path d="M6 3l12 9-5.5.8L15 20l-2.6 1-2.8-6.6L6 17z" fill="currentColor" stroke="currentColor" stroke-width="1.2"/>'),
    cross: svg('<path d="M12 3v18M3 12h18"/><circle cx="12" cy="12" r="3.2"/>'),
    caption: svg('<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M7 14h5M14 14h3M7 11h3M12 11h5"/>'),
    plain: svg('<path d="M6 4h9l4 4v12H6z"/><path d="M9 12h7M9 16h7M9 8h4"/>'),
    fixed: svg('<path d="M9 4h6l-1 6 3 3H7l3-3z"/><path d="M12 13v7"/>'),
    reset: svg('<path d="M4.5 12a7.5 7.5 0 1 0 2.2-5.3"/><path d="M4 4.5V9h4.5"/>'),
    exit: svg('<path d="M10 4H5v16h5"/><path d="M14 8l4 4-4 4M18 12H9"/>')
  };

  function btn(act, icon, label, title) {
    return '<button type="button" class="bf-btn" data-act="' + act + '" title="' + title + '">' + ICONS[icon] + '<span>' + label + '</span></button>';
  }

  var BAR_HTML = '<div id="bfBar" role="toolbar" aria-label="无障碍浏览工具栏">' +
    '<div class="bf-bar-inner">' +
    btn('speech', 'speech', '声音', '开启 / 关闭语音朗读') +
    btn('volDown', 'volDown', '音量-', '降低朗读音量') +
    btn('volUp', 'volUp', '音量+', '提高朗读音量') +
    '<span class="bf-zoom-val bf-vol-val" aria-live="polite">100%</span>' +
    btn('rate', 'rate', '语速·正常', '调节朗读语速（慢 / 正常 / 快）') +
    btn('mode', 'mode', '指读', '切换朗读方式：指读（鼠标指向文字朗读）/ 连读（点击段落连续朗读）') +
    '<i class="bf-sep"></i>' +
    btn('theme', 'theme', '原色', '切换配色主题：原色 / 黑底 / 白底 / 黑黄') +
    btn('zoomIn', 'zoomIn', '放大', '放大页面') +
    btn('zoomOut', 'zoomOut', '缩小', '缩小页面') +
    '<span class="bf-zoom-val" aria-live="polite">100%</span>' +
    '<i class="bf-sep"></i>' +
    btn('cursor', 'cursor', '大鼠标', '开启 / 关闭大鼠标指针') +
    btn('cross', 'cross', '十字线', '开启 / 关闭十字辅助线') +
    btn('caption', 'caption', '大字幕', '开启 / 关闭朗读大字幕') +
    '<i class="bf-sep"></i>' +
    btn('plain', 'plain', '纯文本', '纯文本模式：隐藏图片与装饰，仅保留文字') +
    btn('screen', 'screen', '读屏专用', '读屏专用：突出焦点，显示区域快捷导航（Alt+1~6 跳转区域）') +
    btn('fixed', 'fixed', '固定', '固定 / 取消固定工具栏') +
    btn('help', 'help', '帮助', '查看功能说明与快捷键') +
    btn('reset', 'reset', '重置', '恢复默认设置') +
    btn('exit', 'exit', '退出', '关闭工具栏并恢复默认') +
    '</div></div>' +
    '<div id="bfRegions" aria-label="页面区域快捷导航"><div class="bf-regions-head">区域导航 <span>Alt+数字</span></div><div class="bf-regions-list"></div></div>' +
    '<div id="bfHelp" role="dialog" aria-modal="true" aria-label="无障碍浏览使用帮助"><div class="bf-help-card">' +
    '<div class="bf-help-head"><strong>无障碍浏览使用帮助</strong><button type="button" class="bf-help-close" aria-label="关闭帮助">×</button></div>' +
    '<div class="bf-help-body">' +
    '<h4>语音朗读</h4><p>点击「无障碍浏览」后声音默认开启。<b>声音</b>：开启或关闭语音朗读；<b>音量- / 音量+</b>：调节朗读音量（0%–100%）；<b>语速</b>：慢 / 正常 / 快三档切换；<b>指读</b>：鼠标指向或点击文字即朗读；<b>连读</b>：点击段落从该处开始连续朗读。系统装有中文语音包时使用本地语音（离线可用）；没有本地中文语音时自动改用网站在线语音（需联网）。</p>' +
    '<h4>视觉辅助</h4><p><b>配色主题</b>：原色 / 黑底 / 白底 / 黑黄循环切换；<b>放大 / 缩小</b>：80%–200%；<b>大鼠标</b>：放大鼠标指针；<b>十字线</b>：红线跟随鼠标便于定位；<b>大字幕</b>：屏幕底部大字显示朗读内容；<b>纯文本</b>：隐藏图片装饰，白底黑字阅读。</p>' +
    '<h4>读屏专用与区域导航</h4><p>开启<b>读屏专用</b>后页面焦点更醒目，右侧显示区域导航，可按 <b>Alt+1 ~ Alt+6</b> 依次跳转到：顶部信息栏、网站头部、主导航、焦点图 / 页面横幅、正文内容、页脚。</p>' +
    '<h4>快捷键</h4><p><b>Alt+1~6</b>：跳转页面区域（读屏专用模式下）；<b>Esc</b>：关闭帮助或收起工具栏；<b>Tab / Shift+Tab</b>：在按钮间移动焦点。</p>' +
    '<h4>其他</h4><p><b>固定</b>：工具栏固定在页面顶部或随页面滚动；<b>重置</b>：恢复全部默认设置；<b>退出</b>：关闭工具栏并恢复默认。开启后切换页面会自动保持工具栏与各项设置，只有点击「退出」才会关闭。</p>' +
    '</div></div></div>' +
    '<div id="bfTip" aria-live="polite"></div>' +
    '<div id="bfCrossH" aria-hidden="true"></div>' +
    '<div id="bfCrossV" aria-hidden="true"></div>' +
    '<div id="bfCaption" aria-live="polite"></div>';

  var bar = null;

  function q(act) { return bar ? bar.querySelector('[data-act="' + act + '"]') : null; }

  function save() {
    try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) {}
  }

  function pickVoice() {
    if (!synth) return;
    var vs = [];
    try { vs = synth.getVoices() || []; } catch (e) {}
    if (!vs.length) return;
    var localZh = [], netZh = [];
    for (var i = 0; i < vs.length; i++) {
      var lang = String(vs[i].lang || '').replace('_', '-');
      if (!/^zh/i.test(lang)) continue;
      if (vs[i].localService === true) localZh.push(vs[i]); else netZh.push(vs[i]);
    }
    var pool = localZh.length ? localZh : netZh;
    if (!pool.length) return;
    var best = null;
    for (var j = 0; j < pool.length; j++) {
      var nm = String(pool[j].name || '');
      if (/xiaoxiao|xiaoyi|yunxi|yunyang|huihui|yaoyao|kangkang|natural/i.test(nm)) { best = pool[j]; break; }
      if (/^zh-CN$/i.test(pool[j].lang) && !best) best = pool[j];
    }
    voice = best || pool[0];
  }

  function cleanText(t) {
    t = String(t || '').replace(/\s+/g, ' ').trim();
    if (t.length > 240) t = t.slice(0, 240) + '……';
    return t;
  }

  function setCaption(t) {
    var c = document.getElementById('bfCaption');
    if (!c) return;
    c.textContent = t ? String(t).slice(0, 140) : '';
  }

  var tipTimer = null;
  function setTip(t) {
    var el = document.getElementById('bfTip');
    if (!el) return;
    el.textContent = t || '';
    el.classList.toggle('show', !!t);
    clearTimeout(tipTimer);
    if (t) tipTimer = setTimeout(function () { el.classList.remove('show'); }, 1400);
  }

  var speakTimer = null;
  var keepUtters = [];   // 保持引用，避免 Chrome 回收未读完的 utterance
  var lastSpeakAt = 0;

  function stopSpeak() {
    clearTimeout(speakTimer);
    keepUtters = [];
    stopCloudAudio();
    if (synth) { try { synth.cancel(); } catch (e) {} }
    setCaption('');
  }

  /* ============ 在线语音兜底：浏览器无本地中文语音时走服务端代理 ============ */
  var cloudAudio = null;
  var cloudQueue = [];
  var cloudIdx = 0;
  var lastRequest = null;
  var retriedCloud = false;

  function hasLocalZhVoice() {
    if (!synth) return false;
    var vs = [];
    try { vs = synth.getVoices() || []; } catch (e) {}
    for (var i = 0; i < vs.length; i++) {
      if (vs[i].localService === true && /^zh/i.test(String(vs[i].lang || ''))) return true;
    }
    return false;
  }

  function useLocalSynth() {
    return !!synth && !forceCloud && hasLocalZhVoice();
  }

  function stopCloudAudio() {
    cloudQueue = [];
    cloudIdx = 0;
    if (cloudAudio) {
      var a = cloudAudio;
      cloudAudio = null;
      try { a.onended = a.onerror = a.onplay = null; a.pause(); } catch (e) {}
      try { a.removeAttribute('src'); a.load(); } catch (e) {}
    }
  }

  function playCloudQueue(chunks) {
    stopCloudAudio();
    cloudQueue = chunks.slice();
    cloudIdx = 0;
    playCloudNext();
  }

  function playCloudNext() {
    if (cloudIdx >= cloudQueue.length) { cloudAudio = null; setCaption(''); return; }
    var text = cloudQueue[cloudIdx++];
    var a = new Audio();
    a.preload = 'auto';
    a.src = TTS_URL + '?t=' + encodeURIComponent(text);
    try { a.volume = Math.max(0, Math.min(1, state.volume)); } catch (e) {}
    try { a.playbackRate = RATES[state.rate] || 1; } catch (e) {}
    a.onplay = function () { if (cloudAudio === a) setCaption(text); };
    a.onended = function () { if (cloudAudio === a) playCloudNext(); };
    a.onerror = function () {
      if (cloudAudio !== a) return;
      stopCloudAudio();
      setTip('语音加载失败，请检查网络后重试');
    };
    cloudAudio = a;
    var p = null;
    try { p = a.play(); } catch (e) {}
    if (p && p.catch) {
      p.catch(function () {
        if (cloudAudio === a) setTip('请点击页面任意位置后重试朗读');
      });
    }
  }

  function retryLast() {
    if (!lastRequest) return;
    if (lastRequest.kind === 'read') startReadFrom(lastRequest.target);
    else playCloudQueue(chunkText(lastRequest.text));
  }

  function makeUtter(text) {
    var u = new SpeechSynthesisUtterance(text);
    u.lang = 'zh-CN';
    u.rate = RATES[state.rate] || 1;
    u.volume = Math.max(0, Math.min(1, state.volume));
    u.pitch = 1;
    if (!voice) pickVoice();
    if (voice) u.voice = voice;
    u.onerror = function (ev) {
      var code = ev && ev.error ? ev.error : '';
      if (code === 'canceled' || code === 'interrupted') return;
      if (!retriedCloud) {
        retriedCloud = true;
        forceCloud = true;
        setTip('本地语音不可用，已切换为在线语音');
        retryLast();
        return;
      }
      setTip('语音朗读不可用（' + (code || '未知错误') + '）');
    };
    return u;
  }

  // 按标点切成 ≤110 字的短句，避免 Chrome 长句朗读中途中断
  function chunkText(text) {
    text = cleanText(text);
    if (!text) return [];
    var out = [], buf = '', punct = '。！？；!?;，,、';
    for (var i = 0; i < text.length; i++) {
      var ch = text.charAt(i);
      buf += ch;
      if (buf.length >= 110 || (punct.indexOf(ch) >= 0 && buf.length >= 70)) {
        out.push(buf);
        buf = '';
      }
    }
    if (buf) out.push(buf);
    return out;
  }

  function resetSynth() {
    clearTimeout(speakTimer);
    keepUtters = [];
    if (!synth) return;
    try { synth.cancel(); } catch (e) {}
    try { synth.resume(); } catch (e) {}
  }

  function speakText(text) {
    if (!state.speech) return;
    var chunks = chunkText(text);
    if (!chunks.length) return;
    lastRequest = { kind: 'text', text: text };
    retriedCloud = false;
    // 没有本地中文语音时直接走服务端语音，避免 Google 在线语音在国内无响应
    if (!useLocalSynth()) { playCloudQueue(chunks); return; }
    resetSynth();
    // Chrome 在 cancel() 之后同步调用 speak() 常被丢弃，需稍作延迟
    speakTimer = setTimeout(function () {
      var u = makeUtter(chunks.join(''));
      u.onstart = function () { setCaption(chunks.join('')); };
      keepUtters = [u];
      lastSpeakAt = Date.now();
      try { synth.resume(); } catch (e) {}
      try { synth.speak(u); } catch (e) { setTip('语音朗读启动失败'); }
    }, 80);
  }

  function textBlocks() {
    var sel = 'h1,h2,h3,h4,h5,h6,p,li,td,th,dt,dd,figcaption,blockquote';
    var list = document.querySelectorAll(sel);
    var out = [];
    for (var i = 0; i < list.length; i++) {
      var el = list[i];
      if (el.closest('#bfBar')) continue;
      if (el.offsetParent === null) continue;
      if (!cleanText(el.innerText || '')) continue;
      out.push(el);
    }
    return out;
  }

  function startReadFrom(target) {
    var blocks = textBlocks();
    var idx = -1;
    var el = target && target.closest ? target.closest('h1,h2,h3,h4,h5,h6,p,li,td,th,dt,dd,figcaption,blockquote') : null;
    if (el) {
      for (var i = 0; i < blocks.length; i++) {
        if (blocks[i] === el || blocks[i].contains(el)) { idx = i; break; }
      }
    }
    if (idx < 0) idx = 0;
    var queue = [];
    for (var k = idx; k < blocks.length && queue.length < 60; k++) {
      var t = cleanText(blocks[k].innerText || '');
      if (!t) continue;
      var cs = chunkText(t);
      for (var c = 0; c < cs.length; c++) queue.push(cs[c]);
    }
    if (!queue.length) return;
    lastRequest = { kind: 'read', target: target };
    retriedCloud = false;
    if (!useLocalSynth()) { playCloudQueue(queue); return; }
    resetSynth();
    speakTimer = setTimeout(function () {
      var list = [];
      for (var n = 0; n < queue.length; n++) {
        var u = makeUtter(queue[n]);
        u.onstart = (function (txt) { return function () { setCaption(txt); }; })(queue[n]);
        list.push(u);
      }
      keepUtters = list;
      lastSpeakAt = Date.now();
      try { synth.resume(); } catch (e) {}
      for (var m = 0; m < list.length; m++) {
        try { synth.speak(list[m]); } catch (e) {}
      }
    }, 80);
  }

  function applyZoom() {
    var z = state.zoom === 100 ? '' : (state.zoom / 100);
    var kids = document.body.children;
    for (var i = 0; i < kids.length; i++) {
      var el = kids[i];
      if (el.id && el.id.indexOf('bf') === 0) continue;
      if (/^(SCRIPT|STYLE|LINK|TEMPLATE)$/.test(el.tagName)) continue;
      el.style.zoom = z;
    }
    document.documentElement.classList.toggle('bf-zoomed', state.zoom !== 100);
  }

  /* ============ 读屏专用：页面区域快捷导航 ============ */
  var REGION_DEFS = [
    { name: '顶部信息栏', sel: '.gov-topbar' },
    { name: '网站头部', sel: 'header.site-header, header' },
    { name: '主导航', sel: 'nav.main-nav, #mainNav, nav' },
    { name: '焦点图 / 页面横幅', sel: '.home-hero, .page-banner' },
    { name: '正文内容', sel: 'main, .home-main, .page-main' },
    { name: '页脚', sel: 'footer.site-footer, footer' }
  ];
  var regions = [];

  function buildRegions() {
    regions = [];
    for (var i = 0; i < REGION_DEFS.length; i++) {
      var el = document.querySelector(REGION_DEFS[i].sel);
      if (!el) continue;
      if (regions.length) {
        var dup = false;
        for (var j = 0; j < regions.length; j++) if (regions[j].el === el) dup = true;
        if (dup) continue;
      }
      regions.push({ el: el, name: REGION_DEFS[i].name });
    }
    var list = document.querySelector('#bfRegions .bf-regions-list');
    if (!list) return;
    var html = '';
    for (var n = 0; n < regions.length; n++) {
      html += '<button type="button" class="bf-region-btn" data-region="' + n + '"><i>' + (n + 1) + '</i><span>' + regions[n].name + '</span></button>';
    }
    list.innerHTML = html;
  }

  function jumpRegion(idx) {
    var r = regions[idx];
    if (!r) return;
    var el = r.el;
    if (!el.id) el.id = 'bfRegion' + (idx + 1);
    if (!el.hasAttribute('tabindex')) el.setAttribute('tabindex', '-1');
    try { el.focus({ preventScroll: true }); } catch (e) { try { el.focus(); } catch (e2) {} }
    try { el.scrollIntoView({ behavior: 'smooth', block: 'start' }); } catch (e) { el.scrollIntoView(); }
    el.classList.add('bf-region-flash');
    setTimeout(function () { el.classList.remove('bf-region-flash'); }, 900);
    var msg = '区域 ' + (idx + 1) + '：' + r.name;
    setTip(msg);
    if (state.speech) speakText(r.name);
  }

  function syncUI() {
    if (!bar) return;
    var b = document.body;
    bar.classList.toggle('open', open);
    bar.classList.toggle('unfixed', !state.fixed);
    if (open) document.body.style.setProperty('--bf-bar-h', bar.offsetHeight + 'px');
    b.classList.toggle('bf-open', open);
    b.classList.toggle('bf-fixed', state.fixed && open);

    var toggles = { speech: state.speech, cursor: state.cursor, cross: state.cross, caption: state.caption, plain: state.plain, fixed: state.fixed, screen: state.screen };
    for (var act in toggles) {
      var el = q(act);
      if (!el) continue;
      el.classList.toggle('active', !!toggles[act]);
      el.setAttribute('aria-pressed', toggles[act] ? 'true' : 'false');
    }
    var rateEl = q('rate');
    if (rateEl) {
      rateEl.querySelector('span').textContent = '语速·' + RATE_LABELS[state.rate];
      rateEl.title = '当前语速：' + RATE_LABELS[state.rate] + '，点击切换';
    }
    var modeEl = q('mode');
    if (modeEl) {
      modeEl.querySelector('span').textContent = state.mode === 'hover' ? '指读' : '连读';
      modeEl.title = '当前：' + (state.mode === 'hover' ? '指读（鼠标指向文字朗读）' : '连读（点击段落开始连续朗读）') + '，点击切换';
    }
    var themeEl = q('theme');
    if (themeEl) {
      themeEl.querySelector('span').textContent = THEMES[state.theme].label;
      themeEl.title = '当前配色：' + THEMES[state.theme].label + '，点击切换';
    }
    var zv = bar.querySelector('.bf-zoom-val');
    if (zv) zv.textContent = state.zoom + '%';
    var vv = bar.querySelector('.bf-vol-val');
    if (vv) {
      var pct = Math.round(state.volume * 100);
      vv.textContent = pct + '%';
      vv.title = '当前朗读音量：' + pct + '%';
    }
    var vd = q('volDown'), vu = q('volUp');
    if (vd) vd.classList.toggle('bf-dim', state.volume <= 0.001);
    if (vu) vu.classList.toggle('bf-dim', state.volume >= 0.999);
    state.active = open;
    save();
  }

  function apply() {
    var b = document.body;
    b.classList.toggle('bf-cursor', !!state.cursor);
    b.classList.toggle('bf-cross', !!state.cross);
    b.classList.toggle('bf-caption', !!state.caption);
    b.classList.toggle('bf-plain', !!state.plain);
    b.classList.toggle('bf-screen', !!state.screen);
    if (state.screen) buildRegions();
    for (var i = 1; i < THEMES.length; i++) b.classList.remove(THEMES[i].cls);
    if (THEMES[state.theme].cls) b.classList.add(THEMES[state.theme].cls);
    applyZoom();
    if (cloudAudio) {
      try { cloudAudio.volume = Math.max(0, Math.min(1, state.volume)); } catch (e) {}
      try { cloudAudio.playbackRate = RATES[state.rate] || 1; } catch (e) {}
    }
    if (!state.speech) stopSpeak();
    syncUI();
    save();
  }

  function toggleHelp(show) {
    var hb = document.getElementById('bfHelp');
    if (!hb) return;
    hb.classList.toggle('open', !!show);
    if (show) {
      var c = hb.querySelector('.bf-help-close');
      if (c) { try { c.focus(); } catch (e) {} }
    }
  }

  function resetAll() {
    for (var k in DEFAULTS) state[k] = DEFAULTS[k];
    lastHoverEl = null;
    stopSpeak();
    apply();
  }

  function bind() {
    if (bar) {
      bar.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('.bf-btn') : null;
        if (!b) return;
        var act = b.getAttribute('data-act');
        if (act === 'speech') {
          if (!synth && typeof Audio === 'undefined') { setTip('当前浏览器不支持语音朗读'); return; }
          state.speech = !state.speech;
          if (!state.speech) { stopSpeak(); setTip('语音朗读已关闭'); }
          apply();
          if (state.speech) {
            setTip('语音朗读已开启');
            speakText('语音朗读已开启，鼠标指向或点击文字即可朗读');
          }
        } else if (act === 'volDown') {
          state.volume = Math.max(0, Math.round((state.volume - 0.1) * 10) / 10);
          apply();
          setTip('音量 ' + Math.round(state.volume * 100) + '%');
        } else if (act === 'volUp') {
          state.volume = Math.min(1, Math.round((state.volume + 0.1) * 10) / 10);
          apply();
          setTip('音量 ' + Math.round(state.volume * 100) + '%');
        } else if (act === 'screen') {
          state.screen = !state.screen;
          apply();
          setTip(state.screen ? '读屏专用已开启，按 Alt+1~6 跳转区域' : '读屏专用已关闭');
        } else if (act === 'help') {
          toggleHelp(true);
        } else if (act === 'rate') {
          state.rate = (state.rate + 1) % RATES.length;
          apply();
        } else if (act === 'mode') {
          state.mode = state.mode === 'hover' ? 'read' : 'hover';
          lastHoverEl = null;
          apply();
        } else if (act === 'theme') {
          state.theme = (state.theme + 1) % THEMES.length;
          apply();
        } else if (act === 'zoomIn') {
          state.zoom = Math.min(200, state.zoom + 10);
          apply();
        } else if (act === 'zoomOut') {
          state.zoom = Math.max(80, state.zoom - 10);
          apply();
        } else if (act === 'cursor') {
          state.cursor = !state.cursor; apply();
        } else if (act === 'cross') {
          state.cross = !state.cross; apply();
        } else if (act === 'caption') {
          state.caption = !state.caption;
          if (!state.caption) setCaption('');
          apply();
        } else if (act === 'plain') {
          state.plain = !state.plain; apply();
        } else if (act === 'fixed') {
          state.fixed = !state.fixed; apply();
        } else if (act === 'reset') {
          resetAll();
        } else if (act === 'exit') {
          open = false;
          resetAll();
          syncUI();
        }
      });
    }

    var entry = document.getElementById('bfEntry') || document.getElementById('fontToggle');
    if (entry) {
      entry.addEventListener('click', function (e) {
        e.preventDefault();
        open = !open;
        if (open) {
          bar.classList.add('open');
          syncUI();
          if (state.speech) {
            if (synth || typeof Audio !== 'undefined') speakText('无障碍浏览已开启，鼠标指向或点击文字即可朗读');
            else setTip('当前浏览器不支持语音朗读，可使用放大、配色等辅助功能');
          } else {
            setTip('声音已关闭，点击工具栏「声音」可开启朗读');
          }
        } else {
          stopSpeak();
          syncUI();
        }
      });
    }

    var regPanel = document.getElementById('bfRegions');
    if (regPanel) {
      regPanel.addEventListener('click', function (e) {
        var rb = e.target.closest ? e.target.closest('.bf-region-btn') : null;
        if (!rb) return;
        jumpRegion(parseInt(rb.getAttribute('data-region'), 10) || 0);
      });
    }
    var helpBox = document.getElementById('bfHelp');
    if (helpBox) {
      helpBox.addEventListener('click', function (e) {
        if (e.target === helpBox || (e.target.closest && e.target.closest('.bf-help-close'))) toggleHelp(false);
      });
    }

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        var hb = document.getElementById('bfHelp');
        if (hb && hb.classList.contains('open')) { toggleHelp(false); e.preventDefault(); return; }
        if (open) { open = false; syncUI(); }
        return;
      }
      // 读屏专用：Alt+1~6 跳转区域
      if (state.screen && e.altKey && !e.ctrlKey && !e.metaKey && /^[1-6]$/.test(e.key)) {
        var idx = parseInt(e.key, 10) - 1;
        if (regions.length === 0) buildRegions();
        if (idx < regions.length) {
          e.preventDefault();
          jumpRegion(idx);
        }
      }
    });

    // 指读：鼠标指向文字即朗读
    document.addEventListener('mouseover', function (e) {
      if (!open || !state.speech || state.mode !== 'hover') return;
      if (e.target.closest && e.target.closest('#bfBar, #bfRegions, #bfHelp, #bfTip')) return;
      var el = e.target.closest ? e.target.closest('a,button,h1,h2,h3,h4,h5,h6,p,li,td,th,dt,dd,figcaption,label,span,strong,em') : null;
      if (!el || el === lastHoverEl) return;
      var txt = cleanText(el.innerText || el.getAttribute('aria-label') || '');
      if (!txt) return;
      lastHoverEl = el;
      clearTimeout(hoverTimer);
      hoverTimer = setTimeout(function () { speakText(txt); }, 220);
    });

    // 点击朗读：连读模式点击段落连续朗读；指读模式点击文字块也朗读该块
    document.addEventListener('click', function (e) {
      if (!open || !state.speech) return;
      if (e.target.closest && e.target.closest('#bfBar, #bfRegions, #bfHelp')) return;
      if (state.mode === 'read') {
        if (e.target.closest && e.target.closest('a,button,input,textarea,select')) {
          e.preventDefault();
          e.stopPropagation();
        }
        startReadFrom(e.target);
        return;
      }
      if (e.target.closest && e.target.closest('a,button,input,textarea,select,label')) return;
      var blk = e.target.closest ? e.target.closest('h1,h2,h3,h4,h5,h6,p,li,td,th,dt,dd,figcaption,blockquote') : null;
      if (!blk) return;
      var t = cleanText(blk.innerText || '');
      if (t) speakText(t);
    }, true);

    // 十字线跟随鼠标
    document.addEventListener('mousemove', function (e) {
      if (!state.cross) return;
      var h = document.getElementById('bfCrossH');
      var v = document.getElementById('bfCrossV');
      if (h) h.style.top = e.clientY + 'px';
      if (v) v.style.left = e.clientX + 'px';
    });
  }

  function init() {
    if (document.getElementById('bfBar')) return;
    document.body.insertAdjacentHTML('afterbegin', BAR_HTML);
    bar = document.getElementById('bfBar');
    // 切换页面后保持上次的开启状态（只有点击「退出」或收起工具栏才关闭）
    open = !!state.active;
    if (synth) {
      pickVoice();
      if (synth.addEventListener) synth.addEventListener('voiceschanged', pickVoice);
    }
    bind();
    apply();
    // 字体/样式加载完后重新量一次工具栏高度，避免正文被遮挡
    window.addEventListener('load', function () {
      if (open && bar) document.body.style.setProperty('--bf-bar-h', bar.offsetHeight + 'px');
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
