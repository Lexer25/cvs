<?php defined('SYSPATH') or die('No direct script access.'); ?>
<style>
.cvs-page{max-width:1180px;margin:0 auto;padding:10px 14px 24px;font:13px/1.45 "Segoe UI",Arial,sans-serif;color:#1f2933}
.cvs-page *{box-sizing:border-box}
.cvs-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px}
.cvs-head h1{margin:0;font-size:20px;line-height:1.2}
.cvs-head .cvs-sub{color:#64748b;font-size:12px;margin-top:2px}
.cvs-badges{display:flex;gap:6px;flex-wrap:wrap;align-items:center}
.cvs-badge{display:inline-block;padding:2px 8px;border-radius:20px;font-size:11.5px;font-weight:600;background:#e8eef6;color:#334155;white-space:nowrap}
.cvs-badge.ok{background:#dcf5e3;color:#166534}
.cvs-badge.err{background:#fde2e2;color:#991b1b}
.cvs-badge.warn{background:#fdf0cf;color:#854d0e}
.cvs-badge.info{background:#dbeafe;color:#1d4ed8}
.cvs-badge a{color:inherit;text-decoration:none}
.cvs-badge a:hover{text-decoration:underline}
.cvs-grid{display:block;margin-bottom:0}
.cvs-card{background:#fff;border:1px solid #dce3ec;border-radius:9px;margin-bottom:10px;overflow:hidden;box-shadow:0 1px 2px rgba(15,23,42,.04)}
.cvs-grid .cvs-card{margin-bottom:10px}
.cvs-card-head{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 12px;background:#f7f9fc;border-bottom:1px solid #e4eaf1}
.cvs-card-head h2{margin:0;font-size:13.5px;font-weight:700;color:#1e293b}
.cvs-card-head .cvs-path{font:11px Consolas,monospace;color:#7b8794;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
.cvs-card-body{padding:10px 12px}
.cvs-table{width:100%;border-collapse:collapse;font-size:12.5px}
.cvs-table th{padding:5px 8px;text-align:left;background:#f8fafc;color:#5b6b7c;font-size:11px;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #e4eaf1}
.cvs-table td{padding:5px 8px;border-bottom:1px solid #edf1f6;vertical-align:top}
.cvs-table tr:last-child td{border-bottom:0}
.cvs-table td:first-child{white-space:nowrap;color:#334155}
.cvs-table .cvs-note{color:#64748b;font-size:11.5px}
.cvs-table .cvs-val{font-weight:600;white-space:nowrap}
.cvs-modes{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;font-size:12.5px}
.cvs-modes h3{margin:0 0 4px;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#64748b}
.cvs-modes p{margin:0 0 4px}
.cvs-modes .cvs-warn{color:#991b1b;font-weight:600}
.cvs-mono{font:11.5px Consolas,monospace;background:#f3f6fa;border:1px solid #e2e8f0;border-radius:4px;padding:0 4px;word-break:break-all}
.cvs-tests{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:10px}
.cvs-test{display:flex;flex-direction:column;gap:6px}
.cvs-btn{padding:6px 12px;border-radius:6px;border:1px solid #c6d0dc;background:#fff;color:#2d3e50;font-size:12.5px;font-weight:600;cursor:pointer;line-height:1.2}
.cvs-btn:hover{background:#f2f6fb}
.cvs-btn:disabled{opacity:.55;cursor:not-allowed}
.cvs-hint{color:#64748b;font-size:11.5px}
.cvs-pre{margin:0;padding:8px 10px;border-radius:6px;background:#0f2237;color:#dbe9f7;font:11.5px/1.4 Consolas,monospace;min-height:34px;max-height:220px;overflow:auto;white-space:pre-wrap;word-break:break-word}
.cvs-code{display:block;margin:6px 0 0;padding:8px 10px;border-radius:6px;background:#0f2237;color:#dbe9f7;font:11.5px/1.5 Consolas,monospace;overflow-x:auto;white-space:pre}
.cvs-steps{margin:0;padding-left:20px}
.cvs-steps li{margin-bottom:12px}
.cvs-steps li>h3{margin:0 0 4px;font-size:13px;color:#1e293b}
.cvs-steps p{margin:0 0 4px}
.cvs-kv{display:grid;grid-template-columns:max-content 1fr;gap:3px 10px;font-size:12.5px;margin-top:4px}
.cvs-kv b{color:#475569}
.cvs-callout{padding:7px 10px;border-radius:6px;background:#fdf0cf;color:#854d0e;font-size:12.5px;margin:0 0 8px}
.cvs-callout.err{background:#fde2e2;color:#991b1b}
.cvs-callout.ok{background:#dcf5e3;color:#166534}
.cvs-links a{margin-right:14px}
@media(max-width:640px){.cvs-page{padding:8px}}
</style>
