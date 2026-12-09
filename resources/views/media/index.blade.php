<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Media FlipPlay</title>
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            margin: 0;
            padding: 32px 16px;
            background-color: #f3f4f6;
            color: #1f2937;
        }
        .container {
            max-width: 1080px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            padding: 28px 32px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 12px;
        }
        h1 {
            margin: 0;
            font-size: 24px;
            color: #111827;
        }
        .subtitle {
            margin: 4px 0 0;
            font-size: 14px;
            color: #6b7280;
        }
        .count-badge {
            background: #eff6ff;
            color: #1d4ed8;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
        }
        .table-wrapper {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        thead th {
            text-align: left;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #6b7280;
            background: #f9fafb;
            padding: 12px 14px;
            border-bottom: 1px solid #e5e7eb;
        }
        tbody td {
            padding: 14px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 14px;
            vertical-align: middle;
        }
        tbody tr:hover {
            background-color: #f9fafb;
        }
        .type-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }
        .type-anime { background: #dbeafe; color: #1e40af; }
        .type-drama { background: #fce7f3; color: #9d174d; }
        .type-manga { background: #dcfce7; color: #166534; }
        .type-light-novel { background: #fef3c7; color: #92400e; }
        .btn-file {
            display: inline-block;
            padding: 6px 12px;
            background-color: #2563eb;
            color: #ffffff;
            text-decoration: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }
        .btn-file:hover {
            background-color: #1d4ed8;
        }
        .no-file {
            color: #9ca3af;
            font-style: italic;
            font-size: 13px;
        }
        .thumb-preview {
            width: 44px;
            height: 60px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
            vertical-align: middle;
            margin-right: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>Daftar Katalog Media FlipPlay</h1>
                <p class="subtitle">Tampilan Blade Laravel (routes/web.php) yang menggunakan MediaResource yang sama dengan REST API</p>
            </div>
            <span class="count-badge">Total: {{ count($mediaList) }} Konten</span>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Judul</th>
                        <th>Jenis</th>
                        <th>Genre</th>
                        <th>Rilis</th>
                        <th>Creator</th>
                        <th>Kolektor</th>
                        <th>Thumbnail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mediaList as $item)
                        @php
                            $typeClass = 'type-' . str_replace(' ', '-', strtolower($item['type']));
                        @endphp
                        <tr>
                            <td>{{ $item['id'] }}</td>
                            <td><strong>{{ $item['title'] }}</strong></td>
                            <td>
                                <span class="type-badge {{ $typeClass }}">{{ $item['type'] }}</span>
                            </td>
                            <td>{{ $item['genre'] }}</td>
                            <td>{{ $item['release_year'] ?? '-' }}</td>
                            <td>{{ $item['creator']['name'] ?? '-' }}</td>
                            <td>{{ $item['collectors_count'] ?? 0 }} user</td>
                            <td>
                                @if (!empty($item['thumbnail_url']))
                                    <img src="{{ $item['thumbnail_url'] }}" alt="{{ $item['title'] }}" class="thumb-preview">
                                    <a href="{{ $item['thumbnail_url'] }}" target="_blank" class="btn-file">Buka File</a>
                                @else
                                    <span class="no-file">Tidak ada</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; color: #6b7280; padding: 24px;">
                                Belum ada data media FlipPlay di database.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
