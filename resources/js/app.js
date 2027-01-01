import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import Placeholder from '@tiptap/extension-placeholder';
import { Node, mergeAttributes } from '@tiptap/core';

/**
 * Parse daftar item statistic (JSON) menjadi array yang aman.
 */
function parseStatItems(raw) {
    if (!raw) {
        return null;
    }

    try {
        const parsed = JSON.parse(raw);

        return Array.isArray(parsed) ? parsed : null;
    } catch (error) {
        return null;
    }
}

/**
 * Konten dalam kartu statistic: nilai tunggal atau daftar nama + jumlah.
 */
function renderStatisticCardContent(attrs) {
    const content = [['p', { class: 'rich-stat-card-label' }, attrs.label || 'Statistic']];

    if (Array.isArray(attrs.items) && attrs.items.length > 0) {
        content.push([
            'ul',
            { class: 'rich-stat-card-list' },
            ...attrs.items.map((item) => {
                const cells = [['span', {}, String(item.label ?? '')]];

                if (item.count !== null && item.count !== undefined) {
                    cells.push(['span', { class: 'rich-stat-card-list-count' }, Number(item.count).toLocaleString('id-ID')]);
                }

                return ['li', {}, ...cells];
            }),
        ]);
    } else {
        content.push(['p', { class: 'rich-stat-card-value' }, String(attrs.value ?? '0')]);
    }

    return content;
}

/**
 * Node atom untuk statistic card. Menyimpan konfigurasi pada data-stat-*
 * sehingga card dapat diedit/dihapus lagi tanpa menambah tabel baru.
 */
const StatisticCard = Node.create({
    name: 'statisticCard',
    group: 'block',
    atom: true,
    draggable: true,

    addAttributes() {
        return {
            metric: { default: 'show_teater_all_setlist' },
            label: { default: 'Statistic' },
            value: { default: '0' },
            items: { default: null },
            dateFrom: { default: null },
            dateTo: { default: null },
            setlist: { default: null },
            unitSong: { default: null },
            platform: { default: null },
        };
    },

    parseHTML() {
        return [{
            tag: 'div[data-stat-metric]',
            getAttrs: (element) => ({
                metric: element.getAttribute('data-stat-metric') || 'show_teater_all_setlist',
                label: element.getAttribute('data-stat-label') || 'Statistic',
                value: element.getAttribute('data-stat-value') || '0',
                items: parseStatItems(element.getAttribute('data-stat-items')),
                dateFrom: element.getAttribute('data-stat-date-from'),
                dateTo: element.getAttribute('data-stat-date-to'),
                setlist: element.getAttribute('data-stat-setlist'),
                unitSong: element.getAttribute('data-stat-unit-song'),
                platform: element.getAttribute('data-stat-platform'),
            }),
        }];
    },

    renderHTML({ node }) {
        const attributes = { class: 'rich-stat-card' };
        const hasItems = Array.isArray(node.attrs.items) && node.attrs.items.length > 0;

        if (node.attrs.metric) attributes['data-stat-metric'] = node.attrs.metric;
        if (node.attrs.label) attributes['data-stat-label'] = node.attrs.label;
        if (hasItems) {
            attributes['data-stat-items'] = JSON.stringify(node.attrs.items);
        } else if (node.attrs.value !== null && node.attrs.value !== undefined) {
            attributes['data-stat-value'] = String(node.attrs.value);
        }
        if (node.attrs.dateFrom) attributes['data-stat-date-from'] = node.attrs.dateFrom;
        if (node.attrs.dateTo) attributes['data-stat-date-to'] = node.attrs.dateTo;
        if (node.attrs.setlist) attributes['data-stat-setlist'] = node.attrs.setlist;
        if (node.attrs.unitSong) attributes['data-stat-unit-song'] = node.attrs.unitSong;
        if (node.attrs.platform) attributes['data-stat-platform'] = node.attrs.platform;

        return [
            'div',
            mergeAttributes(attributes),
            ...renderStatisticCardContent(node.attrs),
        ];
    },
});

function normalizeEmbedPath(pathname) {
    const trimmed = String(pathname || '/').replace(/\/+$/, '');

    return trimmed === '' ? '/' : trimmed;
}

/**
 * Deteksi tautan YouTube / X menjadi konfigurasi iframe yang aman.
 */
function detectEmbed(rawUrl) {
    const value = String(rawUrl ?? '').trim();

    if (value === '') {
        return null;
    }

    let url;

    try {
        url = new URL(value);
    } catch (error) {
        return null;
    }

    if (!['http:', 'https:'].includes(url.protocol)) {
        return null;
    }

    const host = url.hostname.toLowerCase().replace(/^www\./, '');
    const path = normalizeEmbedPath(url.pathname);

    if (['youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'youtu.be'].includes(host)) {
        const playlistId = url.searchParams.get('list');

        if (path === '/embed/videoseries') {
            return playlistId
                ? {
                    provider: 'youtube',
                    src: `https://www.youtube-nocookie.com/embed/videoseries?list=${encodeURIComponent(playlistId)}`,
                    title: 'Playlist YouTube',
                }
                : null;
        }

        let videoId = null;

        if (host === 'youtu.be') {
            videoId = path.split('/')[1] || null;
        } else if (path === '/watch') {
            videoId = url.searchParams.get('v');
        } else {
            const match = path.match(/^\/(?:embed|shorts|live)\/([A-Za-z0-9_-]+)$/);

            videoId = match ? match[1] : null;
        }

        if (videoId && /^[A-Za-z0-9_-]{6,}$/.test(videoId)) {
            return {
                provider: 'youtube',
                src: `https://www.youtube-nocookie.com/embed/${videoId}`,
                title: 'Video YouTube',
            };
        }

        if (playlistId && ['/playlist', '/watch'].includes(path)) {
            return {
                provider: 'youtube',
                src: `https://www.youtube-nocookie.com/embed/videoseries?list=${encodeURIComponent(playlistId)}`,
                title: 'Playlist YouTube',
            };
        }

        return null;
    }

    if (['x.com', 'twitter.com', 'mobile.x.com', 'mobile.twitter.com', 'platform.twitter.com', 'platform.x.com'].includes(host)) {
        let tweetId = null;

        if (host.startsWith('platform.')) {
            if (path === '/embed/Tweet.html') {
                tweetId = url.searchParams.get('id');
            }
        } else {
            const match = path.match(/^\/(?:i\/web\/|[^/]+\/)?status(?:es)?\/(\d+)(?:\/.*)?$/i);

            tweetId = match ? match[1] : null;
        }

        if (tweetId && /^\d+$/.test(tweetId)) {
            return {
                provider: 'twitter',
                src: `https://platform.twitter.com/embed/Tweet.html?id=${tweetId}&dnt=true`,
                title: 'Postingan X',
            };
        }
    }

    return null;
}

function isValidLinkTarget(rawUrl) {
    const url = String(rawUrl ?? '').trim();

    if (url === '' || /\s/.test(url)) {
        return false;
    }

    if (url.startsWith('/')) {
        return !url.startsWith('//') && url.length > 1;
    }

    if (url.startsWith('#')) {
        return url.length > 1;
    }

    if (!/^https?:\/\//i.test(url)) {
        return false;
    }

    try {
        const parsed = new URL(url);

        return ['http:', 'https:'].includes(parsed.protocol) && parsed.hostname !== '';
    } catch (error) {
        return false;
    }
}

function twitterEmbedIdFromSrc(src) {
    try {
        const tweetId = new URL(src).searchParams.get('id');

        return tweetId && /^\d+$/.test(tweetId) ? `twitter-embed-${tweetId}` : null;
    } catch (error) {
        return null;
    }
}

function withTwitterEmbedParams(src, embedId) {
    try {
        const url = new URL(src);

        url.searchParams.set('embedId', embedId);
        url.searchParams.set('frame', 'false');

        return url.toString();
    } catch (error) {
        return src;
    }
}

function prepareTwitterEmbedIframes(scope = document) {
    scope.querySelectorAll('iframe.rich-embed--twitter').forEach((iframe) => {
        const src = iframe.getAttribute('src') || '';
        const embedId = iframe.id || twitterEmbedIdFromSrc(src);

        if (!embedId) {
            return;
        }

        if (iframe.id !== embedId) {
            iframe.id = embedId;
        }

        try {
            const url = new URL(src);

            if (url.searchParams.get('embedId') === embedId && url.searchParams.get('frame') === 'false') {
                return;
            }
        } catch (error) {
            return;
        }

        iframe.setAttribute('src', withTwitterEmbedParams(src, embedId));
    });
}

/**
 * Sesuaikan tinggi iframe X dengan pesan resize dari platform.twitter.com,
 * sehingga tidak ada ruang kosong atau konten terpotong.
 */
function initTwitterEmbedResize() {
    if (window.richTextTwitterResizeReady !== true) {
        window.richTextTwitterResizeReady = true;

        window.addEventListener('message', (event) => {
            if (!['https://platform.twitter.com', 'https://platform.x.com'].includes(event.origin)) {
                return;
            }

            let data = event.data;

            if (typeof data === 'string') {
                try {
                    data = JSON.parse(data);
                } catch (error) {
                    return;
                }
            }

            const embed = data && typeof data === 'object' ? data['twttr.embed'] : null;

            if (!embed || embed.method !== 'twttr.private.resize') {
                return;
            }

            const height = Number(embed.params?.[0]?.height);

            if (!Number.isFinite(height) || height <= 0) {
                return;
            }

            document.querySelectorAll('iframe.rich-embed--twitter').forEach((iframe) => {
                if ((embed.id && iframe.id === embed.id) || iframe.contentWindow === event.source) {
                    iframe.style.height = `${Math.ceil(height)}px`;
                }
            });
        });
    }

    prepareTwitterEmbedIframes();
}

/**
 * Node atom untuk embed YouTube / X berbasis iframe (tanpa script eksternal).
 */
const Embed = Node.create({
    name: 'embed',
    group: 'block',
    atom: true,
    draggable: true,
    selectable: true,

    addAttributes() {
        return {
            provider: {
                default: 'youtube',
                parseHTML: (element) => detectEmbed(element.getAttribute('src') || '')?.provider || 'youtube',
            },
            src: {
                default: null,
                parseHTML: (element) => detectEmbed(element.getAttribute('src') || '')?.src || null,
            },
            title: {
                default: 'Embed',
                parseHTML: (element) => element.getAttribute('title') || 'Embed',
            },
        };
    },

    parseHTML() {
        return [{
            tag: 'iframe',
            getAttrs: (element) => detectEmbed(element.getAttribute('src') || '') || false,
        }];
    },

    renderHTML({ node }) {
        const provider = node.attrs.provider === 'twitter' ? 'twitter' : 'youtube';
        const attributes = {
            class: `rich-embed rich-embed--${provider}`,
            src: node.attrs.src,
            title: node.attrs.title || 'Embed',
            loading: 'lazy',
            allowfullscreen: 'true',
            scrolling: 'no',
            referrerpolicy: 'strict-origin-when-cross-origin',
            allow: provider === 'youtube'
                ? 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share'
                : 'autoplay; clipboard-write; encrypted-media; picture-in-picture',
        };

        if (provider === 'twitter') {
            const embedId = twitterEmbedIdFromSrc(node.attrs.src);

            if (embedId) {
                attributes.id = embedId;
                attributes.src = withTwitterEmbedParams(node.attrs.src, embedId);
            }
        }

        return ['iframe', mergeAttributes(attributes)];
    },
});

function runCommand(editor, command) {
    const chain = editor.chain().focus();

    switch (command) {
        case 'bold':
            return chain.toggleBold().run();
        case 'italic':
            return chain.toggleItalic().run();
        case 'underline':
            return chain.toggleUnderline().run();
        case 'strike':
            return chain.toggleStrike().run();
        case 'h2':
            return chain.toggleHeading({ level: 2 }).run();
        case 'h3':
            return chain.toggleHeading({ level: 3 }).run();
        case 'bulletList':
            return chain.toggleBulletList().run();
        case 'orderedList':
            return chain.toggleOrderedList().run();
        case 'blockquote':
            return chain.toggleBlockquote().run();
        case 'codeBlock':
            return chain.toggleCodeBlock().run();
        case 'link': {
            const previousUrl = editor.getAttributes('link').href || '';
            const url = window.prompt('URL tautan (https://... atau /path):', previousUrl);

            if (url === null) {
                return false;
            }

            const trimmedUrl = url.trim();

            if (trimmedUrl === '') {
                return chain.extendMarkRange('link').unsetLink().run();
            }

            if (!isValidLinkTarget(trimmedUrl)) {
                window.appAlert('URL tidak valid. Gunakan URL https://... atau path internal yang diawali /, contoh /jadwal.', { variant: 'error', title: 'URL Tidak Valid' });

                return false;
            }

            return chain.extendMarkRange('link').setLink({ href: trimmedUrl }).run();
        }
        case 'image': {
            // Ditangani melalui input unggah berkas (lihat initRichText).
            return false;
        }
        case 'statisticCard': {
            // Ditangani melalui dialog statistic card (lihat initRichText).
            return false;
        }
        case 'embed': {
            // Ditangani melalui dialog embed (lihat initEmbedDialog).
            return false;
        }
        case 'undo':
            return chain.undo().run();
        case 'redo':
            return chain.redo().run();
        case 'clear':
            return chain.clearContent().run();
        default:
            return false;
    }
}

function commandIsActive(editor, command) {
    switch (command) {
        case 'bold':
            return editor.isActive('bold');
        case 'italic':
            return editor.isActive('italic');
        case 'underline':
            return editor.isActive('underline');
        case 'strike':
            return editor.isActive('strike');
        case 'h2':
            return editor.isActive('heading', { level: 2 });
        case 'h3':
            return editor.isActive('heading', { level: 3 });
        case 'bulletList':
            return editor.isActive('bulletList');
        case 'orderedList':
            return editor.isActive('orderedList');
        case 'blockquote':
            return editor.isActive('blockquote');
        case 'codeBlock':
            return editor.isActive('codeBlock');
        case 'link':
            return editor.isActive('link');
        default:
            return null;
    }
}

function refreshToolbar(root, editor) {
    root.querySelectorAll('[data-rich-text-command]').forEach((button) => {
        const isActive = commandIsActive(editor, button.dataset.richTextCommand);

        if (isActive !== null) {
            button.classList.toggle('is-active', isActive);
        }
    });
}

function escapeAttribute(value) {
    return String(value ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function buildStatisticCard(attrs) {
    const isList = Array.isArray(attrs.items) && attrs.items.length > 0;
    const attributes = {
        class: 'rich-stat-card',
        'data-stat-metric': attrs.metric || 'show_teater_all_setlist',
        'data-stat-label': attrs.label || 'Statistic',
    };

    if (isList) {
        attributes['data-stat-items'] = JSON.stringify(attrs.items);
    } else {
        attributes['data-stat-value'] = String(attrs.value ?? '0');
    }

    if (attrs.dateFrom) attributes['data-stat-date-from'] = attrs.dateFrom;
    if (attrs.dateTo) attributes['data-stat-date-to'] = attrs.dateTo;
    if (attrs.setlist) attributes['data-stat-setlist'] = attrs.setlist;
    if (attrs.unitSong) attributes['data-stat-unit-song'] = attrs.unitSong;
    if (attrs.platform) attributes['data-stat-platform'] = attrs.platform;

    const attributePairs = Object.entries(attributes)
        .map(([name, value]) => `${name}="${escapeAttribute(value)}"`)
        .join(' ');

    const labelHtml = `<p class="rich-stat-card-label">${escapeAttribute(attributes['data-stat-label'])}</p>`;
    let bodyHtml;

    if (isList) {
        bodyHtml = '<ul class="rich-stat-card-list">'.concat(attrs.items.map((item) => {
            const count = (item.count === null || item.count === undefined)
                ? ''
                : `<span class="rich-stat-card-list-count">${escapeAttribute(Number(item.count).toLocaleString('id-ID'))}</span>`;

            return `<li><span>${escapeAttribute(item.label ?? '')}</span>${count}</li>`;
        }).join(''), '</ul>');
    } else {
        bodyHtml = `<p class="rich-stat-card-value">${escapeAttribute(attributes['data-stat-value'])}</p>`;
    }

    return `<div ${attributePairs}>${labelHtml}${bodyHtml}</div>`;
}

function openStatisticDialog(root, editor) {
    const dialog = root.querySelector('[data-stat-dialog]');

    if (!dialog) {
        return;
    }

    const endpoint = root.dataset.statisticUploadUrl || '';
    const csrfToken = root.dataset.csrfToken || '';
    const setlists = JSON.parse(root.dataset.statSetlists || '[]');
    const unitSongs = JSON.parse(root.dataset.statUnitSongs || '[]');
    const metrics = JSON.parse(root.dataset.statMetrics || '[]');
    let lastResult = null;

    const metricSelect = dialog.querySelector('[data-stat-field="metric"]');
    const labelInput = dialog.querySelector('[data-stat-field="label"]');
    const dateFields = dialog.querySelector('[data-stat-dates]');
    const dateFromInput = dialog.querySelector('[data-stat-field="date_from"]');
    const dateToInput = dialog.querySelector('[data-stat-field="date_to"]');
    const setlistField = dialog.querySelector('[data-stat-setlist]');
    const setlistSelect = dialog.querySelector('[data-stat-field="setlist"]');
    const unitSongField = dialog.querySelector('[data-stat-unit-song]');
    const unitSongSelect = dialog.querySelector('[data-stat-field="unit_song"]');
    const platformField = dialog.querySelector('[data-stat-platform]');
    const platformSelect = dialog.querySelector('[data-stat-field="platform"]');
    const preview = dialog.querySelector('[data-stat-preview]');

    function currentMetric() {
        return metricSelect.value;
    }

    function metricConfig(metric) {
        return metrics.find((item) => item.value === metric) || metrics[0] || {};
    }

    function toggleFields() {
        const config = metricConfig(currentMetric());
        dateFields.classList.toggle('hidden', !config.date);
        setlistField.classList.toggle('hidden', !config.setlist);
        unitSongField.classList.toggle('hidden', !config.unit_song);
        if (platformField) {
            platformField.classList.toggle('hidden', !config.platform);
        }
    }

    function prefill() {
        const config = metricConfig(metrics[0] && metrics[0].value);
        metricSelect.value = config.value || 'show_teater_all_setlist';
        labelInput.value = config.label || 'Statistic';
        dateFromInput.value = '';
        dateToInput.value = '';
        setlistSelect.value = '';
        unitSongSelect.value = '';
        if (platformSelect) {
            platformSelect.value = 'IDN App';
        }
        toggleFields();
        updatePreview();
    }

    async function updatePreview() {
        if (!endpoint) {
            return;
        }

        const payload = {
            metric: currentMetric(),
            label: labelInput.value,
            date_from: dateFromInput.value || null,
            date_to: dateToInput.value || null,
            setlist: setlistSelect.value || null,
            unit_song: unitSongSelect.value || null,
            platform: platformSelect ? (platformSelect.value || null) : null,
        };

        preview.textContent = '…';

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });

            if (!response.ok) {
                throw new Error('Request failed');
            }

            const data = await response.json();
            lastResult = data;

            if (data.type === 'list') {
                preview.textContent = `${(data.items || []).length} item`;
            } else {
                preview.textContent = Number(data.value || 0).toLocaleString('id-ID');
            }
        } catch (error) {
            lastResult = null;
            preview.textContent = '—';
        }
    }

    function close() {
        dialog.classList.add('hidden');
        dialog.classList.remove('flex');
        document.body.style.overflow = '';
    }

    function open() {
        prefill();
        dialog.classList.remove('hidden');
        dialog.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }

    metricSelect.addEventListener('change', () => {
        const config = metricConfig(currentMetric());
        labelInput.value = config.label;
        toggleFields();
        updatePreview();
    });

    [labelInput, dateFromInput, dateToInput, setlistSelect, unitSongSelect, platformSelect].filter(Boolean).forEach((field) => {
        field.addEventListener('change', updatePreview);
    });

    dialog.querySelector('[data-stat-cancel]').addEventListener('click', close);

    dialog.querySelector('[data-stat-insert]').addEventListener('click', () => {
        const html = buildStatisticCard({
            metric: currentMetric(),
            label: labelInput.value,
            value: lastResult ? lastResult.value : 0,
            items: lastResult && lastResult.type === 'list' ? lastResult.items : null,
            dateFrom: dateFromInput.value || null,
            dateTo: dateToInput.value || null,
            setlist: setlistSelect.value || null,
            unitSong: unitSongSelect.value || null,
            platform: platformSelect ? (platformSelect.value || null) : null,
        });

        editor.chain().focus().insertContent(html).run();
        close();
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !dialog.classList.contains('hidden')) {
            close();
        }
    });

    open();
}

function initEmbedDialog(root, editor) {
    const dialog = root.querySelector('[data-embed-dialog]');

    if (!dialog) {
        return null;
    }

    const input = dialog.querySelector('[data-embed-field="url"]');
    const error = dialog.querySelector('[data-embed-error]');

    if (!input) {
        return null;
    }

    function setError(message) {
        if (!error) {
            return;
        }

        error.textContent = message;
        error.classList.toggle('hidden', message === '');
    }

    function close() {
        dialog.classList.add('hidden');
        dialog.classList.remove('flex');
        document.body.style.overflow = '';
    }

    function open() {
        input.value = '';
        setError('');
        dialog.classList.remove('hidden');
        dialog.classList.add('flex');
        document.body.style.overflow = 'hidden';
        input.focus();
    }

    function insert() {
        const embed = detectEmbed(input.value);

        if (!embed) {
            setError('URL tidak dikenali. Gunakan tautan YouTube atau X/Twitter yang valid.');

            return;
        }

        editor.chain().focus().insertContent({ type: 'embed', attrs: embed }).run();
        close();
    }

    dialog.querySelector('[data-embed-cancel]').addEventListener('click', close);
    dialog.querySelector('[data-embed-insert]').addEventListener('click', insert);

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            insert();
        }
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !dialog.classList.contains('hidden')) {
            close();
        }
    });

    return { open };
}

async function editorResponseError(response, fallback) {
    try {
        const data = await response.json();
        const firstError = data && data.errors ? Object.values(data.errors).flat()[0] : null;

        if (typeof firstError === 'string' && firstError !== '') {
            return firstError;
        }

        if (data && typeof data.message === 'string' && data.message !== '') {
            return data.message;
        }
    } catch (error) {
        // Abaikan respons non-JSON.
    }

    return fallback;
}

async function uploadEditorImageFile(file, uploadUrl, csrfToken) {
    const formData = new FormData();
    formData.append('image', file);

    const response = await fetch(uploadUrl, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
        },
        body: formData,
    });

    if (!response.ok) {
        throw new Error(await editorResponseError(response, 'Gagal mengunggah gambar. Pastikan berkas berupa gambar (maks. 5MB).'));
    }

    const data = await response.json();

    if (!data || typeof data.url !== 'string' || data.url === '') {
        throw new Error('Respons unggah gambar tidak valid.');
    }

    return data.url;
}

async function importEditorImageFromUrl(imageUrl, importUrl, csrfToken) {
    const response = await fetch(importUrl, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        },
        body: JSON.stringify({ image_url: imageUrl }),
    });

    if (!response.ok) {
        throw new Error(await editorResponseError(response, 'Gagal mengimpor gambar dari URL.'));
    }

    const data = await response.json();

    if (!data || typeof data.url !== 'string' || data.url === '') {
        throw new Error('Respons impor gambar tidak valid.');
    }

    return data.url;
}

function sameOriginStorageUrl(rawUrl) {
    try {
        const url = new URL(rawUrl, window.location.href);

        if (url.origin === window.location.origin && url.pathname.startsWith('/storage/')) {
            return url.pathname + url.search + url.hash;
        }
    } catch (error) {
        return null;
    }

    return null;
}

async function imageFileFromSourceUrl(sourceUrl) {
    const response = await fetch(sourceUrl);

    if (!response.ok) {
        throw new Error('Gagal membaca gambar dari clipboard.');
    }

    const blob = await response.blob();

    if (!blob.type.startsWith('image/')) {
        throw new Error('Konten clipboard bukan gambar.');
    }

    const extension = (blob.type.split('/')[1] || 'png').split('+')[0];

    return new File([blob], `pasted-image.${extension}`, { type: blob.type });
}

async function importPastedHtmlImages(html, editor, uploadUrl, importUrl, csrfToken) {
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const images = Array.from(doc.body.querySelectorAll('img'));

    if (images.length === 0) {
        return false;
    }

    let firstError = null;

    for (const image of images) {
        const source = (image.getAttribute('src') || '').trim();

        try {
            if (source === '') {
                throw new Error('Gambar yang ditempel tidak memiliki sumber.');
            }

            const localUrl = sameOriginStorageUrl(source);

            if (localUrl) {
                image.setAttribute('src', localUrl);
            } else if (source.startsWith('data:image/') || source.startsWith('blob:')) {
                const file = await imageFileFromSourceUrl(source);
                const uploadedUrl = await uploadEditorImageFile(file, uploadUrl, csrfToken);
                image.setAttribute('src', uploadedUrl);
            } else {
                const absoluteUrl = new URL(source, window.location.href).href;
                const importedUrl = await importEditorImageFromUrl(absoluteUrl, importUrl, csrfToken);
                image.setAttribute('src', importedUrl);
            }

            image.removeAttribute('srcset');
            image.removeAttribute('crossorigin');
            image.removeAttribute('referrerpolicy');
        } catch (error) {
            if (!firstError) {
                firstError = error instanceof Error ? error : new Error('Gagal mengimpor gambar.');
            }

            image.remove();
        }
    }

    const cleanedHtml = doc.body.innerHTML.trim();

    if (cleanedHtml !== '') {
        editor.chain().focus().insertContent(cleanedHtml).run();
    }

    if (firstError) {
        window.appAlert(firstError.message, { variant: 'error', title: 'Gagal Mengunggah Gambar' });
    }

    return true;
}

function handleRichTextPaste(event, editor, uploadUrl, importUrl, csrfToken) {
    const clipboard = event.clipboardData;

    if (!clipboard || !uploadUrl) {
        return false;
    }

    const files = [];

    if (clipboard.items && clipboard.items.length > 0) {
        for (const item of clipboard.items) {
            if (item.kind === 'file' && item.type.startsWith('image/')) {
                const file = item.getAsFile();

                if (file) {
                    files.push(file);
                }
            }
        }
    }

    if (files.length === 0 && clipboard.files) {
        for (const file of clipboard.files) {
            if (file.type.startsWith('image/')) {
                files.push(file);
            }
        }
    }

    if (files.length > 0) {
        event.preventDefault();

        (async () => {
            for (const file of files) {
                try {
                    const url = await uploadEditorImageFile(file, uploadUrl, csrfToken);
                    editor.chain().focus().setImage({ src: url }).run();
                } catch (error) {
                    window.appAlert(error instanceof Error ? error.message : 'Gagal mengunggah gambar.', {
                        variant: 'error',
                        title: 'Gagal Mengunggah Gambar',
                    });
                }
            }
        })();

        return true;
    }

    const html = clipboard.getData('text/html');

    if (!html || !/<img\b/i.test(html) || !importUrl) {
        return false;
    }

    event.preventDefault();
    void importPastedHtmlImages(html, editor, uploadUrl, importUrl, csrfToken);

    return true;
}

function initRichText(root) {
    if (root.dataset.richTextReady === 'true') {
        return;
    }
    const canvas = root.querySelector('[data-rich-text-canvas]');
    const input = root.querySelector('[data-rich-text-input]');

    if (!canvas || !input) {
        return;
    }

    root.dataset.richTextReady = 'true';

    const imageUploadUrl = root.dataset.imageUploadUrl || '';
    const imageImportUrl = root.dataset.imageImportUrl || '';
    const csrfToken = root.dataset.csrfToken || '';

    let editor = null;

    editor = new Editor({
        element: canvas,
        extensions: [
            StarterKit.configure({
                link: {
                    openOnClick: false,
                    autolink: true,
                },
            }),
            Image,
            Embed,
            StatisticCard,
            Placeholder.configure({
                placeholder: input.dataset.placeholder || 'Tulis konten di sini...',
            }),
        ],
        content: input.value || '',
        editorProps: {
            handlePaste: (_view, event) => handleRichTextPaste(
                event,
                editor,
                imageUploadUrl,
                imageImportUrl,
                csrfToken,
            ),
        },
        onUpdate: ({ editor }) => {
            input.value = editor.getHTML();
        },
        onSelectionUpdate: () => {
            refreshToolbar(root, editor);
        },
        onTransaction: () => {
            refreshToolbar(root, editor);
        },
    });

    const embedDialog = initEmbedDialog(root, editor);
    const imageInput = root.querySelector('[data-rich-text-image-input]');

    if (imageInput && imageUploadUrl) {
        imageInput.addEventListener('change', async () => {
            const files = Array.from(imageInput.files || []);

            if (files.length === 0) {
                return;
            }

            const errors = [];

            for (const file of files) {
                try {
                    const url = await uploadEditorImageFile(file, imageUploadUrl, csrfToken);
                    editor.chain().focus().setImage({ src: url }).run();
                } catch (error) {
                    errors.push(error instanceof Error ? error.message : 'Gagal mengunggah gambar. Pastikan berkas berupa gambar (maks. 5MB).');
                }
            }

            if (errors.length > 0) {
                const message = errors.length === 1
                    ? errors[0]
                    : `${errors.length} gambar gagal diunggah. ${errors[0]}`;

                window.appAlert(message, {
                    variant: 'error',
                    title: 'Unggah Gagal',
                });
            }

            imageInput.value = '';
        });
    }

    root.querySelectorAll('[data-rich-text-command]').forEach((button) => {
        button.addEventListener('click', () => {
            if (button.dataset.richTextCommand === 'image' && imageInput) {
                imageInput.click();

                return;
            }

            if (button.dataset.richTextCommand === 'statisticCard') {
                openStatisticDialog(root, editor);

                return;
            }

            if (button.dataset.richTextCommand === 'embed') {
                if (embedDialog) {
                    embedDialog.open();
                }

                return;
            }

            runCommand(editor, button.dataset.richTextCommand);
        });
    });

    const form = root.closest('form');

    if (form) {
        form.addEventListener('submit', () => {
            input.value = editor.getHTML();
        });
    }
}

function initAllRichText() {
    document.querySelectorAll('[data-rich-text]').forEach(initRichText);
}

function initDonorSegmentFilter() {
    const filter = document.querySelector('[data-donor-segment-filter]');

    if (!filter || filter.dataset.initialized === 'true') {
        return;
    }

    const rows = Array.from(document.querySelectorAll('[data-donor-row]'));
    const countLabel = document.querySelector('[data-donor-filter-count]');
    const goldLabel = document.querySelector('[data-donor-filter-gold]');
    const emptyRow = document.querySelector('[data-donor-filter-empty]');

    if (!countLabel || !goldLabel || !emptyRow) {
        return;
    }

    filter.dataset.initialized = 'true';

    const formatNumber = new Intl.NumberFormat('id-ID');
    const updateDonorList = () => {
        let visibleCount = 0;
        let visibleGold = 0;
        let visibleIndex = 0;

        rows.forEach((row) => {
            const isVisible = filter.value === 'all' || row.dataset.donorSegment === filter.value;

            row.hidden = !isVisible;

            if (isVisible) {
                visibleCount++;
                visibleGold += Number(row.dataset.gold);
                visibleIndex++;
                row.querySelector('[data-donor-index]').textContent = String(visibleIndex);
            }
        });

        countLabel.textContent = `${formatNumber.format(visibleCount)} gifter`;
        goldLabel.textContent = `${formatNumber.format(visibleGold)} gold tercatat`;
        emptyRow.hidden = visibleCount > 0;
    };

    filter.addEventListener('change', updateDonorList);
    updateDonorList();
}

function initPopupInformation() {
    const popup = document.querySelector('[data-popup-information]');

    if (!popup || popup.dataset.popupReady === 'true') {
        return;
    }

    popup.dataset.popupReady = 'true';

    const storageKey = popup.dataset.popupStorageKey || 'fansite-popup-information-seen';
    let alreadySeen = false;

    try {
        alreadySeen = window.localStorage.getItem(storageKey) === 'true';
    } catch (error) {
        alreadySeen = false;
    }

    if (alreadySeen) {
        popup.remove();

        return;
    }

    const onKeydown = (event) => {
        if (event.key === 'Escape') {
            close();
        }
    };

    const close = () => {
        try {
            window.localStorage.setItem(storageKey, 'true');
        } catch (error) {
            // Abaikan bila localStorage tidak tersedia.
        }

        popup.classList.add('hidden');
        popup.setAttribute('hidden', '');
        popup.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        document.removeEventListener('keydown', onKeydown);
    };

    popup.querySelectorAll('[data-popup-information-close], [data-popup-information-backdrop], [data-popup-information-button]').forEach((element) => {
        element.addEventListener('click', close);
    });

    document.addEventListener('keydown', onKeydown);

    popup.removeAttribute('hidden');
    popup.classList.remove('hidden');
    popup.setAttribute('aria-hidden', 'false');
    document.body.classList.add('overflow-hidden');

    const closeButton = popup.querySelector('[data-popup-information-close]');

    if (closeButton) {
        closeButton.focus({ preventScroll: true });
    }
}

function initMessageBoardSearch() {
    const input = document.querySelector('[data-message-board-search]');

    if (!input || input.dataset.messageBoardSearchReady === 'true') {
        return;
    }

    const form = input.closest('form');

    if (!form) {
        return;
    }

    input.dataset.messageBoardSearchReady = 'true';

    let timer = null;

    const submit = () => {
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();

            return;
        }

        form.submit();
    };

    input.addEventListener('input', (event) => {
        if (event.isComposing) {
            return;
        }

        window.clearTimeout(timer);
        timer = window.setTimeout(submit, 450);
    });

    input.addEventListener('search', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(submit, 150);
    });
}

function initMessageBoardScrollLimit() {
    const scroller = document.querySelector('[data-message-board-scroll]');

    if (!scroller || scroller.dataset.messageBoardScrollReady === 'true') {
        return;
    }

    scroller.dataset.messageBoardScrollReady = 'true';

    const grid = scroller.querySelector('[data-message-board-grid]');

    const resetScroll = () => {
        scroller.style.maxHeight = '';
        scroller.style.overflowY = '';
        scroller.style.overflowX = '';
        scroller.classList.remove('is-scrolling');
    };

    let scrollTimer = null;

    scroller.addEventListener('scroll', () => {
        scroller.classList.add('is-scrolling');
        window.clearTimeout(scrollTimer);
        scrollTimer = window.setTimeout(() => {
            scroller.classList.remove('is-scrolling');
        }, 800);
    }, { passive: true });

    if (!grid) {
        resetScroll();

        return;
    }

    const applyLimit = () => {
        const items = Array.from(grid.children).filter((element) => element.nodeType === 1);

        if (items.length === 0) {
            resetScroll();

            return;
        }

        const rowTops = [];

        items.forEach((item) => {
            const top = item.offsetTop;

            if (!rowTops.some((existing) => Math.abs(existing - top) < 4)) {
                rowTops.push(top);
            }
        });

        rowTops.sort((a, b) => a - b);

        if (rowTops.length <= 3) {
            resetScroll();

            return;
        }

        // Sisakan ruang untuk padding atas dan area bayangan/rotasi di bawah baris ke-3.
        const paddingTop = parseFloat(window.getComputedStyle(scroller).paddingTop) || 0;
        const limit = Math.max(0, Math.round(paddingTop + rowTops[3] - 1));

        scroller.style.maxHeight = `${limit}px`;
        scroller.style.overflowY = 'auto';
        scroller.style.overflowX = 'hidden';
    };

    applyLimit();

    let frame = null;

    window.addEventListener('resize', () => {
        window.cancelAnimationFrame(frame);
        frame = window.requestAnimationFrame(applyLimit);
    });

    if (typeof window.ResizeObserver === 'function') {
        const observer = new window.ResizeObserver(applyLimit);
        observer.observe(grid);
    }

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(applyLimit);
    }
}

function initMessageBoardModal() {
    const modal = document.querySelector('[data-message-board-modal]');

    if (!modal || modal.dataset.messageBoardReady === 'true') {
        return;
    }

    modal.dataset.messageBoardReady = 'true';

    const open = () => {
        modal.removeAttribute('hidden');
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');

        const focusTarget = modal.querySelector('input[name="name"]');

        if (focusTarget) {
            focusTarget.focus({ preventScroll: true });
        }
    };

    const close = () => {
        modal.classList.add('hidden');
        modal.setAttribute('hidden', '');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
    };

    document.querySelectorAll('[data-message-board-open]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            open();
        });
    });

    modal.querySelectorAll('[data-message-board-close]').forEach((element) => {
        element.addEventListener('click', close);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            close();
        }
    });

    if (modal.dataset.autoOpen === 'true') {
        open();
    }
}

initTwitterEmbedResize();

document.addEventListener('DOMContentLoaded', initAllRichText);
document.addEventListener('livewire:navigated', initAllRichText);
document.addEventListener('DOMContentLoaded', initDonorSegmentFilter);
document.addEventListener('livewire:navigated', initDonorSegmentFilter);
document.addEventListener('DOMContentLoaded', initTwitterEmbedResize);
document.addEventListener('livewire:navigated', initTwitterEmbedResize);
document.addEventListener('DOMContentLoaded', initPopupInformation);
document.addEventListener('livewire:navigated', initPopupInformation);
document.addEventListener('DOMContentLoaded', initMessageBoardModal);
document.addEventListener('livewire:navigated', initMessageBoardModal);
document.addEventListener('DOMContentLoaded', initMessageBoardSearch);
document.addEventListener('livewire:navigated', initMessageBoardSearch);
document.addEventListener('DOMContentLoaded', initMessageBoardScrollLimit);
document.addEventListener('livewire:navigated', initMessageBoardScrollLimit);

window.initRichText = initAllRichText;

window.openMediaLightbox = function (trigger) {    const root = document.getElementById('media-lightbox');

    if (!root) {
        return;
    }

    const image = document.getElementById('media-lightbox-image');
    const title = document.getElementById('media-lightbox-title');
    const description = document.getElementById('media-lightbox-description');
    const credit = document.getElementById('media-lightbox-credit');
    const closeButton = document.getElementById('media-lightbox-close');
    const backdrop = document.getElementById('media-lightbox-backdrop');

    const imageSrc = trigger.dataset.lightboxImage || '';
    if (imageSrc) {
        image.src = imageSrc;
        image.classList.remove('hidden');
    } else {
        image.removeAttribute('src');
        image.classList.add('hidden');
    }

    const titleText = trigger.dataset.lightboxTitle || '';
    title.textContent = titleText;
    title.classList.toggle('hidden', titleText === '');

    const descriptionText = trigger.dataset.lightboxDescription || '';
    description.textContent = descriptionText;
    description.classList.toggle('hidden', descriptionText === '');

    const creditText = trigger.dataset.lightboxCredit || '';
    credit.textContent = creditText;
    credit.classList.toggle('hidden', creditText === '');

    function close() {
        root.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        document.removeEventListener('keydown', onKey);
        closeButton.removeEventListener('click', close);
        backdrop.removeEventListener('click', close);
    }

    function onKey(event) {
        if (event.key === 'Escape') {
            close();
        }
    }

    root.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
    closeButton.addEventListener('click', close);
    backdrop.addEventListener('click', close);
    document.addEventListener('keydown', onKey);
    closeButton.focus();
};

// ---------------------------------------------------------------------------
// Modal-based alerts (mengadopsi pola modal TailAdmin), menggantikan alert()
// dan confirm() bawaan browser.
// ---------------------------------------------------------------------------
window.appAlertDialog = function () {
    return {
        open: false,
        mode: 'alert',
        variant: 'info',
        title: '',
        message: '',
        confirmText: 'OK',
        cancelText: 'Batal',
        resolver: null,

        openAlert(detail = {}) {
            this.setup({ ...detail, mode: 'alert', confirmText: detail.confirmText || 'OK', variant: detail.variant || 'info' });
        },

        openConfirm(detail = {}) {
            this.setup({ ...detail, mode: 'confirm', confirmText: detail.confirmText || 'Ya', cancelText: detail.cancelText || 'Batal', variant: detail.variant || 'warning' });
        },

        setup(detail) {
            this.mode = detail.mode;
            this.variant = ['success', 'error', 'warning', 'info'].includes(detail.variant) ? detail.variant : 'info';
            this.title = detail.title || '';
            this.message = detail.message || '';
            this.confirmText = detail.confirmText;
            this.cancelText = detail.cancelText || 'Batal';
            this.resolver = typeof detail.resolver === 'function' ? detail.resolver : null;
            this.open = true;
            document.body.style.overflow = 'hidden';
        },

        accept() {
            this.close(true);
        },

        cancel() {
            this.close(false);
        },

        close(result) {
            this.open = false;
            document.body.style.overflow = '';

            const resolver = this.resolver;
            this.resolver = null;

            if (resolver) {
                resolver(result);
            }
        },

        iconWrapperClass() {
            return {
                success: 'bg-green-100 text-green-600 dark:bg-green-900/40 dark:text-green-400',
                error: 'bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400',
                warning: 'bg-amber-100 text-amber-600 dark:bg-amber-900/40 dark:text-amber-400',
                info: 'bg-indigo-100 text-indigo-600 dark:bg-indigo-900/40 dark:text-indigo-400',
            }[this.variant];
        },

        confirmButtonClass() {
            return {
                success: 'bg-green-600 text-white hover:bg-green-500',
                error: 'bg-red-600 text-white hover:bg-red-500',
                warning: 'bg-amber-500 text-white hover:bg-amber-400',
                info: 'bg-indigo-600 text-white hover:bg-indigo-500',
            }[this.variant];
        },
    };
};

window.appAlert = function (message, options = {}) {
    return new Promise((resolve) => {
        window.dispatchEvent(new CustomEvent('app-alert', {
            detail: {
                message: message || '',
                title: options.title || '',
                variant: options.variant || 'info',
                confirmText: options.confirmText || 'OK',
                resolver: resolve,
            },
        }));
    });
};

window.appConfirm = function (message, options = {}) {
    return new Promise((resolve) => {
        window.dispatchEvent(new CustomEvent('app-confirm', {
            detail: {
                message: message || '',
                title: options.title || 'Konfirmasi',
                variant: options.variant || 'warning',
                confirmText: options.confirmText || 'Ya',
                cancelText: options.cancelText || 'Batal',
                resolver: resolve,
            },
        }));
    });
};
