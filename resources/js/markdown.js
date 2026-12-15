import katex from 'katex';
import 'katex/dist/katex.min.css';

// Renderer markdown sederhana & aman: semua teks di-escape dulu,
// baru tag HTML milik kita sendiri yang ditambahkan.
// Rumus LaTeX ($...$, $$...$$, \(...\), \[...\]) dirender dengan KaTeX.
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

const inline = (s) =>
    esc(s)
        .replace(/`([^`\n]+)`/g, '<code>$1</code>')
        .replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|[^*\w])\*([^*\s][^*\n]*?)\*(?!\*)/g, '$1<em>$2</em>');

const mathCache = new Map();

function renderMath(tex, display) {
    const key = (display ? 'D:' : 'I:') + tex;

    if (!mathCache.has(key)) {
        let html;
        try {
            // trust:false (default) + output html: aman dari injeksi; rumus rusak tampil apa adanya.
            html = katex.renderToString(tex.trim(), { displayMode: display, throwOnError: false, output: 'html' });
        } catch {
            html = esc(display ? `$$${tex}$$` : `$${tex}$`);
        }
        mathCache.set(key, html);
    }

    return mathCache.get(key);
}

// Ganti rumus dengan penanda \u0001N\u0001 (kode inline `...` dibiarkan utuh).
const MATH_RE = /(`[^`\n]+`)|\$\$([\s\S]+?)\$\$|\\\[([\s\S]+?)\\\]|\\\(([\s\S]+?)\\\)|\$(?!\s)([^$`\n]*?[^\s$`\\])\$(?!\d)/g;

function extractMath(text, maths) {
    return text.replace(MATH_RE, (whole, code, dd, br, par, inl) => {
        if (code) {
            return whole;
        }
        const display = dd !== undefined || br !== undefined;
        maths.push(renderMath(dd ?? br ?? par ?? inl, display));

        return `\u0001${maths.length - 1}\u0001`;
    });
}

export function renderMarkdown(src = '') {
    const blocks = [];
    const maths = [];

    let text = String(src)
        .replace(/\r\n/g, '\n')
        .replace(/```[^\n]*\n?([\s\S]*?)```/g, (_, code) => {
            blocks.push(`<pre><code>${esc(code.replace(/\n$/, ''))}</code></pre>`);
            return `\n\u0000${blocks.length - 1}\u0000\n`;
        });

    text = extractMath(text, maths);

    const out = [];
    let list = null;
    let para = [];

    const flushPara = () => {
        if (para.length) {
            out.push(`<p>${para.map(inline).join('<br>')}</p>`);
            para = [];
        }
    };
    const closeList = () => {
        if (list) {
            out.push(`</${list}>`);
            list = null;
        }
    };
    const openList = (type) => {
        if (list !== type) {
            closeList();
            out.push(`<${type}>`);
            list = type;
        }
    };

    for (const raw of text.split('\n')) {
        const line = raw.trimEnd();
        let m;

        if ((m = line.match(/^\u0000(\d+)\u0000$/))) {
            flushPara();
            closeList();
            out.push(blocks[Number(m[1])] ?? '');
        } else if (!line.trim()) {
            flushPara(); // baris kosong tidak memutus daftar, supaya nomor tidak mengulang dari 1
        } else if ((m = line.match(/^\s*[-*•]\s+(.*)$/))) {
            flushPara();
            openList('ul');
            out.push(`<li>${inline(m[1])}</li>`);
        } else if ((m = line.match(/^\s*\d+[.)]\s+(.*)$/))) {
            flushPara();
            openList('ol');
            out.push(`<li>${inline(m[1])}</li>`);
        } else if ((m = line.match(/^#{1,6}\s+(.*)$/))) {
            flushPara();
            closeList();
            out.push(`<h4>${inline(m[1])}</h4>`);
        } else {
            closeList();
            para.push(line);
        }
    }

    flushPara();
    closeList();

    return out.join('').replace(/\u0001(\d+)\u0001/g, (_, i) => maths[Number(i)] ?? '');
}
