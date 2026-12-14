(() => {
  'use strict';
  const picker = document.querySelector('.md-logo-picker');
  if (!picker || !window.wp?.media) return;
  const input = picker.querySelector('input');
  const preview = picker.querySelector('.md-logo-preview');
  const remove = picker.querySelector('.md-logo-remove');
  let frame;
  picker.querySelector('.md-logo-select').addEventListener('click', () => {
    if (!frame) {
      frame = wp.media({ title: 'Логотип сайта', button: { text: 'Выбрать логотип' }, library: { type: 'image' }, multiple: false });
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        input.value = attachment.id;
        preview.src = attachment.sizes?.medium?.url || attachment.url;
        preview.style.display = '';
        remove.hidden = false;
        remove.style.display = '';
      });
      frame.on('open', () => {
        frame.state().get('selection').reset();
        if (Number(input.value)) frame.state().get('selection').add(wp.media.attachment(Number(input.value)));
      });
    }
    frame.open();
  });
  remove.addEventListener('click', () => {
    input.value = '0';
    preview.removeAttribute('src');
    preview.style.display = 'none';
    remove.hidden = true;
    remove.style.display = 'none';
  });
})();
