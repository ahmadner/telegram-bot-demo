<?php
require_once __DIR__ . '/db.php';
bot_db();
demo_head('AI Telegram Bot (demo) | Campus Helper', 'Chat with a Telegram-style university helpdesk bot. See the raw webhook updates and Bot API calls behind every reply. Built by Ahmad Nueirat.', '#2481cc');
?>
<meta name="csrf" content="<?= h(csrf_token()) ?>">
<?php demo_banner('chatbot', 'PHP webhook · Telegram Bot API format · intent matching · SQLite analytics'); ?>
<main class="wrap" style="padding-top:26px">
  <div class="layout">
    <section class="phone card pad-0">
      <header class="tg-head">
        <div class="avatar">CH</div>
        <div><strong>Campus Helper</strong><div class="small" id="presence">bot</div></div>
      </header>
      <div class="tg-chat" id="chat" aria-live="polite"></div>
      <div class="tg-kb" id="kb"></div>
      <form class="tg-input" id="form" autocomplete="off">
        <input id="msg" placeholder="Message" maxlength="400" aria-label="Message">
        <button class="send" aria-label="Send">➤</button>
      </form>
    </section>

    <section class="side">
      <div class="card">
        <h1 style="font-size:1.6rem">A helpdesk bot students actually use</h1>
        <p class="muted">This mirrors the AI Telegram bot I built, which answered questions for 200+ users in real time. Type anything, use the buttons, or try <code>/quiz</code> and <code>/stats</code>.</p>
        <div class="row">
          <button class="btn sm ghost" data-say="/start">/start</button>
          <button class="btn sm ghost" data-say="when are the final exams?">“when are the finals?”</button>
          <button class="btn sm ghost" data-say="how do I pay tuition in instalments">“pay in instalments”</button>
          <button class="btn sm ghost" data-say="/quiz">/quiz</button>
        </div>
        <p class="small muted" style="margin:12px 0 0">The production bot sent each message to the OpenAI API. This demo answers from a local knowledge base, so it is free to run and always online.</p>
      </div>

      <div class="card">
        <div class="row between"><h3 style="margin:0">Webhook inspector</h3>
          <div class="row small"><button class="btn sm ghost" data-view="update">Update in</button><button class="btn sm" data-view="result">Bot API out</button></div></div>
        <p class="small muted" style="margin:6px 0 10px" id="inspect-line">Send a message to see the JSON Telegram would POST to the webhook.</p>
        <pre id="inspect" style="max-height:300px">{}</pre>
      </div>

      <div class="card">
        <h3>Live analytics</h3>
        <div class="grid" style="grid-template-columns:repeat(3,1fr);gap:10px">
          <div><div class="stat" id="s-updates">–</div><div class="stat-label">Updates</div></div>
          <div><div class="stat" id="s-chats">–</div><div class="stat-label">Chats</div></div>
          <div><div class="stat" id="s-ms">–</div><div class="stat-label">Avg ms</div></div>
        </div>
        <div id="intents" style="margin-top:10px"></div>
      </div>
    </section>
  </div>
</main>

<style>
  .layout { display: grid; grid-template-columns: 420px 1fr; gap: 22px; align-items: start; }
  .phone { display: flex; flex-direction: column; height: 680px; position: sticky; top: 14px; }
  .tg-head { display: flex; gap: 12px; align-items: center; padding: 12px 16px; background: #2481cc; color: #fff; }
  .tg-head .small { color: #d6ecff; }
  .avatar { width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #7dd3fc, #1e40af); display: grid; place-items: center; font-weight: 700; }
  .tg-chat { flex: 1; overflow-y: auto; padding: 14px; background: #c8dbe8 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='60' height='60'%3E%3Cpath d='M30 4l4 8-4 8-4-8zM8 40l6 3-6 3-6-3z' fill='%23ffffff' fill-opacity='.18'/%3E%3C/svg%3E"); display: flex; flex-direction: column; gap: 6px; }
  @media (prefers-color-scheme: dark) { .tg-chat { background-color: #0e1621; } }
  .bubble { max-width: 82%; padding: 7px 11px 6px; border-radius: 14px; white-space: pre-wrap; word-wrap: break-word; font-size: 14.5px; line-height: 1.4; box-shadow: 0 1px 1px rgba(0,0,0,.12); animation: pop .18s ease; }
  .bubble time { display: block; text-align: right; font-size: 11px; opacity: .55; margin-top: 2px; }
  .me { align-self: flex-end; background: #effdde; color: #111; border-bottom-right-radius: 4px; }
  .bot { align-self: flex-start; background: #fff; color: #111; border-bottom-left-radius: 4px; }
  @media (prefers-color-scheme: dark) { .me { background: #2b5278; color: #fff; } .bot { background: #182533; color: #fff; } }
  .inline-kb { display: flex; gap: 4px; margin-top: 6px; flex-wrap: wrap; }
  .inline-kb button { flex: 1; border: 0; border-radius: 8px; padding: 7px; background: rgba(36,129,204,.12); color: #2481cc; font-weight: 600; cursor: pointer; }
  .typing { align-self: flex-start; background: var(--card); padding: 8px 12px; border-radius: 14px; font-size: 13px; color: var(--muted); }
  .tg-kb { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; padding: 4px; background: var(--bg); }
  .tg-kb:empty { display: none; }
  .tg-kb button { border: 0; background: var(--card); color: var(--ink); padding: 9px; border-radius: 8px; cursor: pointer; font: inherit; font-size: 13.5px; }
  .tg-input { display: flex; border-top: 1px solid var(--line); }
  .tg-input input { border: 0; border-radius: 0; padding: 14px; }
  .tg-input input:focus { outline: none; }
  .send { border: 0; background: transparent; color: #2481cc; font-size: 20px; padding: 0 16px; cursor: pointer; }
  .side { display: flex; flex-direction: column; gap: 16px; }
  .intent-row { display: grid; grid-template-columns: 110px 1fr 36px; gap: 8px; align-items: center; font-size: 13px; margin: 5px 0; }
  .intent-row .bar { height: 8px; border-radius: 99px; background: var(--line); overflow: hidden; } .intent-row .bar i { display: block; height: 100%; background: #2481cc; }
  @keyframes pop { from { transform: scale(.96); opacity: 0; } }
  @media (max-width: 900px) { .layout { grid-template-columns: 1fr; } .phone { position: static; height: 600px; } }
</style>
<script src="app.js"></script>
<script>
const $ = s => document.querySelector(s);
const chatId = 777000 + Math.floor(Math.random() * 1000);
let updateId = 100000 + Math.floor(Math.random() * 1000), msgId = 1, lastUpdate = {}, lastResult = {}, view = 'result';
const now = () => new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
// Telegram HTML subset: allow only b, i, code.
const tgHtml = s => esc(s).replace(/&lt;(\/?)(b|i|code)&gt;/g, '<$1$2>');

function bubble(html, who, extra = '') {
  const el = document.createElement('div');
  el.className = 'bubble ' + who; el.innerHTML = html + extra + `<time>${now()}</time>`;
  $('#chat').appendChild(el); $('#chat').scrollTop = 1e9; return el;
}

function inspect() {
  $('#inspect').textContent = JSON.stringify(view === 'update' ? lastUpdate : lastResult, null, 2);
  document.querySelectorAll('[data-view]').forEach(b => b.className = 'btn sm ' + (b.dataset.view === view ? '' : 'ghost'));
}

async function post(update) {
  lastUpdate = update;
  $('#presence').textContent = 'typing…';
  const typing = document.createElement('div'); typing.className = 'typing'; typing.textContent = 'Campus Helper is typing…';
  $('#chat').appendChild(typing); $('#chat').scrollTop = 1e9;
  try {
    const r = await api('webhook.php', { method: 'POST', body: update });
    lastResult = r;
    await new Promise(res => setTimeout(res, 350));
    typing.remove();
    for (const call of r.result) {
      if (call.method === 'sendMessage') {
        const ik = call.reply_markup?.inline_keyboard;
        bubble(tgHtml(call.text), 'bot', ik ? `<div class="inline-kb">${ik.flat().map(b => `<button data-cb="${esc(b.callback_data)}" data-mid="${msgId}">${esc(b.text)}</button>`).join('')}</div>` : '');
        const kb = call.reply_markup?.keyboard;
        if (kb) $('#kb').innerHTML = kb.flat().map(b => `<button data-say="${esc(b.text)}">${esc(b.text)}</button>`).join('');
      } else if (call.method === 'answerCallbackQuery' && call.text) toast(call.text);
    }
    $('#inspect-line').textContent = `intent: ${r.intent} · handled in ${r.processing_ms} ms · ${r.result.length} Bot API call(s)`;
    loadStats();
  } catch (e) { typing.remove(); bubble(esc(e.message), 'bot'); }
  $('#presence').textContent = 'bot';
  inspect();
}

function say(text) {
  if (!text.trim()) return;
  bubble(esc(text), 'me');
  post({ update_id: ++updateId, message: { message_id: ++msgId, from: { id: chatId, is_bot: false, first_name: 'Visitor', language_code: 'en' }, chat: { id: chatId, type: 'private' }, date: Math.floor(Date.now() / 1000), text } });
}

$('#form').addEventListener('submit', e => { e.preventDefault(); say($('#msg').value); $('#msg').value = ''; });
document.addEventListener('click', e => {
  const s = e.target.closest('[data-say]'); if (s) return say(s.dataset.say);
  const cb = e.target.closest('[data-cb]');
  if (cb) {
    cb.parentElement.querySelectorAll('button').forEach(b => b.disabled = true);
    post({ update_id: ++updateId, callback_query: { id: String(Date.now()), from: { id: chatId, first_name: 'Visitor' }, message: { message_id: +cb.dataset.mid, chat: { id: chatId, type: 'private' } }, data: cb.dataset.cb } });
  }
  const v = e.target.closest('[data-view]'); if (v) { view = v.dataset.view; inspect(); }
});

async function loadStats() {
  const s = await api('stats.php');
  $('#s-updates').textContent = s.totals.updates; $('#s-chats').textContent = s.totals.chats; $('#s-ms').textContent = s.totals.avg_ms;
  const max = Math.max(...s.intents.map(i => i.n));
  $('#intents').innerHTML = s.intents.map(i => `<div class="intent-row"><span>${esc(i.intent)}</span><div class="bar"><i style="width:${i.n / max * 100}%"></i></div><span class="muted">${i.n}</span></div>`).join('');
}
say('/start');
loadStats();
</script>
<?php demo_foot(); ?>
