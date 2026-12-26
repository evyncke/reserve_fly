/*
   Copyright 2026 Bernard Penders (and ChatGPT) (and partly Eric Vyncke)

   Licensed under the Apache License, Version 2.0 (the "License");
   you may not use this file except in compliance with the License.
   You may obtain a copy of the License at

       http://www.apache.org/licenses/LICENSE-2.0

   Unless required by applicable law or agreed to in writing, software
   distributed under the License is distributed on an "AS IS" BASIS,
   WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
   See the License for the specific language governing permissions and
   limitations under the License.

*/
'use strict';
const PF = (() => {
  const full = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre',
    'Novembre', 'Décembre'
  ];
  const names = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];
  const types = {
    'Périodique': '#2f75b5',
    'Avionique': '#7553ae',
    'Cellule': '#b96b27',
    'Moteur': '#b83e49',
    'Panne': '#c48d20',
    'Autre': '#718196'
  };
  const day = s => Date.parse(s + 'T00:00:00Z') / 86400000;
  const iso = d => new Date(d * 86400000).toISOString().slice(0, 10);
  const md = (y, m) => Date.UTC(y, m, 1) / 86400000;
  const fmt = s => s ? String(s).slice(0, 10).split('-').reverse().join('/') : '—';
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  } [c]));
  const money = n => Number(n).toLocaleString('fr-BE', {
    style: 'currency',
    currency: 'EUR'
  });

  function counter(n, format) {
    if (n === null || n === undefined || !Number.isFinite(n)) return '—';
    const sign = n < 0 ? '−' : '',
      m = Math.abs(Math.round(n));
    if (format === 'decimal10' && m % 6 === 0) return sign + (m / 60).toFixed(1).replace('.', ',') + ' h';
    return sign + Math.floor(m / 60) + ':' + String(m % 60).padStart(2, '0') + ' h' + (format === 'decimal10' ?
      ' (à vérifier)' : '');
  }
  /* Dates locales de réservation : fin exclusive, y compris minuit. */
  function bookingBounds(b) {
    const from = day(b.debut.slice(0, 10)),
      end = day(b.fin.slice(0, 10));
    return [from, end + (/ 00:00(?::00)?$/.test(b.fin) ? 0 : 1)];
  }

  // Merge maintenance bookings covering consecutive (or overlapping) days into one entry.
  function mergeBookings(list) {
    const sorted = list.slice().sort((a, b) => a.debut < b.debut ? -1 : a.debut > b.debut ? 1 : 0),
      out = [];
    sorted.forEach(b => {
      const last = out[out.length - 1];
      if (last && bookingBounds(b)[0] <= bookingBounds(last)[1]) {
        if (bookingBounds(b)[1] > bookingBounds(last)[1]) last.fin = b.fin;
        last.id += ', #' + b.id;
        if (b.commentaire && !(last.commentaire || '').includes(b.commentaire))
          last.commentaire = last.commentaire ? last.commentaire + ' / ' + b.commentaire : b.commentaire;
      } else out.push({
        ...b
      });
    });
    return out;
  }

  function gaps(days, start, end, min = 14) {
    const active = new Set(days.map(r => day(r.jour))),
      out = [];
    let s = null;
    for (let d = start; d <= end; d++) {
      if (d < end && !active.has(d)) {
        if (s === null) s = d;
        continue;
      }
      if (s !== null && d - s >= min) out.push({
        from: iso(s),
        to: iso(d - 1),
        n: d - s
      });
      s = null;
    }
    return out;
  }

  function logMonths(from, to) {
    const d = new Date((day(from) - 1) * 86400000),
      last = new Date((day(to) + 1) * 86400000),
      a = [];
    let x = new Date(Date.UTC(d.getUTCFullYear(), d.getUTCMonth(), 1));
    while (x <= last) {
      a.push(x.toISOString().slice(0, 7));
      x.setUTCMonth(x.getUTCMonth() + 1);
    }
    return a;
  }

  function safeLink(url) {
    try {
      const u = new URL(url);
      return u.protocol === 'https:' ? esc(u.toString()) : '';
    } catch (e) {
      return '';
    }
  }

  function financeTotals(f, ids) {
    const fleet = ids.reduce((s, a) => s + (Number(f.totals[a]) || 0), 0);
    const all = Object.values(f.totals).reduce((s, n) => s + Number(n), 0);
    return {
      fleet,
      other: all - fleet,
      un: Number(f.un),
      total: Number(f.total),
      gap: Number(f.total) - all - Number(f.un)
    };
  }
  /** Same totals as financeTotals() but restricted to the period [start, end[ (days since epoch): accounting date of the invoices and of the unassigned lines. */
  function financeTotalsPeriod(f, ids, start, end) {
    const inPeriod = d => day(d) >= start && day(d) < end;
    let fleet = 0,
      other = 0,
      un = 0;
    f.invoices.filter(i => inPeriod(i.dateComptable || i.date)).forEach(i => {
      if (ids.includes(i.avion)) fleet += Number(i.amount);
      else other += Number(i.amount);
    });
    f.unassigned.filter(l => inPeriod(l.date)).forEach(l => un += Number(l.amount));
    // total = allocated to aircraft + not allocated: nothing left to reconcile within a period
    return {
      fleet,
      other,
      un,
      total: fleet + other + un,
      gap: 0
    };
  }
  if (typeof document === 'undefined') return {
    day,
    iso,
    md,
    counter,
    bookingBounds,
    gaps,
    logMonths,
    financeTotals,
    financeTotalsPeriod
  };
  const $ = id => document.getElementById(id);
  const root = $('pf-root');
  if (!root) return {};
  let data = null,
    finance = null,
    financeLoading = false, // true while the (slow) Odoo request is running: spinner in the charges columns
    view = 'year',
    month = new Date().getMonth(), // current month (0-11): also gives the current quarter in the quarter view
    selected = null,
    plans = [],
    serial = 1,
    requestNo = 0,
    controller = null;
  const Y = () => Number($('pf-year').value),
    today = () => data?.today || iso(Math.floor(Date.now() / 86400000));
  // Columns on the right-hand side of the calendar, in the order of the rendering: the Odoo charges (fuel 600,
  // maintenance 603, divers 610), then the engine time and the cost per engine hour
  const pfColumns = ['Fuel', 'Maintenance', 'Divers', 'Heures moteur', 'Coût/Prix à l’heure'];
  const nowYear = new Date().getFullYear();
  for (let y = Math.min(2024, nowYear - 1); y <= Math.max(2028, nowYear + 2); y++) $('pf-year').add(new Option(
    String(y), String(y)));
  $('pf-year').value = String(nowYear); // current year
  const SPINNER = '<span class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">En cours…</span></span>';
  const state = (t, err = false, busy = false) => {
    $('pf-state').textContent = t;
    if (busy) $('pf-state').insertAdjacentHTML('afterbegin', SPINNER + ' ');
    $('pf-state').classList.toggle('pf-error', err)
  };

  function controls() {
    $('pf-period').hidden = view === 'year';
    $('pf-period').innerHTML = (view === 'quarter' ? [0, 3, 6, 9].map((m, i) => [m, 'Trimestre ' + (i + 1)]) : full
      .map((n, i) => [i, n])).map(([i, n]) => '<option value="' + i + '">' + n + '</option>').join('');
    $('pf-period').value = String(view === 'quarter' ? Math.floor(month / 3) * 3 : month);
    document.querySelectorAll('#pf-root [data-view]').forEach(b => b.classList.toggle('active', b.dataset.view ===
      view));
    $('pf-new').hidden = !data || Y() < Number(today().slice(0, 4));
    $('pf-legend').innerHTML = [
      ['#dc3545', 'Réservation maintenance', '<i class="bi bi-wrench"></i>'],
      ['#8796a6', 'Sans vol'],
      ['#36896e', 'Vol enregistré'],
      ['#8b434a', 'Réservation sans carnet lié'],
      ['#276aa6', 'Facture maintenance', '<i class="bi bi-wrench"></i>'],
      ...(view === 'year' ? [] : [
        ['#ffc107', 'Facture fuel', '<i class="bi bi-fuel-pump"></i>', '#000'],
        ['#ffc107', 'Facture charges diverses', '€', '#000']
      ]),
      ['#7553ae', 'Simulation hachurée']
    ].map(([c, t, symbol, fg]) => '<span><i class="pf-swatch' + (symbol ? ' pf-swatch-symbol' : '') + '" style="background:' + c + (fg ? ';color:' + fg : '') + '">' + (symbol || '') + '</i>' + t + '</span>').join('');
  }
  async function load(mode = 'technical') {
    const y = Y(),
      ticket = ++requestNo;
    if (controller) controller.abort();
    controller = new AbortController();
    try {
      if (mode === 'technical') {
        data = null;
        finance = null;
        selected = null;
        $('pf-grid').replaceChildren();
        $('pf-detail').replaceChildren();
        controls();
      }
      state(mode === 'finance' ? 'Lecture Odoo…' : 'Lecture native Spa-Aviation…', false, true);
      const u = new URL(root.dataset.api, location.href);
      u.searchParams.set('year', y);
      u.searchParams.set('mode', mode);
      const response = await fetch(u, {
        credentials: 'same-origin',
        cache: 'no-store',
        signal: controller.signal
      });
      const result = await response.json();
      if (ticket !== requestNo) return;
      if (!response.ok || result.error) throw new Error(result.error || ('HTTP ' + response.status));
      if (mode === 'technical') {
        data = result;
        financeLoading = !!data.financeAllowed; // the Odoo request follows: spinners until it completes
        controls();
        render();
        show();
        state('Flotte active : ' + data.fleet.length + ' avions · ' + data.bookings.length +
          ' réservations maintenance dans l’exercice.');
        // The Odoo charges follow automatically (slower call, hence a separate request); a newer load cancels it
        if (data.financeAllowed) load('finance');
      } else {
        finance = result;
        financeLoading = false;
        render();
        show();
        state('Odoo : ' + money(result.total) + ' · ' + result.invoices.length + ' ventilations · ' + result
          .ambiguous + ' ambiguïtés.' + (result.warnings.length ? ' ' + result.warnings.join(' ') : ''));
      }
    } catch (e) {
      if (ticket === requestNo && e.name !== 'AbortError') {
        state(e.message || 'Lecture impossible.', true);
        if (financeLoading) {
          financeLoading = false;
          render(); // remove the spinners
        }
      }
    }
  }

  function render() {
    if (!data) return;
    const y = Y(),
      m0 = view === 'year' ? 0 : view === 'quarter' ? Math.floor(month / 3) * 3 : month,
      m1 = view === 'year' ? 12 : view === 'quarter' ? m0 + 3 : m0 + 1;
    const start = md(y, m0),
      end = md(y, m1),
      span = end - start,
      daily = view === 'month',
      pct = d => (d - start) / span * 100;
    const edges = daily ? Array.from({
      length: span + 1
    }, (_, i) => start + i) : Array.from({
      length: m1 - m0 + 1
    }, (_, i) => md(y, m0 + i));
    const cols = edges.slice(1).map((d, i) => pct(d) - pct(edges[i]) + '%').join(' '),
      cells = html => '<div class="pf-cells" style="grid-template-columns:' + cols + '">' + html + '</div>';
    const weekend = d => [0, 6].includes(new Date(d * 86400000).getUTCDay());
    const axis = edges.slice(0, -1).map((d, i) => '<div class="pf-cell"' + (daily && weekend(d) ?
      ' style="background:#dce4ec;color:#24374a"' : '') + '>' + (daily ? ['D', 'L', 'M', 'M', 'J', 'V', 'S'][
      new Date(d * 86400000).getUTCDay()
    ] + ' ' + (i + 1) : names[m0 + i]) + '</div>').join('');
    let html = '<div class="pf-row pf-axis"><div class="pf-reg">Avion / échéance</div>' + cells(axis) +
      pfColumns.map(c => '<div class="pf-num">' + c + '</div>').join('') + '</div>';
    // Odoo charges of one aircraft within the displayed period [start, end[ (accounting date, as in the Odoo query); the whole year uses the Odoo totals
    // src = finance.fuel (accounts 600), finance (accounts 603, maintenance) or finance.misc (accounts 610): same structure
    const charges = (id, src = finance) => view === 'year' ? (src.totals[id] || 0) : src.invoices
      .filter(i => i.avion === id && day(i.dateComptable || i.date) >= start && day(i.dateComptable || i.date) < end)
      .reduce((t, i) => t + Number(i.amount), 0);
    if (!daily) {
      const max = Math.max(1, ...data.flux);
      html += '<div class="pf-row pf-axis"><div class="pf-reg">Heures moteur</div>' + cells(data.flux
        .slice(m0, m1).map(v => '<div class="pf-cell" style="background:rgba(38,128,171,' + (.10 + .4 * v / max) +
          ')">' + counter(v, 'hhmm') + '</div>').join('')) + '<div class="pf-small"></div></div>';
    }
    const complete = Math.min(md(y, 12), day(data.todayUtc)),
      activePlans = plans.filter(p => p.status !== 'Annulé'),
      eventIndex = {};
    let k = 0;
    const add = (a, b, cls, attrs, label, color, icon) => {
      const s = Math.max(start, a),
        t = Math.min(end, b);
      if (t <= s) return '';
      return '<button type="button" class="pf-mark ' + cls + '" ' + attrs + ' style="left:' + pct(s) +
        '%;width:' + (pct(t) - pct(s)) + '%;' + (color ? 'background-color:' + color : '') + '">' + (icon || '') + esc(label) +
        '</button>';
    };
    // The Odoo charges columns: [label year/quarter/month, source of the figures]
    const empty = {
        totals: {},
        invoices: [],
        unassigned: [],
        un: 0,
        total: 0
      },
      sources = [finance && finance.fuel || empty, finance, finance && finance.misc || empty];
    // Engine time (minutes, as in the 'Flux' row) of one aircraft within the displayed period [start, end[, as hh:mm
    const hhmm = m => String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');
    const engineMinutes = id => data.days.filter(r => r.avion === id && day(r.jour) >= start && day(r.jour) < end)
      .reduce((t, r) => t + Number(r.minutes || 0), 0);
    // Cost per engine hour = all the charges (fuel + maintenance + divers) / engine hours, 2 decimals; '—' without engine time
    const hourly = (total, minutes) => minutes > 0 ? Math.round(total / (minutes / 60) * 100) / 100 : null,
      perHour = (total, minutes) => hourly(total, minutes) === null ? '—' : money(hourly(total, minutes));
    for (const f of data.fleet) {
      const currentDays = data.days.filter(r => r.avion === f.id),
        native = mergeBookings(data.bookings.filter(b => b.avion === f.id));
      let marks = edges.slice(1, -1).map(d => '<i class="pf-tick" style="left:' + pct(d) + '%"></i>').join('');
      if (daily) marks += edges.slice(0, -1).filter(weekend).map(d => '<i class="pf-band" style="left:' + pct(d) +
        '%;width:' + 100 / span + '%"></i>').join('');
      if (day(data.todayUtc) + 1 < end) {
        const cut = Math.max(start, day(data.todayUtc) + 1);
        marks += '<i class="pf-band pf-outside" style="left:' + pct(cut) + '%;width:' + (100 - pct(cut)) +
        '%"></i>';
      }
      currentDays.forEach(r => {
        const d = day(r.jour);
        if (d >= start && d < end) marks += '<i class="pf-fly" style="left:' + pct(d) + '%;width:' + 100 /
          span + '%"></i>';
      });
      if ($('pf-gaps').checked && complete > md(y, 0)) gaps(currentDays, md(y, 0), complete).forEach(g => {
        const id = ++k;
        eventIndex[id] = {
          kind: 'gap',
          avion: f.id,
          ...g
        };
        marks += add(day(g.from), day(g.to) + 1, 'pf-gap', 'data-event="' + id + '" title="' + esc('Sans vol ' +
          g.n + ' jours') + '"', g.n + ' j');
      });
      native.forEach(b => {
        const id = ++k;
        eventIndex[id] = {
          kind: 'native',
          avion: f.id,
          booking: b
        };
        const [s, t] = bookingBounds(b);
        marks += add(s, t, 'pf-native', 'data-event="' + id + '" title="' + esc(b.commentaire ||
          'Maintenance') + '"', t - s > 1 ? ' ' + (t - s) + ' j' : '', '', '<i class="bi bi-wrench"></i>');
      });
      activePlans.filter(p => p.avion === f.id).forEach(p => {
        const id = ++k;
        eventIndex[id] = {
          kind: 'plan',
          avion: f.id,
          plan: p
        };
        marks += add(day(p.from), day(p.to) + 1, 'pf-draft', 'data-event="' + id + '" title="' + esc(p.title) +
          '"', p.type, types[p.type]);
      });
      data.missing.filter(m => m.avion === f.id && day(m.jour) >= start && day(m.jour) < end).forEach(m => {
        const id = ++k;
        eventIndex[id] = {
          kind: 'missing',
          avion: f.id,
          ...m
        };
        marks += '<button type="button" class="pf-mark pf-missing" data-event="' + id + '" title="' + esc(m
          .nombre + ' réservation(s) sans carnet lié') + '" style="left:' + Math.max(.5, Math.min(99.5, pct(
          day(m.jour) + .5))) + '%"></button>';
      });
      if (finance) {
        // Invoice markers of one aircraft, grouped by invoice date and merged when too close; 'cls' = marker style
        const invoiceMarks = (list, cls, symbol = '€') => { // symbol: shown for a single invoice (a count for several)
          const groups = {};
          list.filter(i => i.avion === f.id && day(i.date) >= start && day(i.date) < end).forEach(i => (
            groups[i.date] ??= []).push(i));
          const clustered = [];
          Object.keys(groups).sort().forEach(date => {
            const last = clustered.at(-1),
              d = day(date);
            if (last && (d - last.day) / span * 100 < 1.6) last.rows.push(...groups[date]);
            else clustered.push({
              day: d,
              rows: groups[date]
            });
          });
          clustered.forEach(g => {
            const id = ++k;
            eventIndex[id] = {
              kind: 'invoice',
              avion: f.id,
              rows: g.rows
            };
            marks += '<button type="button" class="pf-mark ' + cls + '" data-event="' + id +
              '" title="Factures Odoo : ' + g.rows.length + '" style="left:' + Math.max(.7, Math.min(99.3, pct(g
                .day + .5))) + '%">' + (g.rows.length > 1 ? g.rows.length : symbol) + '</button>';
          });
        };
        invoiceMarks(finance.invoices, 'pf-invoice', '<i class="bi bi-wrench"></i>'); // maintenance (603): blue, wrench icon
        // Fuel (600) and charges diverses (610): yellow, only in the quarter and month views (too many for a year)
        if (view !== 'year') {
          const tag = (list, cat) => (list || []).map(i => ({
            ...i,
            cat
          }));
          // Fuel: a fuel pump icon
          invoiceMarks(tag(finance.fuel?.invoices, 'Fuel'), 'pf-invoice pf-invoice-other',
            '<i class="bi bi-fuel-pump"></i>');
          // Charges diverses: € sign, shifted further right so that it does not hide a fuel invoice of the same day
          invoiceMarks(tag(finance.misc?.invoices, 'Charges diverses'), 'pf-invoice pf-invoice-other pf-invoice-misc');
        }
      }
      // Cost per engine hour (charges / engine time) vs rental price per hour: warning background if the price is lower
      const totalCharges = finance ? sources.reduce((t, src) => t + charges(f.id, src), 0) : 0,
        cost = finance ? hourly(totalCharges, engineMinutes(f.id)) : null,
        price = f.pricePerHour;
      const risk = f.remaining === null ? '' : f.remaining <= 300 ? 'pf-bad' : f.remaining <= 600 ? 'pf-watch' : '';
      html +=
        '<div class="pf-row"><div class="pf-reg"><button type="button" class="btn btn-link p-0" data-aircraft="' +
        esc(f.id) + '">' + esc(f.id) + '</button><div class="pf-small">' + esc(f.type || 'Échéance inconnue') +
        ' · ' + counter(f.limit, f.format) + '</div><div class="pf-small ' + risk + '">' + counter(f.remaining, f
          .format) + ' rest.</div></div><div class="pf-track">' + marks + '</div>' + sources.map(src => '<div class="pf-num">' + (finance ? money(charges(f.id, src)) : financeLoading ?
          SPINNER : '—') + '</div>').join('') + '<div class="pf-num">' + hhmm(engineMinutes(f.id)) + '</div><div class="pf-num' + (cost !== null && price && price < cost ? ' bg-warning text-dark rounded' : '') + '">' + (finance ?
          perHour(totalCharges, engineMinutes(f.id)) : financeLoading ? SPINNER : '—') + '/<br>' + (f.pricePerHour ? money(f.pricePerHour) : '—') + '</div></div>'; // cost / rental price
    }
    const relevantPlans = activePlans.filter(p => data.fleet.some(f => f.id === p.avion));
    if (end > day(today())) {
      const min = edges.slice(0, -1).map((d, i) => {
        let n = null;
        for (let x = Math.max(d, day(today())); x < edges[i + 1]; x++) {
          const blocked = new Set(data.bookings.filter(b => {
            const [s, t] = bookingBounds(b);
            return x >= s && x < t;
          }).map(b => b.avion));
          relevantPlans.filter(p => x >= day(p.from) && x <= day(p.to)).forEach(p => blocked.add(p.avion));
          const free = data.fleet.length - blocked.size;
          n = n === null ? free : Math.min(n, free);
        }
        return n;
      });
      html += '<div class="pf-row pf-axis"><div class="pf-reg">Non bloqués min.</div>' + cells(min.map(n =>
          '<div class="pf-cell">' + (n === null ? '—' : n + '/' + data.fleet.length) + '</div>').join('')) +
        '<div class="pf-small">théorique</div></div>';
    }
    const fleetIds = data.fleet.map(f => f.id),
      scope = view === 'year' ? 'exercice complet' : view === 'quarter' ? 'trimestre affiché' : 'mois affiché',
      engineFleet = fleetIds.reduce((t, id) => t + engineMinutes(id), 0),
      engineTotal = hhmm(engineFleet);
    const summary = (n, desc, cells) => '<div class="pf-row pf-axis pf-summary"><div class="pf-reg">' + n +
      '</div><div class="pf-small">' + desc + '</div>' + cells + '</div>';
    if (finance) {
      const calc = src => view === 'year' ? financeTotals(src, fleetIds) : financeTotalsPeriod(src, fleetIds, start, end);
      const t = sources.map(calc); // one set of totals per column: fuel (600), maintenance (603), charges diverses (610)
      const row = (n, desc, key, extra = '') => summary(n, desc, t.map(x => '<div class="pf-num">' + money(x[key]) +
        '</div>').join('') + extra);
      html += row('Total flotte', 'Charges 600 (fuel), 603 (maintenance) et 610 (divers), ' + scope, 'fleet',
        '<div class="pf-num">' + engineTotal + '</div><div class="pf-num">' + perHour(t.reduce((n, x) => n + x.fleet, 0),
          engineFleet) + '</div>');
      if (t.some(x => Math.abs(x.other) > .005)) html += row('Autres avions', 'Imputations hors flotte affichée, ' +
        scope, 'other');
      html += row('Non attribué', 'Charges non ventilées vers les comptes analytiques avions, ' + scope, 'un') +
        row('TOTAL 600 / 603 / 610', 'Solde comptable société configurée, ' + scope, 'total');
      if (t.some(x => Math.abs(x.gap) > .005)) html += row('Écart', 'À rapprocher', 'gap');
    } else {
      // No Odoo figures (not allowed or not loaded yet): the fleet engine time is still shown
      html += summary('Total flotte', 'Heures moteur, ' + scope, '<div class="pf-num"></div>'.repeat(3) +
        '<div class="pf-num">' + engineTotal + '</div>');
    }
    const budget = relevantPlans.filter(p => p.from.startsWith(String(y))).reduce((s, p) => s + Number(p.budget ||
      0), 0);
    if (relevantPlans.some(p => p.from.startsWith(String(y)))) html +=
      '<div class="pf-row pf-axis pf-summary"><div class="pf-reg">Budget simulé</div><div class="pf-small">Interventions simulées, année de début</div><div class="pf-num"></div><div class="pf-num">' +
      money(budget) + '</div></div>';
    $('pf-grid').innerHTML = html;
    $('pf-grid').querySelectorAll('[data-event]').forEach(b => b.onclick = () => {
      selected = eventIndex[b.dataset.event];
      show(true);
    });
    $('pf-grid').querySelectorAll('[data-aircraft]').forEach(b => b.onclick = () => {
      selected = {
        kind: 'aircraft',
        avion: b.dataset.aircraft
      };
      show(true);
    });
    const invalid = data.days.reduce((s, r) => s + Number(r.invalides || 0), 0);
    $('pf-note').textContent =
      'Réservations maintenance = plages enregistrées, pas preuve de réalisation ni remise en service. Échéances actuelles, non historiques.' +
      (invalid ? ' ' + invalid + ' index de vol incohérent(s) exclu(s) des flux.' : '') + (finance ?
        ' Odoo : le compte 603 correspond à la maintenance, le compte 600 au carburant (colonne « Fuel ») et les comptes 610 hors 610100, 610101 et 610102 aux « Charges diverses »' +
        (finance.misc?.accounts?.length ? ' (' + finance.misc.accounts.map(a => a.replace(/^\d+\s*/, '').replace(/^RAPCS\s*[-–:·]?\s*/i, '')).sort().join(', ') + ')' : '') +
        ' ; factures datées de leur émission.' : '');
  }

  function originalLinks(avion, from, to) {
    return '<div class="pf-links">' + logMonths(from, to).map(m =>
      '<a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener noreferrer" href="mobile_planelog.php?plane=' +
      encodeURIComponent(avion) + '&amp;since=' + encodeURIComponent(m + '-01') + '">Carnet ' + esc(full[Number(m
        .slice(5, 7)) - 1]) + ' ' + m.slice(0, 4) + '</a>').join('') + '</div>';
  }

  function bill(i) {
    const url = safeLink(i.url);
    return '<div class="pf-line"><strong>' + (i.cat ? '<span class="badge text-bg-warning">' + esc(i.cat) + '</span> ' : '') + esc(i.document) + ' · ' + esc(i.supplier) + ' · ' + money(i.amount) +
      '</strong><div class="pf-small">Réf. ' + esc(i.ref) + ' · ' + fmt(i.date) + ' · comptabilisée ' + fmt(i
        .dateComptable) + '</div><ul>' + i.lines.map(l => '<li>' + esc(l.name) + ' — ' + money(l.amount) + '</li>')
      .join('') + '</ul><div class="pf-links">' + (url ? '<a target="_blank" rel="noopener noreferrer" href="' +
        url + '">Ouvrir Odoo</a>' : '') + (i.pdfs || []).filter(p => safeLink(p.url)).map(p =>
        '<a target="_blank" rel="noopener noreferrer" href="' + safeLink(p.url) + '">PDF : ' + esc(p.name) + '</a>')
      .join('') + '</div></div>';
  }

  function aircraftDetail(f) {
    return '<h3>' + esc(f.id) + ' · Prochaine maintenance</h3><p>Type : ' + esc(f.type || 'Non renseigné') +
      ' · compteur ' + esc(f.counter) + '</p><p>Dernier index carnet : <strong>' + counter(f.current, f.format) +
      '</strong> (' + esc(f.counterDate || 'non renseigné') + ' UTC)<br>Index fiche avion : ' + counter(f
        .configured, f.format) + '<br>Échéance : <strong>' + counter(f.limit, f.format) +
      '</strong><br>Potentiel sur dernier index carnet : <strong>' + counter(f.remaining, f.format) +
      '</strong></p><p class="pf-small">Source : tableau des échéances et dernier carnet lié à une réservation. Les écarts d’index doivent être contrôlés avant décision technique.</p><div class="pf-links"><a target="_blank" rel="noopener noreferrer" href="mobile_plane_planning.php">Échéances natives</a><a target="_blank" rel="noopener noreferrer" href="mobile_plane.php?plane=' +
      encodeURIComponent(f.id) + '">Fiche avion</a></div>';
  }

  function show(scroll = false) {
    if (!data) return;
    const el = $('pf-detail');
    if (!selected) {
      el.innerHTML =
        '<h3>Consultation des documents</h3><p>Cliquez sur une plage maintenance, un repère de facture ou l’immatriculation pour ouvrir ses sources. Les simulations restent dans cet onglet : elles ne créent aucune réservation.</p>' +
        plans.filter(p => p.from.slice(0, 4) === String(Y()) || p.to.slice(0, 4) === String(Y())).map(p =>
          '<div class="pf-line"><button type="button" class="btn btn-sm btn-outline-primary" data-edit-plan="' + p
          .id + '">' + esc(p.avion + ' · ' + p.title) + '</button> ' + fmt(p.from) + ' – ' + fmt(p.to) + '</div>')
        .join('') + (finance && finance.unassigned.length ? '<h4>Charges à vérifier</h4>' + finance.unassigned.map(
          l => '<div class="pf-line">' + esc(l.ref) + ' · ' + esc(l.name) + ' · ' + money(l.amount) + ' ' + (
            safeLink(l.url) ? '<a target="_blank" rel="noopener noreferrer" href="' + safeLink(l.url) +
            '">Odoo</a>' : '') + '</div>').join('') : '');
    } else if (selected.kind === 'aircraft') {
      el.innerHTML = aircraftDetail(data.fleet.find(f => f.id === selected.avion));
    } else if (selected.kind === 'invoice') {
      el.innerHTML = '<h3>' + esc(selected.avion) + ' · Factures Odoo</h3>' + selected.rows.map(bill).join('');
    } else if (selected.kind === 'plan') {
      form(selected.plan);
      return;
    } else if (selected.kind === 'missing') {
      el.innerHTML = '<h3>' + esc(selected.avion) + ' · Réservation échue sans carnet lié</h3><p>' + fmt(selected
          .jour) + ' · ' + selected.nombre + ' réservation(s). Ceci ne prouve pas qu’un vol a eu lieu.</p>' +
        originalLinks(selected.avion, selected.jour, selected.jour);
    } else {
      const b = selected.booking,
        from = b ? b.debut.slice(0, 10) : selected.from,
        to = b ? iso(bookingBounds(b)[1] - 1) : selected.to;
      el.innerHTML = '<h3>' + esc(selected.avion) + ' · ' + (b ? 'Réservation maintenance #' + esc(b.id) :
          'Absence de vol enregistré') + '</h3><p>' + esc(b ? b.debut : fmt(from)) + ' – ' + esc(b ? b.fin : fmt(
          to)) + (b ? ' (heure locale)' : ' (UTC)') + '</p>' +
        (b ? '<p>' + esc(b.commentaire || 'Aucun commentaire') +
          '</p><a target="_blank" rel="noopener noreferrer" href="mobile_resa_by_plane.php?date=' +
          encodeURIComponent(from) + '">Planning natif de cette journée</a>' :
          '<p>Motif inconnu : pas une preuve d’immobilisation.</p>') +
        '<h4>Carnets originaux Spa-Aviation</h4>' + originalLinks(selected.avion, from, to) +
        (finance ?
          '<h4>Factures candidates</h4><p class="pf-small">Même avion, date de facture du début à 45 jours après la fin ; rapprochement indicatif, aucune affectation automatique.</p>' +
          (finance.invoices.filter(i => i.avion === selected.avion && day(i.date) >= day(from) && day(i.date) <=
            day(to) + 45).map(bill).join('') || '<p>Aucune candidate dans l’exercice chargé.</p>') :
          '<p class="pf-small">Odoo non chargé ou non autorisé.</p>');
    }
    el.querySelectorAll('[data-edit-plan]').forEach(b => b.onclick = () => {
      selected = {
        kind: 'plan',
        plan: plans.find(p => p.id === Number(b.dataset.editPlan))
      };
      show(true);
    });
    if (scroll) el.scrollIntoView({
      block: 'nearest'
    });
  }

  function form(p = {}) {
    const defaultStart = Y() === Number(today().slice(0, 4)) ? today() : Y() + '-01-01';
    const option = (xs, v) => xs.map(x => '<option ' + (x === v ? 'selected' : '') + '>' + esc(x) + '</option>')
      .join('');
    $('pf-detail').innerHTML =
      '<h3>Simulation locale — aucune réservation créée</h3><form id="pf-form" class="pf-form">' +
      '<label>Avion<select class="form-select" name="avion">' + option(data.fleet.map(f => f.id), p.avion) +
      '</select></label><label>Type<select class="form-select" name="type">' + option(Object.keys(types), p.type) +
      '</select></label>' +
      '<label>Intitulé<input class="form-control" name="title" maxlength="160" required value="' + esc(p.title ||
        '') + '"></label><label>Début<input class="form-control" type="date" name="from" min="' + today() +
      '" required value="' + esc(p.from || defaultStart) +
      '"></label><label>Fin inclusive<input class="form-control" type="date" name="to" min="' + today() +
      '" required value="' + esc(p.to || iso(day(defaultStart) + 6)) +
      '"></label><label>Budget indicatif (€)<input class="form-control" name="budget" type="number" step=".01" min="0" max="10000000" value="' +
      esc(p.budget ?? '') +
      '"></label><div class="pf-wide pf-links"><button class="btn btn-primary" type="submit">Simuler</button><button type="button" id="pf-cancel" class="btn btn-outline-secondary">Retour</button>' +
      (p.id ? '<button type="button" id="pf-delete" class="btn btn-outline-danger">Retirer la simulation</button>' :
        '') + '</div><p id="pf-form-error" class="pf-wide pf-error"></p></form>';
    $('pf-cancel').onclick = () => {
      selected = null;
      show()
    };
    if (p.id) $('pf-delete').onclick = () => {
      plans = plans.filter(x => x.id !== p.id);
      selected = null;
      render();
      show()
    };
    $('pf-form').onsubmit = e => {
      e.preventDefault();
      const o = Object.fromEntries(new FormData(e.target));
      if (o.to < o.from || o.from < today()) {
        $('pf-form-error').textContent = 'Dates invalides.';
        return;
      }
      o.id = p.id || serial++;
      o.budget = o.budget === '' ? null : Number(o.budget);
      o.status = 'Brouillon';
      plans = plans.filter(x => x.id !== o.id).concat([o]);
      selected = null;
      render();
      show();
      state('Simulation locale : aucune réservation réelle créée.');
    };
  }
  $('pf-year').onchange = () => load();
  $('pf-refresh').onclick = () => load();
  $('pf-print').onclick = () => window.print();
  $('pf-new').onclick = () => form();
  document.querySelectorAll('#pf-root [data-view]').forEach(b => b.onclick = () => {
    view = b.dataset.view;
    controls();
    render();
  });
  $('pf-period').onchange = () => {
    month = +$('pf-period').value;
    render()
  };
  $('pf-gaps').onchange = render;
  controls();
  load();
  return {
    day,
    iso,
    md,
    counter,
    bookingBounds,
    gaps,
    logMonths,
    financeTotals,
    financeTotalsPeriod
  };
})();
if (typeof module !== 'undefined' && module.exports) module.exports = PF;
