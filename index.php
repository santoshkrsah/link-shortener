<?php
require_once __DIR__ . '/auth.php';

$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'login') {
        if (try_login((string)($_POST['password'] ?? ''))) { header('Location: ' . $_SERVER['REQUEST_URI']); exit; }
        $loginError = 'Wrong password.';
    } elseif ($action === 'logout') {
        logout();
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
}
// Short links live at the site root, one level above this tool's folder.
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'], 2)), '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Link Shortener</title>
<!-- Link preview in chats (WhatsApp, Telegram, Teams...). The address is the live site: change it with the domain. -->
<meta name="description" content="Turn a long link into a short one and count its clicks.">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Jugaad Box">
<meta property="og:title" content="Link Shortener · Jugaad Box">
<meta property="og:description" content="Turn a long link into a short one and count its clicks.">
<meta property="og:image" content="https://plush-chocolate-owl-35.hostingersite.com/link-shortener/og.png">
<meta property="og:image:width" content="256">
<meta property="og:image:height" content="256">
<meta name="twitter:card" content="summary">
<link rel="icon" type="image/svg+xml" href="favicon.svg">
<script src="../theme.js?v=4"></script>
<style>
  :root { --bg:#f6f7fb; --card:#fff; --ink:#1b1f2a; --muted:#6b7280; --line:#e5e7eb; --brand:#4f46e5; --brand-d:#4338ca; --ok:#059669; --err:#dc2626; }
  :root[data-theme="dark"] { --bg:#111113; --card:#1a1b1e; --ink:#ededf0; --muted:#a3a6ae; --line:#2e3035; --brand:#6366f1; --brand-d:#818cf8; }
  * { box-sizing: border-box; }
  body { margin:0; font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif; background:var(--bg); color:var(--ink); }
  header { padding:12px 16px; font-weight:700; font-size:18px; display:flex; justify-content:space-between; align-items:center; gap:12px; max-width:1280px; margin:0 auto; }
  header a { margin-right:14px !important; }
  header span { color:var(--brand); }
  main { max-width:1280px; margin:0 auto; padding:0 16px 40px; }
  h1 { font-size:26px; line-height:1.2; margin:12px 0 4px; }
  p.sub { color:var(--muted); margin:0 0 16px; }
  .card { background:var(--card); border:1px solid var(--line); border-radius:14px; padding:20px; }
  form { display:grid; gap:12px; }
  label { font-size:13px; color:var(--muted); display:block; margin-bottom:4px; }
  input { width:100%; padding:12px 14px; font:inherit; color:var(--ink); background:var(--bg); border:1px solid var(--line); border-radius:10px; }
  input:focus { outline:2px solid var(--brand); outline-offset:-1px; }
  .row { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
  @media (max-width:560px) { .row { grid-template-columns:1fr; } }
  .alias { display:flex; align-items:center; background:var(--bg); border:1px solid var(--line); border-radius:10px; }
  .alias span { padding-left:12px; color:var(--muted); white-space:nowrap; font-size:14px; }
  .alias input { border:0; background:transparent; padding-left:2px; }
  .alias input:focus { outline:none; }
  .alias:focus-within { outline:2px solid var(--brand); outline-offset:-1px; }
  button { font:inherit; cursor:pointer; border:0; border-radius:10px; padding:12px 18px; background:var(--brand); color:#fff; font-weight:600; }
  button:hover { background:var(--brand-d); }
  button.ghost { background:transparent; color:var(--ink); border:1px solid var(--line); padding:6px 12px; font-size:14px; font-weight:500; }
  button.ghost:hover { background:var(--bg); }
  button.danger { color:var(--err); }
  #msg, .err { min-height:22px; font-size:14px; }
  #msg.err, .err { color:var(--err); }
  #result { display:none; margin-top:14px; padding:14px; border:1px solid var(--ok); border-radius:10px; align-items:center; gap:12px; justify-content:space-between; flex-wrap:wrap; }
  #result a { color:var(--ok); font-weight:700; font-size:18px; word-break:break-all; }
  h2 { font-size:18px; margin:34px 0 12px; }
  .item { display:grid; grid-template-columns:1fr auto; gap:6px 16px; padding:14px 0; border-top:1px solid var(--line); }
  .item:first-child { border-top:0; }
  .short { font-weight:700; color:var(--brand); text-decoration:none; word-break:break-all; }
  .orig { color:var(--muted); font-size:14px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; grid-column:1; }
  .meta { grid-column:1; color:var(--muted); font-size:13px; }
  .actions { grid-column:2; grid-row:1 / span 3; display:flex; gap:8px; align-items:center; }
  .empty { color:var(--muted); text-align:center; padding:24px 0; }
  .login { max-width:380px; margin:12vh auto 0; }
  @media (min-width:900px) {
    #form { grid-template-columns:minmax(0,2fr) minmax(0,1.3fr) 160px; align-items:end; }
    #form .row { display:contents; }
    #msg { grid-column:1 / -1; }
    #msg:empty { display:none; }
  }
  @media (max-width:560px) {
    header { padding:14px 16px; font-size:18px; gap:10px; }
    header a { display:block; margin:0 0 4px !important; }
    header button { white-space:nowrap; }
    main { padding:0 12px 40px; }
    h1 { font-size:26px; margin-top:12px; }
    .card { padding:14px; }
    .item { grid-template-columns:minmax(0,1fr); }
    .actions { grid-column:1; grid-row:auto; }
  }
</style>
</head>
<body>
<?php if (!is_admin()): ?>
  <main>
    <div class="login card">
      <h1 style="font-size:24px;margin-top:0">🔗 Link<span style="color:var(--brand)">Short</span></h1>
      <form method="post">
        <input type="hidden" name="action" value="login">
        <div>
          <label for="password">Password</label>
          <input id="password" name="password" type="password" required autofocus>
        </div>
        <button type="submit">Log in</button>
        <div class="err"><?= htmlspecialchars($loginError, ENT_QUOTES) ?></div>
      </form>
    </div>
  </main>
<?php else: ?>
  <header>
    <div><a href="../" style="color:var(--muted);text-decoration:none;font-weight:500;font-size:14px;margin-right:14px">← All tools</a>🔗 Link<span>Short</span></div>
    <div style="display:flex;gap:8px;align-items:center"><span data-theme-slot></span><form method="post"><input type="hidden" name="action" value="logout"><button class="ghost" type="submit">Log out</button></form></div>
  </header>
  <main>
    <h1>Long link? Make it short.</h1>
    <p class="sub">Paste a link, optionally pick a custom name, and your short link is ready.</p>

    <div class="card">
      <form id="form">
        <div>
          <label for="url">Long link</label>
          <input id="url" type="text" placeholder="https://example.com/very/long/link" required autofocus>
        </div>
        <div class="row">
          <div>
            <label for="alias">Custom alias (optional)</label>
            <div class="alias"><span id="host"></span><input id="alias" type="text" placeholder="my-link" maxlength="30"></div>
          </div>
          <div style="align-self:end"><button type="submit" style="width:100%">Shorten</button></div>
        </div>
        <div id="msg"></div>
      </form>
      <div id="result"><a id="resLink" target="_blank" rel="noopener"></a><button class="ghost" id="resCopy" type="button">Copy</button></div>
    </div>

    <h2>Your links</h2>
    <div class="card" id="list"><div class="empty">Loading...</div></div>
  </main>

<script>
const $ = id => document.getElementById(id);
const base = location.origin + <?= json_encode($basePath) ?> + '/';
const H = { 'X-Requested-With': 'fetch' };
$('host').textContent = base.replace(/^https?:\/\//, '');

async function copy(text, btn) {
  try { await navigator.clipboard.writeText(text); } catch { const t = document.createElement('textarea'); t.value = text; document.body.append(t); t.select(); document.execCommand('copy'); t.remove(); }
  const old = btn.textContent; btn.textContent = 'Copied ✓'; setTimeout(() => btn.textContent = old, 1500);
}

function setMsg(text, isErr) { $('msg').textContent = text; $('msg').className = isErr ? 'err' : ''; }

async function load() {
  const res = await fetch('api.php', { headers: H });
  if (res.status === 401) { location.reload(); return; }
  const links = await res.json();
  const box = $('list'); box.textContent = '';
  if (!Array.isArray(links)) { box.innerHTML = '<div class="empty"></div>'; box.firstChild.textContent = links.error || 'Something went wrong.'; return; }
  if (!links.length) { box.innerHTML = '<div class="empty">No links yet. Create your first one above.</div>'; return; }
  for (const l of links) {
    const el = document.createElement('div'); el.className = 'item';
    const a = document.createElement('a'); a.className = 'short'; a.href = base + l.code; a.target = '_blank'; a.rel = 'noopener'; a.textContent = base + l.code;
    const orig = document.createElement('div'); orig.className = 'orig'; orig.textContent = l.url; orig.title = l.url;
    const meta = document.createElement('div'); meta.className = 'meta';
    meta.textContent = `${l.clicks} click${l.clicks === 1 ? '' : 's'} · ${new Date(l.created).toLocaleString()}`;
    const act = document.createElement('div'); act.className = 'actions';
    const c = document.createElement('button'); c.className = 'ghost'; c.textContent = 'Copy'; c.onclick = () => copy(base + l.code, c);
    const d = document.createElement('button'); d.className = 'ghost danger'; d.textContent = 'Delete';
    d.onclick = async () => { if (confirm('Delete this link?')) { await fetch('api.php?code=' + encodeURIComponent(l.code), { method: 'DELETE', headers: H }); load(); } };
    act.append(c, d);
    el.append(a, orig, meta, act); box.append(el);
  }
}

$('form').addEventListener('submit', async e => {
  e.preventDefault(); setMsg(''); $('result').style.display = 'none';
  const res = await fetch('api.php', { method: 'POST', headers: { ...H, 'Content-Type': 'application/json' }, body: JSON.stringify({ url: $('url').value, alias: $('alias').value }) });
  const data = await res.json();
  if (!res.ok) { setMsg(data.error || 'Something went wrong.', true); return; }
  const short = base + data.code;
  $('resLink').href = short; $('resLink').textContent = short;
  $('resCopy').onclick = () => copy(short, $('resCopy'));
  $('result').style.display = 'flex';
  $('url').value = ''; $('alias').value = '';
  load();
});

load();
</script>
<?php endif; ?>
</body>
</html>
