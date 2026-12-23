// This runs on the WordPress origin only. Never pass a credential to the widget.
const button = document.getElementById('session');
button.addEventListener('click', async () => {
    button.disabled = true;
    try {
        if (document.requestStorageAccess) await document.requestStorageAccess();
        location.reload();
    } catch {
        document.getElementById('message').textContent =
            '浏览器未允许访问站点会话。请在 WordPress 专页完成同一请求。';
        button.disabled = false;
    }
});
