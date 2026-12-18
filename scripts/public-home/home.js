// 使用首页响应中的杭州服务器时间。离线打开时显示设备换算的北京时间。
const navigation = performance.getEntriesByType('navigation')[0];
const stamp = navigation?.serverTiming?.find(t => t.name === 'clock')?.description;
const start = stamp ? Number(stamp) * 1000 - navigation.responseStart : Date.now() - performance.now();
document.getElementById('clock-label').textContent = stamp ? 'Server time:' : '北京时间';
const clock = document.getElementById('server-time');
const formatter = new Intl.DateTimeFormat('zh-CN', {
    timeZone: 'Asia/Shanghai', year: 'numeric', month: '2-digit', day: '2-digit',
    hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
});
function tick() {
    clock.textContent = formatter.format(start + performance.now());
}
tick();
setInterval(tick, 1000);

// 只复制公开联系方式，不读取剪贴板。
for (const button of document.querySelectorAll('button[data-xmu-copy-target]')) {
    const number = document.getElementById(button.dataset.xmuCopyTarget);
    const status = button.querySelector('[role="status"]');
    let timer;
    button.addEventListener('click', async () => {
        let copied = false;
        try {
            await navigator.clipboard.writeText(number.textContent);
            copied = true;
        } catch {
            window.getSelection()?.selectAllChildren(number);
            try { copied = document.execCommand('copy'); } catch { /* 保留选区供手动复制。 */ }
            if (copied) window.getSelection()?.removeAllRanges();
        }
        clearTimeout(timer);
        button.classList.toggle('is-copied', copied);
        status.textContent = copied ? '已复制' : '已选中，请复制';
        timer = setTimeout(() => {
            status.textContent = '';
            button.classList.remove('is-copied');
        }, 1800);
    });
}
