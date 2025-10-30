(function($){
  const btn = $('#rummet-ia-fab');
  const chat = $('#rummet-ia-chat');
  const input = $('#rummet-ia-input');
  const send = $('#rummet-ia-send');
  const msgs = $('.rummet-ia-messages');

  $(function(){
    const o = RUMMET_IA_OPTS.btn;
    btn.text(RUMMET_IA_OPTS.btn.text)
      .css({'--rummet-ia-bg':o.bg,'--rummet-ia-color':o.color,'--rummet-ia-radius':o.radius,'--rummet-ia-y':o.y})
      .addClass('rummet-ia-size-'+(o.size||'M'));
    if (o.shadow) btn.css('box-shadow','0 8px 24px rgba(0,0,0,.25)');
  });

  btn.on('click', function(){
    chat.toggle();
    const expanded = chat.is(':visible');
    btn.attr('aria-expanded', expanded);
    chat.attr('aria-hidden', !expanded);
    if (expanded) input.focus();
  });

  $('.rummet-ia-close').on('click', ()=> { chat.hide(); btn.attr('aria-expanded', false); });

  function pushUser(text){ msgs.append($('<div/>', {class:'rummet-ia-user-msg', text:text})); }
  function pushBot(text){ msgs.append($('<div/>', {class:'rummet-ia-bot-msg', text:text})); }

  function sendQuery(){
    const q = input.val().trim();
    if (!q) return;
    pushUser(q);
    input.val('');
    pushBot('Buscando propiedades…');
    $.post(RUMMET_IA_OPTS.ajax, { action:'rummet_ia_ai', nonce:RUMMET_IA_OPTS.nonce, q }, function(res){
      if (!res || !res.success) {
        pushBot(res?.data?.msg || 'No pude entender la búsqueda.');
        return;
      }
      window.location.href = res.data.url;
    });
  }

  send.on('click', sendQuery);
  input.on('keydown', function(e){ if (e.key === 'Enter') sendQuery(); });

})(jQuery);
