/**
 * ToolMaster — главный скрипт
 *
 * Реализует:
 *  1. Отправку формы через Fetch (без перезагрузки), если JS включён
 *  2. Отображение выданных логина и пароля
 *  3. Авторизацию и редактирование профиля (PUT /api/contact/{id})
 *  4. Фоллбек: если JS выключен — форма отправляется как обычно (action на сервер)
 */

document.addEventListener('DOMContentLoaded', function () {

    // =========================================================
    // 1. Плавная прокрутка по якорям
    // =========================================================
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;
            const target = document.querySelector(targetId);
            if (target) {
                e.preventDefault();
                window.scrollTo({ top: target.offsetTop - 80, behavior: 'smooth' });
            }
        });
    });

    // =========================================================
    // 2. Навигация при скролле
    // =========================================================
    window.addEventListener('scroll', function () {
        const navbar = document.querySelector('.navbar');
        if (!navbar) return;
        navbar.classList.toggle('scrolled', window.scrollY > 100);
    });

    // =========================================================
    // 3. Плавающая кнопка FAB
    // =========================================================
    const contactFab = document.getElementById('contactFab') || document.getElementById('contactPopupBtn');
    if (contactFab) {
        contactFab.addEventListener('click', function () {
            const section = document.querySelector('#contacts');
            if (section) section.scrollIntoView({ behavior: 'smooth' });
        });
    }

    // =========================================================
    // 4. Контактная форма — Fetch + отображение логина/пароля
    // =========================================================
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        // Меняем action на наш API (фоллбек для случая без JS оставляем как есть)
        const API_BASE = '/api/contact';

        // Навешиваем обработчик динамически — признак того, что JS работает
        contactForm.addEventListener('submit', async function (e) {
            e.preventDefault(); // предотвращаем обычную отправку

            const submitBtn  = this.querySelector('button[type="submit"]');
            const btnText    = submitBtn.querySelector('.btn-text');
            const btnLoader  = submitBtn.querySelector('.btn-loader');
            const formMsg    = document.getElementById('form-message');

            // Показываем лоадер
            if (btnText)   btnText.style.display   = 'none';
            if (btnLoader) btnLoader.style.display  = 'inline';
            submitBtn.disabled = true;
            if (formMsg)   { formMsg.className = ''; formMsg.textContent = ''; }

            // Собираем данные формы в объект
            const fd   = new FormData(this);
            const body = {};
            fd.forEach((val, key) => {
                if (!key.startsWith('_')) body[key] = val; // пропускаем скрытые служебные поля
            });

            try {
                const res  = await fetch(API_BASE, {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body:    JSON.stringify(body),
                });

                const data = await res.json();

                if (res.ok) {
                    // Успех: показываем логин и пароль
                    showCredentials(data, formMsg);
                    contactForm.reset();
                } else {
                    // Ошибки валидации с сервера
                    showErrors(data.errors || { general: data.error }, formMsg);
                }

            } catch (err) {
                if (formMsg) {
                    formMsg.className   = 'alert alert-danger mt-3';
                    formMsg.textContent = 'Ошибка сети. Попробуйте позже.';
                }
            } finally {
                if (btnText)   btnText.style.display  = '';
                if (btnLoader) btnLoader.style.display = 'none';
                submitBtn.disabled = false;
            }
        });
    }

    // =========================================================
    // 5. Форма редактирования профиля (если на странице есть)
    // =========================================================
    const editForm = document.getElementById('editProfileForm');
    if (editForm) {
        editForm.addEventListener('submit', async function (e) {
            e.preventDefault();

            const id       = this.dataset.userId;
            const login    = this.dataset.userLogin;
            const password = document.getElementById('editPassword')?.value;

            if (!id || !login || !password) {
                showMsg(document.getElementById('edit-message'), 'Сначала войдите в аккаунт', 'danger');
                return;
            }

            const body = {
                name:    this.querySelector('[name="name"]')?.value,
                phone:   this.querySelector('[name="phone"]')?.value,
                email:   this.querySelector('[name="email"]')?.value,
                message: this.querySelector('[name="message"]')?.value,
            };

            const credentials = btoa(`${login}:${password}`);

            try {
                const res  = await fetch(`/api/contact/${id}`, {
                    method:  'PUT',
                    headers: {
                        'Content-Type':  'application/json',
                        'Authorization': `Basic ${credentials}`,
                    },
                    body: JSON.stringify(body),
                });

                const data = await res.json();
                const msg  = document.getElementById('edit-message');

                if (res.ok) {
                    showMsg(msg, 'Данные успешно обновлены!', 'success');
                } else if (res.status === 401) {
                    showMsg(msg, 'Неверный логин или пароль', 'danger');
                } else {
                    showErrors(data.errors || { general: data.error }, msg);
                }

            } catch {
                showMsg(document.getElementById('edit-message'), 'Ошибка сети', 'danger');
            }
        });
    }

    // =========================================================
    // Вспомогательные функции
    // =========================================================

    /**
     * Показываем выданные логин и пароль после регистрации
     */
    function showCredentials(data, container) {
        if (!container) return;
        container.className = 'alert alert-success mt-3';
        container.innerHTML = `
            <strong>Запрос принят!</strong> Сохраните данные для входа:<br>
            <code>Логин: ${escHtml(data.login)}</code><br>
            <code>Пароль: ${escHtml(data.password)}</code><br>
            <small>Адрес профиля: <a href="${escHtml(data.profile)}">${escHtml(data.profile)}</a></small>
        `;
        setTimeout(() => { container.className = 'd-none'; }, 30000);
    }

    /**
     * Показываем ошибки валидации под полями
     */
    function showErrors(errors, container) {
        if (!errors) return;
        const list = Object.entries(errors)
            .map(([f, m]) => `<li><strong>${escHtml(f)}:</strong> ${escHtml(m)}</li>`)
            .join('');
        if (container) {
            container.className = 'alert alert-danger mt-3';
            container.innerHTML = `<ul class="mb-0">${list}</ul>`;
        }
    }

    function showMsg(container, text, type) {
        if (!container) return;
        container.className   = `alert alert-${type} mt-3`;
        container.textContent = text;
    }

    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
});
