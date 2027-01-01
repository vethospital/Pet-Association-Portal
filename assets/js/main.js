(function () {
  'use strict';

  // 移动端导航切换
  var navToggle = document.getElementById('navToggle');
  var mainNav = document.getElementById('mainNav');
  if (navToggle && mainNav) {
    navToggle.addEventListener('click', function () {
      mainNav.classList.toggle('open');
    });
    var navItems = mainNav.querySelectorAll('.nav-item.has-sub > a');
    navItems.forEach(function (a) {
      a.addEventListener('click', function (ev) {
        if (window.innerWidth <= 860) {
          ev.preventDefault();
          var item = a.parentElement;
          var wasOpen = item.classList.contains('open');
          mainNav.querySelectorAll('.nav-item.open').forEach(function (i) { i.classList.remove('open'); });
          if (!wasOpen) item.classList.add('open');
        }
      });
    });
  }

  // 首页焦点轮播
  var hero = document.getElementById('heroBanner');
  if (hero && window.HERO_SLIDES && window.HERO_SLIDES.length > 1) {
    var slides = window.HERO_SLIDES;
    var idx = 0;
    var titleEl = document.getElementById('heroTitle');
    var subEl = document.getElementById('heroSubtitle');
    var linkEl = document.getElementById('heroLink');
    var dotsWrap = document.getElementById('heroDots');
    var bgA = document.getElementById('heroBgA');
    var bgB = document.getElementById('heroBgB');
    var bgFront = bgA;
    slides.forEach(function (s) {
      if (s.image) { var im = new Image(); im.src = s.image; }
    });
    function setHeroBg(url) {
      if (!url || !bgA || !bgB) return;
      var next = bgFront === bgA ? bgB : bgA;
      var cur = bgFront;
      if (next.style.backgroundImage.indexOf(url) !== -1) return;
      next.style.backgroundImage = 'url("' + url + '")';
      next.classList.add('active');
      cur.classList.remove('active');
      bgFront = next;
    }
    slides.forEach(function (_, i) {
      var b = document.createElement('button');
      b.type = 'button';
      b.setAttribute('aria-label', '切换到第 ' + (i + 1) + ' 条');
      if (i === 0) b.className = 'active';
      b.addEventListener('click', function () { show(i); });
      dotsWrap.appendChild(b);
    });
    function show(i) {
      idx = i;
      var s = slides[i];
      titleEl.textContent = s.title;
      subEl.textContent = s.subtitle;
      linkEl.setAttribute('href', s.link || '#');
      setHeroBg(s.image);
      Array.prototype.forEach.call(dotsWrap.children, function (d, k) {
        d.className = k === i ? 'active' : '';
      });
    }
    setInterval(function () { show((idx + 1) % slides.length); }, 6500);
  }

  // 卡片标签切换
  document.querySelectorAll('[data-tab-group]').forEach(function (group) {
    var tabs = group.querySelectorAll('[data-tab]');
    var panels = group.querySelectorAll('[data-panel]');
    var more = group.querySelector('.card-more');
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        var target = tab.getAttribute('data-tab');
        tabs.forEach(function (t) { t.classList.toggle('active', t === tab); });
        panels.forEach(function (p) { p.classList.toggle('active', p.getAttribute('data-panel') === target); });
        if (more && tab.getAttribute('data-more')) {
          more.setAttribute('href', tab.getAttribute('data-more'));
        }
      });
    });
  });

  // 无障碍浏览工具栏由 assets/js/accessibility.js 负责

  // 表单必填校验
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var invalid = null;
      form.querySelectorAll('[required]').forEach(function (el) {
        if (!el.value.trim()) {
          if (!invalid) invalid = el;
          el.style.borderColor = '#1F8CEB';
        } else {
          el.style.borderColor = '';
        }
      });
      if (invalid) {
        e.preventDefault();
        invalid.focus();
        alert('请完整填写带 * 的必填项。');
      }
    });
  });

  // 历届理事会：届次标签切换（顶部页签 + 侧栏「历届届次」联动）
  (function () {
    var tabBar = document.querySelector('.history-tabs');
    var panels = document.querySelectorAll('.history-panel[data-history-panel]');
    if (!tabBar || !panels.length) return;
    var tabs = tabBar.querySelectorAll('[data-history-tab]');
    var links = document.querySelectorAll('[data-history-target]');
    function show(id) {
      var found = false;
      Array.prototype.forEach.call(panels, function (p) {
        if (p.getAttribute('data-history-panel') === id) found = true;
      });
      if (!found) return false;
      Array.prototype.forEach.call(panels, function (p) {
        var on = p.getAttribute('data-history-panel') === id;
        p.classList.toggle('active', on);
      });
      Array.prototype.forEach.call(tabs, function (t) {
        var on = t.getAttribute('data-history-tab') === id;
        t.classList.toggle('active', on);
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        if (on && tabBar.scrollWidth > tabBar.clientWidth && t.scrollIntoView) {
          t.scrollIntoView({ block: 'nearest', inline: 'center' });
        }
      });
      return true;
    }
    function go(id) {
      if (!id || !show(id)) return;
      if (window.history && history.replaceState) {
        history.replaceState(null, '', '#' + id);
      } else {
        location.hash = id;
      }
    }
    Array.prototype.forEach.call(tabs, function (t) {
      t.addEventListener('click', function (e) {
        e.preventDefault();
        go(t.getAttribute('data-history-tab'));
      });
    });
    Array.prototype.forEach.call(links, function (l) {
      l.addEventListener('click', function (e) {
        e.preventDefault();
        var id = l.getAttribute('data-history-target');
        go(id);
        if (tabBar.scrollIntoView) tabBar.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    });
    function fromHash() {
      var id = (location.hash || '').replace(/^#/, '');
      if (id) show(id);
    }
    fromHash();
    window.addEventListener('hashchange', fromHash);
  })();

  // 站外链接提醒弹窗：点击指向其他域名的链接时先提示，确认后再跳转
  (function () {
    var mask = null, dialog = null, pending = null, lastFocus = null;
    var timer = null, AUTO_CLOSE_SEC = 10;

    function findLink(el) {
      while (el && el !== document) {
        if (el.nodeType === 1 && el.tagName && el.tagName.toLowerCase() === 'a' && el.hasAttribute('href')) return el;
        el = el.parentNode;
      }
      return null;
    }

    function isMarkedSkip(a) {
      var el = a;
      while (el && el !== document) {
        if (el.nodeType === 1 && el.hasAttribute && el.hasAttribute('data-external-skip')) return true;
        el = el.parentNode;
      }
      return false;
    }

    function parseExternal(a) {
      if (!a || isMarkedSkip(a)) return null;
      if (a.hasAttribute('download')) return null;
      var href = (a.getAttribute('href') || '').trim();
      if (!href || href.charAt(0) === '#') return null;
      if (/^(javascript:|mailto:|tel:|sms:)/i.test(href)) return null;
      var url;
      try { url = new URL(href, location.href); } catch (e) { return null; }
      if (url.protocol !== 'http:' && url.protocol !== 'https:') return null;
      if (url.hostname === location.hostname) return null;
      return url;
    }

    function build() {
      if (mask) return;
      mask = document.createElement('div');
      mask.className = 'ext-link-mask';
      mask.setAttribute('hidden', '');
      mask.innerHTML =
        '<div class="ext-link-dialog" role="alertdialog" aria-modal="true" aria-labelledby="extLinkTitle" aria-describedby="extLinkDesc">' +
          '<button type="button" class="ext-link-close" aria-label="关闭">×</button>' +
          '<div class="ext-link-head"><span class="ext-link-ico" aria-hidden="true">!</span>' +
            '<div class="ext-link-lead"><span id="extLinkTitle">您即将前往外部网站：</span> </div>' +
          '</div>' +
          '<div class="ext-link-body" id="extLinkDesc">' + 
            '<p class="ext-link-target-name"></p>' +
            '<p class="ext-link-host"></p>' + 
            '<p class="ext-link-tip">外部网站与本协会无关，请注意甄别信息真实性，谨防网络诈骗。</p>' +
          '</div>' +
          '<div class="ext-link-actions">' +
            '<span class="ext-link-countdown"><b class="ext-link-sec">' + AUTO_CLOSE_SEC + '</b> 秒后自动关闭</span>' +
            '<button type="button" class="ext-link-btn ext-link-cancel">取消</button>' +
            '<button type="button" class="ext-link-btn ext-link-btn-primary ext-link-go">继续访问</button>' +
          '</div>' +
        '</div>';
      document.body.appendChild(mask);
      dialog = mask.querySelector('.ext-link-dialog');

      mask.addEventListener('click', function (e) { if (e.target === mask) close(); });
      mask.querySelector('.ext-link-close').addEventListener('click', close);
      mask.querySelector('.ext-link-cancel').addEventListener('click', close);
      mask.querySelector('.ext-link-go').addEventListener('click', go);
      document.addEventListener('keydown', onKey, true);
    }

    function onKey(e) {
      if (!mask || mask.hasAttribute('hidden')) return;
      if (e.key === 'Escape' || e.key === 'Esc') {
        e.preventDefault();
        close();
        return;
      }
      if (e.key === 'Tab' && dialog) {
        var btns = dialog.querySelectorAll('button');
        if (!btns.length) return;
        var first = btns[0], last = btns[btns.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    }

    function externalName(a, url) {
      var candidates = [
        (a.textContent || '').replace(/\s+/g, ' ').trim(),
        (a.getAttribute('title') || '').trim()
      ];
      var img = a.querySelector ? a.querySelector('img[alt]') : null;
      if (img) candidates.push((img.getAttribute('alt') || '').trim());
      for (var i = 0; i < candidates.length; i++) {
        var s = candidates[i];
        if (!s) continue;
        if (/^(https?:)?\/\//i.test(s) || s.indexOf(url.hostname) !== -1) continue;
        if (/^(点击这里|点击查看|查看详情|更多|链接|外部链接|网址|官网|点此|进入网站)$/.test(s)) continue;
        return s.length > 60 ? s.slice(0, 57) + '…' : s;
      }
      return url.hostname;
    }

    function stopTimer() {
      if (timer) { clearInterval(timer); timer = null; }
    }

    function startTimer() {
      stopTimer();
      var secEl = mask.querySelector('.ext-link-sec');
      var remain = AUTO_CLOSE_SEC;
      secEl.textContent = String(remain);
      timer = setInterval(function () {
        remain -= 1;
        if (remain <= 0) {
          close();
          return;
        }
        secEl.textContent = String(remain);
      }, 1000);
    }

    function open(a, url) {
      build();
      pending = { link: a, url: url, blank: a.getAttribute('target') === '_blank' };
      lastFocus = document.activeElement; 
      mask.querySelector('.ext-link-target-name').textContent = externalName(a, url);
      mask.querySelector('.ext-link-host').textContent = url.href; 
      mask.removeAttribute('hidden');
      document.documentElement.classList.add('ext-link-open');
      // 默认聚焦「取消」，避免误按回车直接跳转
      mask.querySelector('.ext-link-cancel').focus();
      startTimer();
    }

    function hide() {
      stopTimer();
      if (!mask) return;
      mask.setAttribute('hidden', '');
      document.documentElement.classList.remove('ext-link-open');
    }

    function close() {
      if (!mask || mask.hasAttribute('hidden')) return;
      hide();
      pending = null;
      if (lastFocus && lastFocus.focus) { try { lastFocus.focus(); } catch (e) {} }
    }

    function go() {
      var p = pending;
      if (!p) return;
      hide();
      pending = null;
      if (p.blank) {
        var w = window.open(p.url.href, '_blank', 'noopener,noreferrer');
        if (w) { try { w.opener = null; } catch (e) {} }
      } else {
        window.location.href = p.url.href;
      }
    }

    document.addEventListener('click', function (e) {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      var a = findLink(e.target);
      if (!a) return;
      if (mask && mask.contains(a)) return;
      var url = parseExternal(a);
      if (!url) return;
      e.preventDefault();
      open(a, url);
    }, false);
  })();

  // 返回顶部
  var backTop = document.getElementById('backTop');
  if (backTop) {
    window.addEventListener('scroll', function () {
      backTop.style.display = window.scrollY > 400 ? 'block' : 'none';
    });
    backTop.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }
})();
