(() => {
  'use strict';
  const EXP = [], LOG = [];
  for (let i = 0, x = 1; i < 255; i++) { EXP[i] = x; LOG[x] = i; x <<= 1; if (x > 255) x ^= 0x11d; }
  const mul = (a, b) => a && b ? EXP[(LOG[a] + LOG[b]) % 255] : 0;

  function ecc(data, n) {
    let g = [1];
    for (let i = 0; i < n; i++) {
      const next = new Array(g.length + 1).fill(0);
      g.forEach((c, j) => { next[j] ^= c; next[j + 1] ^= mul(c, EXP[i]); });
      g = next;
    }
    const rem = data.concat(new Array(n).fill(0));
    for (let i = 0; i < data.length; i++) { const c = rem[i]; if (c) g.forEach((v, j) => { rem[i + j] ^= mul(v, c); }); }
    return rem.slice(data.length);
  }

  const MASKS = [(y, x) => (y + x) % 2 === 0, y => y % 2 === 0, (y, x) => x % 3 === 0, (y, x) => (y + x) % 3 === 0,
    (y, x) => (Math.floor(y / 2) + Math.floor(x / 3)) % 2 === 0, (y, x) => (y * x) % 2 + (y * x) % 3 === 0,
    (y, x) => ((y * x) % 2 + (y * x) % 3) % 2 === 0, (y, x) => ((y + x) % 2 + (y * x) % 3) % 2 === 0];

  function matrix(text) {
    const bytes = [...new TextEncoder().encode(text)];
    const v = bytes.length <= 78 ? { size: 33, data: 80, ecc: 20, align: 26 } : bytes.length <= 106 ? { size: 37, data: 108, ecc: 26, align: 30 } : null;
    if (!v) throw new Error('Слишком длинный текст для QR-кода');

    let bits = '0100' + bytes.length.toString(2).padStart(8, '0') + bytes.map(b => b.toString(2).padStart(8, '0')).join('');
    bits += '0'.repeat(Math.min(4, v.data * 8 - bits.length));
    bits += '0'.repeat((8 - bits.length % 8) % 8);
    const data = bits.match(/.{8}/g).map(b => parseInt(b, 2));
    for (let i = 0; data.length < v.data; i++) data.push(i % 2 ? 17 : 236);
    const stream = data.concat(ecc(data, v.ecc)).map(b => b.toString(2).padStart(8, '0')).join('');

    const n = v.size, m = Array.from({ length: n }, () => new Array(n).fill(null));
    const finder = (y0, x0) => {
      for (let y = -1; y <= 7; y++) for (let x = -1; x <= 7; x++) {
        const r = y0 + y, c = x0 + x;
        if (r < 0 || c < 0 || r >= n || c >= n) continue;
        const d = Math.max(Math.abs(y - 3), Math.abs(x - 3));
        m[r][c] = d !== 2 && d !== 4;
      }
    };
    finder(0, 0); finder(0, n - 7); finder(n - 7, 0);
    for (let y = -2; y <= 2; y++) for (let x = -2; x <= 2; x++) m[v.align + y][v.align + x] = Math.max(Math.abs(y), Math.abs(x)) !== 1;
    for (let i = 8; i < n - 8; i++) { m[6][i] = i % 2 === 0; m[i][6] = i % 2 === 0; }

    const fa = [], fb = [];
    for (let i = 0; i < 6; i++) fa.push([8, i]);
    fa.push([8, 7], [8, 8], [7, 8]);
    for (let i = 5; i >= 0; i--) fa.push([i, 8]);
    for (let i = 0; i < 7; i++) fb.push([n - 1 - i, 8]);
    for (let i = 0; i < 8; i++) fb.push([8, n - 8 + i]);
    fa.concat(fb).forEach(([y, x]) => { m[y][x] = false; });
    m[n - 8][8] = true;

    const cells = [];
    for (let x = n - 1, up = true; x > 0; x -= 2, up = !up) {
      if (x === 6) x--;
      for (let i = 0; i < n; i++) { const y = up ? n - 1 - i : i; [x, x - 1].forEach(c => { if (m[y][c] === null) cells.push([y, c]); }); }
    }

    let best = null;
    MASKS.forEach((mask, k) => {
      const q = m.map(row => row.slice());
      cells.forEach(([y, x], i) => { q[y][x] = (stream[i] === '1') !== mask(y, x); });
      let f = (0b01000 | k) << 10;
      for (let i = 14; i >= 10; i--) if (f >> i & 1) f ^= 0b10100110111 << (i - 10);
      const fmt = ((0b01000 | k) << 10 | f) ^ 0b101010000010010;
      [fa, fb].forEach(p => p.forEach(([y, x], i) => { q[y][x] = !!(fmt >> (14 - i) & 1); }));
      const score = penalty(q);
      if (!best || score < best.score) best = { score, q };
    });
    return best.q;
  }

  function penalty(q) {
    const n = q.length; let s = 0, dark = 0;
    for (let a = 0; a < n; a++) for (const get of [i => q[a][i], i => q[i][a]]) {
      let line = '', run = 1;
      for (let i = 0; i < n; i++) {
        line += get(i) ? 1 : 0;
        if (i && get(i) === get(i - 1)) { run++; if (run === 5) s += 3; else if (run > 5) s++; } else run = 1;
      }
      for (let i = 0; i + 11 <= n; i++) { const p = line.substr(i, 11); if (p === '10111010000' || p === '00001011101') s += 40; }
    }
    for (let y = 0; y < n; y++) for (let x = 0; x < n; x++) {
      if (q[y][x]) dark++;
      if (y && x && q[y][x] === q[y - 1][x] && q[y][x] === q[y][x - 1] && q[y][x] === q[y - 1][x - 1]) s += 3;
    }
    return s + Math.floor(Math.abs(dark * 20 - n * n * 10) / (n * n)) * 10;
  }

  function svg(text) {
    const q = matrix(text), n = q.length; let d = '';
    q.forEach((row, y) => row.forEach((c, x) => { if (c) d += `M${x + 4} ${y + 4}h1v1h-1z`; }));
    return `<svg viewBox="0 0 ${n + 8} ${n + 8}" shape-rendering="crispEdges" role="img" aria-label="QR-код"><rect width="${n + 8}" height="${n + 8}" fill="#fff"/><path d="${d}" fill="#000"/></svg>`;
  }

  if (typeof module !== 'undefined') module.exports = { matrix };
  else window.qrSvg = svg;
})();
