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
    /* The whole field has to be visible at once, also in a low window: a laptop, or a phone held sideways.
       width: the field is never wider than its height allows. fill: the frame of the game is as high as the window. */
    var width = function (box, ratio, most) { return box + '{max-width:min(' + (most || '100%') + ',100%,max(260px,calc((100vh - 14px)*' + ratio + ')))!important;margin-left:auto!important;margin-right:auto!important}'; };
    var fill = function (box) { return '@media(max-height:700px){' + box + '{height:calc(100vh - 12px)!important;min-height:0!important}}'; };
    var board = function (box, most) { return box + '{max-width:min(' + most + 'px,100%,max(260px,calc(100vh - 14px)))!important}'; };
    var tap = function (box) { return '@media(max-width:1180px){' + box + '{min-height:38px}}'; };
    var low = '@media(max-height:560px){.game-viewport{min-height:0!important;height:auto!important;padding-top:6px!important;padding-bottom:6px!important}}';
    var FIT = {
      'ball-pool': width('.canvas-shell', 2), 'bull-rush': width('.canvas-shell', 920 / 560), 'clumsy-bird': width('.canvas-shell', 900 / 560),
      'ping-pong': width('.canvas-shell', 1.6) + tap('.diff-btn,#inputPlayerName'), snake: width('.canvas-shell', 22 / 16), 'pac-man': width('.canvas-wrapper', 570 / 630, '570px'),
      'snaker-io': '#arenaShell{height:min(500px,calc(100vh - 14px))!important}', 'candy-crush': board('#board', 520) + '@media(max-height:400px){#board .candy-cell{font-size:20px}}@media(max-width:700px){#board{grid-template-columns:repeat(8,minmax(0,1fr))!important}#board .candy-cell{min-width:0;padding:0}.nav-left>span:last-child{display:none}.nav-left,.nav-right{white-space:nowrap}}', 'block-blast': board('#boardGrid', 440),
      'tic-tac-toe': low + board('.board-frame', 390), 'connect-four': low + '.board-stage{max-width:min(560px,100%,max(270px,calc((100vh - 60px)*1.16)))!important}' + tap('.diff-btn,#btn-swap-sides,#btn-reset-scores,#input-p1-name,#input-p2-name') + '@media(max-width:600px){:has(>.name-inputs){flex-wrap:wrap}.name-inputs{flex:1 1 100%!important}.name-field{flex:1 1 0!important;min-width:0}.name-field input{min-width:0;width:100%}}',
      '2048': low + '@media(max-width:380px){h1.g2048-title{font-size:42px!important}}@media(max-width:345px){.g2048-container{zoom:.86}}@media(max-height:560px) and (min-width:561px){.g2048-container{zoom:.62}}', bingo: tap('#bingoClaimBtn,#toggleMasterBtn,#autoDabBtn,#undoDabBtn,#newCardBtn'),
      'clatter-street': fill('.star-frame-wrap'), 'feather-rally': fill('.star-frame-wrap'), 'star-circuit': fill('.star-frame-wrap'), 'till-town': fill('.star-frame-wrap'), 'last-delivery': fill('.game-viewport')
    };
    var st = document.createElement('style');
    st.textContent = '.top-bar,.topbar{display:none!important}@media(max-height:560px){.page-shell{padding-top:6px!important}.game-viewport:has(.canvas-shell){min-height:0!important;height:auto!important;padding:4px!important}}' 
      /* on a phone the field needs no empty band above and below it */
      + '@media(max-width:700px){.game-viewport:has(.canvas-shell,.board-stage){min-height:0!important;height:auto!important}}' + (FIT[ID] || '');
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
