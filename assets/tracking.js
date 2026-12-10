/* MM Core: GA4 dataLayer events. No third-party code runs unless GTM is configured. */
(function () {
  var dl = (window.dataLayer = window.dataLayer || []);
  var ctx = window.mmPage || {};
  function push(event, extra) {
    var payload = { event: event, page_type: ctx.page_type || '', town: ctx.town || '', service: ctx.service || '' };
    for (var k in extra) if (Object.prototype.hasOwnProperty.call(extra, k)) payload[k] = extra[k];
    dl.push(payload);
  }
  function where(el) {
    if (el.closest('.mm-header')) return 'header';
    if (el.closest('.mm-mobilebar')) return 'mobile_bar';
    if (el.closest('.mm-hero')) return 'hero';
    if (el.closest('.mm-footer')) return 'footer';
    if (el.closest('.mm-sec--close')) return 'closing';
    return 'body';
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a) return;
    var href = a.getAttribute('href') || '';
    if (href.indexOf('tel:') === 0) push('click_to_call', { cta_location: where(a) });
    else if (/\/free-estimate\/?(#.*)?$/.test(href)) push('estimate_cta_click', { cta_location: where(a) });
  });
  var started = false;
  document.addEventListener('focusin', function (e) {
    if (!started && e.target.closest && e.target.closest('[data-mm-form]')) { started = true; push('form_start', {}); }
  });
  document.addEventListener('mm:step2', function (e) { push('form_step_2', { service: e.detail.service, town: e.detail.town }); });
  if (/\/thank-you\/?$/.test(location.pathname)) {
    var q = new URLSearchParams(location.search);
    if (q.get('service')) push('generate_lead', { service: q.get('service'), town: q.get('town') || '' });
  }
})();
