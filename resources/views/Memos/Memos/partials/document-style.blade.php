{{-- Gaya dokumen memo: dipakai halaman detail, PDF, dan preview/cetak di form. --}}
<style id="memo-doc-style">
    .memo-doc { font-family: Calibri, Carlito, Helvetica, Arial, sans-serif; font-size: 11pt; line-height: 1.4; color: #000; }
    .memo-doc p { margin: 0 0 10px 0; text-align: justify; }
    .memo-doc .memo-kop { font-family: 'Times New Roman', Times, serif; font-weight: bold; font-size: 20pt; line-height: 1.1; text-align: center; display: inline-block; margin-bottom: 18px; }
    .memo-doc .memo-title { text-align: center; font-weight: bold; font-size: 16pt; margin: 8px 0 22px 0; letter-spacing: 0.3px; }
    .memo-doc table { border-collapse: collapse; }
    .memo-doc table.memo-meta td { border: none; padding: 0 0 2px 0; vertical-align: top; }
    .memo-doc table.memo-meta td.lbl { width: 42mm; white-space: nowrap; }
    .memo-doc table.memo-meta td.sep { width: 3mm; }
    .memo-doc hr.memo-line { border: none; border-top: 2px solid #000; margin: 6px 0 12px 0; }
    .memo-doc table.memo-items { width: 100%; margin: 4px 0 14px 0; font-size: 10pt; }
    .memo-doc table.memo-items th, .memo-doc table.memo-items td { border: 1px solid #000; padding: 4px 6px; vertical-align: middle; text-align: left; }
    .memo-doc table.memo-items th { background: #e7e7e7; text-align: center; font-weight: bold; }
    .memo-doc table.memo-items td.c { text-align: center; }
    .memo-doc table.memo-items td.r { text-align: right; white-space: nowrap; }
    .memo-doc table.memo-items tr.total td { font-weight: bold; }
    .memo-doc table.memo-rek { margin: 4px 0 14px 15mm; font-weight: bold; }
    .memo-doc table.memo-rek td { border: none; padding: 0 0 2px 0; vertical-align: top; }
    .memo-doc table.memo-rek td.lbl { white-space: nowrap; padding-right: 8mm; }
    .memo-doc table.memo-sign { width: 100%; table-layout: fixed; margin-top: 26px; }
    .memo-doc table.memo-sign td { border: none; padding: 0 4px; vertical-align: top; }
    .memo-doc .memo-sign-name { font-weight: bold; text-decoration: underline; }
</style>
