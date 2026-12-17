/**
 * Alpine component that renders a PDF in the page with pdf.js: a canvas per
 * page for the picture and a text layer on top, so the text can be selected
 * and read aloud. pdf.js is loaded only on pages that show a PDF.
 */

const RENDER_MARGIN = '800px';

let pdfJsPromise = null;

/**
 * Load pdf.js and its worker once per page, however many PDFs it shows.
 */
function loadPdfJs() {
    pdfJsPromise ??= Promise.all([
        import('pdfjs-dist'),
        import('pdfjs-dist/build/pdf.worker.min.mjs?worker'),
    ]).then(([pdfjs, { default: PdfWorker }]) => {
        pdfjs.GlobalWorkerOptions.workerPort = new PdfWorker();

        return pdfjs;
    });

    return pdfJsPromise;
}

export default (url) => {
    // Kept outside Alpine's reactive data: pdf.js objects use private fields,
    // which do not work through Alpine's proxies.
    const pages = [];
    let observer = null;
    let resizeObserver = null;
    let width = 0;

    return {
        status: 'loading', // loading | ready | error
        pageCount: 0,

        init() {
            this.$el.readAloudReady = this.load();
            this.$el.readAloudReady.catch(() => {});
        },

        destroy() {
            observer?.disconnect();
            resizeObserver?.disconnect();
        },

        async load() {
            try {
                const pdfjs = await loadPdfJs();

                const pdf = await pdfjs.getDocument({ url, disableRange: true, disableStream: true }).promise;
                this.pageCount = pdf.numPages;
                width = this.$refs.pages.clientWidth;

                observer = new IntersectionObserver((entries) => {
                    entries.filter((entry) => entry.isIntersecting)
                        .forEach((entry) => this.renderCanvas(entry.target.pdfPage));
                }, { root: this.$refs.scroller, rootMargin: RENDER_MARGIN });

                for (let number = 1; number <= pdf.numPages; number++) {
                    const page = await pdf.getPage(number);
                    const entry = this.addPage(page);
                    const textLayer = new pdfjs.TextLayer({
                        textContentSource: page.streamTextContent(),
                        container: entry.textLayer,
                        viewport: page.getViewport({ scale: entry.scale }),
                    });
                    await textLayer.render();
                    observer.observe(entry.element);
                }

                resizeObserver = new ResizeObserver(() => this.relayout());
                resizeObserver.observe(this.$refs.pages);
                this.status = 'ready';
            } catch (error) {
                console.error(error);
                this.status = 'error';
                throw error;
            }
        },

        addPage(page) {
            const base = page.getViewport({ scale: 1 });
            const element = document.createElement('div');
            element.className = 'pdf-page';

            const canvas = document.createElement('canvas');
            canvas.setAttribute('aria-hidden', 'true');

            const textLayer = document.createElement('div');
            textLayer.className = 'textLayer';
            textLayer.dataset.readRoot = '';

            element.append(canvas, textLayer);
            this.$refs.pages.append(element);

            const entry = { page, base, element, canvas, textLayer, scale: 1, renderedScale: null, task: null };
            element.pdfPage = entry;
            pages.push(entry);
            this.size(entry);

            return entry;
        },

        size(entry) {
            entry.scale = width / entry.base.width;
            entry.element.style.setProperty('--total-scale-factor', entry.scale);
            entry.element.style.width = `${width}px`;
            entry.element.style.height = `${entry.base.height * entry.scale}px`;
        },

        relayout() {
            const newWidth = this.$refs.pages.clientWidth;
            if (Math.abs(newWidth - width) < 2) {
                return;
            }
            width = newWidth;
            pages.forEach((entry) => {
                this.size(entry);
                const box = entry.element.getBoundingClientRect();
                const view = this.$refs.scroller.getBoundingClientRect();
                if (box.bottom > view.top - 800 && box.top < view.bottom + 800) {
                    this.renderCanvas(entry);
                }
            });
        },

        async renderCanvas(entry) {
            if (!entry || entry.renderedScale === entry.scale) {
                return;
            }
            entry.task?.cancel();

            const ratio = window.devicePixelRatio || 1;
            const viewport = entry.page.getViewport({ scale: entry.scale });
            const canvas = document.createElement('canvas');
            canvas.width = Math.floor(viewport.width * ratio);
            canvas.height = Math.floor(viewport.height * ratio);
            canvas.setAttribute('aria-hidden', 'true');

            entry.task = entry.page.render({
                canvas,
                viewport,
                transform: ratio === 1 ? undefined : [ratio, 0, 0, ratio, 0, 0],
            });

            try {
                await entry.task.promise;
                entry.canvas.replaceWith(canvas);
                entry.canvas = canvas;
                entry.renderedScale = entry.scale;
            } catch (error) {
                if (error?.name !== 'RenderingCancelledException') {
                    console.error(error);
                }
            }
        },
    };
};
