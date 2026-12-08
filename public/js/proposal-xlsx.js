/* Impor .xlsx ke tabel HTML biasa di editor proposal (TinyMCE). */
(function () {
  'use strict';

  var btnOpen = document.getElementById('btn-prp-xlsx');
  var fileInput = document.getElementById('prp-xlsx-file');
  var dlg = document.getElementById('xlsx-preview-dialog');
  var form = document.getElementById('doc-form');
  if (!btnOpen || !fileInput || !dlg || !form) return;

  var summaryEl = document.getElementById('xlsx-preview-summary');
  var errorsEl = document.getElementById('xlsx-preview-errors');
  var tableWrap = document.getElementById('xlsx-preview-table-wrap');
  var btnInsert = document.getElementById('xlsx-preview-insert');
  var currentTableHtml = '';

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function fmtIdNum(v) {
    var n = Number(v);
    if (!isFinite(n)) return esc(v);
    return n.toLocaleString('id-ID', { maximumFractionDigits: 2 });
  }

  function buildTableResult(rows) {
    var hasSpec = rows.some(function (r) { return String(r.spec || '').trim() !== ''; });
    var hasBrand = rows.some(function (r) { return String(r.brand || '').trim() !== ''; });
    var hasUnit = rows.some(function (r) { return String(r.unit || '').trim() !== ''; });
    var hasPrice = rows.some(function (r) { return r.price !== '' && r.price !== null && r.price !== undefined; });
    var hasRemark = rows.some(function (r) { return String(r.remark || '').trim() !== ''; });

    var headers = ['No', 'Nama'];
    if (hasSpec) headers.push('Spec');
    if (hasBrand) headers.push('Merk');
    headers.push('Qty');
    if (hasUnit) headers.push('Satuan');
    if (hasPrice) {
      headers.push('Harga');
      headers.push('Jumlah');
    }
    if (hasRemark) headers.push('Keterangan');

    var grandTotal = 0;
    var bodyRowsHtml = '';

    rows.forEach(function (r, idx) {
      var qNum = (typeof r.qty === 'number' && isFinite(r.qty)) ? r.qty : NaN;
      var pNum = (typeof r.price === 'number' && isFinite(r.price)) ? r.price : NaN;
      var qtyStr = !isNaN(qNum) ? fmtIdNum(qNum) : esc(r.qty == null ? '' : r.qty);

      var priceStr = '';
      var amountStr = '';
      if (hasPrice) {
        if (!isNaN(pNum)) {
          priceStr = fmtIdNum(pNum);
          var amt = (!isNaN(qNum) ? qNum : 0) * pNum;
          grandTotal += amt;
          amountStr = fmtIdNum(amt);
        } else if (r.price !== '' && r.price !== null && r.price !== undefined) {
          priceStr = esc(r.price);
        }
      }

      var cells = [];
      cells.push('<td style="text-align: center;">' + (idx + 1) + '</td>');
      cells.push('<td>' + esc(r.name || '') + '</td>');
      if (hasSpec) cells.push('<td>' + esc(r.spec || '') + '</td>');
      if (hasBrand) cells.push('<td>' + esc(r.brand || '') + '</td>');
      cells.push('<td style="text-align: right;">' + qtyStr + '</td>');
      if (hasUnit) cells.push('<td style="text-align: center;">' + esc(r.unit || '') + '</td>');
      if (hasPrice) {
        cells.push('<td style="text-align: right;">' + priceStr + '</td>');
        cells.push('<td style="text-align: right;">' + amountStr + '</td>');
      }
      if (hasRemark) cells.push('<td>' + esc(r.remark || '') + '</td>');

      bodyRowsHtml += '<tr' + (r._has_error ? ' data-err="1"' : '') + '>' + cells.join('') + '</tr>';
    });

    var totalRowHtml = '';
    if (hasPrice) {
      var colspanBeforeAmount = headers.length - 1 - (hasRemark ? 1 : 0);
      totalRowHtml = '<tr><td colspan="' + colspanBeforeAmount + '" style="text-align: right;"><strong>Total</strong></td>' +
        '<td style="text-align: right;"><strong>' + fmtIdNum(grandTotal) + '</strong></td>' +
        (hasRemark ? '<td></td>' : '') +
        '</tr>';
    }

    var thead = '<thead><tr>' + headers.map(function (h) { return '<th>' + esc(h) + '</th>'; }).join('') + '</tr></thead>';
    var editorTableHtml = '<table border="1" style="border-collapse: collapse; width: 100%;">' +
      thead + '<tbody>' + bodyRowsHtml.replace(/ data-err="1"/g, '') + totalRowHtml + '</tbody></table>';
    var previewTableHtml = '<table>' + thead + '<tbody>' + bodyRowsHtml + totalRowHtml + '</tbody></table>';

    return {
      editorHtml: editorTableHtml,
      previewHtml: previewTableHtml,
      grandTotal: grandTotal,
      hasPrice: hasPrice
    };
  }

  function showPreviewDialog(res, fileName) {
    var rows = Array.isArray(res.rows) ? res.rows : [];
    var errs = Array.isArray(res.errors) ? res.errors : [];

    var info = '<b>' + esc(fileName) + '</b> &mdash; ' + rows.length + ' baris barang terbaca.';
    if (res.skipped) info += ' (' + res.skipped + ' baris kosong/contoh dilewati)';
    summaryEl.innerHTML = info;

    if (errs.length > 0) {
      var errHtml = '<div><b>Daftar baris bermasalah (' + errs.length + '):</b><ul>';
      errs.slice(0, 30).forEach(function (m) { errHtml += '<li>' + esc(m) + '</li>'; });
      if (errs.length > 30) errHtml += '<li>... dan ' + (errs.length - 30) + ' catatan lainnya.</li>';
      errHtml += '</ul></div>';
      errorsEl.innerHTML = errHtml;
      errorsEl.hidden = false;
    } else {
      errorsEl.innerHTML = '';
      errorsEl.hidden = true;
    }

    if (rows.length > 0) {
      var built = buildTableResult(rows);
      currentTableHtml = built.editorHtml;
      tableWrap.innerHTML = built.previewHtml;
      btnInsert.disabled = false;
    } else {
      currentTableHtml = '';
      tableWrap.innerHTML = '<p class="mut small" style="margin:0">Tidak ada baris barang yang bisa disisipkan.</p>';
      btnInsert.disabled = true;
    }

    if (!dlg.open) dlg.showModal();
  }

  btnOpen.addEventListener('click', function () {
    fileInput.value = '';
    fileInput.click();
  });

  fileInput.addEventListener('change', function () {
    if (!this.files || !this.files[0]) return;
    var file = this.files[0];
    var url = this.dataset.url || '';
    if (!url) return;

    var tokenEl = form.querySelector('input[name="_token"]');
    var fd = new FormData();
    fd.append('xlsx', file);
    if (tokenEl) fd.append('_token', tokenEl.value);

    btnOpen.disabled = true;
    var prevText = btnOpen.textContent;
    btnOpen.textContent = 'Membaca...';

    fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) {
        return r.text().then(function (txt) {
          try { return JSON.parse(txt); }
          catch (e) { throw new Error('Respons server tidak valid (HTTP ' + r.status + ').'); }
        });
      })
      .then(function (res) {
        if (!res || !res.ok) {
          summaryEl.textContent = file.name;
          errorsEl.textContent = (res && res.error) ? res.error : 'Gagal membaca file .xlsx.';
          errorsEl.hidden = false;
          tableWrap.innerHTML = '';
          currentTableHtml = '';
          btnInsert.disabled = true;
          if (!dlg.open) dlg.showModal();
          return;
        }
        showPreviewDialog(res, file.name);
      })
      .catch(function (err) {
        summaryEl.textContent = file.name;
        errorsEl.textContent = err && err.message ? err.message : 'Gagal mengunggah file.';
        errorsEl.hidden = false;
        tableWrap.innerHTML = '';
        currentTableHtml = '';
        btnInsert.disabled = true;
        if (!dlg.open) dlg.showModal();
      })
      .finally(function () {
        btnOpen.disabled = false;
        btnOpen.textContent = prevText;
        fileInput.value = '';
      });
  });

  btnInsert.addEventListener('click', function () {
    if (!currentTableHtml) return;
    var ed = window.tinymce ? (window.tinymce.get('body') || window.tinymce.activeEditor) : null;
    if (ed) {
      ed.focus();
      ed.insertContent(currentTableHtml + '<p>&nbsp;</p>');
    } else {
      var ta = document.getElementById('body');
      if (ta) ta.value += (ta.value ? '\n' : '') + currentTableHtml;
    }
    dlg.close();
  });
})();
