<script lang="ts">
	import { deserialize } from '$app/forms';
	import { invalidateAll } from '$app/navigation';
	import ContentCard from '#theme/components/ContentCard.svelte';
	import Notice from '#theme/components/Notice.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { DrawBadgeData, DrawBadgeForm } from '#lib/theme.ts';

	/**
	 * The badge drawer: a 40x40 pixel canvas (draw, erase, fill, pick a colour, undo, import a picture). The drawing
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
	const button = 'flex flex-1 items-center justify-center gap-2 rounded border-2 border-black bg-white px-3 py-2 text-sm font-medium text-black whitespace-nowrap hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100';
</script>

<svelte:head><title>{t()('Badge Generator')}</title></svelte:head>

<div class="col-span-12 flex flex-col gap-4 lg:grid lg:grid-cols-4">
	<ContentCard icon="hotel-icon" title={t()('Badge Drawer')} subtitle={t()('Draw your very own badge')} classes="lg:col-span-3">
		<div class="flex flex-col gap-5 px-2 text-sm dark:text-gray-200">
			{#if data.problem}<Notice error={t()(data.problem)} />{/if}

			<div class="flex flex-wrap gap-2">
				{#each tools as [value, label, icon] (value)}
					<button type="button" class={[button, tool === value && 'bg-[var(--atom-accent,#eeb425)]! text-white!']} aria-pressed={tool === value} onclick={() => (tool = value)}>{t()(label).replace(/:$/, '')} <span aria-hidden="true">{icon}</span></button>
				{/each}
				<button type="button" class={button} disabled={!canUndo} onclick={undo}>{t()('Undo')} <span aria-hidden="true">↶</span></button>
				<button type="button" class={button} onclick={() => fileInput?.click()}>{t()('Import Picture:').replace(/:$/, '')} <span aria-hidden="true">📁</span></button>
				<button type="button" class={[button, grid && 'bg-gray-200! dark:bg-gray-600!']} aria-pressed={grid} onclick={() => (grid = !grid)}>{t()('Show Grid:').replace(/:$/, '')} <span aria-hidden="true">▦</span></button>
				<input bind:this={fileInput} type="file" accept="image/png,image/gif,image/jpeg" class="hidden" onchange={importPicture} />
			</div>

			<div class="badge-checkerboard relative mx-auto aspect-square w-full max-w-[640px] touch-none select-none">
				<canvas
					bind:this={canvas}
					width={SIZE}
					height={SIZE}
					class={['h-full w-full border border-gray-300 [image-rendering:pixelated] dark:border-gray-700', tool === 'pick' ? 'cursor-copy' : 'cursor-crosshair']}
					aria-label={t()('Badge Drawer')}
					onpointerdown={down}
					onpointermove={move}
					onpointerup={up}
					onpointercancel={up}
				></canvas>
				{#if grid}<div class="badge-grid pointer-events-none absolute inset-0"></div>{/if}
			</div>

			<div class="flex flex-col gap-4 md:flex-row">
				<div class="flex flex-1 flex-col gap-2">
					<p class="font-semibold dark:text-gray-100">{t()('Choose Color')}</p>
					<label class="flex items-center gap-2">
						<input type="color" value={color.toLowerCase()} oninput={(event) => useColour(event.currentTarget.value)} class="h-12 w-12 cursor-pointer rounded border-2 border-black p-0" aria-label={t()('Choose Color')} />
						<span class="h-12 flex-1 rounded border-2 border-black" style:background-color={color}></span>
					</label>
					<p class="font-semibold dark:text-gray-100">{t()('Recent color')}</p>
					<div class="flex flex-wrap gap-2">
						{#each recent as swatch (swatch)}
							<button type="button" class="badge-swatch" style:background-color={swatch} aria-label={swatch} onclick={() => useColour(swatch)}></button>
						{/each}
						{#each { length: 12 - recent.length } as _, index (index)}
							<span class="badge-swatch"></span>
						{/each}
					</div>
				</div>
				<div class="flex flex-1 flex-col gap-2">
					<p class="font-semibold dark:text-gray-100">{t()('Palette')}</p>
					<div class="flex flex-wrap gap-2">
						{#each PALETTE as swatch (swatch)}
							<button type="button" class={['badge-swatch', color === swatch && 'ring-2 ring-[var(--atom-accent,#eeb425)]']} style:background-color={swatch} aria-label={swatch} onclick={() => useColour(swatch)}></button>
						{/each}
					</div>
				</div>
			</div>

			<div class="flex flex-col gap-3 md:flex-row">
				<button type="button" onclick={clear} class="w-full rounded border-2 border-red-500 bg-red-600 p-2 font-semibold text-white hover:bg-red-700">{t()('Clear All')}</button>
				<button type="button" onclick={download} class="w-full rounded border-2 border-yellow-400 bg-[var(--atom-accent,#eeb425)] p-2 font-semibold text-white hover:bg-[var(--atom-accent-dark,#d49f1c)]">{t()('Download')}</button>
			</div>
		</div>
	</ContentCard>

	<div class="flex flex-col gap-4">
		<ContentCard icon="hotel-icon" title={t()('Badge Drawer Details')} subtitle={t()('My Badge Details')} classes="h-max">
			<div class="flex flex-col gap-3 px-2 text-sm dark:text-gray-200">
				<h3 class="font-semibold dark:text-gray-100">{t()('Preview')}</h3>
				<div class="mx-auto flex items-center gap-4 rounded bg-[#1e1e1e] px-4 py-2 text-white">
					<img src={`${data.site.avatarImager}${data.user?.look ?? ''}&direction=4&head_direction=3`} alt="" class="h-[110px] w-16 object-none" />
					<div class="flex flex-col items-center gap-2">
						<span class="text-xs">{data.user?.username}</span>
						<canvas bind:this={preview} width={SIZE} height={SIZE} class="[image-rendering:pixelated]" aria-label={t()('Preview')}></canvas>
					</div>
				</div>
				<label class="font-semibold dark:text-gray-100">
					{t()('Badge Name:')}
					<input bind:value={name} maxlength={data.nameMax} class="mt-1 w-full rounded border-4 border-gray-200 focus:border-[var(--atom-accent,#eeb425)] focus:ring-0 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200" />
				</label>
				<label class="font-semibold dark:text-gray-100">
					{t()('Badge Description:')}
					<input bind:value={description} maxlength={data.descriptionMax} class="mt-1 w-full rounded border-4 border-gray-200 focus:border-[var(--atom-accent,#eeb425)] focus:ring-0 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200" />
				</label>
				{#if message}<Notice success={message.error ? null : message.text} error={message.error ? message.text : null} />{:else if form && 'error' in form}<Notice error={form.error} />{/if}
				<button type="button" disabled={!valid || busy} onclick={buy} class="w-full rounded border-2 border-green-500 bg-green-600 p-2 font-semibold text-white hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-50">
					{busy ? t()('Buying...') : t()('Buy badge for :cost :currency', { cost: data.cost, currency: t()(data.currency.charAt(0).toUpperCase() + data.currency.slice(1)) })}
				</button>
				{#if !drawn || !name.trim() || !description.trim()}<p class="text-xs text-gray-500">{t()('Please fill in the badge name, description, and draw something on the canvas.')}</p>{/if}
			</div>
		</ContentCard>

		{#if data.mine.length}
			<ContentCard icon="hotel-icon" title={t()('My badges')} classes="h-max">
				<ul class="flex flex-col gap-2 px-2 text-sm dark:text-gray-200">
					{#each data.mine as badge (badge.id)}
						<li class="flex items-center gap-3">
							<img src={badge.badge_url} alt="" class="h-10 w-10 [image-rendering:pixelated]" />
							<span class="flex-1 truncate">{badge.badge_name}</span>
							<span class={['rounded px-2 py-0.5 text-xs font-semibold', badge.published ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300' : 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/40 dark:text-yellow-300']}>
								{badge.published ? t()('Published') : t()('Waiting for staff')}
							</span>
						</li>
					{/each}
				</ul>
			</ContentCard>
		{/if}
	</div>
</div>
