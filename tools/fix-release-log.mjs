import { readFileSync, writeFileSync } from 'node:fs';

const path = 'C:\\Users\\aryar\\Documents\\student-voice\\src\\Models\\Aspiration.php';
let src = readFileSync(path, 'utf8');

const before = src;
src = src.replace(
    /ActivityLog::record\(\$id, 'release', \$user, 'draft', [^\n]*\);/,
    "ActivityLog::record($id, 'release', $user, 'draft', $statusName);"
);

if (src === before) {
    console.log('tidak ada perubahan');
} else {
    writeFileSync(path, src, 'utf8');
    console.log('log release dirapikan');
}
