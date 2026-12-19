(() => {
  const choose = document.getElementById('lf_choose_pdf');
  if (!choose) return;
  const input = document.getElementById('lf_pdf');
  const label = document.getElementById('lf_pdf_name');
  choose.addEventListener('click', () => {
    const frame = window.wp.media({ title: choose.textContent, library: { type: 'application/pdf' }, multiple: false });
    frame.on('select', () => {
      const file = frame.state().get('selection').first().toJSON();
      input.value = file.id;
      label.textContent = [file.filename, file.filesizeHumanReadable].join(' ');
    });
    frame.open();
  });
  document.getElementById('lf_remove_pdf').addEventListener('click', () => {
    input.value = '0';
    label.textContent = '';
  });
})();
