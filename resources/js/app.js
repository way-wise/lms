import Alpine from 'alpinejs';
import pdfViewer from './pdf-viewer';
import readAloud from './read-aloud';

Alpine.data('readAloud', readAloud);
Alpine.data('pdfViewer', pdfViewer);

/**
 * A small, dependency-free rich text editor. The HTML it produces is
 * sanitized on the server before it is stored.
 */
Alpine.data('richTextEditor', (initialHtml = '') => ({
    init() {
        this.$refs.editor.innerHTML = initialHtml || '<p><br></p>';
        this.sync();
    },

    exec(command, value = null) {
        this.$refs.editor.focus();
        document.execCommand(command, false, value);
        this.sync();
    },

    block(tag) {
        this.exec('formatBlock', `<${tag}>`);
    },

    link() {
        const url = window.prompt('Link URL (https://…)');

        if (url) {
            this.exec('createLink', url);
        }
    },

    sync() {
        const html = this.$refs.editor.innerHTML;
        this.$refs.input.value = this.$refs.editor.textContent.trim() === '' ? '' : html;
    },
}));

window.Alpine = Alpine;

Alpine.start();
