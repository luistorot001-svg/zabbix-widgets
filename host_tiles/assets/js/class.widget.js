/*
 * Widget Mosaico de equipos: acomoda las celdas (hexágonos o rectángulos) para que llenen el widget y ajusta
 * el tamaño de letra de cada nombre para que quepa dentro de su figura.
 */

class CWidgetHostTiles extends CWidget {

	static FONT_MIN = 7;
	static FONT_MIN_ONE_LINE = 9;
	static LINE_HEIGHT = 1.15;

	setContents(response) {
		super.setContents(response);
		this._layoutTiles();
	}

	onResize() {
		if (this.getState() === WIDGET_STATE_ACTIVE) {
			this._layoutTiles();
		}
	}

	_layoutTiles() {
		const root = this._body.querySelector('.ht');

		if (root === null) {
			return;
		}

		const cells = [...root.querySelectorAll('.ht-cell')];
		const width = root.clientWidth;
		const height = root.clientHeight;

		if (!cells.length || width < 10 || height < 10) {
			return;
		}

		const is_hex = root.classList.contains('ht-hex');
		const is_round_hex = root.classList.contains('ht-hex-round');
		const grid = is_hex
			? CWidgetHostTiles._hexGrid(cells.length, width, height)
			: CWidgetHostTiles._rectGrid(cells.length, width, height);

		cells.forEach((cell, i) => {
			const row = Math.floor(i / grid.columns);
			const column = i % grid.columns;
			const box = grid.place(row, column);

			Object.assign(cell.style, {
				left: `${box.x}px`,
				top: `${box.y}px`,
				width: `${box.w}px`,
				height: `${box.h}px`
			});

			// Zona de texto: el rectángulo que cabe dentro de la figura.
			const text = cell.querySelector('.ht-text');
			const pad = is_hex ? 0 : Math.max(2, Math.min(8, box.w * .06));
			const text_w = is_hex ? box.w * .84 : box.w - pad * 2;
			const text_h = is_hex ? box.h * .58 : box.h - pad * 2;

			Object.assign(text.style, {
				left: `${(box.w - text_w) / 2}px`,
				top: `${(box.h - text_h) / 2}px`,
				width: `${text_w}px`,
				height: `${text_h}px`
			});

			cell._ht_box = {w: text_w, h: text_h};

			if (is_round_hex) {
				cell.querySelector('.ht-shape').style.clipPath = `path('${CWidgetHostTiles._roundHexPath(box.w, box.h)}')`;
			}
		});

		this._fitTexts(root, cells);
	}

	/**
	 * Hexágono con punta arriba y esquinas redondeadas (curva en cada vértice), en píxeles de la celda.
	 */
	static _roundHexPath(w, h) {
		const points = [[w / 2, 0], [w, h / 4], [w, h * 3 / 4], [w / 2, h], [0, h * 3 / 4], [0, h / 4]];
		const r = Math.min(w, h) * .12;
		const n = points.length;
		const toward = (from, to) => {
			const dx = to[0] - from[0];
			const dy = to[1] - from[1];
			const len = Math.hypot(dx, dy);

			return [from[0] + dx / len * r, from[1] + dy / len * r];
		};
		const fmt = (p) => `${p[0].toFixed(2)} ${p[1].toFixed(2)}`;

		let d = '';

		points.forEach((point, i) => {
			const start = toward(point, points[(i + n - 1) % n]);
			const end = toward(point, points[(i + 1) % n]);

			d += `${i === 0 ? 'M' : 'L'}${fmt(start)} Q${fmt(point)} ${fmt(end)} `;
		});

		return `${d}Z`;
	}

	/**
	 * Rectángulos que llenan todo el widget. Se elige el número de columnas que da celdas más grandes,
	 * con preferencia por celdas más anchas que altas (2:1), donde se lee mejor un nombre.
	 */
	static _rectGrid(count, width, height) {
		const gap = count > 1 ? Math.max(2, Math.min(6, Math.min(width, height) / 60)) : 0;
		let best = null;

		for (let columns = 1; columns <= count; columns++) {
			const rows = Math.ceil(count / columns);
			const w = (width - gap * (columns - 1)) / columns;
			const h = (height - gap * (rows - 1)) / rows;

			if (w <= 0 || h <= 0) {
				continue;
			}

			const score = Math.min(w, h * 2);

			if (best === null || score > best.score) {
				best = {score, columns, w, h};
			}
		}

		return {
			columns: best.columns,
			place: (row, column) => ({
				x: column * (best.w + gap),
				y: row * (best.h + gap),
				w: best.w,
				h: best.h
			})
		};
	}

	/**
	 * Panal de hexágonos con punta arriba; las filas impares se recorren media celda. Se elige el número de
	 * columnas que da hexágonos más grandes y el panal queda centrado.
	 */
	static _hexGrid(count, width, height) {
		const gap = count > 1 ? Math.max(2, Math.min(6, Math.min(width, height) / 60)) : 0;
		const ratio = 2 / Math.sqrt(3);
		let best = null;

		for (let columns = 1; columns <= count; columns++) {
			const rows = Math.ceil(count / columns);
			const shift = rows > 1 ? .5 : 0;

			const w_by_width = (width - gap * (columns - 1) - gap * shift) / (columns + shift);
			const h_by_height = (height - (rows - 1) * gap * .866) / (1 + .75 * (rows - 1));
			const w = Math.min(w_by_width, h_by_height / ratio);

			if (w <= 0) {
				continue;
			}

			if (best === null || w > best.w) {
				best = {w, columns, rows, shift};
			}
		}

		const w = best.w;
		const h = w * ratio;
		const step_x = w + gap;
		const step_y = h * .75 + gap * .866;
		const total_w = best.columns * w + (best.columns - 1) * gap + best.shift * step_x;
		const total_h = h + (best.rows - 1) * step_y;
		const offset_x = (width - total_w) / 2;
		const offset_y = (height - total_h) / 2;

		return {
			columns: best.columns,
			place: (row, column) => ({
				x: offset_x + column * step_x + (row % 2) * best.shift * step_x,
				y: offset_y + row * step_y,
				w,
				h
			})
		};
	}

	/**
	 * Tamaño de letra. El valor usa el mismo tamaño en todas las celdas (el que quepa en todas). El nombre se
	 * calcula por celda: en modo "Ajustar" se parte en varias líneas y baja de tamaño hasta caber; en modo
	 * "Una línea" se achica hasta un mínimo y luego se recorta con "…".
	 */
	_fitTexts(root, cells) {
		const LH = CWidgetHostTiles.LINE_HEIGHT;
		const MIN = CWidgetHostTiles.FONT_MIN;
		const wrap = root.classList.contains('ht-wrap');

		// Valor: una línea, el mismo tamaño en todas las celdas.
		let value_fs = Infinity;

		for (const cell of cells) {
			const value = cell.querySelector('.ht-value');

			if (value === null) {
				continue;
			}

			const has_name = cell.querySelector('.ht-name') !== null;
			const max_h = cell._ht_box.h * (has_name ? .42 : 1);
			const fs = Math.min(max_h / LH, this._oneLineSize(value, cell._ht_box.w));

			value_fs = Math.min(value_fs, fs);
		}

		value_fs = value_fs === Infinity ? 0 : Math.max(MIN, value_fs);

		const names = [];

		for (const cell of cells) {
			const value = cell.querySelector('.ht-value');
			const name = cell.querySelector('.ht-name');
			const box = cell._ht_box;

			if (value !== null) {
				value.style.fontSize = `${value_fs}px`;
			}

			if (name === null) {
				continue;
			}

			const avail_h = box.h - (value !== null ? value_fs * LH : 0);
			const cap = value !== null ? Math.max(MIN, value_fs * .8) : avail_h / LH;

			name.style.webkitLineClamp = '';
			name.style.maxHeight = '';
			name.classList.remove('ht-break-any');

			if (!wrap) {
				const fs = Math.min(cap, avail_h / LH, this._oneLineSize(name, box.w));

				names.push({name, fs: Math.max(CWidgetHostTiles.FONT_MIN_ONE_LINE, fs), avail_h, clamp: false});
				continue;
			}

			CWidgetHostTiles._addBreaks(name);

			// Primero sin partir palabras (solo en espacios y en - _ . / : @). Si ni con la letra mínima cabe,
			// se permite partir en cualquier letra.
			let fs = CWidgetHostTiles._largestFit(name, box.w, avail_h, Math.max(MIN, Math.min(cap, avail_h / LH)));

			if (fs === null) {
				name.classList.add('ht-break-any');
				fs = CWidgetHostTiles._largestFit(name, box.w, avail_h, Math.max(MIN, Math.min(cap, avail_h / LH)));
			}

			names.push({name, fs: fs ?? MIN, avail_h, clamp: fs === null});
		}

		// Que un nombre corto no quede enorme junto a los largos: tope de 1.3 veces la mediana.
		if (names.length) {
			const sorted = names.map(n => n.fs).sort((a, b) => a - b);
			const limit = sorted[Math.floor(sorted.length / 2)] * 1.3;

			for (const n of names) {
				const fs = Math.min(n.fs, limit);

				n.name.style.fontSize = `${fs}px`;

				// Ni con la letra mínima cabe: se cortan las líneas que sobran con "…".
				if (n.clamp) {
					const lines = Math.max(1, Math.floor(n.avail_h / (fs * LH)));

					n.name.style.webkitLineClamp = String(lines);
					n.name.style.maxHeight = `${lines * fs * LH}px`;
				}
			}
		}
	}

	/**
	 * Tamaño de letra más grande (entre el mínimo y "high") con el que el texto cabe en el cuadro, o null si
	 * no cabe ni con el mínimo.
	 */
	static _largestFit(element, width, height, high) {
		let low = CWidgetHostTiles.FONT_MIN;

		element.style.fontSize = `${high}px`;

		if (CWidgetHostTiles._fits(element, width, height)) {
			return high;
		}

		element.style.fontSize = `${low}px`;

		if (!CWidgetHostTiles._fits(element, width, height)) {
			return null;
		}

		for (let i = 0; i < 8; i++) {
			const mid = (low + high) / 2;

			element.style.fontSize = `${mid}px`;

			if (CWidgetHostTiles._fits(element, width, height)) {
				low = mid;
			}
			else {
				high = mid;
			}
		}

		return low;
	}

	static _fits(element, width, height) {
		return element.scrollHeight <= height + .5 && element.scrollWidth <= width + .5;
	}

	/**
	 * Tamaño de letra con el que el texto cabe en una línea del ancho dado.
	 */
	_oneLineSize(element, width) {
		if (this._ht_canvas === undefined) {
			this._ht_canvas = document.createElement('canvas').getContext('2d');
		}

		const style = getComputedStyle(element);

		this._ht_canvas.font = `${style.fontWeight} 100px ${style.fontFamily}`;

		const text_width = this._ht_canvas.measureText(element.textContent).width;

		return text_width > 0 ? width * .94 / text_width * 100 : Infinity;
	}

	/**
	 * Permite partir el nombre después de - _ . / : @ (nombres sin espacios como SW-CORE-01_SITIO).
	 */
	static _addBreaks(element) {
		if (element.dataset.breaks === '1') {
			return;
		}

		const text = element.textContent;

		element.textContent = '';

		for (const part of text.split(/(?<=[-_.\/:@])/)) {
			element.append(part);
			element.append(document.createElement('wbr'));
		}

		element.dataset.breaks = '1';
	}
}
