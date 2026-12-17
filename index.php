<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Remote Laptop</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="card">
    <h1>Remote Control Laptop</h1>
    <div id="server-status" class="status">Memeriksa status server...</div>

    <div id="login-box">
      <div class="row">
        <input type="password" id="pin-input" inputmode="numeric" maxlength="4" placeholder="Masukkan 4 digit PIN">
        <button id="btn-login">Masuk</button>
      </div>
      <div id="login-msg" class="status err" style="margin-top:6px;"></div>
    </div>
  </div>

  <div id="control-panel" class="hidden">
    <div class="card">
      <img id="screen-view" alt="Tampilan Layar Laptop">
      <div class="row" style="align-items:center; justify-content:space-between;">
        <span style="font-size:0.85rem; color:#94a3b8;">Kualitas Kompresi JPEG:</span>
        <select id="quality-select" style="padding:6px; border-radius:6px; background:#0f172a; color:#fff; border:1px solid #475569;">
          <option value="30">Rendah (Cepat)</option>
          <option value="55" selected>Sedang</option>
          <option value="80">Tinggi (Jernih)</option>
        </select>
      </div>
    </div>

    <div class="card">
      <div id="touchpad" class="touchpad">Geser jari di sini untuk menggerakkan kursor</div>
      <div class="grid-4">
        <button onclick="sendClick('left')">Klik Kiri</button>
        <button onclick="sendClick('right')" class="secondary">Klik Kanan</button>
        <button onclick="sendScroll(250)" class="secondary">Scroll Atas</button>
        <button onclick="sendScroll(-250)" class="secondary">Scroll Bawah</button>
      </div>
    </div>

    <div class="card">
      <div class="row">
        <input type="text" id="text-input" placeholder="Ketik teks ke laptop...">
        <button onclick="sendText()">Kirim</button>
      </div>
      <div class="grid-4">
        <button onclick="sendKey('enter')" class="secondary">Enter</button>
        <button onclick="sendKey('backspace')" class="secondary">Backspace</button>
        <button onclick="sendKey('esc')" class="secondary">Esc</button>
        <button onclick="sendKey('alttab')" class="secondary">Alt+Tab</button>
      </div>
    </div>
  </div>

  <script>
    let ws = null;
    let wsPort = 8765;
    let lastX = null, lastY = null, moved = false;

    async function initStatus() {
      const statusEl = document.getElementById('server-status');
      try {
        const res = await fetch('api.php');
        const data = await res.json();
        wsPort = data.ws_port || 8765;
        if (data.python_active) {
          statusEl.textContent = 'Server Python: Aktif (Siap dihubungkan)';
          statusEl.className = 'status ok';
        } else {
          statusEl.textContent = 'Server Python: Belum aktif — jalankan py server.py dulu';
          statusEl.className = 'status err';
        }
      } catch (e) {
        statusEl.textContent = 'Gagal membaca api.php';
        statusEl.className = 'status err';
      }
    }

    function connectWS(pin) {
      const msgEl = document.getElementById('login-msg');
      ws = new WebSocket(`ws://${window.location.hostname}:${wsPort}`);

      ws.onopen = () => {
        ws.send(JSON.stringify({ type: 'auth', pin }));
      };

      ws.onmessage = (event) => {
        const data = JSON.parse(event.data);
        if (data.type === 'auth_ok') {
          document.getElementById('login-box').classList.add('hidden');
          document.getElementById('control-panel').classList.remove('hidden');
          msgEl.textContent = '';
        } else if (data.type === 'auth_fail') {
          msgEl.textContent = 'PIN salah. Cek kembali angka PIN di terminal laptop.';
          ws.close();
        } else if (data.type === 'frame') {
          document.getElementById('screen-view').src = 'data:image/jpeg;base64,' + data.image;
        }
      };

      ws.onclose = () => {
        document.getElementById('server-status').textContent = 'Koneksi WebSocket terputus';
        document.getElementById('server-status').className = 'status err';
      };
    }

    document.getElementById('btn-login').addEventListener('click', () => {
      const pin = document.getElementById('pin-input').value.trim();
      if (pin.length === 4) connectWS(pin);
    });

    document.getElementById('quality-select').addEventListener('change', (e) => {
      if (ws && ws.readyState === WebSocket.OPEN) {
        ws.send(JSON.stringify({ type: 'quality', value: parseInt(e.target.value, 10) }));
      }
    });

    const pad = document.getElementById('touchpad');
    pad.addEventListener('touchstart', (e) => {
      const t = e.touches[0];
      lastX = t.clientX;
      lastY = t.clientY;
      moved = false;
    });

    pad.addEventListener('touchmove', (e) => {
      e.preventDefault();
      if (!ws || ws.readyState !== WebSocket.OPEN) return;
      const t = e.touches[0];
      const dx = (t.clientX - lastX) * 1.8;
      const dy = (t.clientY - lastY) * 1.8;
      lastX = t.clientX;
      lastY = t.clientY;
      if (Math.abs(dx) > 0.5 || Math.abs(dy) > 0.5) moved = true;
      ws.send(JSON.stringify({ type: 'move', dx, dy }));
    });

    pad.addEventListener('touchend', () => {
      if (!moved) sendClick('left');
      lastX = null;
      lastY = null;
    });

    function sendClick(button) {
      if (ws && ws.readyState === WebSocket.OPEN) {
        ws.send(JSON.stringify({ type: 'click', button }));
      }
    }

    function sendScroll(dy) {
      if (ws && ws.readyState === WebSocket.OPEN) {
        ws.send(JSON.stringify({ type: 'scroll', dy }));
      }
    }

    function sendText() {
      const input = document.getElementById('text-input');
      if (ws && ws.readyState === WebSocket.OPEN && input.value) {
        ws.send(JSON.stringify({ type: 'text', value: input.value }));
        input.value = '';
      }
    }

    function sendKey(key) {
      if (ws && ws.readyState === WebSocket.OPEN) {
        ws.send(JSON.stringify({ type: 'key', key }));
      }
    }

    initStatus();
  </script>
</body>
</html>
