<?php
/**
 * Меню из Word: чтение .docx и вывод на menu.php.
 * Опубликованное меню — ../hls-data/menu.json, присланный файл до подтверждения — ../hls-data/menu-draft.json.
 * Тексты, граммовки и цены показываются так, как написаны в файле: ничего не досчитываем и не выбрасываем.
 */
declare(strict_types=1);

const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
const PRICE = '((?:от\s*|до\s*)?(?:(?:\d{1,3}(?:[ .,\']\d{3})+|\d{4,})\s*(?:[-–—]|до)\s*(?:\d{1,3}(?:[ .,\']\d{3})+|\d{4,})|\d{1,3}(?:[ .,\']\d{3})+|\d+(?:[.,]\d+)?)\s*(?:сум|сўм|so[\'‘’ʻ]?m|uzs|usd|у\.\s?е\.?|\$)(?:\s*(?:\/|за|с|на)\s*[^\d,;]{1,25})?\.?)';
const WEIGHT = '((?:\d+(?:[.,]\d+)?\s*[\/×xх]\s*)*\d+(?:[.,]\d+)?\s*(?:гр|г|кг|мл|л|шт|порц|g|kg|ml)\.?)';

function menu_file(bool $draft = false): string { return dirname(__DIR__) . '/hls-data/' . ($draft ? 'menu-draft.json' : 'menu.json'); }
function menu_load(bool $draft = false): ?array {
	return is_file(menu_file($draft)) ? json_decode((string) file_get_contents(menu_file($draft)), true) : null;
}
function menu_save(array $menu): void { // через временный файл: посетитель не увидит наполовину записанное меню
	$json = json_encode($menu, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
	if (file_put_contents(menu_file(true) . '.tmp', $json) !== strlen($json)) throw new RuntimeException('Не удалось сохранить меню.');
	rename(menu_file(true) . '.tmp', menu_file(true));
}

/* ---------- Чтение Word ---------- */

function menu_clean(string $s): string { return trim(preg_replace('/[ \x{a0}\x{202f}\x{2009}]+/u', ' ', $s), " \n"); }
function menu_xml(ZipArchive $z, string $name): ?DOMXPath {
	$st = $z->statName($name);
	if (!$st) return null;
	if ($st['size'] > 20_000_000) throw new RuntimeException('Файл слишком большой.');
	$xml = $z->getFromName($name);
	$d = new DOMDocument();
	if (stripos($xml, '<!DOCTYPE') !== false || !@$d->loadXML($xml, LIBXML_NONET)) throw new RuntimeException('Файл поврежден, Word не прочитался.');
	$x = new DOMXPath($d);
	$x->registerNamespace('w', W);
	$x->registerNamespace('mc', 'http://schemas.openxmlformats.org/markup-compatibility/2006');
	return $x;
}

/** Абзац → строки ['t' => текст, 'style' => heading|title|'', 'bold', 'caps', 'it']. */
function menu_par(DOMXPath $x, DOMElement $p, array $styles): array {
	$text = ''; $bold = $it = true;
	foreach ($x->query('.//w:r[not(ancestor::w:del) and not(ancestor::mc:Fallback)]', $p) as $r) {
		$t = '';
		foreach ($r->childNodes as $n) $t .= match ($n->localName) { 't' => $n->textContent, 'tab' => "\t", 'br', 'cr' => "\n", 'noBreakHyphen' => '-', default => '' };
		$text .= $t;
		if (trim($t) === '') continue;
		foreach (['b' => &$bold, 'i' => &$it] as $tag => &$flag) if (!$x->evaluate("boolean(w:rPr/w:{$tag}[not(@w:val='0' or @w:val='false')])", $r)) $flag = false;
		unset($flag);
	}
	$style = $styles[$x->evaluate('string(w:pPr/w:pStyle/@w:val)', $p)] ?? '';
	$out = [];
	foreach (explode("\n", $text) as $line) {
		$line = menu_clean($line);
		if (preg_replace('/[\s._–—-]+/u', '', $line) === '') continue;
		$letters = preg_replace('/\P{L}/u', '', $line);
		$out[] = ['t' => $line, 'style' => $style, 'bold' => $bold, 'it' => $it, 'caps' => mb_strlen($letters) > 2 && mb_strtoupper($letters) === $letters];
	}
	return $out;
}

/** «Плов … 300 г — 45 000 сум» → название, состав, выход, цена. */
function menu_item(string $s, bool $split = true): array {
	$weight = $price = $desc = '';
	$s = preg_replace('/(?:\.{3,}|…+|_{3,})/u', "\t", $s);
	if (preg_match('/^(.*?)[\s\t(,;–—-]*' . PRICE . '\)?$/iu', $s, $m)) [$s, $price] = [$m[1], $m[2]];
	elseif (preg_match('/^(.*\S)(?:\s*\t\s*|\s+[–—-]\s+)(\d{1,3}(?:[ .,]\d{3})+|\d{4,})$/u', $s, $m)) [$s, $price] = [$m[1], $m[2]]; // цена без валюты
	if ($split && preg_match('/^(.+?)[\s\t(,;–—-]+' . WEIGHT . '\)?[\s\t,;–—-]*$/iu', $s, $m)) [$s, $weight] = [$m[1], $m[2]];
	$s = preg_replace('/^[\s,;–—-]+|[\s,;–—-]+$/u', '', $s); // не trim(): он режет кириллицу по байтам
	if ($split && (preg_match('/^([^(]{2,}?)\s*\((.+)\)$/u', $s, $m) || preg_match('/^(.{2,}?)(?:\s+[–—-]\s+|\s*\t\s*|:\s+)(.+)$/u', $s, $m))) [$s, $desc] = [$m[1], $m[2]];
	return ['name' => menu_clean(str_replace("\t", ' ', $s)), 'desc' => menu_clean(str_replace("\t", ' ', $desc)), 'weight' => menu_clean($weight), 'price' => menu_clean($price)];
}

/** Таблица → готовые записи ['h' => заголовок] | ['i' => блюдо], либо null: таблица нужна только для колонок текста. */
function menu_table(DOMXPath $x, DOMElement $tbl, array $styles): ?array {
	$rows = [];
	foreach ($x->query('w:tr|w:sdt/w:sdtContent/w:tr', $tbl) as $tr) {
		$cells = []; $col = 0;
		foreach ($x->query('w:tc|w:sdt/w:sdtContent/w:tc', $tr) as $tc) {
			$lines = [];
			foreach ($x->query('.//w:p[not(ancestor::mc:Fallback)]', $tc) as $p) array_push($lines, ...menu_par($x, $p, $styles));
			$cells[$col] = $lines;
			$col += max(1, (int) $x->evaluate('string(w:tcPr/w:gridSpan/@w:val)', $tc));
		}
		$rows[] = $cells;
	}
	$text = fn(array $lines, string $glue = ' ') => implode($glue, array_column($lines, 't'));
	$map = []; $labels = []; $cur = '';
	$out = []; $long = 0;
	foreach ($rows as $cells) {
		$full = array_filter($cells);
		if (!$full) continue;
		// Строка-шапка: «Наименование | Состав | Выход | Цена, сум»
		$m = [];
		foreach ($full as $c => $lines) {
			$t = mb_strtolower($text($lines));
			$m[$c] = match (true) {
				mb_strlen($t) > 40 => '?',
				(bool) preg_match('/^(№|n|#|п\/п|№ ?п\/п)$/u', $t) => 'no',
				(bool) preg_match('/цен|стоим|price|narx/u', $t) => 'price',
				(bool) preg_match('/выход|вес|грам|порци|об[ъь]ем|объём|кол-во|колич/u', $t) => 'weight',
				(bool) preg_match('/состав|описан|ингред/u', $t) => 'desc',
				(bool) preg_match('/наимен|назван|блюд|позици|меню|напит/u', $t) => 'name',
				default => '?',
			};
		}
		if (count($full) > 1 && in_array('name', $m, true) && count(array_intersect($m, ['price', 'weight', 'desc'])) > 0) {
			$map = $m; $cur = '';
			foreach ($full as $c => $lines) {
				$labels[$c] = $text($lines);
				if ($m[$c] === 'price' && preg_match('/сум|сўм|so.?m|uzs|usd|\$|у\. ?е/iu', $labels[$c], $mm)) $cur = $mm[0];
			}
			continue;
		}
		$one = count($full) === 1 ? reset($full) : null;
		if ($one && (count($cells) === 1 || !$map || $one[0]['bold'] || $one[0]['caps'])) { // одна заполненная ячейка: заголовок раздела; обычным шрифтом под шапкой — блюдо без цены
			foreach ($one as $l) $out[] = $l + ['cell' => count($one) === 1];
			continue;
		}
		$long += max(array_map('count', $full)) > 3 ? 1 : 0;
		$it = ['name' => '', 'desc' => '', 'weight' => '', 'price' => ''];
		$add = function (string $k, string $v) use (&$it) { if ($v !== '') $it[$k] .= ($it[$k] === '' ? '' : ', ') . $v; };
		foreach ($full as $c => $lines) {
			$t = $text($lines); $kind = $map[$c] ?? '';
			if ($kind === 'no' || ($kind === '' && $it['name'] === '' && preg_match('/^\d{1,3}\.?$/', $t))) continue;
			if ($kind === '' || $kind === 'name') {
				if ($it['name'] === '') { // название и, со второй строки ячейки, состав
					$p = menu_item($lines[0]['t'], $kind === '' || count($full) < 3);
					foreach ($p as $k => $v) $add($k, $v);
					$add('desc', $text(array_slice($lines, 1)));
					continue;
				}
				$kind = match (true) {
					(bool) preg_match('/^' . PRICE . '$/iu', $t) => 'price',
					(bool) preg_match('/^' . WEIGHT . '$/iu', $t) => 'weight',
					(bool) preg_match('/^(\d{1,3}([ .,]\d{3})+|\d{4,})$/', $t) => 'price',
					(bool) preg_match('/^[\d\/.,]+$/', $t) => 'weight',
					default => 'desc',
				};
			}
			if ($kind === '?') { $kind = 'desc'; $t = "{$labels[$c]}: $t"; }
			if ($kind === 'price' && $cur !== '' && preg_match('/^[\d .,–—-]+$/u', $t)) $t .= " $cur";
			$add($kind, $t);
		}
		$out[] = ['i' => $it];
	}
	return $long && !$map ? null : $out;
}

/** @return array{title:string, sections:list<array{name:string, price:string, notes:list<string>, items:list<array>}>} */
function menu_parse(string $file): array {
	if (!class_exists('ZipArchive')) throw new RuntimeException('На сервере выключен модуль zip.');
	$z = new ZipArchive();
	if ($z->open($file, ZipArchive::RDONLY) !== true || !($x = menu_xml($z, 'word/document.xml'))) throw new RuntimeException('Это не файл .docx. Откройте меню в Word и сохраните как «Документ Word (.docx)».');
	$styles = [];
	if ($s = menu_xml($z, 'word/styles.xml')) foreach ($s->query('//w:style[@w:type="paragraph"]') as $st) { // в русском Word id стиля — «1», имя — «heading 1»
		$n = mb_strtolower($s->evaluate('string(w:name/@w:val)', $st));
		$styles[$st->getAttributeNS(W, 'styleId')] = str_starts_with($n, 'heading') || str_starts_with($n, 'заголовок') ? 'heading' : ($n === 'title' || $n === 'название' ? 'title' : '');
	}
	$z->close();

	$lines = [];
	$walk = function (DOMNode $box) use (&$walk, &$lines, $x, $styles): void {
		foreach ($box->childNodes as $n) {
			if ($n->localName === 'p') array_push($lines, ...menu_par($x, $n, $styles));
			elseif ($n->localName === 'sdt') foreach ($x->query('w:sdtContent', $n) as $c) $walk($c);
			elseif ($n->localName === 'tbl') {
				$t = menu_table($x, $n, $styles);
				if ($t !== null) array_push($lines, ...$t);
				else foreach ($x->query('w:tr/w:tc', $n) as $tc) $walk($tc);
			}
		}
	};
	$walk($x->query('/w:document/w:body')->item(0) ?? throw new RuntimeException('Файл поврежден, Word не прочитался.'));

	// Чем в этом файле выделены разделы: стилем заголовка, ПРОПИСНЫМИ или жирным.
	$has = fn(string $k, mixed $v) => (bool) array_filter($lines, fn($l) => ($l[$k] ?? null) === $v);
	$mark = $has('style', 'heading') ? 'style' : ($has('caps', true) ? 'caps' : 'bold');
	$title = ''; $sections = []; $cur = null; $prevHead = false;
	foreach ($lines as $l) {
		if (isset($l['i'])) {
			$cur ??= ['name' => '', 'price' => '', 'notes' => [], 'items' => []];
			$cur['items'][] = $l['i']; $prevHead = false; continue;
		}
		$t = $l['t']; $p = menu_item($t);
		$free = $p['price'] === '' && $p['weight'] === '';
		$set = (bool) preg_match('/^(меню|сет|пакет|вариант|set)\b/iu', $t); // «Меню №1 — 350 000 сум» — раздел с ценой
		$head = $l['style'] !== '' || (mb_strlen($t) <= 70 && ($free || $set) && ($mark === 'style' ? false : $l[$mark]) )
			|| ($free && mb_strlen($t) <= 70 && str_ends_with($t, ':')) || ($free && !empty($l['cell']) && mb_strlen($t) <= 70);
		if ($head) {
			$h = menu_item(rtrim($t, ' :'), false);
			if ($l['style'] === 'title' && $title === '') { $title = $t; continue; }
			if ($prevHead && $title === '' && !$sections && !$cur['notes'] && $cur['price'] === '') $title = $cur['name']; // два заголовка подряд в начале: первый — название меню
			elseif ($cur) $sections[] = $cur;
			$cur = ['name' => $h['name'], 'price' => $h['price'], 'notes' => [], 'items' => []]; $prevHead = true; continue;
		}
		$prevHead = false;
		$cur ??= ['name' => '', 'price' => '', 'notes' => [], 'items' => []];
		$last = count($cur['items']) - 1;
		if ($free && $last >= 0 && $cur['items'][$last]['desc'] === '' && ($l['it'] || preg_match('/^[\p{Ll}(]/u', $t))) $cur['items'][$last]['desc'] = trim($t, '()'); // строка состава под блюдом
		elseif ($free && (mb_strlen($t) > 110 || preg_match('/^\*|[.!?]$/u', $t))) $cur['notes'][] = $t;
		else $cur['items'][] = $p;
	}
	if ($cur) $sections[] = $cur;
	if (!array_sum(array_map(fn($s) => count($s['items']), $sections))) throw new RuntimeException('В файле не нашлось блюд. Проверьте, что меню набрано текстом или таблицей, а не вставлено картинкой.');
	return ['title' => $title ?: 'Меню', 'sections' => $sections];
}

/* ---------- Страница ---------- */

function menu_e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

/** Разделы без блюд, за которыми идёт следующий раздел, — общие заголовки («Банкетное меню» над «Салаты»). */
function menu_html(array $menu): string {
	$nav = $body = '';
	foreach ($menu['sections'] as $n => $s) {
		$price = $s['price'] !== '' ? '<p class="mn-set">' . menu_e($s['price']) . '</p>' : '';
		$notes = implode('', array_map(fn($t) => '<p>' . menu_e($t) . '</p>', $s['notes']));
		if ($s['name'] !== '' && $s['items']) $nav .= "<a href=\"#m$n\">" . menu_e($s['name']) . '</a>';
		if (!$s['items']) { $body .= "<div class=\"mn-group\" id=\"m$n\"><h2 class=\"ttl\">" . menu_e($s['name']) . "</h2>$price$notes</div>"; continue; }
		$li = '';
		foreach ($s['items'] as $i) {
			$li .= '<li><div class="mn-row"><h3>' . menu_e($i['name']) . '</h3>' . ($i['price'] !== '' ? '<i></i><b>' . menu_e($i['price']) . '</b>' : '') . '</div>'
				. ($i['desc'] !== '' ? '<p>' . menu_e($i['desc']) . '</p>' : '') . ($i['weight'] !== '' ? '<small>' . menu_e($i['weight']) . '</small>' : '') . '</li>';
		}
		$body .= "<section class=\"mn-sec\" id=\"m$n\"><div class=\"mn-head\">" . ($s['name'] !== '' ? '<h2>' . menu_e($s['name']) . '</h2>' : '') . "$price$notes</div><ul>$li</ul></section>";
	}
	return (substr_count($nav, '<a') > 1 ? "<nav class=\"mn-nav\" aria-label=\"Разделы меню\"><div>$nav</div></nav>" : '') . "<div class=\"mn\">$body</div>";
}

/** Что показать на menu.php: черновик по секретной ссылке, опубликованное меню или переход к услугам, пока меню нет. */
function menu_page(): array {
	header('Cache-Control: no-cache');
	$key = $_GET['draft'] ?? null;
	if (is_string($key)) {
		$d = menu_load(true);
		if ($d && hash_equals($d['id'], $key)) { header('X-Robots-Tag: noindex'); return $d + ['draft' => true]; }
	}
	if ($m = menu_load()) return $m;
	header('Location: services.html', true, 302);
	exit;
}
