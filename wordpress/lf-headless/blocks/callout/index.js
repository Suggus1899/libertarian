(function (blocks, element, blockEditor, components) {
  var el = element.createElement;
  var RichText = blockEditor.RichText;
  var InspectorControls = blockEditor.InspectorControls;
  var useBlockProps = blockEditor.useBlockProps;
  var PanelBody = components.PanelBody;
  var SelectControl = components.SelectControl;
  var TextControl = components.TextControl;

  function CalloutEdit(props) {
    var attrs = props.attributes;
    var variant = attrs.variant || 'quote';
    var cite = attrs.cite || '';
    var blockProps = useBlockProps({
      className: 'callout',
      'data-variant': variant,
    });

    return el(
      element.Fragment,
      null,
      el(
        InspectorControls,
        null,
        el(
          PanelBody,
          { title: 'Opciones del Callout', initialOpen: true },
          el(SelectControl, {
            label: 'Variante',
            value: variant,
            options: [
              { label: 'Cita (Dorado)', value: 'quote' },
              { label: 'Información (Azul)', value: 'info' },
              { label: 'Advertencia (Ámbar)', value: 'warning' },
            ],
            onChange: function (val) {
              props.setAttributes({ variant: val });
            },
          }),
          el(TextControl, {
            label: 'Autor / Fuente (opcional)',
            value: cite,
            placeholder: 'Ej. F. A. Hayek',
            onChange: function (val) {
              props.setAttributes({ cite: val });
            },
          })
        )
      ),
      el(
        'blockquote',
        blockProps,
        el(RichText, {
          tagName: 'p',
          value: attrs.content,
          placeholder: 'Escribe la cita o nota destacada...',
          onChange: function (val) {
            props.setAttributes({ content: val });
          },
        }),
        cite
          ? el('footer', { className: 'callout-cite' }, '— ' + cite)
          : null
      )
    );
  }

  blocks.registerBlockType('lf/callout', {
    edit: CalloutEdit,

    save: function (props) {
      var attrs = props.attributes;
      var variant = attrs.variant || 'quote';
      var cite = (attrs.cite || '').trim();
      var blockProps = blockEditor.useBlockProps.save({
        className: 'callout',
        'data-variant': variant,
      });

      return el(
        'blockquote',
        blockProps,
        el(RichText.Content, { tagName: 'p', value: attrs.content }),
        cite ? el('footer', { className: 'callout-cite' }, '— ' + cite) : null
      );
    },
  });
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components);
