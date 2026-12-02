(() => {
    'use strict';

    const roots = [...document.querySelectorAll('[data-nitro-furniture-preview][data-nitro-furni][data-nitro-base-url]')];
    if (!roots.length) return;

    const bundleCache = new Map();
    const decoder = new TextDecoder('utf-8');
    const LAYER_LETTERS = 'abcdefghijklmnopqrstuvwxyz'.split('');
    const MAX_BUNDLE_BYTES = 24 * 1024 * 1024;
    const MAX_EMBEDDED_FILES = 64;
    const MAX_EMBEDDED_BYTES = 32 * 1024 * 1024;

    const asNumber = (value, fallback = 0) => {
        const parsed = Number(value);
        return Number.isFinite(parsed) ? parsed : fallback;
    };

    class NitroReader {
        constructor(buffer) {
            this.view = new DataView(buffer);
            this.position = 0;
        }

        ensure(length) {
            if (length < 0 || (this.position + length) > this.view.byteLength) {
                throw new Error('Nitro-Bundle ist unvollständig.');
            }
        }

        uint16() {
            this.ensure(2);
            const value = this.view.getUint16(this.position, false);
            this.position += 2;
            return value;
        }

        uint32() {
            this.ensure(4);
            const value = this.view.getUint32(this.position, false);
            this.position += 4;
            return value;
        }

        bytes(length) {
            this.ensure(length);
            const bytes = new Uint8Array(this.view.buffer, this.view.byteOffset + this.position, length);
            this.position += length;
            return new Uint8Array(bytes);
        }
    }

    const isPng = (bytes) => bytes?.length >= 8
        && bytes[0] === 0x89 && bytes[1] === 0x50 && bytes[2] === 0x4E && bytes[3] === 0x47
        && bytes[4] === 0x0D && bytes[5] === 0x0A && bytes[6] === 0x1A && bytes[7] === 0x0A;

    const isJson = (bytes) => {
        if (!bytes?.length) return false;
        let index = 0;
        while (index < bytes.length && [0x09, 0x0A, 0x0D, 0x20].includes(bytes[index])) index++;
        return bytes[index] === 0x7B || bytes[index] === 0x5B;
    };

    const inflate = async (bytes) => {
        // Manuell entpackte Entwicklungs-Bundles kommen ebenfalls vor.
        if (isPng(bytes) || isJson(bytes)) return bytes;

        if (typeof DecompressionStream === 'function') {
            for (const format of ['deflate', 'deflate-raw', 'gzip']) {
                try {
                    const stream = new Blob([bytes])
                        .stream()
                        .pipeThrough(new DecompressionStream(format));
                    const output = await new Response(stream).arrayBuffer();

                    if (output.byteLength > MAX_EMBEDDED_BYTES) {
                        throw new Error('Nitro-Datei überschreitet das Vorschau-Limit.');
                    }

                    const inflated = new Uint8Array(output);
                    if (inflated.length) return inflated;
                } catch (_) {
                    // Nitro-Converter nutzt zlib/deflate. Weitere Hüllen werden
                    // nur als Kompatibilitätsreserve versucht.
                }
            }
        }

        if (window.pako && typeof window.pako.inflate === 'function') {
            try {
                const inflated = new Uint8Array(window.pako.inflate(bytes));
                if (inflated.byteLength > MAX_EMBEDDED_BYTES) {
                    throw new Error('Nitro-Datei überschreitet das Vorschau-Limit.');
                }
                return inflated;
            } catch (_) {
                // Einheitliche Fehlermeldung unterhalb ausgeben.
            }
        }

        throw new Error('Nitro-Datei konnte im Browser nicht entpackt werden.');
    };

    const parseNitroBundle = async (buffer) => {
        if (!(buffer instanceof ArrayBuffer) || buffer.byteLength < 2 || buffer.byteLength > MAX_BUNDLE_BYTES) {
            throw new Error('Ungültige Nitro-Datei.');
        }

        const reader = new NitroReader(buffer);
        const fileCount = reader.uint16();
        if (fileCount < 1 || fileCount > MAX_EMBEDDED_FILES) throw new Error('Ungültiger Nitro-Dateiaufbau.');

        const files = new Map();
        for (let index = 0; index < fileCount; index++) {
            const nameLength = reader.uint16();
            if (nameLength < 1 || nameLength > 512) throw new Error('Ungültiger Dateiname im Nitro-Bundle.');

            const fileName = decoder.decode(reader.bytes(nameLength));
            const compressedLength = reader.uint32();
            if (compressedLength < 1 || compressedLength > MAX_BUNDLE_BYTES) throw new Error('Ungültige Nitro-Dateigröße.');

            files.set(fileName, await inflate(reader.bytes(compressedLength)));
        }

        return files;
    };

    const safeFurniName = (raw) => {
        const furni = String(raw || '').trim();
        if (!furni || furni.length > 180 || furni.includes('/') || furni.includes('\\') || furni.includes('..') || /[\0\r\n]/.test(furni)) {
            throw new Error('Ungültiger Furni-Name.');
        }
        return furni;
    };

    const bytesFromBase64 = (value) => {
        const raw = atob(String(value || ''));
        if (!raw.length || raw.length > MAX_EMBEDDED_BYTES) throw new Error('Nitro-Bilddaten sind ungültig.');
        const bytes = new Uint8Array(raw.length);
        for (let index = 0; index < raw.length; index++) bytes[index] = raw.charCodeAt(index);
        return bytes;
    };

    const bitmapFromBytes = async (bytes) => {
        if (!isPng(bytes)) throw new Error('Nitro-Spritesheet ist keine PNG-Datei.');
        const blob = new Blob([bytes], {type: 'image/png'});

        if (typeof createImageBitmap === 'function') {
            try {
                return await createImageBitmap(blob);
            } catch (_) {
                // Einige Safari-/WebKit-Versionen melden die API, können bestimmte
                // PNG-Spritesheets aber nicht damit dekodieren.
            }
        }

        return new Promise((resolve, reject) => {
            const image = new Image();
            const url = URL.createObjectURL(blob);
            image.onload = () => { URL.revokeObjectURL(url); resolve(image); };
            image.onerror = () => { URL.revokeObjectURL(url); reject(new Error('Nitro-Spritesheet konnte nicht geladen werden.')); };
            image.src = url;
        });
    };

    const loadServerPreview = async (previewUrl) => {
        if (!previewUrl) throw new Error('Servervorschau ist nicht konfiguriert.');

        const response = await fetch(previewUrl, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'force-cache',
            headers: {'Accept': 'application/json'}
        });
        if (!response.ok) throw new Error(`Servervorschau nicht verfügbar (${response.status}).`);

        const payload = await response.json();
        if (!payload?.data || !payload?.image_base64) throw new Error('Servervorschau ist unvollständig.');

        return {
            data: payload.data,
            bitmap: await bitmapFromBytes(bytesFromBase64(payload.image_base64))
        };
    };

    const loadDirectBundle = async (baseUrl, furni) => {
        const base = String(baseUrl || '').replace(/\/+$/, '');
        if (!base) throw new Error('Nitro-Assetpfad fehlt.');

        const response = await fetch(`${base}/${encodeURIComponent(furni)}.nitro`, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'force-cache',
            headers: {'Accept': 'application/octet-stream,*/*;q=0.8'}
        });

        if (!response.ok) throw new Error(`Nitro-Asset nicht verfügbar (${response.status}).`);
        const contentLength = Number(response.headers.get('Content-Length') || 0);
        if (contentLength > MAX_BUNDLE_BYTES) throw new Error('Nitro-Asset ist zu groß.');

        const files = await parseNitroBundle(await response.arrayBuffer());
        const jsonEntry = [...files.entries()].find(([name]) => name.toLowerCase().endsWith('.json'));
        if (!jsonEntry) throw new Error('Nitro-Assetdaten fehlen.');

        let data;
        try {
            data = JSON.parse(decoder.decode(jsonEntry[1]));
        } catch (_) {
            throw new Error('Nitro-Assetdaten sind ungültig.');
        }

        const imageName = String(data?.spritesheet?.meta?.image || '');
        let imageBytes = imageName ? files.get(imageName) : null;
        if (!imageBytes && imageName) {
            const normalizedImageName = imageName.replace(/^.*[\\/]/, '').toLowerCase();
            imageBytes = [...files.entries()].find(([name]) => name.replace(/^.*[\\/]/, '').toLowerCase() === normalizedImageName)?.[1] || null;
        }
        if (!imageBytes) {
            imageBytes = [...files.values()].find((bytes) => isPng(bytes)) || null;
        }
        if (!imageBytes) throw new Error('Nitro-Spritesheet fehlt.');

        return {data, bitmap: await bitmapFromBytes(imageBytes)};
    };

    const loadBundle = async (baseUrl, furniName, previewUrl) => {
        const furni = safeFurniName(furniName);
        const base = String(baseUrl || '').replace(/\/+$/, '');
        const preview = String(previewUrl || '');
        if (!base && !preview) throw new Error('Nitro-Assetpfad fehlt.');

        const key = `${preview}|${base}/${furni}`;
        if (bundleCache.has(key)) return bundleCache.get(key);

        const promise = (async () => {
            try {
                return await loadServerPreview(preview);
            } catch (serverError) {
                try {
                    return await loadDirectBundle(base, furni);
                } catch (directError) {
                    throw new Error(`${directError.message} ${serverError.message}`.trim());
                }
            }
        })();

        bundleCache.set(key, promise);
        try {
            return await promise;
        } catch (error) {
            bundleCache.delete(key);
            throw error;
        }
    };

    const objectValues = (value) => value && typeof value === 'object' ? Object.values(value) : [];

    const frameFor = (frames, source) => {
        if (!frames || !source) return null;
        if (frames[source]) return frames[source];
        if (frames[`${source}.png`]) return frames[`${source}.png`];
        const normalized = String(source).replace(/\.png$/i, '').toLowerCase();
        const keys = Object.keys(frames);
        const key = keys.find((candidate) => candidate.replace(/\.png$/i, '').toLowerCase() === normalized)
            || keys.find((candidate) => candidate.replace(/\.png$/i, '').toLowerCase().endsWith(`_${normalized}`));
        return key ? frames[key] : null;
    };

    const assetFor = (data, assetName) => {
        const assets = data?.assets || {};
        if (assets[assetName]) return {name: assetName, asset: assets[assetName]};

        const prefix = `${assetName}`;
        const candidate = Object.keys(assets)
            .filter((name) => name.startsWith(prefix))
            .sort((a, b) => a.length - b.length || a.localeCompare(b))[0];
        return candidate ? {name: candidate, asset: assets[candidate]} : null;
    };

    const frameForAsset = (data, resolved) => {
        if (!resolved) return null;
        const frames = data?.spritesheet?.frames || {};
        const source = resolved.asset?.source || resolved.name;
        return frameFor(frames, source) || frameFor(frames, resolved.name);
    };

    const mergedLayer = (visualization, direction, layerIndex) => ({
        ...(visualization?.layers?.[String(layerIndex)] || visualization?.layers?.[layerIndex] || {}),
        ...(visualization?.directions?.[String(direction)]?.layers?.[String(layerIndex)] || visualization?.directions?.[direction]?.layers?.[layerIndex] || {})
    });

    const inferFurnitureType = (data) => {
        if (String(data?.name || '').trim()) return String(data.name).trim();

        for (const name of Object.keys(data?.assets || {})) {
            const match = /_(\d+)_(?:[a-z]|sd)_(\d+)_\d+$/.exec(name);
            if (match?.index > 0) return name.slice(0, match.index);
        }

        return '';
    };

    const inferredVisualization = (data, type) => {
        const candidates = new Map();
        const escapedType = type.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const pattern = new RegExp(`^${escapedType}_(\\d+)_([a-z]|sd)_(\\d+)_\\d+$`);

        for (const name of Object.keys(data?.assets || {})) {
            const match = pattern.exec(name);
            if (!match) continue;

            const size = asNumber(match[1]);
            if (size <= 1) continue;

            const direction = asNumber(match[3]);
            const key = `${size}:${direction}`;
            const candidate = candidates.get(key) || {size, direction, layers: new Set()};
            if (match[2] !== 'sd') candidate.layers.add(match[2]);
            candidates.set(key, candidate);
        }

        const best = [...candidates.values()]
            .sort((a, b) => b.size - a.size || b.layers.size - a.layers.size)[0];
        if (!best) return null;

        const layerIndexes = [...best.layers]
            .map((letter) => LAYER_LETTERS.indexOf(letter))
            .filter((index) => index >= 0);

        return {
            size: best.size,
            layerCount: layerIndexes.length ? Math.max(...layerIndexes) + 1 : best.layers.size,
            directions: {[best.direction]: {layers: {}}}
        };
    };

    const chooseVisualization = (data, type) => {
        const visualizations = objectValues(data?.visualizations)
            .filter((entry) => entry && asNumber(entry.size, 0) > 1 && asNumber(entry.layerCount, 0) > 0)
            .sort((a, b) => asNumber(b.size) - asNumber(a.size));
        return visualizations[0] || inferredVisualization(data, type);
    };

    const chooseDirection = (data, visualization, type) => {
        const size = asNumber(visualization.size);
        const layerCount = Math.min(26, Math.max(0, asNumber(visualization.layerCount)));
        const available = Object.keys(visualization.directions || {}).map((key) => Number(key)).filter(Number.isFinite);
        const preferred = [2, 4, 0, 6, 1, 3, 5, 7, ...available];
        const directions = [...new Set(preferred.filter((dir) => available.length === 0 || available.includes(dir)))];
        if (!directions.length) directions.push(0);

        let bestDirection = directions[0];
        let bestScore = -1;
        for (const direction of directions) {
            let score = 0;
            for (let layerIndex = 0; layerIndex < layerCount; layerIndex++) {
                const letter = LAYER_LETTERS[layerIndex];
                if (!letter) continue;
                const prefix = `${type}_${size}_${letter}_${direction}_`;
                const match = assetFor(data, prefix);
                if (match && frameForAsset(data, match)) score++;
            }
            if (score > bestScore) {
                bestScore = score;
                bestDirection = direction;
            }
        }
        return {direction: bestDirection, score: bestScore};
    };

    const createLayerCanvas = (bitmap, frame, flipH) => {
        const crop = frame?.frame;
        if (!crop) return null;

        const sourceSize = frame.sourceSize || {w: crop.w, h: crop.h};
        const trim = frame.spriteSourceSize || {x: 0, y: 0, w: crop.w, h: crop.h};
        const width = Math.max(1, Math.ceil(asNumber(sourceSize.w, crop.w)));
        const height = Math.max(1, Math.ceil(asNumber(sourceSize.h, crop.h)));
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const context = canvas.getContext('2d', {alpha: true});
        if (!context) return null;
        context.imageSmoothingEnabled = false;

        context.drawImage(
            bitmap,
            asNumber(crop.x), asNumber(crop.y), asNumber(crop.w), asNumber(crop.h),
            asNumber(trim.x), asNumber(trim.y), asNumber(crop.w), asNumber(crop.h)
        );

        if (!flipH) return canvas;

        const flipped = document.createElement('canvas');
        flipped.width = width;
        flipped.height = height;
        const flippedContext = flipped.getContext('2d', {alpha: true});
        if (!flippedContext) return canvas;
        flippedContext.imageSmoothingEnabled = false;
        flippedContext.translate(width, 0);
        flippedContext.scale(-1, 1);
        flippedContext.drawImage(canvas, 0, 0);
        return flipped;
    };

    const blendMode = (ink) => {
        const normalized = String(ink ?? '').toUpperCase();
        if (normalized === 'ADD' || normalized === '33') return 'lighter';
        if (normalized === 'DARKEN') return 'darken';
        return 'source-over';
    };

    const renderFurniture = ({data, bitmap}, targetCanvas) => {
        const type = inferFurnitureType(data);
        if (!type) throw new Error('Möbeltyp fehlt in den Nitro-Assetdaten.');

        const visualization = chooseVisualization(data, type);
        if (!visualization) throw new Error('Keine große Möbelvisualisierung im Nitro-Asset gefunden.');

        const size = asNumber(visualization.size);
        const layerCount = Math.min(26, Math.max(0, asNumber(visualization.layerCount)));
        const {direction, score} = chooseDirection(data, visualization, type);
        if (score < 1) throw new Error('Keine renderbaren Möbel-Layer gefunden.');

        const layers = [];

        for (let layerIndex = 0; layerIndex < layerCount; layerIndex++) {
            const letter = LAYER_LETTERS[layerIndex];
            if (!letter) continue;

            const prefix = `${type}_${size}_${letter}_${direction}_`;
            const resolved = assetFor(data, prefix);
            if (!resolved) continue;

            const asset = resolved.asset || {};
            const frame = frameForAsset(data, resolved);
            if (!frame) continue;

            const layer = mergedLayer(visualization, direction, layerIndex);
            const flipH = Boolean(asset.flipH);
            const layerCanvas = createLayerCanvas(bitmap, frame, flipH);
            if (!layerCanvas) continue;

            // Nitro GraphicAssetCollection negiert x/y beim Laden. Bei flipH wird offsetX
            // anschließend erneut gespiegelt. Das entspricht der Platzierung im Client.
            const assetX = asNumber(asset.x);
            const assetY = asNumber(asset.y);
            const offsetX = flipH ? assetX : -assetX;
            const offsetY = -assetY;
            const spriteX = offsetX + asNumber(layer.x);
            const spriteY = offsetY + asNumber(layer.y);
            const left = flipH ? spriteX - layerCanvas.width : spriteX;
            const top = spriteY;
            const relativeDepth = (asNumber(layer.z) / -1000) - (layerIndex * 0.001);

            layers.push({
                canvas: layerCanvas,
                left,
                top,
                right: left + layerCanvas.width,
                bottom: top + layerCanvas.height,
                alpha: Math.max(0, Math.min(1, asNumber(layer.alpha, 255) / 255)),
                composite: blendMode(layer.ink),
                depth: relativeDepth,
                layerIndex
            });
        }

        if (!layers.length) throw new Error('Möbel konnte nicht aus den Nitro-Layern zusammengesetzt werden.');

        let minX = Math.min(...layers.map((layer) => layer.left));
        let minY = Math.min(...layers.map((layer) => layer.top));
        let maxX = Math.max(...layers.map((layer) => layer.right));
        let maxY = Math.max(...layers.map((layer) => layer.bottom));
        const padding = Math.max(6, Math.round(size * 0.12));
        minX = Math.floor(minX - padding);
        minY = Math.floor(minY - padding);
        maxX = Math.ceil(maxX + padding);
        maxY = Math.ceil(maxY + padding);

        const width = Math.max(1, Math.min(2048, maxX - minX));
        const height = Math.max(1, Math.min(2048, maxY - minY));
        if (width > 1600 || height > 1600) throw new Error('Möbelvorschau hat ungültige Abmessungen.');

        targetCanvas.width = width;
        targetCanvas.height = height;
        const context = targetCanvas.getContext('2d', {alpha: true});
        if (!context) throw new Error('Canvas-Vorschau ist nicht verfügbar.');
        context.clearRect(0, 0, width, height);
        context.imageSmoothingEnabled = false;

        // Der Nitro-RoomRenderer sortiert höhere relativeDepth zuerst; niedrigere
        // Ebenen landen später und damit optisch weiter vorne.
        layers.sort((a, b) => (b.depth - a.depth) || (a.layerIndex - b.layerIndex));
        for (const layer of layers) {
            context.save();
            context.globalAlpha = layer.alpha;
            context.globalCompositeOperation = layer.composite;
            context.drawImage(layer.canvas, Math.round(layer.left - minX), Math.round(layer.top - minY));
            context.restore();
        }

        return {size, direction, layers: layers.length, width, height};
    };

    const setState = (root, state, message) => {
        root.classList.remove('is-nitro-loading', 'is-nitro-ready', 'is-nitro-fallback');
        root.classList.add(`is-nitro-${state}`);
        const status = root.querySelector('[data-nitro-preview-state]');
        if (status) status.textContent = message;
    };

    const fallbackLabel = (reason) => {
        const normalized = String(reason || '').toLowerCase();
        if (normalized.includes('(404)')) return 'Nitro-Datei fehlt (404)';
        if (normalized.includes('entpackt') || normalized.includes('nicht gelesen')) return 'Nitro-Datei nicht lesbar';
        if (normalized.includes('keine große möbelvisualisierung')) return 'Keine große Ansicht im Bundle';
        if (normalized.includes('keine renderbaren möbel-layer') || normalized.includes('zusammengesetzt')) return '64er Möbel-Layer fehlen';
        if (normalized.includes('spritesheet')) return 'Nitro-Spritesheet fehlerhaft';
        return 'Nitro-Ansicht nicht verfügbar';
    };

    const initialize = async (root) => {
        const furni = root.dataset.nitroFurni || '';
        const baseUrl = root.dataset.nitroBaseUrl || '';
        const previewUrl = root.dataset.nitroPreviewUrl || '';
        const canvas = root.querySelector('[data-nitro-furniture-canvas]');
        const fallback = root.querySelector('[data-nitro-fallback-icon]');
        if (!canvas || !furni || !baseUrl) return;

        setState(root, 'loading', 'Nitro-Originalansicht wird geladen …');
        try {
            const bundle = await loadBundle(baseUrl, furni, previewUrl);
            renderFurniture(bundle, canvas);
            canvas.hidden = false;
            if (fallback) fallback.hidden = true;
            setState(root, 'ready', 'Nitro-Originalansicht');
        } catch (error) {
            canvas.hidden = true;
            if (fallback) fallback.hidden = false;
            const reason = String(error?.message || 'Unbekannter Nitro-Fehler').replace(/\s+/g, ' ').trim().slice(0, 180);
            root.dataset.nitroPreviewError = reason;
            root.title = `Nitro-Originalansicht nicht verfügbar: ${reason}`;
            setState(root, 'fallback', `Icon-Ersatz · ${fallbackLabel(reason)}`);
            if (window.console && typeof window.console.debug === 'function') {
                console.debug(`[Habbo Bazaar] Nitro-Vorschau für ${furni} nicht verfügbar:`, error);
            }
        }
    };

    // Die große Auktion steht oberhalb der Falz; direkt laden vermeidet sichtbares
    // Nachspringen. Derselbe Bundle-Download wird für identische Möbel gecacht.
    roots.forEach((root) => initialize(root));
})();
