/**
 * Read a lesson aloud with the browser's built-in speech synthesis and
 * highlight the sentence (and, where the voice reports it, the word) being
 * spoken. Works on any element: rich text, or the text layer of a PDF.
 */

const BLOCK_TAGS = new Set([
    'P', 'LI', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'BLOCKQUOTE', 'PRE',
    'TR', 'DT', 'DD', 'FIGCAPTION', 'UL', 'OL', 'TABLE', 'HR',
]);

const MAX_CHUNK_LENGTH = 200;
const SENTENCE_HIGHLIGHT = 'read-aloud-sentence';
const WORD_HIGHLIGHT = 'read-aloud-word';

export const supportsSpeech = () => typeof window !== 'undefined' && 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window;

const supportsHighlights = () => typeof CSS !== 'undefined' && 'highlights' in CSS && typeof Highlight !== 'undefined';

/**
 * Flatten the text under the given roots into one string, remembering where
 * each text node sits in it so offsets can be turned back into DOM ranges.
 * Block elements become line breaks (so headings end a sentence) and <br>
 * becomes a space (PDF line ends).
 *
 * @returns {{ text: string, segments: Array<{ node: Text, start: number, end: number }> }}
 */
export function collectText(roots) {
    let text = '';
    const segments = [];
    let pending = '';

    const separate = (separator) => {
        if (separator === '\n' || pending === '') {
            pending = separator;
        }
    };

    roots.forEach((root, index) => {
        if (index > 0) {
            separate('\n');
        }

        const walker = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, {
            acceptNode(node) {
                if (node.nodeType === Node.ELEMENT_NODE && node.closest('[data-read-skip]')) {
                    return NodeFilter.FILTER_REJECT;
                }

                return NodeFilter.FILTER_ACCEPT;
            },
        });

        for (let node = walker.nextNode(); node; node = walker.nextNode()) {
            if (node.nodeType === Node.ELEMENT_NODE) {
                if (node.tagName === 'BR') {
                    separate(' ');
                } else if (BLOCK_TAGS.has(node.tagName)) {
                    separate('\n');
                }
                continue;
            }

            const value = node.nodeValue;
            if (!value) {
                continue;
            }

            if (pending && text !== '' && !/\s$/.test(text) && !/^\s/.test(value)) {
                text += pending;
            } else if (pending === '\n' && text !== '' && !text.endsWith('\n')) {
                text += '\n';
            }
            pending = '';

            segments.push({ node, start: text.length, end: text.length + value.length });
            text += value;
        }
    });

    return { text, segments };
}

/**
 * Split text into speakable chunks: sentences, with very long sentences cut
 * at a comma or space (some browsers stop speaking long utterances).
 *
 * @returns {Array<{ start: number, end: number, text: string }>}
 */
export function splitIntoChunks(text) {
    const sentences = [];

    if (typeof Intl !== 'undefined' && Intl.Segmenter) {
        const segmenter = new Intl.Segmenter(document.documentElement.lang || 'en', { granularity: 'sentence' });
        for (const { segment, index } of segmenter.segment(text)) {
            sentences.push({ start: index, end: index + segment.length });
        }
    } else {
        for (const match of text.matchAll(/[^.!?\n]+(?:[.!?]+|\n|$)/g)) {
            sentences.push({ start: match.index, end: match.index + match[0].length });
        }
    }

    const chunks = [];
    const push = (start, end) => {
        while (start < end && /\s/.test(text[start])) {
            start++;
        }
        while (end > start && /\s/.test(text[end - 1])) {
            end--;
        }
        if (end > start && /[\p{L}\p{N}]/u.test(text.slice(start, end))) {
            chunks.push({ start, end, text: text.slice(start, end).replace(/\s+/g, ' ') });
        }
    };

    for (let { start, end } of sentences) {
        while (end - start > MAX_CHUNK_LENGTH) {
            const window = text.slice(start, start + MAX_CHUNK_LENGTH);
            let cut = Math.max(window.lastIndexOf(', '), window.lastIndexOf('; '), window.lastIndexOf(': '));
            if (cut < MAX_CHUNK_LENGTH / 2) {
                cut = window.lastIndexOf(' ');
            }
            if (cut <= 0) {
                cut = MAX_CHUNK_LENGTH - 1;
            }
            push(start, start + cut + 1);
            start += cut + 1;
        }
        push(start, end);
    }

    return chunks;
}

/**
 * Turn offsets in the flattened text back into a DOM range.
 */
export function rangeFor(segments, start, end) {
    const first = segments.find((segment) => segment.end > start);
    const last = [...segments].reverse().find((segment) => segment.start < end);

    if (!first || !last) {
        return null;
    }

    const range = document.createRange();
    range.setStart(first.node, Math.max(0, start - first.start));
    range.setEnd(last.node, Math.min(last.node.nodeValue.length, end - last.start));

    return range;
}

function pickVoice() {
    const voices = window.speechSynthesis.getVoices();
    const lang = (document.documentElement.lang || 'en').toLowerCase().split('-')[0];
    const matching = voices.filter((voice) => voice.lang.toLowerCase().startsWith(lang));

    return matching.find((voice) => voice.default)
        ?? matching.find((voice) => voice.localService)
        ?? matching[0]
        ?? null;
}

function clearHighlights() {
    if (supportsHighlights()) {
        CSS.highlights.delete(SENTENCE_HIGHLIGHT);
        CSS.highlights.delete(WORD_HIGHLIGHT);
    }
}

function scrollRangeIntoView(range) {
    const rect = range.getBoundingClientRect();
    const element = range.startContainer.parentElement;

    if (!element || (rect.width === 0 && rect.height === 0)) {
        return;
    }

    const topLimit = 140;
    const bottomLimit = window.innerHeight - 40;
    let scroller = element.closest('[data-read-scroller]');

    if (scroller) {
        const box = scroller.getBoundingClientRect();
        if (rect.top < box.top + 8 || rect.bottom > box.bottom - 8) {
            scroller.scrollBy({ top: rect.top - box.top - box.height / 3, behavior: 'smooth' });
        }
        if (box.top > topLimit && box.bottom < bottomLimit) {
            return;
        }
    }

    if (rect.top < topLimit || rect.bottom > bottomLimit) {
        window.scrollBy({ top: rect.top - window.innerHeight / 3, behavior: 'smooth' });
    }
}

let activeReader = null;

/**
 * Alpine component: `x-data="readAloud"` with an `x-ref="content"` element
 * holding what should be read.
 */
export default () => ({
    supported: supportsSpeech(),
    status: 'idle', // idle | preparing | playing | paused
    message: '',
    chunks: [],
    segments: [],
    text: '',
    index: 0,
    rate: 1,
    currentText: '',
    run: 0,

    get isActive() {
        return this.status !== 'idle';
    },

    get progress() {
        return this.chunks.length ? Math.round((this.index / this.chunks.length) * 100) : 0;
    },

    init() {
        window.addEventListener('pagehide', () => this.stop());
    },

    async toggle() {
        if (this.status === 'playing') {
            return this.pause();
        }
        if (this.status === 'paused') {
            return this.resume();
        }

        return this.start();
    },

    async start(fromIndex = 0) {
        if (!this.supported) {
            return;
        }

        if (activeReader && activeReader !== this) {
            activeReader.stop();
        }
        activeReader = this;

        this.status = 'preparing';
        this.message = '';

        const content = this.$refs.content;
        const viewer = content.querySelector('[data-pdf-viewer]');
        if (viewer?.readAloudReady) {
            try {
                await viewer.readAloudReady;
            } catch {
                this.status = 'idle';
                this.message = 'The PDF could not be loaded, so it cannot be read aloud.';
                return;
            }
        }

        const roots = [...content.querySelectorAll('[data-read-root]')];
        const { text, segments } = collectText(roots.length ? roots : [content]);
        this.text = text;
        this.segments = segments;
        this.chunks = splitIntoChunks(text);

        if (this.chunks.length === 0) {
            this.status = 'idle';
            this.message = 'There is no readable text here. Scanned PDFs (images of text) cannot be read aloud.';
            return;
        }

        this.speakFrom(Math.min(fromIndex, this.chunks.length - 1));
    },

    speakFrom(index) {
        const run = ++this.run;
        window.speechSynthesis.cancel();

        if (index >= this.chunks.length) {
            this.finish();
            return;
        }

        this.index = index;
        this.status = 'playing';

        const chunk = this.chunks[index];
        this.currentText = chunk.text;
        this.highlight(chunk.start, chunk.end, true);

        const utterance = new SpeechSynthesisUtterance(chunk.text);
        utterance.rate = this.rate;
        utterance.lang = document.documentElement.lang || 'en';
        const voice = pickVoice();
        if (voice) {
            utterance.voice = voice;
        }

        utterance.onboundary = (event) => {
            if (run !== this.run || event.name === 'sentence') {
                return;
            }
            this.highlightWord(chunk, event.charIndex, event.charLength);
        };
        utterance.onend = () => {
            if (run === this.run && this.status === 'playing') {
                this.speakFrom(index + 1);
            }
        };
        utterance.onerror = (event) => {
            if (run !== this.run || ['interrupted', 'canceled'].includes(event.error)) {
                return;
            }
            this.message = 'Your browser could not play the voice. Check that your sound is on, or try another browser.';
            this.stop();
        };

        // Chrome can drop an utterance spoken in the same tick as cancel().
        setTimeout(() => {
            if (run === this.run) {
                window.speechSynthesis.speak(utterance);
            }
        }, 0);
    },

    /**
     * Map a word boundary inside the spoken (whitespace-collapsed) chunk back
     * to the flattened text and highlight it.
     */
    highlightWord(chunk, charIndex, charLength) {
        const original = this.text.slice(chunk.start, chunk.end);
        let spoken = 0;
        let offset = 0;

        while (offset < original.length && spoken < charIndex) {
            if (/\s/.test(original[offset])) {
                while (offset < original.length && /\s/.test(original[offset])) {
                    offset++;
                }
            } else {
                offset++;
            }
            spoken++;
        }

        const word = /^\S+/.exec(chunk.text.slice(charIndex));
        const length = charLength || (word ? word[0].length : 0);
        if (length > 0) {
            this.highlight(chunk.start + offset, Math.min(chunk.end, chunk.start + offset + length), false);
        }
    },

    highlight(start, end, isSentence) {
        const range = rangeFor(this.segments, start, end);
        if (!range || !supportsHighlights()) {
            return;
        }

        if (isSentence) {
            CSS.highlights.set(SENTENCE_HIGHLIGHT, new Highlight(range));
            CSS.highlights.delete(WORD_HIGHLIGHT);
            scrollRangeIntoView(range);
        } else {
            CSS.highlights.set(WORD_HIGHLIGHT, new Highlight(range));
        }
    },

    pause() {
        this.status = 'paused';
        window.speechSynthesis.pause();
    },

    resume() {
        // Resuming is unreliable in some browsers, so restart the current sentence.
        this.speakFrom(this.index);
    },

    previous() {
        this.speakFrom(Math.max(0, this.index - 1));
    },

    next() {
        this.speakFrom(this.index + 1);
    },

    setRate(rate) {
        this.rate = Number(rate);
        if (this.status === 'playing') {
            this.speakFrom(this.index);
        }
    },

    finish() {
        this.run++;
        this.status = 'idle';
        this.index = 0;
        this.currentText = '';
        clearHighlights();
        if (activeReader === this) {
            activeReader = null;
        }
    },

    stop() {
        if (this.status === 'idle') {
            return;
        }
        window.speechSynthesis.cancel();
        this.finish();
    },
});
