import { readFileSync, writeFileSync } from 'node:fs';

const path = 'C:\\Users\\aryar\\Documents\\student-voice\\database\\demo.sql';
let src = readFileSync(path, 'utf8');

const startMarker = "INSERT INTO aspiration_logs (aspiration_id, aksi, user_id, user_nama, created_at)\nSELECT id, 'release'";
const i = src.indexOf(startMarker);

if (i < 0) {
    console.log('anchor tidak ketemu');
    process.exit(1);
}

const replacement = `INSERT INTO aspiration_logs (aspiration_id, aksi, user_id, user_nama, created_at, nilai_lama, nilai_baru)
SELECT a.id, 'release', 3, 'Ahmad Naufal', a.released_at, 'draft', 'Dikerjakan'
FROM aspirations a WHERE a.released_at IS NOT NULL;

INSERT INTO aspiration_logs (aspiration_id, aksi, user_id, user_nama, created_at, nilai_lama, nilai_baru)
SELECT a.id, 'status', 3, 'Ahmad Naufal', DATE_ADD(a.released_at, INTERVAL 2 DAY), 'Dikerjakan', s.nama
FROM aspirations a
JOIN status_master s ON s.id = a.status_id
WHERE a.tahap = 'rilis' AND s.nama <> 'Dikerjakan';
`;

src = src.slice(0, i) + replacement;
writeFileSync(path, src, 'utf8');
console.log('log demo dirapikan');
