(function () {
  'use strict';

  function updateNamesForIndex(root, prefix, oldIndex, nextIndex) {
    var oldPrefix = prefix + '[' + oldIndex + ']';
    var newPrefix = prefix + '[' + nextIndex + ']';
    var idMap = {};

    root.querySelectorAll('[name]').forEach(function (field) {
      var oldName = field.getAttribute('name');
      if (!oldName || oldName.indexOf(oldPrefix) !== 0) return;
      var newName = newPrefix + oldName.slice(oldPrefix.length);
      field.setAttribute('name', newName);

      if (field.id) {
        var oldId = field.id;
        var newId = 'lf-field-' + newName.replace(/[\[\]]/g, '-');
        field.id = newId;
        idMap[oldId] = newId;
      }
    });

    root.querySelectorAll('[data-lf-repeater-name]').forEach(function (nested) {
      var nestedName = nested.getAttribute('data-lf-repeater-name');
      if (nestedName && nestedName.indexOf(oldPrefix) === 0) {
        nested.setAttribute('data-lf-repeater-name', newPrefix + nestedName.slice(oldPrefix.length));
      }
    });

    root.querySelectorAll('label[for]').forEach(function (label) {
      var target = label.getAttribute('for');
      if (idMap[target]) label.setAttribute('for', idMap[target]);
    });
  }

  function reindex(repeater) {
    var rows = repeater.querySelector('[data-lf-repeater-rows]');
    if (!rows) return;
    Array.prototype.forEach.call(rows.children, function (row, index) {
      var oldIndex = row.getAttribute('data-lf-repeater-index');
      if (oldIndex !== String(index)) {
        updateNamesForIndex(row, repeater.getAttribute('data-lf-repeater-name') || '', oldIndex, index);
      }
      row.setAttribute('data-lf-repeater-index', String(index));
      var label = row.querySelector('[data-lf-repeater-label]');
      if (label) label.textContent = (window.LF_PAGE_EDITOR && window.LF_PAGE_EDITOR.itemLabel || 'Item') + ' ' + (index + 1);
      row.querySelectorAll('[data-lf-repeater-up],[data-lf-repeater-down]').forEach(function (button) {
        button.disabled = button.hasAttribute('data-lf-repeater-up') ? index === 0 : index === rows.children.length - 1;
      });
    });
  }

  if (window.__LF_PAGE_EDITOR_TEST__) {
    window.__LF_PAGE_EDITOR_TEST__ = { reindex: reindex };
    return;
  }

  function addFromTemplate(repeater) {
    var template = repeater.querySelector('template[data-lf-repeater-template]');
    var rows = repeater.querySelector('[data-lf-repeater-rows]');
    if (!template || !rows || !template.content.firstElementChild) return;

    var index = rows.children.length;
    var fragment = template.content.cloneNode(true);
    var row = fragment.firstElementChild;
    row.querySelectorAll('[name]').forEach(function (field) {
      field.setAttribute('name', field.getAttribute('name').replaceAll('__INDEX__', String(index)));
      if (field.id) field.id = field.id.replaceAll('__INDEX__', String(index));
    });
    row.querySelectorAll('[data-lf-repeater-name]').forEach(function (nested) {
      nested.setAttribute('data-lf-repeater-name', nested.getAttribute('data-lf-repeater-name').replaceAll('__INDEX__', String(index)));
    });
    row.querySelectorAll('[data-lf-repeater-index]').forEach(function (item) {
      item.setAttribute('data-lf-repeater-index', item.getAttribute('data-lf-repeater-index').replaceAll('__INDEX__', String(index)));
    });
    row.querySelectorAll('label[for]').forEach(function (label) {
      label.setAttribute('for', label.getAttribute('for').replaceAll('__INDEX__', String(index)));
    });
    row.querySelectorAll('input,textarea').forEach(function (field) {
      if (field.type === 'checkbox' || field.type === 'radio') field.checked = false;
      else field.value = '';
    });
    rows.appendChild(fragment);
    reindex(repeater);
    announce(repeater, (window.LF_PAGE_EDITOR && window.LF_PAGE_EDITOR.addedLabel || 'Item added') + ' ' + (index + 1));
  }

  function announce(repeater, message) {
    var status = repeater.querySelector('[data-lf-page-repeater-status]');
    if (status) status.textContent = message;
  }

  document.addEventListener('click', function (event) {
    var add = event.target.closest('[data-lf-repeater-add]');
    if (add) {
      addFromTemplate(add.closest('[data-lf-page-repeater]'));
      return;
    }

    var action = event.target.closest('[data-lf-repeater-up],[data-lf-repeater-down],[data-lf-repeater-duplicate],[data-lf-repeater-remove]');
    if (!action) return;
    var repeater = action.closest('[data-lf-page-repeater]');
    var row = action.closest('[data-lf-repeater-item]');
    var rows = repeater && repeater.querySelector('[data-lf-repeater-rows]');
    if (!repeater || !row || !rows) return;

    if (action.hasAttribute('data-lf-repeater-up') && row.previousElementSibling) {
      rows.insertBefore(row, row.previousElementSibling);
      reindex(repeater);
      announce(repeater, window.LF_PAGE_EDITOR && window.LF_PAGE_EDITOR.movedLabel || 'Item moved');
    } else if (action.hasAttribute('data-lf-repeater-down') && row.nextElementSibling) {
      rows.insertBefore(row.nextElementSibling, row);
      reindex(repeater);
      announce(repeater, window.LF_PAGE_EDITOR && window.LF_PAGE_EDITOR.movedLabel || 'Item moved');
    } else if (action.hasAttribute('data-lf-repeater-duplicate')) {
      var clone = row.cloneNode(true);
      row.after(clone);
      reindex(repeater);
      announce(repeater, window.LF_PAGE_EDITOR && window.LF_PAGE_EDITOR.duplicatedLabel || 'Item duplicated');
    } else if (action.hasAttribute('data-lf-repeater-remove')) {
      row.remove();
      reindex(repeater);
      announce(repeater, window.LF_PAGE_EDITOR && window.LF_PAGE_EDITOR.removedLabel || 'Item removed');
    }
  });

  document.querySelectorAll('[data-lf-page-repeater]').forEach(reindex);
})();
