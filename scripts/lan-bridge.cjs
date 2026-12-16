// 监听本机所有网卡的 IPv4 (0.0.0.0) 和 IPv6 (::) 指定端口（默认 80 和 8080），
// 接受来自校园网及公网的任意连接，通过 PROXY protocol v1 将真实客户端地址与访问端口传给 WSL Nginx。
const net = require('node:net');
const fs = require('node:fs');
const path = require('node:path');

const marker = path.resolve(__dirname, '../runtime/lan.pid');
const errLog = path.resolve(__dirname, '../runtime/lan-error.log');
fs.mkdirSync(path.dirname(marker), { recursive: true });
const logErr = msg => {
    try { fs.appendFileSync(errLog, `[${new Date().toISOString()}] ${msg}\n`); } catch {}
};

const rawArgs = process.argv.slice(2);
const parsedPorts = rawArgs
    .filter(a => /^\d+$/.test(a))
    .map(Number)
    .filter(p => p >= 1 && p <= 65535);
const ports = parsedPorts.length > 0 ? [...new Set(parsedPorts)] : [80, 8080];

const cleanIp = addr => (addr || '').replace(/^::ffff:/i, '').replace(/%.*$/, '');

function buildProxyHeader(client, listenPort) {
    const remoteIp = cleanIp(client.remoteAddress);
    const localIp = cleanIp(client.localAddress);
    const remotePort = client.remotePort || 0;
    const localPort = client.localPort || listenPort;
    if (net.isIPv4(remoteIp) && net.isIPv4(localIp)) {
        return `PROXY TCP4 ${remoteIp} ${localIp} ${remotePort} ${localPort}\r\n`;
    }
    const src = net.isIPv6(remoteIp) ? remoteIp : (net.isIPv4(remoteIp) ? `::ffff:${remoteIp}` : '::');
    const dst = net.isIPv6(localIp) ? localIp : (net.isIPv4(localIp) ? `::ffff:${localIp}` : '::');
    return `PROXY TCP6 ${src} ${dst} ${remotePort} ${localPort}\r\n`;
}

function createBridgeServer(listenPort) {
    const server = net.createServer({ pauseOnConnect: true }, client => {
        const upstream = net.connect(13188, '127.0.0.1', () => {
            upstream.write(buildProxyHeader(client, listenPort));
            upstream.pipe(client);
            client.pipe(upstream);
        });
        const close = () => {
            upstream.destroy();
            client.destroy();
        };
        for (const socket of [client, upstream]) {
            socket.on('error', close);
            socket.on('close', close);
            socket.setTimeout(120000, close);
        }
    });
    server.maxConnections = 500;
    return server;
}

function listenOne(host, port, ipv6Only) {
    return new Promise((resolve, reject) => {
        const server = createBridgeServer(port);
        const onError = err => reject(err);
        server.once('error', onError);
        const opts = ipv6Only ? { host, port, ipv6Only: true } : { host, port };
        server.listen(opts, () => {
            server.off('error', onError);
            server.on('error', err => logErr(`[${host}:${port}] ${err.message}`));
            resolve(server);
        });
    });
}

(async () => {
    const servers = [];
    for (let i = 0; i < ports.length; i++) {
        const port = ports[i];
        const required = i === 0;
        for (const [host, ipv6Only] of [['0.0.0.0', false], ['::', true]]) {
            try {
                servers.push(await listenOne(host, port, ipv6Only));
            } catch (err) {
                logErr(`Failed to bind ${host}:${port}: ${err.message}`);
                if (required && host === '0.0.0.0') {
                    for (const s of servers) s.close();
                    process.exit(1);
                }
            }
        }
    }
    if (servers.length === 0) {
        logErr('No listener could be bound.');
        process.exit(1);
    }

    // Stop.cmd 或重启脚本撤下/替换 runtime/lan.pid 即可优雅退出本实例。
    fs.writeFileSync(marker, String(process.pid));

    const timer = setInterval(() => {
        const current = fs.existsSync(marker) && fs.readFileSync(marker, 'utf8').trim() === String(process.pid);
        if (!current) {
            clearInterval(timer);
            let remaining = servers.length;
            for (const s of servers) {
                s.close(() => {
                    if (--remaining === 0) process.exit(0);
                });
            }
            setTimeout(() => process.exit(0), 3000).unref();
        }
    }, 500);
    timer.unref();
})();
