<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pratinjau: <?php echo e($materiFile->file_name); ?> — SobatMedis</title>
    <style>
        :root {
            --bg-desk: #f5f3ee;
            --sheet-bg: #ffffff;
            --text-main: #1c1b18;
            --text-muted: #66635b;
            --border: rgba(0, 0, 0, 0.1);
            --accent: #005b8f;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 20px;
            background: var(--bg-desk);
            color: var(--text-main);
            font-family: 'Manrope', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.65;
            font-size: 15px;
        }
        .reader-header {
            max-width: 920px;
            margin: 0 auto 14px;
            padding: 10px 16px;
            background: var(--sheet-bg);
            border: 1px solid var(--border);
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 12px;
            color: var(--text-muted);
        }
        .reader-header strong { color: var(--text-main); }
        .badge-ext {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            background: #e3f2fd;
            color: var(--accent);
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
        }
        .sheet {
            position: relative;
            max-width: 920px;
            margin: 0 auto;
            background: var(--sheet-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 36px 44px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            overflow-wrap: anywhere;
        }
        .watermark-badge {
            position: fixed;
            bottom: 14px;
            right: 18px;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid var(--border);
            border-radius: 999px;
            padding: 5px 12px;
            font-size: 11px;
            color: var(--text-muted);
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            pointer-events: none;
            z-index: 50;
        }
        .doc-h1 { font-size: 1.7rem; font-weight: 700; margin: 0 0 14px; line-height: 1.3; color: #111; }
        .doc-h2 { font-size: 1.35rem; font-weight: 700; margin: 22px 0 10px; line-height: 1.35; color: #1d1d1f; }
        .doc-h3 { font-size: 1.1rem; font-weight: 700; margin: 18px 0 8px; color: #2b2b2e; }
        .doc-h4 { font-size: 1rem; font-weight: 600; margin: 14px 0 6px; color: #3a3a3c; }
        .doc-p, p { margin: 0 0 11px; }
        .doc-list { margin: 0 0 14px 22px; padding: 0; }
        .doc-list li { margin-bottom: 6px; }
        .doc-table-wrap { width: 100%; overflow-x: auto; margin: 16px 0; }
        .doc-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        .doc-table th, .doc-table td {
            border: 1px solid rgba(0, 0, 0, 0.14);
            padding: 8px 10px;
            text-align: left;
            vertical-align: top;
        }
        .doc-table th {
            background: #f3f1eb;
            font-weight: 700;
        }
        .doc-slide {
            border: 1px solid rgba(0, 0, 0, 0.12);
            border-radius: 10px;
            margin-bottom: 18px;
            overflow: hidden;
            background: #fcfcfa;
        }
        .doc-slide-header {
            background: #eef4f8;
            color: var(--accent);
            font-weight: 700;
            font-size: 13px;
            padding: 8px 14px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.08);
        }
        .doc-slide-body { padding: 16px 18px; }
        .doc-sheet { margin-bottom: 24px; }
        .doc-pre {
            white-space: pre-wrap;
            word-break: break-word;
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-size: 13px;
            background: #faf9f6;
            padding: 16px;
            border-radius: 8px;
            border: 1px solid var(--border);
        }
        .doc-image-wrap { margin: 14px 0; text-align: center; }
        .doc-image { max-width: 100%; height: auto; border-radius: 8px; border: 1px solid var(--border); }
        .doc-empty, .doc-fallback { text-align: center; color: var(--text-muted); padding: 28px 16px; }
        @media (max-width: 640px) {
            body { padding: 10px; }
            .sheet { padding: 20px 18px; }
        }
        @media print {
            body { display: none !important; }
        }
    </style>
</head>
<body oncontextmenu="return false;">
    <div class="reader-header">
        <div>
            <strong><?php echo e($materiFile->file_name); ?></strong>
            <span> · <?php echo e($kelas->nama_kelas); ?> — <?php echo e($pertemuan->judul); ?></span>
        </div>
        <span class="badge-ext"><?php echo e(strtoupper($ext)); ?> · Mode Baca Langsung</span>
    </div>

    <main class="sheet">
        <?php echo $extracted['html']; ?>

    </main>

    <div class="watermark-badge">
        SobatMedis · <?php echo e($user->nama); ?> (<?php echo e($user->email); ?>)
    </div>
</body>
</html>
<?php /**PATH C:\laragon\www\AplikasiSobatMedis\resources\views/mahasiswa/kelas/materi-preview.blade.php ENDPATH**/ ?>