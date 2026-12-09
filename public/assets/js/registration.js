(() => {
    const form = document.querySelector('#registration-form');
    const status = document.querySelector('#registration-status');
    if (!form || !status) return;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        status.className = 'form-status';
        status.textContent = 'Đang gửi đăng ký…';
        form.setAttribute('aria-busy', 'true');
        button.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {Accept: 'application/json', 'X-Requested-With': 'fetch'},
            });
            const body = await response.text();
            let payload;
            try {
                payload = JSON.parse(body);
            } catch {
                payload = {ok: false, message: response.status === 419 ? 'Phiên đăng ký đã hết hạn. Vui lòng tải lại trang.' : 'Không thể xử lý đăng ký.'};
            }
            status.className = `form-status ${payload.ok ? 'is-success' : 'is-error'}`;
            status.textContent = payload.message || 'Không thể xử lý đăng ký.';
            if (payload.ok) form.reset();
        } catch {
            status.className = 'form-status is-error';
            status.textContent = 'Không thể kết nối lúc này. Vui lòng thử lại.';
        } finally {
            form.removeAttribute('aria-busy');
            button.disabled = false;
        }
    });
})();
