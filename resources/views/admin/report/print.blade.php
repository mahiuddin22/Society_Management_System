<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $title }} — Uttara Sector 3 Welfare Society</title>
  <style>
    * { box-sizing: border-box; }
    body {
      font-family: 'Segoe UI', Arial, sans-serif;
      color: #111827;
      margin: 0;
      padding: 20px 24px;
      background: #f8fafc;
      font-size: 12px;
    }
    .sheet {
      max-width: 1120px;
      margin: 0 auto;
      background: #ffffff;
      padding: 24px 28px;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
    }
    .toolbar {
      max-width: 1120px;
      margin: 0 auto 12px;
      display: flex;
      justify-content: flex-end;
      gap: 8px;
    }
    .btn {
      border: 1px solid #14532d;
      background: #14532d;
      color: #fff;
      padding: 7px 14px;
      border-radius: 6px;
      font-size: 12.5px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
    }
    .btn-outline {
      background: #fff;
      color: #14532d;
    }
    .letterhead {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      border-bottom: 2px solid #14532d;
      padding-bottom: 12px;
      margin-bottom: 14px;
    }
    .society-name {
      font-size: 18px;
      font-weight: 700;
      color: #14532d;
      margin: 0 0 2px;
    }
    .society-sub {
      font-size: 11px;
      color: #475569;
      margin: 0;
    }
    .report-title {
      text-align: right;
    }
    .report-title h1 {
      font-size: 15px;
      margin: 0 0 3px;
      color: #0f172a;
    }
    .report-title small {
      font-size: 11px;
      color: #64748b;
    }
    .meta-bar {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 14px;
      font-size: 11px;
      color: #334155;
    }
    .meta-chip {
      background: #f1f5f9;
      padding: 4px 10px;
      border-radius: 4px;
      border: 1px solid #e2e8f0;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 18px;
      font-size: 11px;
    }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    th {
      background: #14532d;
      color: #ffffff;
      text-align: left;
      padding: 6px 7px;
      border: 1px solid #14532d;
      font-weight: 600;
      white-space: nowrap;
    }
    td {
      padding: 5px 7px;
      border: 1px solid #cbd5e1;
      vertical-align: top;
    }
    tbody tr:nth-child(even) { background: #f8fafc; }
    .signatures {
      display: flex;
      justify-content: space-between;
      margin-top: 38px;
      padding-top: 10px;
    }
    .sig-box {
      width: 28%;
      text-align: center;
      border-top: 1px solid #64748b;
      padding-top: 5px;
      font-size: 11px;
      color: #334155;
    }
    @media print {
      body { background: #fff; padding: 0; }
      .toolbar { display: none; }
      .sheet { border: none; padding: 0; max-width: 100%; }
      @page { size: A4 landscape; margin: 10mm; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <button class="btn btn-outline" onclick="window.close()">Close</button>
    <button class="btn" onclick="window.print()">Print / Save as PDF</button>
  </div>
  <div class="sheet">
    <div class="letterhead">
      <div>
        <p class="society-name">Uttara Sector 3 Welfare Society</p>
        <p class="society-sub">Sector 3, Uttara, Dhaka · Official Society Office Report</p>
      </div>
      <div class="report-title">
        <h1>{{ $title }}</h1>
        <small>Generated: {{ $generatedAt }} · Total Records: {{ count($rows) }}</small>
      </div>
    </div>

    @if(!empty($meta) || !empty($summary))
    <div class="meta-bar">
      @foreach($meta as $k => $v)
        <span class="meta-chip"><strong>{{ $k }}:</strong> {{ $v }}</span>
      @endforeach
      @foreach($summary as $k => $v)
        <span class="meta-chip">
          <strong>{{ ucwords(str_replace('_', ' ', $k)) }}:</strong>
          {{ is_float($v) ? '৳' . number_format($v, 2) : number_format((float) $v) }}
        </span>
      @endforeach
    </div>
    @endif

    <table>
      <thead>
        <tr>
          @foreach($headings as $h)
            <th>{{ $h }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @forelse($rows as $row)
          <tr>
            @foreach($row as $cell)
              <td>{{ $cell }}</td>
            @endforeach
          </tr>
        @empty
          <tr><td colspan="{{ count($headings) }}" style="text-align:center;">No records found.</td></tr>
        @endforelse
      </tbody>
    </table>

    <div class="signatures">
      <div class="sig-box">Prepared By (Office)</div>
      <div class="sig-box">Checked By (Treasurer)</div>
      <div class="sig-box">Approved By (General Secretary)</div>
    </div>
  </div>
</body>
</html>
