<script lang="ts">
	import { deserialize } from '$app/forms';
	import { invalidateAll } from '$app/navigation';
	import Notice from '#theme/components/Notice.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { DrawBadgeData, DrawBadgeForm } from '#lib/theme.ts';

	/**
	 * The badge drawer in the hotel look (the logic is Atom's): a 40x40 pixel canvas (draw, erase, fill, pick a colour, undo, import a picture). The drawing
	 * is sent as raw pixels; the server builds the GIF and sends it to staff for inspection.
	 */
	let { data, form }: { data: DrawBadgeData; form: DrawBadgeForm } = $props();
	const t = useTranslator();

	const SIZE = 40;
	const PALETTE = [
		'#000000', '#FFFFFF', '#808080', '#C0C0C0', '#FF0000', '#800000', '#FFFF00', '#808000', '#00FF00', '#008000', '#00FFFF', '#008080',
		'#0000FF', '#000080', '#FF00FF', '#800080', '#FF4500', '#FFA500', '#FFD700', '#F0E68C', '#90EE90', '#98FB98', '#AFEEEE', '#ADD8E6',
		'#87CEFA', '#6495ED', '#DDA0DD', '#EE82EE', '#A52A2A', '#D2691E', '#CD853F', '#F4A460', '#FFC0CB', '#9370DB', '#228B22', '#20B2AA'
	];
	type Tool = 'draw' | 'erase' | 'fill' | 'pick';

	let color = $state('#000000');
	let recent = $state<string[]>([]);
	let tool = $state<Tool>('draw');
	let grid = $state(true);
	let name = $state('');
	let description = $state('');
	let drawn = $state(false);
	let busy = $state(false);
	let message = $state<{ text: string; error: boolean } | null>(null);
	let canvas: HTMLCanvasElement | undefined = $state();
	let preview: HTMLCanvasElement | undefined = $state();
	let fileInput: HTMLInputElement | undefined = $state();

	const pixels = new Uint8ClampedArray(SIZE * SIZE * 4);
	const history: Uint8ClampedArray[] = [];
	let canUndo = $state(false);

	const render = () => {
		const image = new ImageData(new Uint8ClampedArray(pixels), SIZE, SIZE);
		canvas?.getContext('2d')?.putImageData(image, 0, 0);
		preview?.getContext('2d')?.putImageData(image, 0, 0);
		drawn = pixels.some((value, index) => index % 4 === 3 && value >= 128);
	};

	$effect(() => {
		if (canvas && preview) render();
	});

	const remember = () => {
		history.push(new Uint8ClampedArray(pixels));
		if (history.length > 50) history.shift();
		canUndo = true;
	};

	const undo = () => {
		const last = history.pop();
		if (last) pixels.set(last);
		canUndo = history.length > 0;
		render();
	};

	const rgb = (hex: string): [number, number, number] => [Number.parseInt(hex.slice(1, 3), 16), Number.parseInt(hex.slice(3, 5), 16), Number.parseInt(hex.slice(5, 7), 16)];
	const hex = (index: number) => `#${[0, 1, 2].map((offset) => pixels[index + offset].toString(16).padStart(2, '0')).join('').toUpperCase()}`;

	const useColour = (value: string) => {
		color = value.toUpperCase();
		if (tool === 'erase' || tool === 'pick') tool = 'draw';
	};

	const noteRecent = () => {
		recent = [color, ...recent.filter((each) => each !== color)].slice(0, 12);
	};

	const paint = (x: number, y: number) => {
		const index = (y * SIZE + x) * 4;
		if (tool === 'erase') pixels.set([0, 0, 0, 0], index);
		else pixels.set([...rgb(color), 255], index);
	};

	const fill = (x: number, y: number) => {
		const start = (y * SIZE + x) * 4;
		const target = [...pixels.slice(start, start + 4)];
		const replacement = [...rgb(color), 255];
		const same = (index: number) => (target[3] < 128 ? pixels[index + 3] < 128 : pixels[index + 3] >= 128 && pixels[index] === target[0] && pixels[index + 1] === target[1] && pixels[index + 2] === target[2]);
		if (target[3] >= 128 && target.slice(0, 3).every((value, i) => value === replacement[i])) return;
		const stack = [[x, y]];
		while (stack.length) {
			const [cx, cy] = stack.pop()!;
			if (cx < 0 || cy < 0 || cx >= SIZE || cy >= SIZE) continue;
			const index = (cy * SIZE + cx) * 4;
			if (!same(index)) continue;
			pixels.set(replacement, index);
			stack.push([cx + 1, cy], [cx - 1, cy], [cx, cy + 1], [cx, cy - 1]);
		}
	};

	let drawing = false;
	let last: [number, number] | null = null;

	const cell = (event: PointerEvent): [number, number] => {
		const box = canvas!.getBoundingClientRect();
		return [Math.min(SIZE - 1, Math.max(0, Math.floor(((event.clientX - box.left) / box.width) * SIZE))), Math.min(SIZE - 1, Math.max(0, Math.floor(((event.clientY - box.top) / box.height) * SIZE)))];
	};

	const down = (event: PointerEvent) => {
		if (event.button > 0) return;
		const [x, y] = cell(event);
		event.preventDefault();

		if (tool === 'pick' || event.ctrlKey) {
			const index = (y * SIZE + x) * 4;
			if (pixels[index + 3] >= 128) useColour(hex(index));
			return;
		}

		remember();
		if (tool === 'fill') {
			fill(x, y);
			noteRecent();
			render();
			return;
		}

		if (tool === 'draw') noteRecent();
		drawing = true;
		last = [x, y];
		canvas!.setPointerCapture(event.pointerId);
		paint(x, y);
		render();
	};

	const move = (event: PointerEvent) => {
		if (!drawing || !last) return;
		const [x, y] = cell(event);
		// Fill the cells between two pointer events, so a fast stroke has no gaps.
		const steps = Math.max(Math.abs(x - last[0]), Math.abs(y - last[1]));
		for (let step = 1; step <= steps; step++) paint(Math.round(last[0] + ((x - last[0]) * step) / steps), Math.round(last[1] + ((y - last[1]) * step) / steps));
		last = [x, y];
		render();
	};

	const up = () => {
		drawing = false;
		last = null;
	};

	const clear = () => {
		remember();
		pixels.fill(0);
		render();
	};

	const importPicture = (event: Event) => {
		const file = (event.currentTarget as HTMLInputElement).files?.[0];
		(event.currentTarget as HTMLInputElement).value = '';
		if (!file) return;
		if (!['image/png', 'image/gif', 'image/jpeg'].includes(file.type)) {
			message = { text: t()('Only PNG and GIF files are allowed.'), error: true };
			return;
		}
		const url = URL.createObjectURL(file);
		const image = new Image();
		image.onload = () => {
			const scratch = document.createElement('canvas');
			scratch.width = SIZE;
			scratch.height = SIZE;
			const context = scratch.getContext('2d')!;
			context.imageSmoothingEnabled = false;
			const scale = Math.min(SIZE / image.width, SIZE / image.height, 1);
			const width = Math.round(image.width * scale);
			const height = Math.round(image.height * scale);
			context.drawImage(image, Math.floor((SIZE - width) / 2), Math.floor((SIZE - height) / 2), width, height);
			const data = context.getImageData(0, 0, SIZE, SIZE).data;
			// Half-transparent pixels become fully opaque or fully clear, as in a GIF.
			for (let i = 3; i < data.length; i += 4) data[i] = data[i] >= 128 ? 255 : 0;
			remember();
			pixels.set(data);
			render();
			URL.revokeObjectURL(url);
		};
		image.onerror = () => {
			message = { text: t()('Only PNG and GIF files are allowed.'), error: true };
			URL.revokeObjectURL(url);
		};
		image.src = url;
	};

	const download = () => {
		const link = document.createElement('a');
		link.href = canvas!.toDataURL('image/png');
		link.download = 'badge.png';
		link.click();
	};

	const encode = () => {
		let binary = '';
		for (const value of pixels) binary += String.fromCharCode(value);
		return btoa(binary);
	};

	const valid = $derived(drawn && name.trim().length > 0 && name.trim().length <= data.nameMax && description.trim().length > 0 && description.trim().length <= data.descriptionMax && !data.problem);

	const buy = async () => {
		if (!valid || busy) return;
		if (!confirm(t()('badge_purchase_confirmation', { cost: data.cost, currency: data.currency }))) return;
		busy = true;
		message = null;
		try {
			const body = new FormData();
			body.set('pixels', encode());
			body.set('name', name);
			body.set('description', description);
			const result = deserialize(await (await fetch('?/buy', { method: 'POST', body, headers: { accept: 'application/json', 'x-sveltekit-action': 'true' } })).text());
			if (result.type === 'success') {
				message = { text: String(result.data?.success ?? ''), error: false };
				name = '';
				description = '';
				pixels.fill(0);
				history.length = 0;
				canUndo = false;
				render();
				await invalidateAll();
			} else message = { text: String(result.type === 'failure' ? result.data?.error : t()('badge_purchase_error_general')), error: true };
		} catch {
			message = { text: t()('badge_purchase_error_general'), error: true };
		} finally {
			busy = false;
		}
	};

	const tools: [Tool, string, string][] = [
		['draw', 'Draw', '✏️'],
		['erase', 'Erase mode:', '🧽'],
		['fill', 'Fill', '🪣'],
		['pick', 'Copy color:', '💧']
	];
</script>

<svelte:head><title>{t()('Badge Generator')}</title></svelte:head>

<div class="db col-span-12">
	<section class="hb-box db-editor">
		<header class="hb-box-head">
			<div class="min-w-0">
				<h2 class="hb-condensed">{t()('Badge Drawer')}</h2>
				<p>{t()('Draw your very own badge')}</p>
			</div>
		</header>
		<div class="hb-box-body hb-box-flow db-flow">
			{#if data.problem}<Notice error={t()(data.problem)} />{/if}

			<div class="db-tools">
				{#each tools as [value, label, icon] (value)}
					<button type="button" class={['db-tool', tool === value && 'is-on']} aria-pressed={tool === value} onclick={() => (tool = value)}>{t()(label).replace(/:$/, '')} <span aria-hidden="true">{icon}</span></button>
				{/each}
				<button type="button" class="db-tool" disabled={!canUndo} onclick={undo}>{t()('Undo')} <span aria-hidden="true">↶</span></button>
				<button type="button" class="db-tool" onclick={() => fileInput?.click()}>{t()('Import Picture:').replace(/:$/, '')} <span aria-hidden="true">📁</span></button>
				<button type="button" class={['db-tool', grid && 'is-on']} aria-pressed={grid} onclick={() => (grid = !grid)}>{t()('Show Grid:').replace(/:$/, '')} <span aria-hidden="true">▦</span></button>
				<input bind:this={fileInput} type="file" accept="image/png,image/gif,image/jpeg" class="hidden" onchange={importPicture} />
			</div>

			<div class="badge-checkerboard db-canvas relative mx-auto aspect-square w-full max-w-[640px] touch-none select-none">
				<canvas
					bind:this={canvas}
					width={SIZE}
					height={SIZE}
					class={['h-full w-full', tool === 'pick' ? 'cursor-copy' : 'cursor-crosshair']}
					aria-label={t()('Badge Drawer')}
					onpointerdown={down}
					onpointermove={move}
					onpointerup={up}
					onpointercancel={up}
				></canvas>
				{#if grid}<div class="badge-grid pointer-events-none absolute inset-0"></div>{/if}
			</div>

			<div class="db-colours">
				<div class="db-panel">
					<p class="hb-label">{t()('Choose Color')}</p>
					<label class="db-current">
						<input type="color" value={color.toLowerCase()} oninput={(event) => useColour(event.currentTarget.value)} aria-label={t()('Choose Color')} />
						<span style:background-color={color}></span>
					</label>
					<p class="hb-label">{t()('Recent color')}</p>
					<div class="db-swatches">
						{#each recent as swatch (swatch)}
							<button type="button" class="db-swatch" style:background-color={swatch} aria-label={swatch} onclick={() => useColour(swatch)}></button>
						{/each}
						{#each { length: 12 - recent.length } as _, index (index)}
							<span class="db-swatch is-empty"></span>
						{/each}
					</div>
				</div>
				<div class="db-panel">
					<p class="hb-label">{t()('Palette')}</p>
					<div class="db-swatches">
						{#each PALETTE as swatch (swatch)}
							<button type="button" class={['db-swatch', color === swatch && 'is-on']} style:background-color={swatch} aria-label={swatch} aria-pressed={color === swatch} onclick={() => useColour(swatch)}></button>
						{/each}
					</div>
				</div>
			</div>

			<div class="db-actions">
				<button type="button" onclick={clear} class="hb-btn db-danger">{t()('Clear All')}</button>
				<button type="button" onclick={download} class="hb-btn hb-btn-blue">{t()('Download')}</button>
			</div>
		</div>
	</section>

	<div class="db-side">
		<section class="hb-box">
			<header class="hb-box-head">
				<div class="min-w-0">
					<h2 class="hb-condensed">{t()('Badge Drawer Details')}</h2>
					<p>{t()('My Badge Details')}</p>
				</div>
			</header>
			<div class="hb-box-body hb-box-flow">
				<p class="hb-label">{t()('Preview')}</p>
				<div class="db-preview">
					<img src={`${data.site.avatarImager}${data.user?.look ?? ''}&direction=4&head_direction=3`} alt="" />
					<div>
						<span>{data.user?.username}</span>
						<canvas bind:this={preview} width={SIZE} height={SIZE} aria-label={t()('Preview')}></canvas>
					</div>
				</div>
				<label class="hb-label">
					{t()('Badge Name:')}
					<input bind:value={name} maxlength={data.nameMax} class="hb-input hb-field mt-1" />
				</label>
				<label class="hb-label">
					{t()('Badge Description:')}
					<input bind:value={description} maxlength={data.descriptionMax} class="hb-input hb-field mt-1" />
				</label>
				{#if message}<Notice success={message.error ? null : message.text} error={message.error ? message.text : null} />{:else if form && 'error' in form}<Notice error={form.error} />{/if}
				<button type="button" disabled={!valid || busy} onclick={buy} class="hb-btn hb-btn-green hb-btn-wide db-buy">
					{busy ? t()('Buying...') : t()('Buy badge for :cost :currency', { cost: data.cost, currency: t()(data.currency.charAt(0).toUpperCase() + data.currency.slice(1)) })}
				</button>
				{#if !drawn || !name.trim() || !description.trim()}<p class="db-hint">{t()('Please fill in the badge name, description, and draw something on the canvas.')}</p>{/if}
			</div>
		</section>

		{#if data.mine.length}
			<section class="hb-box">
				<header class="hb-box-head">
					<h2 class="hb-condensed">{t()('My badges')}</h2>
				</header>
				<div class="hb-box-body">
					<ul class="db-mine">
						{#each data.mine as badge (badge.id)}
							<li>
								<img src={badge.badge_url} alt="" />
								<span class="db-mine-name">{badge.badge_name}</span>
								<span class={['db-state', badge.published && 'is-live']}>{badge.published ? t()('Published') : t()('Waiting for staff')}</span>
							</li>
						{/each}
					</ul>
				</div>
			</section>
		{/if}
	</div>
</div>

<style>
	.db {
		display: grid;
		grid-template-columns: minmax(0, 1fr);
		gap: 20px;
		align-items: start;
	}

	@media (min-width: 1024px) {
		.db {
			grid-template-columns: minmax(0, 1fr) 320px;
		}
	}

	.db-editor,
	.db-side {
		min-width: 0;
	}

	.db-side {
		display: flex;
		flex-direction: column;
		gap: 20px;
	}

	.db-flow {
		gap: 18px;
		font-size: 14px;
	}

	@media (max-width: 480px) {
		.db-editor .hb-box-body {
			padding: 14px 12px 18px;
		}
	}

	/* The tools: blue hotel buttons, the chosen one green. */
	.db-tools {
		display: flex;
		flex-wrap: wrap;
		gap: 8px;
	}

	.db-tool {
		display: inline-flex;
		flex: 1 1 auto;
		align-items: center;
		justify-content: center;
		gap: 8px;
		min-height: 38px;
		padding: 0 12px;
		border: 2px solid #59b6f3;
		border-radius: 4px;
		background: var(--hb-blue);
		box-shadow: 0 2px 0 rgb(0 0 0 / 0.25);
		font-size: 13px;
		font-weight: 500;
		text-transform: uppercase;
		white-space: nowrap;
		color: #fff;
		cursor: pointer;
	}

	.db-tool:hover {
		background: var(--hb-blue-hover);
	}

	.db-tool:focus-visible {
		outline: 3px solid #ffd54a;
		outline-offset: 2px;
	}

	.db-tool.is-on {
		border-color: #5fd36c;
		background: var(--hb-green);
	}

	.db-tool:disabled {
		opacity: 0.5;
		cursor: not-allowed;
	}

	.db-canvas {
		border: 3px solid var(--hb-box-head);
		box-shadow: 0 3px 0 rgb(0 0 0 / 0.25);
	}

	.db-canvas canvas,
	.db-preview canvas,
	.db-mine img {
		image-rendering: pixelated;
	}

	.db-colours {
		display: grid;
		grid-template-columns: minmax(0, 1fr);
		gap: 14px;
	}

	@media (min-width: 768px) {
		.db-colours {
			grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
		}
	}

	.db-panel {
		display: flex;
		flex-direction: column;
		gap: 8px;
		min-width: 0;
		padding: 12px;
		border-radius: 4px;
		background: rgb(0 0 0 / 0.18);
	}

	.db-panel .hb-label {
		margin: 0;
	}

	.db-current {
		display: flex;
		align-items: center;
		gap: 8px;
	}

	.db-current input {
		width: 44px;
		height: 44px;
		padding: 0;
		border: 2px solid #fff;
		border-radius: 4px;
		background: none;
		cursor: pointer;
	}

	.db-current span {
		flex: 1;
		height: 44px;
		border: 2px solid #fff;
		border-radius: 4px;
	}

	.db-swatches {
		display: grid;
		grid-template-columns: repeat(auto-fill, minmax(28px, 1fr));
		gap: 6px;
	}

	.db-swatch {
		display: block;
		aspect-ratio: 1;
		width: 100%;
		border: 2px solid rgb(255 255 255 / 0.75);
		border-radius: 3px;
		box-shadow: 0 1px 0 rgb(0 0 0 / 0.3);
		cursor: pointer;
		transition: transform 0.1s;
	}

	button.db-swatch:hover {
		transform: scale(1.1);
	}

	.db-swatch:focus-visible {
		outline: 3px solid #ffd54a;
		outline-offset: 1px;
	}

	.db-swatch.is-on {
		border-color: #ffd54a;
		box-shadow: 0 0 0 2px #ffd54a;
	}

	.db-swatch.is-empty {
		border-style: dashed;
		border-color: rgb(255 255 255 / 0.2);
		box-shadow: none;
		cursor: default;
	}

	.db-actions {
		display: grid;
		grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
		gap: 10px;
	}

	.db-danger {
		background: #c0392b;
		border-color: #e86a5c;
	}

	.db-danger:hover {
		background: #d84535;
	}

	.db-preview {
		display: flex;
		align-items: center;
		justify-content: center;
		gap: 16px;
		padding: 8px 16px;
		border-radius: 4px;
		background: rgb(0 0 0 / 0.3);
		color: #fff;
	}

	.db-preview img {
		width: 64px;
		height: 110px;
		object-fit: none;
	}

	.db-preview div {
		display: flex;
		flex-direction: column;
		align-items: center;
		gap: 8px;
		font-size: 12px;
	}

	.db-buy {
		height: auto;
		padding: 8px 14px;
		text-align: center;
	}

	.db-buy:disabled {
		opacity: 0.5;
		cursor: not-allowed;
	}

	.db-side .hb-input {
		font-weight: 400;
	}

	.db-hint {
		font-size: 12px;
		color: #9fc8ea;
	}

	.db-mine {
		display: flex;
		flex-direction: column;
		gap: 8px;
		font-size: 14px;
	}

	.db-mine li {
		display: flex;
		align-items: center;
		gap: 10px;
		min-width: 0;
		color: #e6f1fb;
	}

	.db-mine img {
		flex: none;
		width: 40px;
		height: 40px;
	}

	.db-mine-name {
		flex: 1;
		min-width: 0;
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
	}

	.db-state {
		flex: none;
		padding: 2px 8px;
		border-radius: 3px;
		background: #b7791f;
		font-size: 12px;
		font-weight: 700;
		color: #fff;
	}

	.db-state.is-live {
		background: var(--hb-green);
	}
</style>
