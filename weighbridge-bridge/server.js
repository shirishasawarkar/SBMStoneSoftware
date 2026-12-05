/**
 * SBM Stone Crusher ERP - Local Weighbridge Bridge & Simulator
 * Broadcasts live truck weights over WebSocket (ws://localhost:8085) and HTTP GET http://localhost:8085/weight
 *
 * Usage:
 *   SIMULATE=true node server.js       (default: Simulator Mode)
 *   SIMULATE=false COM_PORT=COM3 BAUD_RATE=9600 node server.js
 */

const http = require('http');

let WebSocketServer = null;
try {
  ({ WebSocketServer } = require('ws'));
} catch {
  // Fallback if ws is not installed yet; HTTP /weight & /simulate still work
}

const PORT = Number(process.env.PORT || 8085);
const SIMULATE = (process.env.SIMULATE || 'true').toLowerCase() !== 'false';
const COM_PORT = process.env.COM_PORT || 'COM3';
const BAUD_RATE = Number(process.env.BAUD_RATE || 9600);

let simMode = 'empty'; // 'empty' | 'loaded' | 'zero' | 'custom'
let currentWeightMt = 10.450;
let stable = true;

function computeSimulatedWeight() {
  if (simMode === 'zero') {
    currentWeightMt = 0.0;
    stable = true;
    return;
  }
  const base = simMode === 'loaded' ? 28.82 : simMode === 'empty' ? 10.45 : currentWeightMt;
  const jitter = (Math.random() - 0.5) * 0.004;
  currentWeightMt = Math.max(0, Number((base + jitter).toFixed(3)));
  stable = true;
}

function getPayload() {
  return {
    weight_mt: Number(currentWeightMt.toFixed(3)),
    weight_kg: Math.round(currentWeightMt * 1000),
    stable,
    mode: SIMULATE ? simMode : 'serial',
    simulate: SIMULATE,
    com_port: COM_PORT,
    baud_rate: BAUD_RATE,
    timestamp: new Date().toISOString(),
  };
}

const server = http.createServer((req, res) => {
  res.setHeader('Access-Control-Allow-Origin', '*');
  res.setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type');
  res.setHeader('Content-Type', 'application/json; charset=utf-8');

  if (req.method === 'OPTIONS') {
    res.writeHead(204);
    res.end();
    return;
  }

  if (req.method === 'GET' && req.url === '/weight') {
    res.writeHead(200);
    res.end(JSON.stringify(getPayload()));
    return;
  }

  if (req.method === 'POST' && req.url === '/simulate') {
    let raw = '';
    req.on('data', (chunk) => {
      raw += chunk;
    });
    req.on('end', () => {
      try {
        const body = raw ? JSON.parse(raw) : {};
        const mode = String(body.mode || 'empty').toLowerCase();
        if (mode === 'loaded') {
          simMode = 'loaded';
          currentWeightMt = 28.82;
        } else if (mode === 'zero') {
          simMode = 'zero';
          currentWeightMt = 0.0;
        } else if (mode === 'custom' && Number.isFinite(Number(body.custom_mt))) {
          simMode = 'custom';
          currentWeightMt = Math.max(0, Number(Number(body.custom_mt).toFixed(3)));
        } else {
          simMode = 'empty';
          currentWeightMt = 10.45;
        }
        broadcast();
        res.writeHead(200);
        res.end(JSON.stringify({ success: true, ...getPayload() }));
      } catch (err) {
        res.writeHead(400);
        res.end(JSON.stringify({ success: false, error: err.message }));
      }
    });
    return;
  }

  res.writeHead(404);
  res.end(JSON.stringify({ error: 'Not found' }));
});

const wss = WebSocketServer ? new WebSocketServer({ server }) : null;

function broadcast() {
  if (!wss) return;
  const msg = JSON.stringify(getPayload());
  wss.clients.forEach((client) => {
    if (client.readyState === 1) {
      client.send(msg);
    }
  });
}

if (SIMULATE) {
  setInterval(() => {
    computeSimulatedWeight();
    broadcast();
  }, 500);
} else {
  try {
    const { SerialPort } = require('serialport');
    const port = new SerialPort({ path: COM_PORT, baudRate: BAUD_RATE });
    let buffer = '';
    port.on('data', (chunk) => {
      buffer += chunk.toString('utf8');
      const lines = buffer.split(/\r?\n/);
      buffer = lines.pop() || '';
      for (const line of lines) {
        const match = line.match(/([0-9]+(?:\.[0-9]+)?)/);
        if (match) {
          const val = Number(match[1]);
          // Auto-detect KG vs MT (> 500 treated as KG)
          currentWeightMt = val > 500 ? Number((val / 1000).toFixed(3)) : Number(val.toFixed(3));
          stable = !line.toUpperCase().includes('U');
          broadcast();
        }
      }
    });
    port.on('error', (err) => {
      console.error(`[SerialPort Error] ${err.message}`);
    });
  } catch (err) {
    console.error(`[SerialPort Init Error] ${err.message}. Falling back to Simulator Mode.`);
    setInterval(() => {
      computeSimulatedWeight();
      broadcast();
    }, 500);
  }
}

server.listen(PORT, () => {
  console.log(`SBM Weighbridge Bridge listening on http://localhost:${PORT} (SIMULATE=${SIMULATE})`);
});
