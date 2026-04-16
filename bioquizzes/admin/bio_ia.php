<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$_SESSION['usuario']=$u; $uid=$u['id']; $tema=$u['tema']??'dark';
$page_active='bio_ia'; $page_title='IA de <span>Biología</span>'; $page_subtitle='Admin &rsaquo; Asistente BioIA';
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>BioIA | BIOQUIZZES</title>
<?php include('../includes/head_admin.php'); ?>
<style>
:root {
    --bg-primary:   #f5f7fa;
    --bg-card:      #ffffff;
    --bg-input:     #ffffff;
    --surface2:     #f8f9fa;
    --text-primary: #1a1a2e;
    --text-muted:   #6c757d;
    --border:       #e2e8f0;
    --border-dim:   #e9ecef;
    --bio-green:    #2e7d32;
    --bio-green-dark:#1b5e20;
    --bio-green-light:#81c784;
    --bio-green-dim:rgba(46,125,50,0.1);
    --bio-moss:     #689f38;
    --orange:       #f39c12;
    --red:          #e74c3c;
    --shadow:       0 8px 32px rgba(0,0,0,0.08);
    --shadow-sm:    0 2px 8px rgba(0,0,0,0.05);
}
[data-tema="dark"] {
    --bg-primary:   #0a0e1a;
    --bg-card:      #141824;
    --bg-input:     #1a1f2e;
    --surface2:     #1e2438;
    --text-primary: #eef2ff;
    --text-muted:   #9ca3af;
    --border:       #2d3748;
    --border-dim:   #2a2f3f;
    --bio-green:    #4caf50;
    --bio-green-dark:#388e3c;
    --bio-green-light:#81c784;
    --bio-green-dim:rgba(76,175,80,0.15);
    --bio-moss:     #8bc34a;
    --shadow:       0 8px 32px rgba(0,0,0,0.3);
    --shadow-sm:    0 2px 8px rgba(0,0,0,0.2);
}

*{ margin:0; padding:0; box-sizing:border-box; }
body {
    background:var(--bg-primary);
    color:var(--text-primary);
    font-family:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;
    transition:background .3s,color .3s;
}
.main {
    margin-left:260px;
    padding:1.5rem 2rem;
    min-height:100vh;
    background:var(--bg-primary);
    transition:all .3s;
    display:flex;
    flex-direction:column;
}
@media(max-width:768px){ .main{ margin-left:0; padding:1rem; } }

/* ── Tarjeta del chat ── */
.chat-card {
    background:var(--bg-card);
    border-radius:20px;
    box-shadow:var(--shadow);
    display:flex;
    flex-direction:column;
    flex:1;
    overflow:hidden;
    margin-top:.5rem;
}

/* Cabecera */
.chat-header {
    padding:1.1rem 1.5rem;
    border-bottom:2px solid var(--bio-green-dim);
    display:flex;
    align-items:center;
    gap:12px;
}
.chat-header-avatar {
    width:42px; height:42px;
    border-radius:12px;
    background:linear-gradient(135deg,var(--bio-green),var(--bio-moss));
    display:flex; align-items:center; justify-content:center;
    font-size:1.3rem;
    flex-shrink:0;
}
.chat-header-info h2 {
    font-size:1rem;
    font-weight:700;
    color:var(--text-primary);
    margin-bottom:1px;
}
.chat-header-info p {
    font-size:.72rem;
    color:var(--text-muted);
    display:flex; align-items:center; gap:5px;
}
.online-dot {
    width:7px; height:7px;
    border-radius:50%;
    background:var(--bio-green);
    display:inline-block;
    animation:pulse 2s infinite;
}
@keyframes pulse {
    0%  { box-shadow:0 0 0 0 rgba(76,175,80,.5); }
    70% { box-shadow:0 0 0 6px rgba(76,175,80,0); }
    100%{ box-shadow:0 0 0 0 rgba(76,175,80,0);  }
}

/* Área de mensajes */
.chat-messages {
    flex:1;
    overflow-y:auto;
    padding:1.5rem;
    display:flex;
    flex-direction:column;
    gap:1.2rem;
    min-height:420px;
    max-height:58vh;
}

/* Burbuja */
.msg-bubble {
    display:flex;
    gap:10px;
    align-items:flex-start;
    animation:bubbleIn .3s ease;
}
@keyframes bubbleIn {
    from{ opacity:0; transform:translateY(8px); }
    to  { opacity:1; transform:translateY(0);   }
}
.msg-bubble.user { flex-direction:row-reverse; }

.bubble-avatar {
    width:34px; height:34px;
    border-radius:10px;
    display:flex; align-items:center; justify-content:center;
    font-size:.9rem;
    font-weight:700;
    flex-shrink:0;
}
.bubble-avatar.ai {
    background:linear-gradient(135deg,var(--bio-green),var(--bio-moss));
    color:#fff;
    font-size:1rem;
}
.bubble-avatar.user-av {
    background:var(--bio-green-dim);
    color:var(--bio-green);
    font-family:'Rajdhani',sans-serif;
    font-size:1rem;
}

.bubble-content {
    max-width:72%;
    padding:.85rem 1.1rem;
    border-radius:16px;
    font-size:.9rem;
    line-height:1.65;
    position:relative;
}
.bubble-content.ai {
    background:var(--surface2);
    border:1.5px solid var(--border-dim);
    border-top-left-radius:4px;
    color:var(--text-primary);
}
.bubble-content.user {
    background:linear-gradient(135deg,var(--bio-green),var(--bio-moss));
    color:#fff;
    border-top-right-radius:4px;
}
.bubble-content p { margin-bottom:.4rem; }
.bubble-content p:last-child { margin-bottom:0; }
.bubble-content strong { font-weight:700; }
.bubble-content em { font-style:italic; }
.bubble-content ul, .bubble-content ol {
    padding-left:1.2rem;
    margin:.3rem 0;
}
.bubble-content code {
    background:var(--bio-green-dim);
    color:var(--bio-green);
    padding:1px 5px;
    border-radius:4px;
    font-size:.83rem;
}
.bubble-ts {
    font-size:.65rem;
    color:var(--text-muted);
    margin-top:5px;
    text-align:right;
}
.bubble-content.user .bubble-ts { color:rgba(255,255,255,.6); }

/* Typing indicator */
.typing-bubble .bubble-content {
    padding:.7rem 1rem;
}
.typing-dots {
    display:flex; gap:5px; align-items:center;
}
.typing-dots span {
    width:8px; height:8px;
    border-radius:50%;
    background:var(--text-muted);
    animation:dot .9s infinite;
}
.typing-dots span:nth-child(2){ animation-delay:.2s; }
.typing-dots span:nth-child(3){ animation-delay:.4s; }
@keyframes dot {
    0%,60%,100%{ transform:translateY(0); opacity:.4; }
    30%         { transform:translateY(-5px); opacity:1; }
}

/* Chips de sugerencias */
.suggestions {
    display:flex; gap:8px; flex-wrap:wrap;
    padding:0 1.5rem 1rem;
}
.suggestion-chip {
    background:var(--bio-green-dim);
    color:var(--bio-green);
    border:1.5px solid var(--bio-green);
    border-radius:20px;
    padding:5px 14px;
    font-size:.78rem;
    font-weight:600;
    cursor:pointer;
    transition:all .2s;
}
.suggestion-chip:hover {
    background:var(--bio-green);
    color:#fff;
    transform:translateY(-1px);
}

/* Input área */
.chat-input-area {
    padding:1rem 1.5rem;
    border-top:2px solid var(--bio-green-dim);
    display:flex;
    gap:10px;
    align-items:flex-end;
}
.chat-textarea {
    flex:1;
    background:var(--bg-input);
    border:2px solid var(--border);
    border-radius:14px;
    padding:.7rem 1rem;
    color:var(--text-primary);
    font-size:.92rem;
    font-family:inherit;
    resize:none;
    min-height:46px;
    max-height:120px;
    transition:border .2s, box-shadow .2s;
    line-height:1.5;
}
.chat-textarea:focus {
    outline:none;
    border-color:var(--bio-green);
    box-shadow:0 0 0 3px var(--bio-green-dim);
}
.chat-textarea::placeholder { color:var(--text-muted); }
.btn-send {
    width:46px; height:46px;
    border-radius:12px;
    background:linear-gradient(135deg,var(--bio-green),var(--bio-moss));
    border:none;
    color:#fff;
    font-size:1rem;
    cursor:pointer;
    display:flex; align-items:center; justify-content:center;
    transition:all .2s;
    flex-shrink:0;
}
.btn-send:hover:not(:disabled) {
    transform:translateY(-2px);
    box-shadow:0 4px 12px rgba(46,125,50,.35);
}
.btn-send:disabled { opacity:.5; cursor:not-allowed; }

/* Botón limpiar */
.btn-clear {
    background:transparent;
    border:1.5px solid var(--border);
    color:var(--text-muted);
    border-radius:10px;
    padding:.4rem .9rem;
    font-size:.75rem;
    font-weight:600;
    cursor:pointer;
    transition:all .2s;
    display:inline-flex; align-items:center; gap:5px;
}
.btn-clear:hover {
    border-color:var(--red);
    color:var(--red);
}

/* Disclaimer */
.disclaimer {
    font-size:.68rem;
    color:var(--text-muted);
    text-align:center;
    padding:.5rem 1.5rem .8rem;
}

/* Scrollbar */
::-webkit-scrollbar{ width:6px; }
::-webkit-scrollbar-track{ background:transparent; }
::-webkit-scrollbar-thumb{ background:var(--bio-green-dim); border-radius:3px; }
::-webkit-scrollbar-thumb:hover{ background:var(--bio-green); }
</style>
</head>
<body>
<?php include('../includes/sidebar_admin.php'); ?>
<main class="main">
<?php include('../includes/topbar.php'); ?>

<div class="chat-card">

  <!-- Cabecera -->
  <div class="chat-header">
    <div class="chat-header-avatar">🧬</div>
    <div class="chat-header-info">
      <h2>BioIA — Asistente de Biología</h2>
      <p><span class="online-dot"></span> En línea · Especialista en Ciencias Biológicas</p>
    </div>
    <div style="margin-left:auto">
      <button class="btn-clear" onclick="clearChat()">
        <i class="fa-solid fa-broom fa-xs"></i> Limpiar
      </button>
    </div>
  </div>

  <!-- Mensajes -->
  <div class="chat-messages" id="chatMessages">
    <!-- Mensaje de bienvenida -->
    <div class="msg-bubble">
      <div class="bubble-avatar ai">🧬</div>
      <div class="bubble-content ai">
        <p>¡Hola! Soy <strong>BioIA</strong>, tu asistente especializado en Biología. 🌿</p>
        <p>Puedo ayudarte con temas como:</p>
        <ul>
          <li>Biología celular y molecular</li>
          <li>Genética y herencia</li>
          <li>Evolución y taxonomía</li>
          <li>Fisiología animal y vegetal</li>
          <li>Ecología y ecosistemas</li>
          <li>Microbiología y virología</li>
        </ul>
        <p>¿Qué quieres aprender hoy?</p>
        <div class="bubble-ts"><?=date('H:i')?></div>
      </div>
    </div>
  </div>

  <!-- Chips de sugerencias -->
  <div class="suggestions" id="suggestions">
    <span class="suggestion-chip" onclick="sendSuggestion(this)">¿Qué es la mitosis?</span>
    <span class="suggestion-chip" onclick="sendSuggestion(this)">¿Cómo funciona la fotosíntesis?</span>
    <span class="suggestion-chip" onclick="sendSuggestion(this)">Explica las leyes de Mendel</span>
    <span class="suggestion-chip" onclick="sendSuggestion(this)">¿Qué es el ADN?</span>
    <span class="suggestion-chip" onclick="sendSuggestion(this)">Diferencia entre procariota y eucariota</span>
  </div>

  <!-- Input -->
  <div class="chat-input-area">
    <textarea class="chat-textarea" id="chatInput"
              placeholder="Escribe tu pregunta de biología…"
              rows="1"
              onkeydown="handleKey(event)"
              oninput="autoResize(this)"></textarea>
    <button class="btn-send" id="btnSend" onclick="sendMessage()" title="Enviar">
      <i class="fa-solid fa-paper-plane fa-sm"></i>
    </button>
  </div>
  <div class="disclaimer">
    <i class="fa-solid fa-dna fa-xs"></i>
    BioIA solo responde preguntas relacionadas con Biología.
    Las respuestas son orientativas y no reemplazan material académico oficial.
  </div>

</div><!-- /.chat-card -->
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── Estado del chat ────────────────────────────────────────────────
const history  = [];   // [{role, content}]
const userName = <?=json_encode(strtoupper(mb_substr($u['nombre'],0,1)))?>;

// ── Auto-resize textarea ───────────────────────────────────────────
function autoResize(el){
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 120) + 'px';
}

// ── Enter para enviar (Shift+Enter = salto de línea) ───────────────
function handleKey(e){
    if(e.key === 'Enter' && !e.shiftKey){ e.preventDefault(); sendMessage(); }
}

// ── Chips de sugerencias ───────────────────────────────────────────
function sendSuggestion(el){
    document.getElementById('chatInput').value = el.textContent;
    document.getElementById('suggestions').style.display = 'none';
    sendMessage();
}

// ── Hora actual ────────────────────────────────────────────────────
function nowHM(){ return new Date().toLocaleTimeString('es-CO',{hour:'2-digit',minute:'2-digit'}); }

// ── Renderizar markdown básico ─────────────────────────────────────
function renderMD(text){
    return text
        .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
        .replace(/\*\*(.+?)\*\*/g,'<strong>$1</strong>')
        .replace(/\*(.+?)\*/g,'<em>$1</em>')
        .replace(/`(.+?)`/g,'<code>$1</code>')
        .replace(/^###\s(.+)$/gm,'<strong>$1</strong>')
        .replace(/^##\s(.+)$/gm,'<strong>$1</strong>')
        .replace(/^- (.+)$/gm,'• $1')
        .replace(/\n/g,'<br>');
}

// ── Añadir burbuja al DOM ──────────────────────────────────────────
function addBubble(role, text, isTyping=false){
    const wrap = document.createElement('div');
    wrap.className = 'msg-bubble' + (role==='user' ? ' user' : '') + (isTyping ? ' typing-bubble' : '');
    if(isTyping) wrap.id = 'typingBubble';

    const av = document.createElement('div');
    av.className = 'bubble-avatar ' + (role==='user' ? 'user-av' : 'ai');
    av.textContent = role==='user' ? userName : '🧬';

    const cnt = document.createElement('div');
    cnt.className = 'bubble-content ' + (role==='user' ? 'user' : 'ai');

    if(isTyping){
        cnt.innerHTML = '<div class="typing-dots"><span></span><span></span><span></span></div>';
    } else {
        cnt.innerHTML = (role==='user'
            ? text.replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>')
            : renderMD(text))
            + `<div class="bubble-ts">${nowHM()}</div>`;
    }

    wrap.appendChild(av);
    wrap.appendChild(cnt);
    const container = document.getElementById('chatMessages');
    container.appendChild(wrap);
    container.scrollTop = container.scrollHeight;
    return wrap;
}

// ── Enviar mensaje ─────────────────────────────────────────────────
async function sendMessage(){
    const input = document.getElementById('chatInput');
    const text  = input.value.trim();
    if(!text) return;

    // Ocultar sugerencias
    document.getElementById('suggestions').style.display = 'none';

    // Agregar al historial y mostrar burbuja del usuario
    history.push({ role:'user', content: text });
    addBubble('user', text);
    input.value = '';
    input.style.height = 'auto';

    // Bloquear botón y mostrar typing
    const btn = document.getElementById('btnSend');
    btn.disabled = true;
    const typing = addBubble('assistant', '', true);

    try {
        const res = await fetch('../ajax/bio_ia_chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ history })
        });
        const data = await res.json();
        typing.remove();

        if(data.ok){
            history.push({ role:'assistant', content: data.reply });
            addBubble('assistant', data.reply);
        } else {
            addBubble('assistant', '⚠️ ' + (data.err || 'Error desconocido'));
        }
    } catch(e){
        typing.remove();
        addBubble('assistant', '⚠️ Error de conexión. Intenta de nuevo.');
    }

    btn.disabled = false;
    input.focus();
}

// ── Limpiar chat ───────────────────────────────────────────────────
function clearChat(){
    history.length = 0;
    const c = document.getElementById('chatMessages');
    c.innerHTML = `
    <div class="msg-bubble">
      <div class="bubble-avatar ai">🧬</div>
      <div class="bubble-content ai">
        <p>Chat reiniciado. ¿En qué tema de biología puedo ayudarte? 🌿</p>
        <div class="bubble-ts">${nowHM()}</div>
      </div>
    </div>`;
    document.getElementById('suggestions').style.display = 'flex';
}

// ── Tema ───────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function(){
    const toggleBtn = document.querySelector('.theme-toggle');
    if(!toggleBtn) return;
    toggleBtn.addEventListener('click', function(){
        const nuevo = document.documentElement.getAttribute('data-tema')==='dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-tema', nuevo);
        fetch('../ajax/cambiar_tema.php',{
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:'tema='+nuevo
        });
    });
});
</script>
</body>
</html>
