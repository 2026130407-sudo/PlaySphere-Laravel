/* PlaySphere game bridge. Loaded by every supplied game (data-game = catalogue id).
   It reports ONLY genuine completion events to the PlaySphere page that hosts the game:
   a win / cleared level / solved puzzle / milestone that the game itself declares.
   Loading, closing or refreshing never reports anything. The parent validates the message
   (source window, game id, type) and the central ledger de-duplicates the reward. */
(function () {
  var tag = document.currentScript;
  var ID = tag && tag.getAttribute('data-game');
  if (!ID || window.PSBridge) return;
  var t0 = Date.now(), n = 0;
  var embedded = window.parent !== window;

  function send(o) {
    o = o || {};
    if (!embedded) return;
    parent.postMessage({
      psgame: 1, type: 'complete', game: ID,
      score: Math.max(0, Math.min(1e9, +o.score || 0)),
      secs: Math.round((Date.now() - t0) / 1000), n: ++n
    }, '*');
  }
  window.PSBridge = { complete: send, game: ID };

  /* Games that already publish their own result events: only a win counts. */
  var WIN = /^(win|won|victory|complete|completed|solved|clear|cleared)$/i;
  ['playsphere:game-result', 'playsphere:game_result', 'questerra:game-result'].forEach(function (name) {
    window.addEventListener(name, function (e) {
      var d = e.detail || {};
      if (WIN.test(String(d.result || ''))) send({ score: d.score });
    });
  });

  /* Hub pages wrap the real game in an iframe that posts results to the hub:
     accept them only from this page's own frames and only when they report a win. */
  window.addEventListener('message', function (e) {
    var d = e.data;
    if (!d || typeof d !== 'object' || e.source === window || e.source === window.parent) return;
    var own = Array.prototype.some.call(document.querySelectorAll('iframe'), function (f) { return f.contentWindow === e.source; });
    if (!own) return;
    if (d.type === 'cyberrecon:score' && d.won === true) send({ score: d.score });
    else if (d.type === 'runrun:end' && d.won === true) send({ score: d.score });
    else if (d.type === 'sudoku:win') send({ score: d.score });
    else if (d.type === 'psgame:complete') send({ score: d.score });
  });

  /* Inside PlaySphere, hide the game's own portal header so the game gets the space. */
  if (embedded) {
    var st = document.createElement('style');
    st.textContent = '.top-bar,.topbar{display:none!important}';
    (document.head || document.documentElement).appendChild(st);
  }

  /* The ranking table inside a game shows made-up rivals of that game. Say so, because the real leaderboard is on the Community page. */
  document.addEventListener('DOMContentLoaded', function () {
    var list = document.querySelector('#leaderboardList,#stdLeaderboardList');
    if (!list || ID === 'connect-four') return;
    var p = document.createElement('p');
    p.textContent = 'Made-up rivals of this game, not PlaySphere players.';
    p.style.cssText = 'margin:0 0 8px;font-size:12px;line-height:1.4;opacity:.85';
    list.parentNode.insertBefore(p, list);
  });
})();
