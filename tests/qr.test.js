const assert = require('assert');
const { matrix } = require('../app/assets/qr.js');

const FORMAT_L = ['111011111000100', '111001011110011', '111110110101010', '111100010011101', '110011000101111', '110001100011000', '110110001000001', '110100101110110'];
const MASK = [(i, j) => (i + j) % 2, i => i % 2, (i, j) => j % 3, (i, j) => (i + j) % 3, (i, j) => ((i >> 1) + Math.floor(j / 3)) % 2,
  (i, j) => i * j % 2 + i * j % 3, (i, j) => (i * j % 2 + i * j % 3) % 2, (i, j) => ((i + j) % 2 + i * j % 3) % 2];

function read(m) {
  const n = m.length, version = (n - 17) / 4, bit = (y, x) => (m[y][x] ? '1' : '0');
  let a = '', b = '';
  for (let i = 0; i < 6; i++) a += bit(8, i);
  a += bit(8, 7) + bit(8, 8) + bit(7, 8);
  for (let i = 5; i >= 0; i--) a += bit(i, 8);
  for (let i = 1; i <= 7; i++) b += bit(n - i, 8);
  for (let i = 8; i >= 1; i--) b += bit(8, n - i);
  assert.strictEqual(a, b, 'две копии служебной строки совпадают');
  const mask = FORMAT_L.indexOf(a);
  assert.ok(mask >= 0, 'служебная строка есть в стандарте');

  const al = 4 * version + 10;
  const service = (y, x) => (y < 9 && x < 9) || (y < 9 && x >= n - 8) || (y >= n - 8 && x < 9) || y === 6 || x === 6 || (Math.abs(y - al) <= 2 && Math.abs(x - al) <= 2);
  let bits = '', col = n - 1, up = true;
  while (col > 0) {
    if (col === 6) col--;
    for (let k = 0; k < n; k++) {
      const y = up ? n - 1 - k : k;
      for (const x of [col, col - 1]) if (!service(y, x)) bits += m[y][x] !== (MASK[mask](y, x) === 0) ? '1' : '0';
    }
    up = !up; col -= 2;
  }
  const total = { 4: 100, 5: 134 }[version], bytes = [];
  for (let i = 0; i < total; i++) bytes.push(parseInt(bits.substr(i * 8, 8), 2));

  const gf = (p, q) => { let r = 0; while (q) { if (q & 1) r ^= p; p <<= 1; if (p & 256) p ^= 0x11d; q >>= 1; } return r; };
  for (let s = 0, root = 1; s < (version === 4 ? 20 : 26); s++, root = gf(root, 2)) {
    assert.strictEqual(bytes.reduce((acc, v) => gf(acc, root) ^ v, 0), 0, 'синдром ' + s);
  }
  const all = bytes.map(v => v.toString(2).padStart(8, '0')).join('');
  assert.strictEqual(all.slice(0, 4), '0100');
  const len = parseInt(all.slice(4, 12), 2);
  return Buffer.from(Array.from({ length: len }, (_, i) => parseInt(all.substr(12 + i * 8, 8), 2))).toString('utf8');
}

for (const t of ['https://max.ru/vyatsu_demo_bot?startapp=att_ABC234_004217', 'a', 'x'.repeat(78), 'y'.repeat(79), 'z'.repeat(106), 'Пара 14-319']) {
  assert.strictEqual(read(matrix(t)), t);
}
assert.throws(() => matrix('x'.repeat(107)));
console.log('QR: ок');
