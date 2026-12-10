<?php declare(strict_types = 0);
/**
 * Vista del widget Estado de triggers: tabla de conteos como "Host availability". Todo el texto se escapa.
 *
 * @var CView $this
 * @var array $data
 */

use Modules\TriggerStatus\Widget;

$s = $data['status'];

if (!$s['rows']) {
	$body = (new CTableInfo())->setNoDataMessage($s['empty_text']);
}
else {
	$columns = $s['columns'];
	$rows = $s['rows'];
	$show_labels = $s['show_row_labels'];
	$vertical = $s['layout'] === Widget::LAYOUT_VERTICAL;

	$cell = static function (array $column, int $count, string $url) use ($s): CLink {
		$link = (new CLink((string) $count, $url))->addClass('ts-cell');

		if ($column['color'] !== '') {
			$link->addStyle('--ts-bg: #'.$column['color'].'; --ts-fg: #'.$column['text_color'].';');
		}
		else {
			$link->addClass('ts-cell-neutral');
		}

		if ($count == 0 && $s['dim_zero']) {
			$link->addClass('ts-zero');
		}

		return $link;
	};

	$head = static fn(string $text): CDiv => (new CDiv($text))->addClass('ts-head')->setAttribute('title', $text);

	$grid = (new CDiv())->addClass('ts');
	$items = [];

	if (!$vertical) {
		// Columnas = estados; filas = patrones, grupos o severidades.
		$n_cols = count($columns) + ($show_labels ? 1 : 0);
		$n_rows = count($rows) + 1;

		if ($show_labels) {
			$items[] = (new CDiv())->addClass('ts-corner');
		}

		foreach ($columns as $column) {
			$items[] = $head($column['label']);
		}

		foreach ($rows as $row) {
			if ($show_labels) {
				$items[] = $head($row['label'])->addClass('ts-row-label');
			}

			foreach ($columns as $key => $column) {
				$items[] = $cell($column, $row['counts'][$key], $row['url']);
			}
		}
	}
	else {
		// Transpuesta: cada estado es una fila.
		$n_cols = count($rows) + 1;
		$n_rows = count($columns) + ($show_labels ? 1 : 0);

		if ($show_labels) {
			$items[] = (new CDiv())->addClass('ts-corner');

			foreach ($rows as $row) {
				$items[] = $head($row['label']);
			}
		}

		foreach ($columns as $key => $column) {
			$items[] = $head($column['label'])->addClass('ts-row-label');

			foreach ($rows as $row) {
				$items[] = $cell($column, $row['counts'][$key], $row['url']);
			}
		}
	}

	$has_label_col = $vertical || $show_labels;
	$data_cols = $n_cols - ($has_label_col ? 1 : 0);

	$grid
		->addClass($has_label_col ? 'ts-with-labels' : null)
		->addClass(!$vertical || $show_labels ? 'ts-head-row' : null)
		->addStyle('--ts-cols: '.$n_cols.'; --ts-rows: '.$n_rows.';'
			.' grid-template-columns: '.($has_label_col ? 'fit-content(35%) ' : '')
			.'repeat('.$data_cols.', minmax(0, 1fr));'
		)
		->addItem($items);

	$body = $grid;
}

(new CWidgetView($data))
	->addItem($body)
	->show();
