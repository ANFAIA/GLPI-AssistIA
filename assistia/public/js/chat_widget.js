(function () {
    if (document.getElementById('assistia-fab')) return;

    const rootDoc = (window.CFG_GLPI && window.CFG_GLPI.root_doc) ? window.CFG_GLPI.root_doc : '';
    const endpoint = `${rootDoc}/plugins/assistia/front/ajax_chat.php`;

    let history = [];
    let isBusy = false;

    function getCsrfToken() {
        const meta = document.querySelector('meta[property="glpi:csrf_token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function createWidget() {
        const fab = document.createElement('button');
        fab.id = 'assistia-fab';
        fab.type = 'button';
        fab.title = 'Asistente IA - Crear Solicitud';
        fab.innerHTML = '🤖';

        const drawer = document.createElement('div');
        drawer.id = 'assistia-drawer';
        drawer.innerHTML = `
            <div class="assistia-header">
                <span>Asistente IA (Mesa de Ayuda)</span>
                <button type="button" id="assistia-close" title="Cerrar">&times;</button>
            </div>
            <div class="assistia-messages" id="assistia-messages"></div>
            <div class="assistia-actions">
                <button type="button" class="assistia-btn-ticket" id="assistia-create-ticket" disabled>
                    + Generar Solicitud (Ticket)
                </button>
            </div>
            <div class="assistia-input-area">
                <textarea id="assistia-input" placeholder="Describe tu problema o solicitud..."></textarea>
                <button type="button" id="assistia-send">Enviar</button>
            </div>
        `;

        document.body.appendChild(fab);
        document.body.appendChild(drawer);

        const messagesEl = document.getElementById('assistia-messages');
        const inputEl = document.getElementById('assistia-input');
        const sendBtn = document.getElementById('assistia-send');
        const ticketBtn = document.getElementById('assistia-create-ticket');
        const closeBtn = document.getElementById('assistia-close');

        function appendMessage(role, text, isHtml = false) {
            const div = document.createElement('div');
            div.className = `assistia-msg ${role}`;
            if (isHtml) div.innerHTML = text;
            else div.textContent = text;
            messagesEl.appendChild(div);
            messagesEl.scrollTop = messagesEl.scrollHeight;
            return div;
        }

        appendMessage(
            'bot',
            'Hola, soy tu asistente de Mesa de Ayuda. Cuéntame qué inconveniente o solicitud tienes y te ayudaré a diagnosticarlo o a crear tu ticket.'
        );

        fab.addEventListener('click', () => {
            drawer.classList.toggle('open');
            if (drawer.classList.contains('open')) inputEl.focus();
        });

        closeBtn.addEventListener('click', () => drawer.classList.remove('open'));

        async function sendMessage() {
            const text = inputEl.value.trim();
            if (!text || isBusy) return;

            isBusy = true;
            sendBtn.disabled = true;
            ticketBtn.disabled = true;
            inputEl.value = '';

            appendMessage('user', text);
            history.push({ role: 'user', content: text });
            const thinkingEl = appendMessage('bot', 'Analizando...');

            try {
                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Glpi-Csrf-Token': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ action: 'chat', messages: history })
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    thinkingEl.textContent = `Error: ${data.error || 'No se pudo contactar al asistente.'}`;
                } else {
                    thinkingEl.textContent = data.reply;
                    history.push({ role: 'assistant', content: data.reply });
                    ticketBtn.disabled = false;
                }
            } catch (err) {
                thinkingEl.textContent = 'Error de comunicación con el servidor.';
            } finally {
                isBusy = false;
                sendBtn.disabled = false;
                inputEl.focus();
            }
        }

        async function createTicket() {
            if (history.length === 0 || isBusy) return;

            isBusy = true;
            sendBtn.disabled = true;
            ticketBtn.disabled = true;
            const statusEl = appendMessage('system', 'Generando resumen y creando solicitud en GLPI...');

            try {
                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Glpi-Csrf-Token': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ action: 'create_ticket', messages: history })
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    statusEl.textContent = `Error al crear ticket: ${data.error || 'Desconocido'}`;
                    ticketBtn.disabled = false;
                } else {
                    statusEl.innerHTML = `Solicitud creada exitosamente: <strong>Ticket #${data.ticket_id}</strong><br>` +
                        `<a href="${data.ticket_url}" target="_blank" style="color:#1b5e20;text-decoration:underline;">Abrir Ticket #${data.ticket_id}</a>`;
                    history = [];
                }
            } catch (err) {
                statusEl.textContent = 'Error de red al crear el ticket.';
                ticketBtn.disabled = false;
            } finally {
                isBusy = false;
                sendBtn.disabled = false;
            }
        }

        sendBtn.addEventListener('click', sendMessage);
        ticketBtn.addEventListener('click', createTicket);
        inputEl.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', createWidget);
    } else {
        createWidget();
    }
})();
