(function () {
  if (!window.wp || !window.wp.media) return;

  document.querySelectorAll('[data-lf-media-control]').forEach(function (control) {
    const input = control.querySelector('[data-lf-media-id]');
    const preview = control.querySelector('[data-lf-media-preview]');
    const selectButton = control.querySelector('[data-lf-media-select]');
    const clearButton = control.querySelector('[data-lf-media-clear]');
    let frame;

    selectButton.addEventListener('click', function () {
      if (!frame) {
        frame = window.wp.media({
          title: selectButton.textContent,
          button: { text: selectButton.textContent },
          library: { type: 'image' },
          multiple: false,
        });

        frame.on('select', function () {
          const attachment = frame.state().get('selection').first().toJSON();
          input.value = String(attachment.id);
          preview.replaceChildren();
          const image = document.createElement('img');
          image.src = attachment.url;
          image.alt = '';
          image.style.maxWidth = '240px';
          image.style.maxHeight = '100px';
          image.style.objectFit = 'contain';
          preview.appendChild(image);
        });
      }
      frame.open();
    });

    clearButton.addEventListener('click', function () {
      input.value = '0';
      preview.replaceChildren();
    });
  });
})();
