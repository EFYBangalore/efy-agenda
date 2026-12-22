/* EFY Agenda front end. Reads JSON from <script type="application/json" class="efya-data"> inside each .efya root. */
(function () {
  'use strict';
  var IC = {
    star: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg>',
    search: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>',
    x: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>',
    cal: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>',
    share: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>',
    wa: '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm0 18.2a8.2 8.2 0 01-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1112 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 01-3.3-2.9c-.3-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 00-.7.3 3 3 0 00-.9 2.2 5.2 5.2 0 001.1 2.7 11.9 11.9 0 004.6 4c1.7.7 2.4.8 3.2.7.5-.1 1.5-.6 1.8-1.2.2-.6.2-1.1.1-1.2l-.5-.3z"/></svg>',
    pin: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.1-7-11.5a7 7 0 0114 0C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>',
    li: '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M4.98 3.5a2.5 2.5 0 11-.02 5 2.5 2.5 0 01.02-5zM3 9h4v12H3zM9 9h3.8v1.7h.1c.5-1 1.8-2 3.8-2 4 0 4.8 2.6 4.8 6V21h-4v-5.6c0-1.3 0-3-1.9-3s-2.1 1.4-2.1 2.9V21H9z"/></svg>'
  };
  var TYPE = { keynote: 'Keynote', panel: 'Panel discussion', workshop: 'Workshop', inaugural: 'Inaugural', talk: 'Talk', fireside: 'Fireside chat' };
  var AVC = ['#1f45d6', '#0e7c86', '#7a3fb0', '#c2410c', '#0f766e', '#be185d', '#4d7c0f', '#334155'];

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  // Address for a link in the page. Anything that does not lead to a page becomes "#"; web, mail and phone links are unchanged.
  function href(u) { return /^(javascript|vbscript|data):/i.test(String(u).replace(/[\u0000-\u0020]+/g, '')) ? '#' : esc(u); }
  // A photo that does not load is replaced by the initials avatar.
  function noPhoto(e) {
    var t = e.target; if (t.tagName !== 'IMG' || !t.hasAttribute('data-ph')) return;
    var s = document.createElement('span');
    s.className = 'efya-av'; s.style.background = t.getAttribute('data-bg'); s.setAttribute('aria-hidden', 'true');
    s.textContent = t.getAttribute('data-ph'); t.replaceWith(s);
  }
  function store(k, v) { try { if (v === undefined) return JSON.parse(localStorage.getItem(k) || 'null'); localStorage.setItem(k, JSON.stringify(v)); } catch (e) { return null; } }
  function pad(n) { return (n < 10 ? '0' : '') + n; }

  function Agenda(root) {
    var src = root.querySelector('script.efya-data');
    if (!src) return;
    var D = JSON.parse(src.textContent);
    var E = D.event || {}, O = D.options || {};
    var off = E.utcOffset || '+05:30';
    var halls = {}, tracks = {}, SP = D.speakers || {};
    (D.halls || []).forEach(function (h) { halls[h.id] = h; });
    (D.tracks || []).forEach(function (t) { tracks[t.id] = t; });
    var S = (D.sessions || []).slice().map(function (s) {
      s.t0 = Date.parse(s.date + 'T' + s.start + ':00' + off);
      s.t1 = Date.parse(s.date + 'T' + s.end + ':00' + off);
      return s;
    }).sort(function (a, b) { return a.t0 - b.t0 || String(a.hall).localeCompare(b.hall); });
    var byId = {}; S.forEach(function (s) { byId[s.id] = s; });
    var days = []; S.forEach(function (s) { if (days.indexOf(s.date) < 0) days.push(s.date); });
    var key = 'efya:' + (E.slug || E.name || 'agenda');
    var st = { day: days[0], hall: 'all', q: '', mine: false, stars: store(key + ':stars') || [] };
    var simNow = O.simNow ? Date.parse(O.simNow + off) : null;
    function now() { return simNow || Date.now(); }
    // default to today's day during the event
    var todayIdx = days.indexOf(isoDay(now()));
    if (todayIdx >= 0) st.day = days[todayIdx];

    function isoDay(t) { var d = new Date(t + offMin() * 60000); return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1) + '-' + pad(d.getUTCDate()); }
    function offMin() { var m = off.match(/([+-])(\d\d):(\d\d)/); return m ? (m[1] === '-' ? -1 : 1) * (m[2] * 60 + +m[3]) : 330; }
    function dayLabel(d, long) {
      var dt = new Date(d + 'T12:00:00Z');
      return dt.toLocaleDateString('en-IN', long ? { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'UTC' } : { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' });
    }
    function t12(hm, html) {
      var p = hm.split(':'), h = +p[0], ap = h >= 12 ? 'PM' : 'AM', hh = ((h + 11) % 12) + 1;
      return html ? hh + ':' + p[1] + '<small>' + ap + '</small>' : hh + ':' + p[1] + ' ' + ap;
    }
    var hOrd = (D.halls || []).map(function (h) { return h.id; }), tOrd = (D.tracks || []).map(function (t) { return t.id; });
    function hallsOn(d) { var a = []; S.forEach(function (s) { if (s.date === d && s.hall && a.indexOf(s.hall) < 0) a.push(s.hall); }); return a.sort(function (x, y) { return hOrd.indexOf(x) - hOrd.indexOf(y); }); }
    function tracksOn(d) { var a = []; S.forEach(function (s) { if (s.date === d && s.type !== 'break' && tracks[s.track] && a.indexOf(s.track) < 0) a.push(s.track); }); return a.sort(function (x, y) { return tOrd.indexOf(x) - tOrd.indexOf(y); }).map(function (t) { return tracks[t].name; }); }
    function people(s) { return (s.moderator ? [s.moderator] : []).concat(s.speakers || []).map(function (id) { return SP[id]; }).filter(Boolean); }
    function role(p) { return [p.designation, p.company].filter(Boolean).join(', '); }
    function initials(n) { return String(n).replace(/^(Shri|Smt|Mr|Ms|Mrs|Dr|Prof|Professor)\.?\s+/i, '').split(/[\s.]+/).filter(Boolean).slice(0, 2).map(function (w) { return w[0]; }).join('').toUpperCase(); }
    function av(p) {
      var c = AVC[(p.id || p.name).split('').reduce(function (a, ch) { return a + ch.charCodeAt(0); }, 0) % AVC.length];
      if (!p.photo) return '<span class="efya-av" style="background:' + c + '" aria-hidden="true">' + esc(initials(p.name)) + '</span>';
      return '<img class="efya-av" src="' + esc(p.photo) + '" alt="' + esc(p.name) + '" loading="lazy" data-ph="' + esc(initials(p.name)) + '" data-bg="' + c + '">';
    }
    // A "lane" is a hall on a given day. It is labelled with its track name, unless the hall is flagged to show its own name (e.g. Workshop Hall).
    function lane(hallId, d) {
      var h = halls[hallId] || {};
      if (h.showName) return { name: h.name, color: h.color || '#000' };
      var s = S.filter(function (x) { return x.hall === hallId && x.date === d && x.type !== 'break' && tracks[x.track]; })[0];
      return s ? { name: tracks[s.track].name, color: tracks[s.track].color || h.color || '#000' } : { name: h.name || '', color: h.color || '#000' };
    }
    function sessLabel(s) { var h = halls[s.hall] || {}; return h.showName ? h.name : (tracks[s.track] || h).name || ''; }
    function hallColor(s) { return (tracks[s.track] || {}).color || (halls[s.hall] || {}).color || '#000'; }
    function liveOf(s) { var n = now(); return n >= s.t0 && n < s.t1; }
    function isStar(id) { return st.stars.indexOf(id) >= 0; }
    function shareUrl(s) { return (O.shareBase || location.href.split('#')[0]) + '#s-' + s.id; }

    function hay(s) {
      return [s.title, s.abstract, s.takeaways, (tracks[s.track] || {}).name, (halls[s.hall] || {}).name].concat(people(s).map(function (p) { return p.name + ' ' + role(p); })).join(' ').toLowerCase();
    }

    // ---- shell
    root.insertAdjacentHTML('beforeend',
      (O.hero === false ? '' : '<header class="efya-hero"><div class="efya-hero-in">' + (E.logo ? '<img class="efya-logo" src="' + esc(E.logo) + '" alt="' + esc(E.name) + '">' : '') +
      '<div><h1>' + esc(O.heading || 'Conference schedule') + '</h1>' + (E.tagline ? '<p>' + esc(E.tagline) + '</p>' : '') +
      '<div class="efya-meta"><span><b>' + esc(dayLabel(days[0]) + ' to ' + dayLabel(days[days.length - 1])) + '</b></span><span>' + esc(E.venue || '') + '</span><span>All times IST</span></div></div></div></header>') +
      '<div class="efya-bar"><div class="efya-bar-in"><div class="efya-days" role="tablist" style="--n:' + days.length + '"></div><div class="efya-tools"></div></div></div>' +
      '<main class="efya-main" aria-live="polite"></main>' +
      '<div class="efya-toast" role="status"></div>');
    var $days = root.querySelector('.efya-days'), $tools = root.querySelector('.efya-tools'), $main = root.querySelector('.efya-main');
    var seo = root.querySelector('.efya-seo'); if (seo) seo.remove();

    // image fallback to initials
    root.addEventListener('error', noPhoto, true);

    function renderDays() {
      $days.innerHTML = days.map(function (d, i) {
        var sel = !st.q && !st.mine && !st.person && d === st.day;
        return '<button class="efya-day" role="tab" aria-selected="' + sel + '" data-day="' + d + '"><b>' + esc(dayLabel(d)) + '</b></button>';
      }).join('');
    }
    function renderTools() {
      var hs = hallsOn(st.day), h = '';
      h += '<div class="efya-halls">';
      if (hs.length > 1 && !st.q && !st.mine && !st.person) {
        h += '<label class="efya-tsel"><span>Track</span><select data-hallsel aria-label="Choose a track"><option value="all"' + (st.hall === 'all' ? ' selected' : '') + '>All tracks</option>' +
          hs.map(function (id) { return '<option value="' + esc(id) + '"' + (st.hall === id ? ' selected' : '') + '>' + esc(lane(id, st.day).name) + '</option>'; }).join('') + '</select></label>';
      }
      h += '</div><div class="efya-right"><button class="efya-chip" data-mine aria-pressed="' + st.mine + '">' + IC.star + ' My agenda' + (st.stars.length ? ' (' + st.stars.length + ')' : '') + '</button>';
      h += '<label class="efya-search' + (st.q || st.sopen ? ' open' : '') + '"><input type="search" placeholder="Search speaker, company, topic" aria-label="Search sessions" value="' + esc(st.q) + '"><button type="button" data-sbtn aria-label="' + (st.q ? 'Clear search' : 'Search') + '">' + (st.q ? IC.x : IC.search) + '</button></label></div>';
      var had = document.activeElement && document.activeElement.matches && document.activeElement.matches('.efya-search input');
      $tools.innerHTML = h;
      if (had) { var i = $tools.querySelector('input'); i.focus(); i.setSelectionRange(i.value.length, i.value.length); }
    }

    // grouped: the card sits under a track heading, so it is drawn plain and indented (the heading carries the colour).
    function card(s, showHall, compact, grouped) {
      var rowCls = 'efya-row' + (compact ? ' compact' : '') + (grouped ? ' grouped' : '');
      if (s.type === 'break') return '<div class="' + rowCls + '"><div class="efya-t"><b>' + t12(s.start, 1) + '</b></div><div class="efya-break">' + esc(s.title) + (showHall && s.hall && sessLabel(s) ? ' (' + esc(sessLabel(s)) + ')' : '') + ' · ' + t12(s.start) + ' to ' + t12(s.end) + '</div></div>';
      var ps = people(s), n = now(), live = liveOf(s), past = n >= s.t1;
      var who = '';
      if (ps.length && ps.length <= 2) {
        who = '<div class="efya-who">' + ps.map(function (p) { return '<div class="efya-p">' + av(p) + '<div><b>' + esc(p.name) + (p.id === s.moderator ? '<span class="efya-role">Chair</span>' : '') + '</b><span>' + esc(role(p)) + '</span></div></div>'; }).join('') + '</div>';
      } else if (ps.length) {
        var mod = s.moderator && SP[s.moderator];
        who = '<div class="efya-stack">' + ps.slice(0, 6).map(av).join('') + '</div><div class="efya-names">' + (mod ? '<b>Chair:</b> ' + esc(mod.name) + '<br>' : '') + esc(ps.filter(function (p) { return p !== mod; }).map(function (p) { return p.name; }).join(', ')) + '</div>';
      }
      var room = (halls[s.hall] || {}).name || '', track = sessLabel(s);
      return '<div class="' + rowCls + '"><div class="efya-t"><b>' + t12(s.start, 1) + '</b><span>to ' + t12(s.end).replace(/ [AP]M$/, '') + '</span></div>' +
        '<article class="efya-card' + (grouped ? ' plain' : '') + (live ? ' live' : past && !O.noDim ? ' past' : '') + '" style="--c:' + hallColor(s) + '" id="efya-' + esc(s.id) + '">' +
        '<button class="efya-open" data-open="' + esc(s.id) + '" aria-label="' + esc(s.title) + ', details">' +
        '<div class="efya-tags">' + (compact ? '<span class="efya-tag time">' + t12(s.start) + ' to ' + t12(s.end) + '</span>' : '') + (room ? '<span class="efya-tag room">' + IC.pin + esc(room) + '</span>' : '') + (live ? '<span class="efya-tag live">Live now</span>' : '') + (s.type !== 'talk' ? '<span class="efya-tag type-' + esc(s.type) + '">' + esc(TYPE[s.type] || s.type) + '</span>' : '') +
        (showHall && track && track !== room ? '<span class="efya-tag hall">' + esc(track) + '</span>' : '') + (s.price ? '<span class="efya-tag price">' + esc(s.price) + '</span>' : '') + '</div>' +
        '<h3>' + esc(s.title) + '</h3>' + who + '<span class="efya-details">Details<span aria-hidden="true"> \u203a</span></span></button>' +
        '<button class="efya-star" data-star="' + esc(s.id) + '" aria-pressed="' + isStar(s.id) + '" aria-label="Add to my agenda">' + IC.star + '</button></article></div>';
    }

    function banner() {
      var n = now(), first = S[0], last = S[S.length - 1];
      if (!first) return '';
      if (n < first.t0) {
        var dd = Math.ceil((first.t0 - n) / 864e5);
        return '<div class="efya-banner"><div class="efya-live efya-count"><div><small>Conference starts ' + (dd <= 1 ? 'tomorrow' : 'in ' + dd + ' days') + '</small><b>' + esc(dayLabel(first.date, 1)) + ', ' + t12(first.start) + ' IST · ' + esc(sessLabel(first)) + '</b></div></div></div>';
      }
      if (n > last.t1) return '';
      var talks = S.filter(function (s) { return s.type !== 'break'; });
      var lv = talks.filter(liveOf), nx = [];
      talks.forEach(function (s) { if (s.t0 > n && s.date === isoDay(n)) { if (!nx.length || nx[0].t0 === s.t0) nx.push(s); } });
      if (!lv.length && !nx.length) return '';
      return '<div class="efya-banner">' + lv.map(function (s) { return liveRow(s, 'Live now'); }).join('') + nx.map(function (s) { return liveRow(s, 'Up next at ' + t12(s.start)); }).join('') + '</div>';
    }
    function liveRow(s, lab) {
      return '<button class="efya-live" data-open="' + esc(s.id) + '">' + (lab === 'Live now' ? '<span class="dot"></span>' : IC.cal) + '<div><small>' + esc(lab) + (sessLabel(s) ? ' · ' + esc(sessLabel(s)) : '') + '</small><b>' + esc(s.title) + '</b></div></button>';
    }

    function wide(n) { return window.matchMedia(n > 2 ? '(min-width:1150px)' : '(min-width:960px)').matches; }
    function renderMain() {
      var h = '';
      if (st.person && SP[st.person]) {
        var P = SP[st.person];
        var mineS = S.filter(function (s) { return s.type !== 'break' && ((s.speakers || []).indexOf(st.person) >= 0 || s.moderator === st.person); });
        h += '<div class="efya-person">' + av(P) + '<div><h2>' + esc(P.name) + '</h2>' + (role(P) ? '<div class="efya-prole">' + esc(role(P)) + '</div>' : '') +
          (P.bio ? '<div class="efya-bio">' + esc(P.bio) + '</div><button class="efya-more" data-more hidden>Read more</button>' : '') +
          (P.linkedin ? '<div><a class="efya-btn" style="margin-top:10px" href="' + href(P.linkedin) + '" target="_blank" rel="noopener">' + IC.li + 'LinkedIn</a></div>' : '') + '</div></div>';
        h += '<div class="efya-head">' + (mineS.length ? '<h2>' + (mineS.length === 1 ? '1 session' : mineS.length + ' sessions') + '</h2>' : '') + '<button class="efya-btn" data-allsched>See full schedule</button></div>';
        days.forEach(function (d) {
          var L = mineS.filter(function (s) { return s.date === d; });
          if (L.length) h += '<div class="efya-dayh">' + esc(dayLabel(d, 1)) + '</div><div class="efya-list">' + L.map(function (s) { return card(s, true); }).join('') + '</div>';
        });
        $main.innerHTML = h;
        $main.querySelectorAll('.efya-person .efya-bio').forEach(function (b) { if (b.scrollHeight > b.clientHeight + 4) b.nextElementSibling.hidden = false; });
        return;
      }
      if (st.q || st.mine) {
        var q = st.q.toLowerCase().trim();
        var list = S.filter(function (s) { return s.type !== 'break' && (!st.mine || isStar(s.id)) && (!q || q.split(/\s+/).every(function (w) { return hay(s).indexOf(w) >= 0; })); });
        h += '<div class="efya-head"><h2>' + (st.mine ? 'My agenda' : 'Search results') + '</h2><span>' + list.length + ' session' + (list.length === 1 ? '' : 's') + (q ? ' for “' + esc(st.q) + '”' : '') + '</span></div>';
        if (!list.length) h += '<div class="efya-empty">' + (st.mine ? 'Tap the star on any session to build your own agenda. It is saved on this device.' : 'No sessions match. Try a speaker name, company or topic.') + '</div>';
        days.forEach(function (d) {
          var L = list.filter(function (s) { return s.date === d; });
          if (L.length) h += '<div class="efya-dayh">' + esc(dayLabel(d, 1)) + '</div><div class="efya-list">' + L.map(function (s) { return card(s, true); }).join('') + '</div>';
        });
        $main.innerHTML = h; return;
      }
      var hs = hallsOn(st.day), multi = hs.length > 1;
      if (st.hall !== 'all' && hs.indexOf(st.hall) < 0) st.hall = 'all';
      var dayS = S.filter(function (s) { return s.date === st.day; });
      h += banner();
      if (!st.stars.length && !store(key + ':hint')) h += '<div class="efya-hint" role="note">' + IC.star + '<span>Tap the star on a session to save it to My agenda. Tap a session for the talk details and speaker bio.</span><button type="button" class="efya-hintx" data-hintx aria-label="Dismiss tip">' + IC.x + '</button></div>';
      h += '<div class="efya-head"><h2>' + esc(dayLabel(st.day, 1)) + '</h2></div>';
      // Each track (hall lane) is listed as its own block: all sessions of one track, then the next.
      function laneGroup(id, compact, withShared) {
        var L = dayS.filter(function (s) { return s.hall === id || (withShared && !s.hall); });
        if (!L.some(function (s) { return s.type !== 'break'; })) return '';
        return '<section class="efya-group"><div class="efya-colh" style="--c:' + lane(id, st.day).color + '">' + esc(lane(id, st.day).name) + '</div><div class="efya-list">' + L.map(function (s) { return card(s, false, compact, true); }).join('') + '</div></section>';
      }
      if (multi && st.hall === 'all') {
        var side = hs.filter(function (id) { return (halls[id] || {}).showName; }), main = hs.filter(function (id) { return side.indexOf(id) < 0; });
        if (wide(2) && side.length && main.length) {
          // Desktop: conference tracks stacked one after another on the left; Workshop Hall (showName) in a parallel column on the right.
          h += '<div class="efya-cols n2"><div>' + main.map(function (id) { return laneGroup(id, true, true); }).join('') + '</div><div>' + side.map(function (id) { return laneGroup(id, true, true); }).join('') + '</div></div>';
        } else if (wide(hs.length)) {
          h += '<div class="efya-cols n' + Math.min(hs.length, 3) + '">' + hs.map(function (id) { return '<div>' + laneGroup(id, true, true) + '</div>'; }).join('') + '</div>';
        } else {
          // Phone and narrow screens: one track after another, conference tracks first, Workshop Hall last.
          h += main.concat(side).map(function (id) { return laneGroup(id, false, side.indexOf(id) < 0); }).join('');
        }
      } else {
        var L = dayS.filter(function (s) { return st.hall === 'all' || s.hall === st.hall || !s.hall; });
        h += '<div class="efya-list">' + L.map(function (s) { return card(s, false); }).join('') + '</div>';
      }
      $main.innerHTML = h;
    }
    function render() { renderDays(); renderTools(); renderMain(); }

    // ---- detail sheet
    var scrim, sheet, lastFocus;
    function paras(t) { return String(t || '').split(/\n{2,}/).map(function (p) { return '<p>' + esc(p).replace(/\n/g, '<br>') + '</p>'; }).join(''); }
    function bullets(t) {
      var lines = String(t || '').split(/\n+/).map(function (x) { return x.trim(); }).filter(Boolean);
      var mk = /^[-•*]\s*/;
      if (lines.some(function (x) { return mk.test(x); })) {
        // Mixed text: marked lines become list items, the rest stay paragraphs.
        var h = '', open = false;
        lines.forEach(function (x) {
          if (mk.test(x)) { if (!open) { h += '<ul>'; open = true; } h += '<li>' + esc(x.replace(mk, '')) + '</li>'; }
          else { if (open) { h += '</ul>'; open = false; } h += '<p>' + esc(x) + '</p>'; }
        });
        return h + (open ? '</ul>' : '');
      }
      return lines.length > 1 ? '<ul>' + lines.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>' : paras(t);
    }
    function gcal(s) {
      var f = function (t) { return new Date(t).toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, ''); };
      return 'https://calendar.google.com/calendar/render?action=TEMPLATE&text=' + encodeURIComponent(s.title + ' | ' + E.name) + '&dates=' + f(s.t0) + '/' + f(s.t1) +
        '&details=' + encodeURIComponent(people(s).map(function (p) { return p.name; }).join(', ') + '\n\n' + shareUrl(s)) + '&location=' + encodeURIComponent(((halls[s.hall] || {}).name ? halls[s.hall].name + ', ' : '') + (E.venue || '')) + '&ctz=' + encodeURIComponent(E.tz || 'Asia/Kolkata');
    }
    function ics(s) {
      var f = function (t) { return new Date(t).toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, ''); };
      var x = function (v) { return String(v).replace(/[\\,;]/g, '\\$&').replace(/\n/g, '\\n'); };
      var body = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//EFY//Agenda//EN', 'BEGIN:VEVENT', 'UID:' + s.id + '@' + (location.hostname || 'efy'), 'DTSTAMP:' + f(Date.now()), 'DTSTART:' + f(s.t0), 'DTEND:' + f(s.t1),
        'SUMMARY:' + x(s.title + ' | ' + E.name), 'LOCATION:' + x(((halls[s.hall] || {}).name ? halls[s.hall].name + ', ' : '') + (E.venue || '')), 'DESCRIPTION:' + x(people(s).map(function (p) { return p.name; }).join(', ') + '\n' + shareUrl(s)), 'URL:' + shareUrl(s),
        'BEGIN:VALARM', 'TRIGGER:-PT30M', 'ACTION:DISPLAY', 'DESCRIPTION:Starts in 30 minutes', 'END:VALARM', 'END:VEVENT', 'END:VCALENDAR'].join('\r\n');
      var a = document.createElement('a');
      a.href = URL.createObjectURL(new Blob([body], { type: 'text/calendar' })); a.download = s.id + '.ics';
      document.body.appendChild(a); a.click(); setTimeout(function () { a.remove(); }, 500);
    }
    function shareText(s) {
      var ps = people(s).map(function (p) { return p.name; });
      return s.title + (ps.length ? ' by ' + (ps.length > 3 ? ps.slice(0, 3).join(', ') + ' and others' : ps.join(', ')) : '') + '\n' + dayLabel(s.date) + ', ' + t12(s.start) + ' IST' + (halls[s.hall] ? ' · ' + halls[s.hall].name : '') + '\n' + E.name + '\n';
    }
    function openSheet(id, fromHash) {
      var s = byId[id]; if (!s || s.type === 'break') return;
      track('session_open', { session_id: id });
      lastFocus = document.activeElement;
      if (!scrim) {
        scrim = document.createElement('div'); scrim.className = 'efya-scrim';
        sheet = document.createElement('div'); sheet.className = 'efya-sheet efya'; sheet.setAttribute('role', 'dialog'); sheet.setAttribute('aria-modal', 'true');
        document.body.appendChild(scrim); document.body.appendChild(sheet);
        scrim.addEventListener('click', closeSheet);
        sheet.addEventListener('click', sheetClick);
        sheet.addEventListener('error', noPhoto, true);
      }
      var ps = people(s), live = liveOf(s);
      sheet.setAttribute('aria-label', s.title);
      sheet.innerHTML = '<div class="efya-sh-top"><span class="efya-grab"></span><button class="efya-x" data-close aria-label="Close">' + IC.x + '</button></div>' +
        '<div class="efya-tags">' + (live ? '<span class="efya-tag live">Live now</span>' : '') + '<span class="efya-tag type-' + esc(s.type) + '">' + esc(TYPE[s.type] || 'Talk') + '</span>' + (tracks[s.track] ? '<span class="efya-tag">' + esc(tracks[s.track].name) + '</span>' : '') + '</div>' +
        '<h2>' + esc(s.title) + '</h2>' +
        '<div class="efya-when"><span>' + esc(dayLabel(s.date, 1)) + '</span><span>' + t12(s.start) + ' to ' + t12(s.end) + ' IST</span>' + (halls[s.hall] ? '<span>' + esc(halls[s.hall].name) + '</span>' : '') + '</div>' +
        '<div class="efya-acts">' +
        '<div class="efya-menu"><button class="efya-btn" data-pop="cal" aria-expanded="false">' + IC.cal + 'Add to calendar</button><div class="efya-pop" data-popm="cal"><a href="' + esc(gcal(s)) + '" target="_blank" rel="noopener" data-ga="calendar_google">Google Calendar</a><button data-ics>Apple / Outlook (.ics)</button></div></div>' +
        '<a class="efya-btn wa" href="https://wa.me/?text=' + encodeURIComponent(shareText(s) + shareUrl(s)) + '" target="_blank" rel="noopener" data-ga="share_whatsapp">' + IC.wa + 'WhatsApp</a>' +
        '<div class="efya-menu"><button class="efya-btn" data-pop="sh" aria-expanded="false">' + IC.share + 'Share</button><div class="efya-pop" data-popm="sh">' + (navigator.share ? '<button data-native>Share via…</button>' : '') + '<button data-copy>Copy link</button><a href="https://www.linkedin.com/sharing/share-offsite/?url=' + encodeURIComponent(shareUrl(s)) + '" target="_blank" rel="noopener" data-ga="share_linkedin">LinkedIn</a></div></div>' +
        '<button class="efya-btn" data-star="' + esc(s.id) + '" aria-pressed="' + isStar(s.id) + '">' + IC.star + (isStar(s.id) ? 'In my agenda' : 'Add to my agenda') + '</button>' +
        '</div>' +
        (s.price || s.link ? '<div class="efya-acts">' + (s.price ? '<span class="efya-btn" style="cursor:default">' + esc(s.price) + '</span>' : '') + (s.link ? '<a class="efya-btn pri" href="' + href(s.link) + '" target="_blank" rel="noopener" data-ga="session_link">' + esc(s.linkLabel || 'Book now') + '</a>' : '') + '</div>' : '') +
        (s.note ? '<div class="efya-note">' + esc(s.note) + '</div>' : '') +
        (s.abstract ? '<div class="efya-sec"><h3>About this session</h3>' + paras(s.abstract) + '</div>' : '') +
        (s.takeaways ? '<div class="efya-sec"><h3>Key takeaways</h3>' + bullets(s.takeaways) + '</div>' : '') +
        (ps.length ? '<div class="efya-sec"><h3>' + (ps.length > 1 ? 'Speakers' : 'Speaker') + '</h3>' + ps.map(function (p) {
          return '<div class="efya-spk">' + av(p) + '<div><b>' + esc(p.name) + (p.id === s.moderator ? '<span class="efya-role">Chair</span>' : '') + '</b><div class="role">' + esc(role(p)) + '</div>' +
            (p.bio ? '<div class="efya-bio">' + esc(p.bio) + '</div><button class="efya-more" data-more hidden>Read more</button>' : '') +
            (p.linkedin ? '<div><a class="efya-btn" style="margin-top:8px" href="' + href(p.linkedin) + '" target="_blank" rel="noopener">' + IC.li + 'LinkedIn</a></div>' : '') + '</div></div>';
        }).join('') + '</div>' : '') +
        (E.registerUrl && !s.link ? '<div class="efya-sec"><a class="efya-btn pri" href="' + href(E.registerUrl) + '" target="_blank" rel="noopener" data-ga="register_click">' + esc(E.registerLabel || 'Register now') + '</a></div>' : '');
      sheet.querySelectorAll('.efya-bio').forEach(function (b) { if (b.scrollHeight > b.clientHeight + 4) b.nextElementSibling.hidden = false; });
      sheet.scrollTop = 0;
      requestAnimationFrame(function () { scrim.classList.add('on'); sheet.classList.add('on'); });
      document.documentElement.style.overflow = 'hidden';
      sheet.querySelector('.efya-x').focus();
      if (!fromHash) try { history.replaceState(null, '', '#s-' + id); } catch (e) {}
      sheet._id = id;
    }
    function closeSheet() {
      if (!sheet || !sheet.classList.contains('on')) return;
      scrim.classList.remove('on'); sheet.classList.remove('on');
      document.documentElement.style.overflow = '';
      try { if (/^#s-/.test(location.hash)) history.replaceState(null, '', location.href.split('#')[0]); } catch (e) {}
      if (lastFocus && lastFocus.focus) lastFocus.focus();
    }
    function toast(m) { var t = root.querySelector('.efya-toast'); t.textContent = m; t.classList.add('on'); clearTimeout(t._h); t._h = setTimeout(function () { t.classList.remove('on'); }, 1800); }
    function sheetClick(e) {
      var t = e.target.closest('button,a'); if (!t) return;
      var s = byId[sheet._id];
      if (t.dataset.ga) track(t.dataset.ga, { session_id: s.id });
      if (t.hasAttribute('data-close')) return closeSheet();
      if (t.dataset.pop) { var m = sheet.querySelector('[data-popm="' + t.dataset.pop + '"]'), on = !m.classList.contains('on'); sheet.querySelectorAll('.efya-pop').forEach(function (p) { p.classList.remove('on'); }); m.classList.toggle('on', on); t.setAttribute('aria-expanded', on); return; }
      if (t.hasAttribute('data-ics')) { ics(s); track('calendar_ics', { session_id: s.id }); }
      if (t.hasAttribute('data-copy')) { var u = shareUrl(s); (navigator.clipboard ? navigator.clipboard.writeText(u) : Promise.reject()).then(function () { toast('Link copied'); }, function () { toast(u); }); track('share_copy', { session_id: s.id }); }
      if (t.hasAttribute('data-native')) { navigator.share({ title: s.title, text: shareText(s), url: shareUrl(s) }).catch(function () {}); track('share_native', { session_id: s.id }); }
      if (t.hasAttribute('data-more')) { var b = t.previousElementSibling; b.classList.toggle('full'); t.textContent = b.classList.contains('full') ? 'Show less' : 'Read more'; }
      if (t.dataset.star) { toggleStar(t.dataset.star); t.setAttribute('aria-pressed', isStar(s.id)); t.innerHTML = IC.star + (isStar(s.id) ? 'In my agenda' : 'Add to my agenda'); }
      if (t.closest('.efya-pop') && !t.dataset.pop) t.closest('.efya-pop').classList.remove('on');
    }
    function toggleStar(id) {
      var i = st.stars.indexOf(id);
      if (i >= 0) st.stars.splice(i, 1); else { st.stars.push(id); store(key + ':hint', 1); toast('Added to My agenda'); }
      store(key + ':stars', st.stars); track(i >= 0 ? 'agenda_unstar' : 'agenda_star', { session_id: id });
      render();
    }
    function track(ev, p) { try { if (window.gtag) window.gtag('event', 'efya_' + ev, p || {}); else if (window.dataLayer) window.dataLayer.push(Object.assign({ event: 'efya_' + ev }, p || {})); } catch (e) {} }

    // ---- events
    root.addEventListener('click', function (e) {
      var t = e.target.closest('button,a'); if (!t || !root.contains(t)) return;
      if (t.dataset.ga) track(t.dataset.ga);
      if (t.dataset.day) { clearPerson(); st.day = t.dataset.day; st.q = ''; st.mine = false; st.hall = 'all'; render(); track('day_select', { day: st.day }); var bar = root.querySelector('.efya-bar'); if (bar.getBoundingClientRect().top < 0 || root.getBoundingClientRect().top < 0) bar.scrollIntoView({ block: 'start' }); return; }
      if (t.dataset.hall) { st.hall = t.dataset.hall; render(); return; }
      if (t.hasAttribute('data-mine')) { clearPerson(); st.mine = !st.mine; st.q = ''; render(); return; }
      if (t.hasAttribute('data-hintx')) { store(key + ':hint', 1); var hn = root.querySelector('.efya-hint'); if (hn) hn.remove(); return; }
      if (t.hasAttribute('data-allsched')) { clearPerson(); render(); return; }
      if (t.hasAttribute('data-more') && t.closest('.efya-person')) { var bb = t.previousElementSibling; bb.classList.toggle('full'); t.textContent = bb.classList.contains('full') ? 'Show less' : 'Read more'; return; }
      if (t.hasAttribute('data-sbtn')) { e.preventDefault(); if (st.q) { st.q = ''; st.sopen = false; render(); } else { st.sopen = !st.sopen; t.parentNode.classList.toggle('open', st.sopen); if (st.sopen) t.parentNode.querySelector('input').focus(); } return; }
      if (t.dataset.star) { toggleStar(t.dataset.star); return; }
      if (t.dataset.open) openSheet(t.dataset.open);
    });
    var qt;
    root.addEventListener('change', function (e) {
      if (e.target.matches('[data-hallsel]')) { st.hall = e.target.value; render(); track('track_select', { track: st.hall }); }
    });
    root.addEventListener('input', function (e) {
      if (!e.target.matches('.efya-search input')) return;
      st.q = e.target.value; st.mine = false; st.person = null; clearTimeout(qt);
      qt = setTimeout(function () { render(); if (st.q.length > 2) track('search', { search_term: st.q }); }, 160);
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeSheet(); });
    window.addEventListener('hashchange', fromHash);
    ['(min-width:960px)', '(min-width:1150px)'].forEach(function (q) { var mq = window.matchMedia(q); (mq.addEventListener ? mq.addEventListener('change', renderMain) : mq.addListener(renderMain)); });
    root.addEventListener('focusout', function (e) {
      if (!e.target.matches('.efya-search input') || st.q) return;
      setTimeout(function () { var s = root.querySelector('.efya-search'); if (s && !s.contains(document.activeElement)) { st.sopen = false; s.classList.remove('open'); } }, 150);
    });
    function clearPerson() { if (!st.person) return; st.person = null; try { if (/^#p-/.test(location.hash)) history.replaceState(null, '', location.href.split('#')[0]); } catch (e) {} }
    function fromHash() {
      var pm = location.hash.match(/^#p-(.+)$/);
      if (pm && SP[pm[1]]) { st.person = pm[1]; st.q = ''; st.mine = false; render(); track('speaker_view', { speaker: SP[pm[1]].name }); try { root.scrollIntoView({ block: 'start' }); } catch (e) {} return; }
      var m = location.hash.match(/^#s-(.+)$/);
      if (m && byId[m[1]]) { st.day = byId[m[1]].date; render(); openSheet(m[1], true); }
    }
    // keep sticky bar below a sticky site header if the theme has one
    if (O.stickyOffset) root.style.setProperty('--efya-top', O.stickyOffset + 'px');
    render(); fromHash();
    setInterval(function () { if (!simNow) renderMain(); }, 60000);
    root._efya = { setNow: function (iso) { simNow = iso ? Date.parse(iso + off) : null; var d = days.indexOf(isoDay(now())); if (d >= 0) st.day = days[d]; render(); } };
  }
  function boot() { document.querySelectorAll('.efya:not([data-ready])').forEach(function (r) { r.setAttribute('data-ready', '1'); Agenda(r); }); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
  // Page builders (Elementor editor preview) and AJAX loaders insert the shortcode after load: boot those too.
  if (window.MutationObserver) new MutationObserver(function () { if (document.querySelector('.efya:not([data-ready]) script.efya-data')) boot(); }).observe(document.documentElement, { childList: true, subtree: true });
  if (window.jQuery) window.jQuery(window).on('elementor/frontend/init', function () { try { window.elementorFrontend.hooks.addAction('frontend/element_ready/shortcode.default', boot); } catch (e) {} });
})();
