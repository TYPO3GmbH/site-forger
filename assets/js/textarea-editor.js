import { loadEditor } from './editor.js';

/**
 * An Ace editor in the place of each textarea with "data-editor", the mode of the editor.
 */
function initializeEditor(ace, textarea) {
    const style = window.getComputedStyle(textarea);
    const editDiv = document.createElement('div');
    // Same size as the content box of the textarea it replaces
    const paddingX = parseFloat(style.paddingLeft) + parseFloat(style.paddingRight);
    const paddingY = parseFloat(style.paddingTop) + parseFloat(style.paddingBottom);
    editDiv.style.width = (textarea.clientWidth - paddingX) + 'px';
    editDiv.style.height = (textarea.clientHeight - paddingY) + 'px';
    textarea.before(editDiv);
    textarea.style.display = 'none';

    const editor = ace.edit(editDiv);
    editor.renderer.setShowGutter(true);
    editor.setShowPrintMargin(false);
    // The syntax check workers are not part of the build
    editor.setOption('useWorker', false);
    editor.getSession().setValue(textarea.value);
    editor.getSession().setMode('ace/mode/' + textarea.dataset.editor);
    editor.setTheme('ace/theme/github');
    editor.setFontSize('18px');

    editor.getSession().on('change', function () {
        textarea.value = editor.getSession().getValue();
    });
}

for (const textarea of document.querySelectorAll('textarea[data-editor]')) {
    initializeEditor(await loadEditor(textarea.dataset.editor), textarea);
}
