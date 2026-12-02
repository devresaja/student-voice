import { readFileSync, writeFileSync } from 'node:fs';

const path = 'C:\\Users\\aryar\\Documents\\student-voice\\landing\\index.php';
let src = readFileSync(path, 'utf8');

const start = src.indexOf('function timelineFor(');
const end = src.indexOf('function rateLimitBlocked(');

if (start < 0 || end < 0 || end <= start) {
    throw new Error('anchor tidak ketemu');
}

const replacement = `function timelineFor(array $aspirasi): array
{
    $riwayat = $aspirasi['riwayat'] ?? [];
    $riwayat = is_array($riwayat) ? $riwayat : [];

    $langkah = [];
    $nomor = 1;

    foreach ($riwayat as $row) {
        if (!is_array($row)) {
            continue;
        }

        $aksi = strtolower((string) ($row['aksi'] ?? ''));
        $baru = trim((string) ($row['nilai_baru'] ?? ''));
        $label = null;

        if ($aksi === 'created') {
            $label = 'Dikirim';
        } elseif ($aksi === 'to_draft') {
            $label = 'Diterima';
        } elseif ($aksi === 'release' || $aksi === 'status') {
            $label = $baru;
        }

        if ($label === null || $label === '') {
            continue;
        }

        $langkah[] = [
            'nomor' => str_pad((string) $nomor, 2, '0', STR_PAD_LEFT),
            'nama' => $label,
            'tanggal' => tanggalPanjang((string) ($row['created_at'] ?? '')),
            'selesai' => true,
        ];

        $nomor++;
    }

    return $langkah;
}

`;

src = src.slice(0, start) + replacement + src.slice(end);
writeFileSync(path, src, 'utf8');
console.log('timelineFor diganti');
