/* Runs inside every game that Game Management shows in a sandbox, before the game itself. See App\Services\Games\GameFrame. */
(function () {
  function memory() {
    var data = new Map(), own = {
      getItem: function (k) { return data.has(String(k)) ? data.get(String(k)) : null; },
      setItem: function (k, v) { data.set(String(k), String(v)); },
      removeItem: function (k) { data.delete(String(k)); },
      clear: function () { data.clear(); },
      key: function (i) { return Array.from(data.keys())[i] || null; }
    };
    return new Proxy(own, {
      get: function (t, k) { return k === 'length' ? data.size : k in t ? t[k] : data.has(k) ? data.get(k) : undefined; },
      set: function (t, k, v) { data.set(String(k), String(v)); return true; },
      deleteProperty: function (t, k) { data.delete(String(k)); return true; },
      has: function (t, k) { return k in t || data.has(k); },
      ownKeys: function () { return Array.from(data.keys()); },
      getOwnPropertyDescriptor: function (t, k) { return data.has(k) ? { value: data.get(k), writable: true, enumerable: true, configurable: true } : undefined; }
    });
  }
  ['localStorage', 'sessionStorage'].forEach(function (name) {
    try { window[name].length; } catch (e) { Object.defineProperty(window, name, { value: memory(), configurable: true }); }
  });
  try { document.cookie; } catch (e) { Object.defineProperty(document, 'cookie', { get: function () { return ''; }, set: function () {}, configurable: true }); }

  // a page inside the game that is written with srcdoc is closed off from the game itself as well, so it gets this script too
  var doc = Object.getOwnPropertyDescriptor(HTMLIFrameElement.prototype, 'srcdoc');
  var share = '<script>' + document.currentScript.text + '<\/script>';
  Object.defineProperty(HTMLIFrameElement.prototype, 'srcdoc', { configurable: true, enumerable: true, get: doc.get, set: function (html) {
    html = String(html);
    var head = /<head\b[^>]*>|<html\b[^>]*>|<!doctype[^>]*>/i.exec(html), at = head ? head.index + head[0].length : 0;
    doc.set.call(this, html.slice(0, at) + share + html.slice(at));
  } });

  function tell(type) { if (parent !== window) parent.postMessage({ psframe: 1, type: type }, '*'); }
  addEventListener('error', function (e) { if (e.message || (e.target && e.target.tagName === 'SCRIPT')) tell('error'); }, true);
  addEventListener('unhandledrejection', function () { tell('error'); });
  addEventListener('DOMContentLoaded', function () { tell('ready'); });
})();
