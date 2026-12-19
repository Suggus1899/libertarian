(function (blocks, element, blockEditor, components, data) {
  var el = element.createElement;
  var Fragment = element.Fragment;
  var InnerBlocks = blockEditor.InnerBlocks;
  var InspectorControls = blockEditor.InspectorControls;
  var useBlockProps = blockEditor.useBlockProps;
  var PanelBody = components.PanelBody;
  var SelectControl = components.SelectControl;
  var ToggleControl = components.ToggleControl;
  var noticesStore = data && typeof data.dispatch === 'function' ? data.dispatch('core/notices') : null;
  var allowedInnerBlocks = [
    'core/heading',
    'core/paragraph',
    'core/image',
    'core/list',
    'core/list-item',
    'core/buttons',
    'core/button',
    'core/columns',
    'core/column',
    'core/group',
    'core/quote',
    'core/separator',
    'core/spacer',
    'core/file',
    'lf/callout'
  ];

  function sectionClasses(attributes) {
    var cols = Number(attributes.columns || 1);
    var classes = [
      'lf-page-section',
      'lf-page-section--' + (attributes.background || 'plain'),
      'lf-page-section--' + (attributes.width || 'contained')
    ];
    if (cols === 2 || cols === 3) classes.push('lf-page-section--cols-' + cols);
    if (attributes.textAlign === 'center') classes.push('lf-page-section--align-center');
    if (attributes.hidden) classes.push('lf-page-section--hidden');
    return classes.join(' ');
  }

  blocks.registerBlockType('lf/page-section', {
    edit: function Edit(props) {
      var attrs = props.attributes;
      var blockProps = useBlockProps({
        className: sectionClasses(attrs),
        'data-lf-kind': attrs.kind || 'content',
        'data-lf-hidden': attrs.hidden ? 'true' : 'false'
      });

      return el(
        Fragment,
        null,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: 'Diseño de la sección', initialOpen: true },
            el(SelectControl, {
              label: 'Tipo de sección',
              value: attrs.kind || 'content',
              options: [
                { label: 'Presentación', value: 'hero' },
                { label: 'Contenido', value: 'content' },
                { label: 'Tarjetas o columnas', value: 'cards' },
                { label: 'Llamada a la acción', value: 'cta' },
                { label: 'Contenido legal', value: 'legal' }
              ],
              onChange: function (value) { props.setAttributes({ kind: value }); }
            }),
            el(SelectControl, {
              label: 'Fondo',
              value: attrs.background || 'plain',
              options: [
                { label: 'Blanco', value: 'plain' },
                { label: 'Gris claro', value: 'soft' },
                { label: 'Dorado suave', value: 'gold' },
                { label: 'Negro', value: 'dark' }
              ],
              onChange: function (value) { props.setAttributes({ background: value }); }
            }),
            el(SelectControl, {
              label: 'Ancho del contenido',
              value: attrs.width || 'contained',
              options: [
                { label: 'Estrecho', value: 'contained' },
                { label: 'Amplio', value: 'wide' },
                { label: 'Completo', value: 'full' }
              ],
              onChange: function (value) { props.setAttributes({ width: value }); }
            }),
            el(SelectControl, {
              label: 'Columnas',
              value: String(attrs.columns || 1),
              options: [
                { label: '1 columna', value: '1' },
                { label: '2 columnas', value: '2' },
                { label: '3 columnas', value: '3' }
              ],
              onChange: function (value) { props.setAttributes({ columns: Number(value) || 1 }); }
            }),
            el(SelectControl, {
              label: 'Alineación del texto',
              value: attrs.textAlign || 'left',
              options: [
                { label: 'Izquierda', value: 'left' },
                { label: 'Centrada', value: 'center' }
              ],
              onChange: function (value) { props.setAttributes({ textAlign: value }); }
            }),
            el(ToggleControl, {
              label: 'Ocultar en el sitio publicado',
              checked: Boolean(attrs.hidden),
              help: 'La sección seguirá visible aquí para poder editarla.',
              onChange: function (value) { props.setAttributes({ hidden: value }); }
            })
          )
        ),
        el(
          'section',
          blockProps,
          el('div', { className: 'lf-page-section__inner' },
            el(InnerBlocks, { allowedBlocks: allowedInnerBlocks })
          )
        )
      );
    },

    save: function (props) {
      var attrs = props.attributes;
      var blockProps = useBlockProps.save({
        className: sectionClasses(attrs),
        'data-lf-kind': attrs.kind || 'content',
        'data-lf-hidden': attrs.hidden ? 'true' : 'false'
      });

      return el(
        'section',
        blockProps,
        el('div', { className: 'lf-page-section__inner' }, el(InnerBlocks.Content))
      );
    }
  });

  if (data && typeof data.subscribe === 'function') {
    var previousSignature = '';
    data.subscribe(function () {
      var postEditor = data.select('core/editor');
      if (!postEditor || postEditor.getCurrentPostType() !== 'page') return;
      var editor = data.select('core/block-editor');
      if (!editor || !editor.getBlocks) return;
      var allBlocks = editor.getBlocks();
      var allowed = allowedInnerBlocks.concat(['lf/page-section']);
      var unsupported = [];
      var h1Count = 0;
      var previousHeadingLevel = 0;
      var headingJump = false;
      var missingAlt = false;

      function inspect(blocksList) {
        blocksList.forEach(function (block) {
          if (!allowed.includes(block.name)) unsupported.push(block.name);
          if (block.name === 'core/heading') {
            var level = Number((block.attributes && block.attributes.level) || 2);
            if (level === 1) h1Count += 1;
            if (previousHeadingLevel > 0 && level - previousHeadingLevel > 1) {
              headingJump = true;
            }
            previousHeadingLevel = level;
          }
          if (block.name === 'core/image' && block.attributes && block.attributes.url && !String(block.attributes.alt || '').trim()) {
            missingAlt = true;
          }
          if (block.innerBlocks) inspect(block.innerBlocks);
        });
      }

      inspect(allBlocks);
      var messages = [];
      if (unsupported.length) messages.push('Hay bloques incompatibles. Sustitúyelos antes de publicar.');
      if (h1Count > 1) messages.push('La página tiene más de un título principal H1.');
      if (headingJump) messages.push('Evita saltos de jerarquía en los encabezados (usa niveles consecutivos).');
      if (missingAlt) messages.push('Añade texto alternativo (alt) descriptivo en todas las imágenes.');
      var signature = messages.join('|');
      if (signature === previousSignature) return;
      previousSignature = signature;
      if (noticesStore && typeof noticesStore.removeNotice === 'function') {
        noticesStore.removeNotice('lf-page-block-warning');
      }
      if (signature && noticesStore && typeof noticesStore.createNotice === 'function') {
        noticesStore.createNotice('warning', messages.join(' '), {
          id: 'lf-page-block-warning',
          isDismissible: true
        });
      }
    });
  }
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.data);
