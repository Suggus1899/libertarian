(function (blocks, element, blockEditor, components, data) {
  var el = element.createElement;
  var Fragment = element.Fragment;
  var InnerBlocks = blockEditor.InnerBlocks;
  var InspectorControls = blockEditor.InspectorControls;
  var useBlockProps = blockEditor.useBlockProps;
  var PanelBody = components.PanelBody;
  var SelectControl = components.SelectControl;
  var ToggleControl = components.ToggleControl;
  var createNotice = data.dispatch('core/notices').createNotice;
  var removeNotice = data.dispatch('core/notices').removeNotice;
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
    'lf/callout'
  ];

  function sectionClasses(attributes) {
    var classes = [
      'lf-page-section',
      'lf-page-section--' + (attributes.background || 'plain'),
      'lf-page-section--' + (attributes.width || 'contained')
    ];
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

      function inspect(blocksList) {
        blocksList.forEach(function (block) {
          if (!allowed.includes(block.name)) unsupported.push(block.name);
          if (block.name === 'core/heading' && Number(block.attributes.level) === 1) h1Count += 1;
          if (block.innerBlocks) inspect(block.innerBlocks);
        });
      }

      inspect(allBlocks);
      var messages = [];
      if (unsupported.length) messages.push('Hay bloques incompatibles. Sustitúyelos antes de publicar.');
      if (h1Count > 1) messages.push('La página tiene más de un título principal H1.');
      var signature = messages.join('|');
      if (signature === previousSignature) return;
      previousSignature = signature;
      removeNotice('lf-page-block-warning');
      if (signature) {
        createNotice('warning', messages.join(' '), {
          id: 'lf-page-block-warning',
          isDismissible: true
        });
      }
    });
  }
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.data);
