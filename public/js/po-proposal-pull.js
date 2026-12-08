/* Tarik daftar barang dari tabel proposal ke grid barang PO. */
(function () {
  'use strict';

  var refSelect = document.getElementById('ref_document_id');
  var btnPull = document.getElementById('btn-pull-proposal');
  var statusBox = document.getElementById('po-pull-status');
  var itemsWrap = document.getElementById('items');
  var mapDlg = document.getElementById('po-map-dialog');
  var modeDlg = document.getElementById('po-mode-dialog');
  if (!refSelect || !itemsWrap || !mapDlg || !modeDlg) return;

  var PREVIEW_LIMIT = 10;
  var SUMMARY_NAME_RE = /^(total|subtotal|sub total|grand total|ppn|diskon|discount|total biaya)$/i;
  var FIELD_OPTIONS = [
    { value: '', label: 'Abaikan' },
    { value: 'name', label: 'Nama' },
    { value: 'spec', label: 'Spec' },
    { value: 'brand', label: 'Merk' },
    { value: 'qty', label: 'Qty' },
    { value: 'unit', label: 'Satuan' },
    { value: 'price', label: 'Harga' }
  ];

  var mapTableSelectWrap = document.getElementById('po-map-table-wrap');
  var mapTableSelect = document.getElementById('po-map-table');
  var mapInfoEl = document.getElementById('po-map-info');
  var mapWarnEl = document.getElementById('po-map-warn');
  var mapPreviewWrap = document.getElementById('po-map-preview-wrap');
  var mapModeWrap = document.getElementById('po-map-mode-wrap');
  var mapApplyBtn = document.getElementById('po-map-apply');

  var modeMsgEl = document.getElementById('po-mode-msg');
  var modeReplaceBtn = document.getElementById('po-mode-replace');
  var modeAppendBtn = document.getElementById('po-mode-append');

  var state = {
    refNumber: '',
    tables: [],
    activeTableIdx: 0,
    mapping: [],
    checkedRows: [],
    previewEdits: {},
    isManual: false
  };
  var pendingApplyPayload = null;

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function normHeader(s) {
    return String(s == null ? '' : s)
      .toLowerCase()
      .replace(/\./g, '')
      .replace(/\s+/g, ' ')
      .trim();
  }

  /** Parse angka format 1.234.567,50 / 1,234,567.50 / 1234567 / Rp ... */
  function parseFlexNumber(raw) {
    var v = String(raw == null ? '' : raw).trim();
    if (v === '') return { ok: true, empty: true, value: 0 };
    var s = v.replace(/[\u00A0\s]/g, '').replace(/^(rp|idr)/i, '').replace(/rp$/i, '');
    if (s === '') return { ok: true, empty: true, value: 0 };
    if (/[^0-9.,\-]/.test(s)) return { ok: false, empty: false, value: NaN };

    var hasComma = s.indexOf(',') !== -1;
    var hasDot = s.indexOf('.') !== -1;
    if (hasComma && hasDot) {
      if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
        s = s.replace(/\./g, '').replace(',', '.');
      } else {
        s = s.replace(/,/g, '');
      }
    } else if (hasComma) {
      if (/^-?\d{1,3}(,\d{3})+$/.test(s)) s = s.replace(/,/g, '');
      else s = s.replace(',', '.');
    } else if (hasDot) {
      if (/^-?\d{1,3}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, '');
    }

    if (!/^-?\d+(\.\d+)?$/.test(s)) return { ok: false, empty: false, value: NaN };
    var n = Number(s);
    if (!isFinite(n) || n < 0) return { ok: false, empty: false, value: NaN };
    return { ok: true, empty: false, value: n };
  }

  function isPoItemsEmpty() {
    var rows = itemsWrap.querySelectorAll('.it');
    for (var i = 0; i < rows.length; i++) {
      var nm = rows[i].querySelector('[name$="[name]"]');
      var pr = rows[i].querySelector('[name$="[price]"]');
      var nameVal = nm ? nm.value.trim() : '';
      var priceDigits = pr ? pr.value.replace(/\D/g, '') : '0';
      if (nameVal !== '' || (priceDigits !== '' && Number(priceDigits) > 0)) {
        return false;
      }
    }
    return true;
  }

  function showStatus(msg, isInfo) {
    if (!statusBox) return;
    statusBox.className = 'flash ' + (isInfo ? 'err' : 'ok');
    statusBox.innerHTML = '';
    var div = document.createElement('div');
    div.style.display = 'flex';
    div.style.alignItems = 'center';
    div.style.gap = '.5rem';
    div.style.flexWrap = 'wrap';
    var span = document.createElement('span');
    span.textContent = msg;
    div.appendChild(span);
    if (!isInfo && refSelect.value) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn sm';
      btn.textContent = 'Tarik ulang';
      btn.addEventListener('click', function () {
        pullFromProposal(refSelect.value, { isManual: true });
      });
      div.appendChild(btn);
    }
    statusBox.appendChild(div);
    statusBox.hidden = false;
  }

  function hideStatus() {
    if (!statusBox) return;
    statusBox.hidden = true;
    statusBox.innerHTML = '';
  }

  function syncPullButton() {
    if (!btnPull) return;
    btnPull.hidden = !refSelect.value;
  }

  function getRowCells(tr) {
    var cells = [];
    Array.prototype.forEach.call(tr.children, function (el) {
      var tag = el.tagName;
      if (tag !== 'TD' && tag !== 'TH') return;
      var span = parseInt(el.getAttribute('colspan') || '1', 10) || 1;
      var txt = (el.textContent || '').replace(/\u00A0/g, ' ').trim();
      var hasImg = !!el.querySelector('img');
      cells.push({ text: txt, span: span, hasImg: hasImg });
    });
    return cells;
  }

  function autoMapColumns(headers, rawRows) {
    var mapping = headers.map(function () { return ''; });
    var used = {};
    var jumlahIdx = -1;

    headers.forEach(function (raw, idx) {
      var h = normHeader(raw);
      if (!h) return;
      if (/^(no|nomor|#|total|amount|subtotal|sub total|grand total|jumlah harga|total harga)$/.test(h)) {
        return;
      }
      if (/^(nama|nama barang|item|deskripsi|description|barang|uraian|nama part)$/.test(h) && !used.name) {
        mapping[idx] = 'name'; used.name = true;
      } else if (/^(spec|spesifikasi|ukuran)$/.test(h) && !used.spec) {
        mapping[idx] = 'spec'; used.spec = true;
      } else if (/^(merk|brand|merek)$/.test(h) && !used.brand) {
        mapping[idx] = 'brand'; used.brand = true;
      } else if (/^(qty|kuantitas|quantity|volume|vol)$/.test(h) && !used.qty) {
        mapping[idx] = 'qty'; used.qty = true;
      } else if (h === 'jumlah') {
        jumlahIdx = idx;
      } else if (/^(satuan|sat|unit|uom|stn)$/.test(h) && !used.unit) {
        mapping[idx] = 'unit'; used.unit = true;
      } else if (/^(harga|harga satuan|unit price|price|hrg)$/.test(h) && !used.price) {
        mapping[idx] = 'price'; used.price = true;
      }
    });

    // Aturan "Jumlah":
    // - jika ada kolom Qty yang jelas -> Jumlah dianggap total (diabaikan).
    // - jika hanya ada Jumlah dan tidak ada Harga -> anggap Qty.
    // - jika ada Harga dan Jumlah bernilai besar mengikuti Qty x Harga -> anggap total (diabaikan).
    if (!used.qty && jumlahIdx >= 0) {
      var priceIdx = mapping.indexOf('price');
      if (priceIdx === -1) {
        mapping[jumlahIdx] = 'qty';
      } else {
        var totalLike = 0;
        var qtyLike = 0;
        var checked = 0;
        for (var i = 0; i < rawRows.length && checked < 10; i++) {
          var r = rawRows[i];
          var jNum = parseFlexNumber(r[jumlahIdx]);
          var pNum = parseFlexNumber(r[priceIdx]);
          if (!jNum.ok || jNum.empty || !pNum.ok || pNum.empty || pNum.value <= 0) continue;
          checked++;
          if (jNum.value >= pNum.value && (Math.abs(jNum.value % pNum.value) < 1 || jNum.value >= pNum.value * 1.5)) {
            totalLike++;
          } else {
            qtyLike++;
          }
        }
        if (checked > 0 && qtyLike > totalLike) {
          mapping[jumlahIdx] = 'qty';
        }
      }
    }

    return mapping;
  }

  function extractTablesFromHtml(html) {
    var doc = new DOMParser().parseFromString(html || '', 'text/html');
    var tableEls = doc.querySelectorAll('table');
    var tables = [];

    Array.prototype.forEach.call(tableEls, function (tbl, tIdx) {
      var trs = Array.prototype.filter.call(tbl.querySelectorAll('tr'), function (tr) {
        return tr.closest('table') === tbl;
      });
      if (!trs.length) return;

      var headerTr = null;
      var thead = tbl.querySelector('thead');
      if (thead) {
        var theadTrs = Array.prototype.filter.call(thead.querySelectorAll('tr'), function (tr) {
          return tr.closest('table') === tbl;
        });
        if (theadTrs.length) headerTr = theadTrs[theadTrs.length - 1];
      }
      if (!headerTr) headerTr = trs[0];

      var headerCells = getRowCells(headerTr);
      var headers = [];
      headerCells.forEach(function (c) {
        for (var s = 0; s < c.span; s++) headers.push(c.text);
      });
      if (!headers.length) return;

      var normHeadersKey = headers.map(normHeader).join('|');
      var rawRows = [];
      var passedHeader = false;

      for (var i = 0; i < trs.length; i++) {
        var tr = trs[i];
        if (tr === headerTr) { passedHeader = true; continue; }
        if (!passedHeader && thead && tr.parentNode === thead) continue;

        var cells = getRowCells(tr);
        if (!cells.length) continue;

        // Lewati baris dengan colspan > 1
        var hasColspan = cells.some(function (c) { return c.span > 1; });
        if (hasColspan) continue;

        // Lewati baris yang hanya berisi gambar
        var rowTextJoined = cells.map(function (c) { return c.text; }).join('').trim();
        var rowHasImg = cells.some(function (c) { return c.hasImg; });
        if (rowTextJoined === '' && rowHasImg) continue;
        if (rowTextJoined === '') continue;

        var arr = [];
        for (var c = 0; c < headers.length; c++) {
          arr.push(cells[c] ? cells[c].text : '');
        }

        // Lewati header ulang
        if (arr.map(normHeader).join('|') === normHeadersKey) continue;

        rawRows.push(arr);
      }

      if (!rawRows.length) return;

      var mapping = autoMapColumns(headers, rawRows);
      var hasName = mapping.indexOf('name') !== -1;
      var hasQty = mapping.indexOf('qty') !== -1;

      tables.push({
        index: tIdx,
        headers: headers,
        rows: rawRows,
        autoMapping: mapping,
        recognized: hasName && hasQty,
        label: 'Tabel ' + (tables.length + 1) + ' (' + headers.length + ' kolom, ' + rawRows.length + ' baris)'
      });
    });

    return tables;
  }

  function isSummaryText(val) {
    return SUMMARY_NAME_RE.test(normHeader(val));
  }

  function evaluateTableRows(table, mapping, previewEdits, checkedMap) {
    var nameIdx = mapping.indexOf('name');
    var specIdx = mapping.indexOf('spec');
    var brandIdx = mapping.indexOf('brand');
    var qtyIdx = mapping.indexOf('qty');
    var unitIdx = mapping.indexOf('unit');
    var priceIdx = mapping.indexOf('price');

    var outItems = [];
    var invalidQtyCount = 0;
    var previewRowsMeta = [];

    table.rows.forEach(function (origRow, rIdx) {
      var row = origRow.slice();
      if (previewEdits && previewEdits[rIdx]) {
        Object.keys(previewEdits[rIdx]).forEach(function (k) {
          row[Number(k)] = previewEdits[rIdx][k];
        });
      }

      var nameRaw = nameIdx >= 0 ? String(row[nameIdx] || '').trim() : '';
      var specRaw = specIdx >= 0 ? String(row[specIdx] || '').trim() : '';
      var brandRaw = brandIdx >= 0 ? String(row[brandIdx] || '').trim() : '';
      var qtyRaw = qtyIdx >= 0 ? String(row[qtyIdx] || '').trim() : '';
      var unitRaw = unitIdx >= 0 ? String(row[unitIdx] || '').trim() : '';
      var priceRaw = priceIdx >= 0 ? String(row[priceIdx] || '').trim() : '';

      var skipReason = '';
      if (nameIdx >= 0) {
        if (nameRaw === '') skipReason = 'Nama kosong';
        else if (isSummaryText(nameRaw)) skipReason = 'Baris ringkasan';
      } else {
        var anySummary = row.some(function (c) { return isSummaryText(c); });
        if (anySummary) skipReason = 'Baris ringkasan';
      }

      var qtyParsed = qtyIdx >= 0 ? parseFlexNumber(qtyRaw) : { ok: false, empty: false, value: NaN };
      var priceParsed = priceIdx >= 0 ? parseFlexNumber(priceRaw) : { ok: true, empty: true, value: 0 };
      var qtyInvalid = (qtyIdx >= 0 && !qtyParsed.ok);

      var defaultChecked = !skipReason;
      var isChecked = checkedMap && typeof checkedMap[rIdx] === 'boolean' ? checkedMap[rIdx] : defaultChecked;

      if (rIdx < PREVIEW_LIMIT) {
        previewRowsMeta.push({
          rIdx: rIdx,
          cells: row,
          checked: isChecked,
          qtyInvalid: qtyInvalid,
          skipReason: skipReason
        });
      }

      if (!isChecked || skipReason) return;
      if (nameIdx < 0 || qtyIdx < 0) return;
      if (qtyInvalid) {
        invalidQtyCount++;
        return;
      }

      var parts = [nameRaw];
      if (specRaw) parts.push(specRaw);
      if (brandRaw) parts.push(brandRaw);
      var combinedName = parts.join(' \u2013 ');
      if (combinedName.length > 255) combinedName = combinedName.slice(0, 255);

      var unitVal = unitRaw || 'pcs';
      if (unitVal.length > 20) unitVal = unitVal.slice(0, 20);

      var priceVal = priceParsed.ok ? Math.round(priceParsed.value) : 0;

      outItems.push({
        name: combinedName,
        qty: qtyParsed.empty ? 0 : qtyParsed.value,
        unit: unitVal,
        price: priceVal
      });
    });

    return {
      items: outItems,
      invalidQtyCount: invalidQtyCount,
      previewRowsMeta: previewRowsMeta
    };
  }

  function applyItemsToPoForm(items, mode) {
    if (mode === 'replace') {
      itemsWrap.innerHTML = '';
    }
    var n = typeof window.__getItemsN === 'function' ? window.__getItemsN() : itemsWrap.querySelectorAll('.it').length;

    items.forEach(function (it) {
      var row = document.createElement('div');
      row.className = 'it';
      var qtyStr = Number(it.qty) || 0;
      var priceStr = String(Math.round(Number(it.price) || 0));
      row.innerHTML =
        '<span class="it-no num"></span>' +
        '<input name="items[' + n + '][name]" value="' + esc(it.name) + '" placeholder="Nama barang" aria-label="Nama barang">' +
        '<input name="items[' + n + '][qty]" type="number" step="any" min="0" value="' + esc(qtyStr) + '" aria-label="Qty">' +
        '<input name="items[' + n + '][unit]" value="' + esc(it.unit) + '" aria-label="Satuan">' +
        '<input name="items[' + n + '][price]" type="text" inputmode="numeric" class="money" value="' + esc(priceStr) + '" aria-label="Harga satuan" placeholder="0">' +
        '<button type="button" class="btn remove-item" aria-label="Hapus baris">&times;</button>';
      itemsWrap.appendChild(row);
      if (typeof window.attachMoney === 'function') window.attachMoney(row.querySelector('.money'));
      n++;
    });

    if (typeof window.__setItemsN === 'function') window.__setItemsN(n);
    if (typeof window.__renumberItems === 'function') window.__renumberItems();
    if (typeof window.recalc === 'function') window.recalc();
    showStatus(items.length + ' barang diambil dari ' + state.refNumber, false);
  }

  function askApplyMode(items, message) {
    pendingApplyPayload = items;
    modeMsgEl.textContent = message;
    if (!modeDlg.open) modeDlg.showModal();
  }

  modeReplaceBtn.addEventListener('click', function () {
    var items = pendingApplyPayload;
    pendingApplyPayload = null;
    modeDlg.close();
    if (items && items.length) applyItemsToPoForm(items, 'replace');
  });

  modeAppendBtn.addEventListener('click', function () {
    var items = pendingApplyPayload;
    pendingApplyPayload = null;
    modeDlg.close();
    if (items && items.length) applyItemsToPoForm(items, 'append');
  });

  function initTableInMapDialog(tIdx) {
    state.activeTableIdx = tIdx;
    var tbl = state.tables[tIdx];
    state.mapping = tbl.autoMapping.slice();
    state.previewEdits = {};
    state.checkedRows = tbl.rows.map(function (r, idx) {
      var nameIdx = state.mapping.indexOf('name');
      if (nameIdx >= 0) {
        var nm = String(r[nameIdx] || '').trim();
        return nm !== '' && !isSummaryText(nm);
      }
      return !r.some(function (c) { return isSummaryText(c); });
    });
    renderMapDialog();
  }

  function renderMapDialog() {
    var tbl = state.tables[state.activeTableIdx];
    if (!tbl) return;

    if (state.tables.length > 1) {
      mapTableSelectWrap.hidden = false;
      mapTableSelect.innerHTML = state.tables.map(function (t, idx) {
        return '<option value="' + idx + '"' + (idx === state.activeTableIdx ? ' selected' : '') + '>' + esc(t.label) + '</option>';
      }).join('');
    } else {
      mapTableSelectWrap.hidden = true;
    }

    var evalRes = evaluateTableRows(tbl, state.mapping, state.previewEdits, state.checkedRows);
    var hasName = state.mapping.indexOf('name') !== -1;
    var hasQty = state.mapping.indexOf('qty') !== -1;

    var shownCount = Math.min(PREVIEW_LIMIT, tbl.rows.length);
    mapInfoEl.textContent = 'Menampilkan ' + shownCount + ' dari ' + tbl.rows.length + ' baris. Petakan kolom Nama dan Qty, lalu periksa pratinjau sebelum menerapkan.';

    var warns = [];
    if (!hasName) warns.push('Kolom "Nama" belum dipilih.');
    if (!hasQty) warns.push('Kolom "Qty" belum dipilih.');
    if (evalRes.invalidQtyCount > 0) warns.push(evalRes.invalidQtyCount + ' baris memiliki Qty bukan angka valid.');
    if (warns.length) {
      mapWarnEl.textContent = warns.join(' ');
      mapWarnEl.hidden = false;
    } else {
      mapWarnEl.hidden = true;
      mapWarnEl.textContent = '';
    }

    mapApplyBtn.disabled = !(hasName && hasQty);

    var showModeChoice = state.isManual || !isPoItemsEmpty();
    mapModeWrap.hidden = !showModeChoice;

    var qtyIdx = state.mapping.indexOf('qty');
    var nameIdx = state.mapping.indexOf('name');

    var html = '<table class="po-map-tbl"><thead><tr><th style="width:40px">No</th><th style="width:40px">Pilih</th>';
    tbl.headers.forEach(function (h, cIdx) {
      html += '<th><div class="po-map-hdr">' + esc(h || ('Kolom ' + (cIdx + 1))) + '</div>' +
        '<select class="po-map-col-sel" data-col="' + cIdx + '" aria-label="Pemetaan kolom ' + esc(h || (cIdx + 1)) + '">';
      FIELD_OPTIONS.forEach(function (opt) {
        html += '<option value="' + opt.value + '"' + (state.mapping[cIdx] === opt.value ? ' selected' : '') + '>' + esc(opt.label) + '</option>';
      });
      html += '</select></th>';
    });
    html += '</tr></thead><tbody>';

    evalRes.previewRowsMeta.forEach(function (rm) {
      html += '<tr class="' + (rm.checked ? '' : 'is-skip') + '">';
      html += '<td class="num" style="text-align:center">' + (rm.rIdx + 1) + '</td>';
      html += '<td style="text-align:center"><input type="checkbox" class="po-map-chk" data-row="' + rm.rIdx + '"' + (rm.checked ? ' checked' : '') + ' aria-label="Ikutkan baris ' + (rm.rIdx + 1) + '"></td>';
      rm.cells.forEach(function (val, cIdx) {
        var isQtyErr = (cIdx === qtyIdx && rm.checked && rm.qtyInvalid);
        var isNameErr = (cIdx === nameIdx && rm.checked && String(val).trim() === '');
        var cls = 'po-map-cell' + ((isQtyErr || isNameErr) ? ' cell-err' : '');
        html += '<td><input type="text" class="' + cls + '" data-row="' + rm.rIdx + '" data-col="' + cIdx + '" value="' + esc(val) + '"' +
          (isQtyErr ? ' title="Qty bukan angka valid"' : '') + '></td>';
      });
      html += '</tr>';
    });
    html += '</tbody></table>';
    mapPreviewWrap.innerHTML = html;
  }

  mapTableSelect.addEventListener('change', function () {
    initTableInMapDialog(parseInt(this.value, 10) || 0);
  });

  mapPreviewWrap.addEventListener('change', function (e) {
    if (e.target.classList.contains('po-map-col-sel')) {
      var colIdx = parseInt(e.target.dataset.col, 10);
      var val = e.target.value;
      if (val) {
        // Pastikan 1 role hanya dimiliki 1 kolom
        state.mapping = state.mapping.map(function (m, idx) { return (idx !== colIdx && m === val) ? '' : m; });
      }
      state.mapping[colIdx] = val;
      renderMapDialog();
      return;
    }
    if (e.target.classList.contains('po-map-chk')) {
      var rIdx = parseInt(e.target.dataset.row, 10);
      state.checkedRows[rIdx] = e.target.checked;
      renderMapDialog();
    }
  });

  mapPreviewWrap.addEventListener('input', function (e) {
    if (!e.target.classList.contains('po-map-cell')) return;
    var rIdx = parseInt(e.target.dataset.row, 10);
    var cIdx = parseInt(e.target.dataset.col, 10);
    if (!state.previewEdits[rIdx]) state.previewEdits[rIdx] = {};
    state.previewEdits[rIdx][cIdx] = e.target.value;

    // Update validasi visual sel Qty/Nama tanpa me-rebuild input agar fokus ketik tidak hilang
    var tbl = state.tables[state.activeTableIdx];
    var qtyIdx = state.mapping.indexOf('qty');
    var nameIdx = state.mapping.indexOf('name');
    if (cIdx === qtyIdx) {
      var p = parseFlexNumber(e.target.value);
      e.target.classList.toggle('cell-err', state.checkedRows[rIdx] && !p.ok);
    } else if (cIdx === nameIdx) {
      e.target.classList.toggle('cell-err', state.checkedRows[rIdx] && e.target.value.trim() === '');
    }
    var evalRes = evaluateTableRows(tbl, state.mapping, state.previewEdits, state.checkedRows);
    if (evalRes.invalidQtyCount > 0) {
      mapWarnEl.textContent = evalRes.invalidQtyCount + ' baris memiliki Qty bukan angka valid.';
      mapWarnEl.hidden = false;
    } else if (state.mapping.indexOf('name') !== -1 && state.mapping.indexOf('qty') !== -1) {
      mapWarnEl.hidden = true;
    }
  });

  mapApplyBtn.addEventListener('click', function () {
    var tbl = state.tables[state.activeTableIdx];
    if (!tbl) return;
    var res = evaluateTableRows(tbl, state.mapping, state.previewEdits, state.checkedRows);
    if (!res.items.length) {
      mapWarnEl.textContent = 'Tidak ada baris valid yang bisa diterapkan.';
      mapWarnEl.hidden = false;
      return;
    }
    var mode = 'replace';
    if (!mapModeWrap.hidden) {
      var checkedRadio = mapModeWrap.querySelector('input[name="po_apply_mode"]:checked');
      if (checkedRadio) mode = checkedRadio.value;
    }
    mapDlg.close();
    applyItemsToPoForm(res.items, mode);
  });

  function pullFromProposal(refId, opts) {
    opts = opts || {};
    var tpl = refSelect.dataset.url || '';
    if (!refId || !tpl) return;
    var url = tpl.replace('__ID__', encodeURIComponent(refId));

    if (btnPull) btnPull.disabled = true;

    fetch(url, { credentials: 'same-origin' })
      .then(function (r) {
        return r.text().then(function (txt) {
          try { return JSON.parse(txt); }
          catch (e) { throw new Error('Respons server tidak valid (HTTP ' + r.status + ').'); }
        });
      })
      .then(function (data) {
        if (!data || !data.ok) {
          showStatus((data && data.error) || 'Gagal mengambil data proposal.', true);
          return;
        }
        state.refNumber = data.number || 'proposal';
        state.isManual = !!opts.isManual;
        state.tables = extractTablesFromHtml(data.body_html || '');

        if (!state.tables.length) {
          showStatus('Proposal ' + state.refNumber + ' tidak memiliki tabel barang.', true);
          return;
        }

        var recognized = state.tables.filter(function (t) { return t.recognized; });

        if (recognized.length === 1) {
          var targetIdx = state.tables.indexOf(recognized[0]);
          var tbl = recognized[0];
          var evalRes = evaluateTableRows(tbl, tbl.autoMapping, {}, null);

          if (evalRes.invalidQtyCount === 0 && evalRes.items.length > 0) {
            if (!state.isManual && isPoItemsEmpty()) {
              applyItemsToPoForm(evalRes.items, 'replace');
            } else {
              var msg = state.isManual
                ? 'Tarik ulang ' + evalRes.items.length + ' barang dari proposal ' + state.refNumber + '? Pilih cara mengisi daftar barang PO:'
                : 'Daftar barang PO sudah terisi. Ditemukan ' + evalRes.items.length + ' barang di proposal ' + state.refNumber + '. Pilih tindakan:';
              askApplyMode(evalRes.items, msg);
            }
            return;
          }
          initTableInMapDialog(targetIdx);
          if (!mapDlg.open) mapDlg.showModal();
          return;
        }

        // Beberapa kandidat atau header tidak dikenali -> buka dialog pemetaan
        var defaultIdx = recognized.length > 0 ? state.tables.indexOf(recognized[0]) : 0;
        initTableInMapDialog(defaultIdx);
        if (!mapDlg.open) mapDlg.showModal();
      })
      .catch(function (err) {
        showStatus(err && err.message ? err.message : 'Gagal menghubungi server.', true);
      })
      .finally(function () {
        if (btnPull) btnPull.disabled = false;
      });
  }

  refSelect.addEventListener('change', function () {
    syncPullButton();
    if (!this.value) {
      hideStatus();
      return;
    }
    pullFromProposal(this.value, { isManual: false });
  });

  if (btnPull) {
    btnPull.addEventListener('click', function () {
      if (!refSelect.value) return;
      pullFromProposal(refSelect.value, { isManual: true });
    });
  }

  syncPullButton();
})();
