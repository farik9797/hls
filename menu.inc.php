<?php
/**
 * Меню из Word: чтение .docx и вывод на menu.php.
 * Опубликованное меню — ../hls-data/menu.json, присланный файл до подтверждения — ../hls-data/menu-draft.json.
 * Тексты, граммовки и цены показываются так, как написаны в файле: ничего не досчитываем и не выбрасываем
 * (убираем только номера и точку в конце пронумерованных блюд).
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

/** Абзац → строки ['t' => текст, 'style' => heading|title|'', 'bold', 'caps', 'it', 'num' => номер «1.» или 0, 'list' => id автосписка, 'in' => с отступом]. */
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
	$list = $x->evaluate('string(w:pPr/w:numPr/w:numId/@w:val)', $p); $lvl = (int) $x->evaluate('string(w:pPr/w:numPr/w:ilvl/@w:val)', $p);
	if ($list === '0') $list = '';
	$bullet = $list !== '' && ($lvl > 0 || ($styles["num$list"] ?? '') === 'bullet');
	$ind = $bullet || $x->evaluate('sum(w:pPr/w:ind/@w:left|w:pPr/w:ind/@w:start|w:pPr/w:ind/@w:firstLine)', $p) >= 400;
	$out = [];
	foreach (explode("\n", $text) as $line) {
		$in = $ind || preg_match('/^[\s\x{a0}]{2,}|^\t/u', $line);
		$line = trim(menu_clean($line));
		$num = $list !== '' && !$bullet && !$out ? 1 : 0;
		if (preg_match('/^(\d{1,2})[.)]\s*(?!\d)(.+)$/u', $line, $m)) [$num, $line] = [(int) $m[1], $m[2]];
		$line = preg_replace('/,(?=\p{L})/u', ', ', $line);
		if (preg_replace('/[\s._–—-]+/u', '', $line) === '') continue;
		$letters = preg_replace('/\P{L}/u', '', $line);
		$out[] = ['t' => $line, 'num' => $num, 'list' => $bullet ? '' : $list, 'in' => (bool) $in, 'style' => $style, 'bold' => $bold, 'it' => $it, 'caps' => mb_strlen($letters) > 2 && mb_strtoupper($letters) === $letters];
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

/** @return array{title:string, info:list<string>, sections:list<array{name:string, price:string, notes:list<string>, items:list<array>}>} */
function menu_parse(string $file): array {
	if (!class_exists('ZipArchive')) throw new RuntimeException('На сервере выключен модуль zip.');
	$z = new ZipArchive();
	if ($z->open($file, ZipArchive::RDONLY) !== true || !($x = menu_xml($z, 'word/document.xml'))) throw new RuntimeException('Это не файл .docx. Откройте меню в Word и сохраните как «Документ Word (.docx)».');
	$styles = [];
	if ($s = menu_xml($z, 'word/styles.xml')) foreach ($s->query('//w:style[@w:type="paragraph"]') as $st) { // в русском Word id стиля — «1», имя — «heading 1»
		$n = mb_strtolower($s->evaluate('string(w:name/@w:val)', $st));
		$styles[$st->getAttributeNS(W, 'styleId')] = str_starts_with($n, 'heading') || str_starts_with($n, 'заголовок') ? 'heading' : ($n === 'title' || $n === 'название' ? 'title' : '');
	}
	if ($s = menu_xml($z, 'word/numbering.xml')) foreach ($s->query('//w:num') as $n) // автосписки: точки или номера
		$styles['num' . $n->getAttributeNS(W, 'numId')] = $s->evaluate('string(//w:abstractNum[@w:abstractNumId="' . (int) $s->evaluate('string(w:abstractNumId/@w:val)', $n) . '"]/w:lvl[@w:ilvl="0"]/w:numFmt/@w:val)');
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
	// Меню приёма: блюда пронумерованы, под «Ассорти канапе:» — строки без номера. Раздел — строка без номера, после которой счёт идёт с единицы.
	$nums = array_filter($lines, fn($l) => !empty($l['num']));
	$numbered = count($nums) > 1;
	$plain = !array_filter($nums, fn($l) => $l['bold']); // жирный выделяет разделы, только если сами блюда не жирные
	$list = ''; $open = false; $heads = [];
	foreach ($lines as $k => $l) {
		if (isset($l['i'])) { $heads[$k] = $open = false; continue; }
		$t = $l['t']; $p = menu_item($t);
		$free = $p['price'] === '' && $p['weight'] === ''; $short = mb_strlen($t) <= 70;
		$set = (bool) preg_match('/^(меню|сет|пакет|вариант|set)\b/iu', $t); // «Меню №1 — 350 000 сум» — раздел с ценой
		if ($l['num']) { $heads[$k] = false; $open = str_ends_with($t, ':'); $list = $l['list']; continue; }
		$next = $lines[$k + 1] ?? [];
		$first = !empty($next['num']) && $next['num'] === 1 && ($next['list'] === '' || $next['list'] !== $list || !$open);
		$head = $l['style'] !== '' || ($free && $short && str_ends_with($t, ':')) || ($free && $short && !empty($l['cell']))
			|| ($numbered ? $short && ($first || array_filter($heads) && !$l['in'] && ($l['caps'] || ($plain && $l['bold'])))
				: $short && ($free || $set) && $mark !== 'style' && $l[$mark]);
		if ($heads[$k] = $head) $open = false;
	}

	$title = ''; $info = []; $sections = []; $cur = null; $prevHead = false;
	$new = fn(string $name = '', string $price = '') => ['name' => $name, 'price' => $price, 'notes' => [], 'items' => []];
	// Строки до первого раздела — о самом приёме. На страницу идут название, дата и время (menu_when), остальное остаётся в сообщении бота.
	$firstHead = array_search(true, $heads, true);
	if ($firstHead && !array_filter(array_slice($lines, 0, $firstHead), fn($l) => isset($l['i']) || menu_item($l['t'])['price'] !== '')) {
		foreach (array_splice($lines, 0, $firstHead) as $l) {
			$t = preg_replace('/(?<!\.)\.$/u', '', $l['t']);
			if ($title === '') $title = $t;
			else $info[] = preg_match('/^меню\s*\(?\s*(\d{1,2}\.\d{1,2}\.\d{2,4})\s*\)?$/iu', $t, $m) ? $m[1] : $t;
		}
		$heads = array_slice($heads, $firstHead);
	}
	foreach ($lines as $k => $l) {
		if (isset($l['i'])) { $cur ??= $new(); $cur['items'][] = $l['i']; $prevHead = false; continue; }
		$t = $l['t'];
		if ($heads[$k]) {
			if ($l['style'] === 'title' && $title === '') { $title = $t; continue; }
			$h = menu_item(rtrim($t, ' :'), false);
			if ($prevHead && $title === '' && !$sections && !$cur['notes'] && $cur['price'] === '') $title = $cur['name']; // два заголовка подряд в начале: первый — название меню
			elseif ($cur) $sections[] = $cur;
			$cur = $new($h['name'], $h['price']); $prevHead = true; continue;
		}
		$prevHead = false; $cur ??= $new();
		$last = count($cur['items']) - 1;
		if ($numbered) $t = preg_replace('/(?<!\.|\bгр|\bшт|\bмл)\.$/u', '', $t);
		if ($l['num']) {
			$group = str_ends_with($t, ':');
			$cur['items'][] = menu_item(rtrim($t, ' :'), !$group) + ['subs' => [], 'open' => $group];
			continue;
		}
		if ($last >= 0 && isset($cur['items'][$last]['subs']) && ($cur['items'][$last]['open'] || $l['in'])) { $cur['items'][$last]['subs'][] = $t; continue; }
		$p = menu_item($t); $free = $p['price'] === '' && $p['weight'] === '';
		if ($free && $last >= 0 && $cur['items'][$last]['desc'] === '' && (($l['it'] && !$numbered) || preg_match('/^[\p{Ll}(]/u', $t))) $cur['items'][$last]['desc'] = trim($t, '()'); // строка состава под блюдом
		elseif ($free && (mb_strlen($t) > 110 || preg_match('/^\*|[.!?]$/u', $t))) $cur['notes'][] = $t;
		else $cur['items'][] = $p;
	}
	if ($cur) $sections[] = $cur;
	if (!array_sum(array_map(fn($s) => count($s['items']), $sections))) throw new RuntimeException('В файле не нашлось блюд. Проверьте, что меню набрано текстом или таблицей, а не вставлено картинкой.');
	return ['title' => $title ?: 'Меню', 'info' => $info, 'sections' => $sections];
}

/* ---------- Страница ---------- */

function menu_e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

/** Дата и время приёма из строк под названием; rest — то, чего на странице нет (число гостей и прочее). */
function menu_when(array $menu): array {
	$months = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
	$w = ['date' => '', 'time' => '', 'rest' => []];
	foreach ($menu['info'] ?? [] as $t) {
		$used = false;
		if ($w['date'] === '' && preg_match('/\b(\d{1,2})\.(\d{1,2})\.(\d{4}|\d{2})\b/', $t, $m) && isset($months[$m[2] - 1])) {
			$w['date'] = (int) $m[1] . ' ' . $months[$m[2] - 1] . ' ' . (strlen($m[3]) === 2 ? '20' : '') . $m[3];
			$t = str_replace($m[0], '', $t); $used = true;
		} elseif ($w['date'] === '' && preg_match('/\b\d{1,2}\s+(?:' . implode('|', $months) . ')(?:\s+\d{4})?/iu', $t, $m)) {
			$w['date'] = $m[0]; $t = str_replace($m[0], '', $t); $used = true;
		}
		$sep = preg_match('/начал|время/iu', $t) ? '[:.]' : ':';
		if ($w['time'] === '' && preg_match("/\\b\\d{1,2}$sep\\d{2}(?:\\s*[-–—]\\s*\\d{1,2}$sep\\d{2})?\\b/u", $t, $m)) { $w['time'] = str_replace('.', ':', $m[0]); $used = true; }
		if (!$used) $w['rest'][] = $t;
	}
	return $w;
}

/** Фото к разделу по его названию (кадры с приёмов, tools/make-covers.py); порядок важен: «горячие напитки» — это бар. */
const MENU_PHOTOS = [
	'bar' => '/\bбар\b|напит|кофе|вино|коктейл/iu', 'dessert' => '/десерт|сладк|торт|пирожн/iu', 'bake' => '/выпеч|пирож|слойк|хлеб/iu',
	'hot' => '/горяч|мангал|шашл|гриль|основн/iu', 'cold' => '/закуск|канапе|салат|фуршет/iu',
];

/** Разделы без блюд, за которыми идёт следующий раздел, — общие заголовки («Банкетное меню» над «Салаты»). */
function menu_html(array $menu): string {
	$sections = [];
	foreach ($menu['sections'] as $s) { // «Соус: барбекю» — не отдельный раздел, а строка под блюдами, к которым он подан
		$last = array_key_last($sections);
		if ($last !== null && $sections[$last]['items'] && preg_match('/^соус/iu', $s['name']) && $s['price'] === '' && !array_filter($s['items'], fn($i) => $i['price'] . $i['weight'] . $i['desc'] !== '' || !empty($i['subs'])))
			$sections[$last]['items'][] = ['name' => $s['name'], 'desc' => '', 'weight' => '', 'price' => '', 'subs' => array_column($s['items'], 'name'), 'extra' => true];
		else $sections[] = $s;
	}
	$nav = $body = ''; $photos = MENU_PHOTOS;
	foreach ($sections as $n => $s) {
		$price = $s['price'] !== '' ? '<p class="mn-set">' . menu_e($s['price']) . '</p>' : '';
		$notes = implode('', array_map(fn($t) => '<p>' . menu_e($t) . '</p>', $s['notes']));
		if ($s['name'] !== '' && $s['items']) $nav .= "<a href=\"#m$n\">" . menu_e($s['name']) . '</a>';
		if (!$s['items']) { $body .= "<div class=\"mn-group\" id=\"m$n\"><h2 class=\"ttl\">" . menu_e($s['name']) . "</h2>$price$notes</div>"; continue; }
		$li = '';
		foreach ($s['items'] as $i) {
			$li .= (empty($i['extra']) ? '<li>' : '<li class="mn-extra">') . '<div class="mn-row"><h3>' . menu_e($i['name']) . '</h3>' . ($i['price'] !== '' ? '<i></i><b>' . menu_e($i['price']) . '</b>' : '') . '</div>'
				. (!empty($i['subs']) ? '<ul><li>' . implode('</li><li>', array_map('menu_e', $i['subs'])) . '</li></ul>' : '')
				. ($i['desc'] !== '' ? '<p>' . menu_e($i['desc']) . '</p>' : '') . ($i['weight'] !== '' ? '<small>' . menu_e($i['weight']) . '</small>' : '') . '</li>';
		}
		$ph = '';
		foreach ($photos as $k => $re) if (preg_match($re, $s['name'])) { $ph = $k; unset($photos[$k]); break; } // одно фото — один раз на странице
		$body .= "<section class=\"mn-sec\" id=\"m$n\"" . ($ph ? ' data-ph' : '') . (count($s['items']) > 4 ? ' data-long' : '') . '><div class="mn-head">' . ($s['name'] !== '' ? '<h2>' . menu_e($s['name']) . '</h2>' : '') . "$price$notes</div>"
			. ($ph ? "<img src=\"assets/img/mn-$ph.webp\" alt=\"\" loading=\"lazy\">" : '') . "<ul>$li</ul></section>";
	}
	return (substr_count($nav, '<a') > 1 ? "<nav class=\"mn-nav\" aria-label=\"Разделы меню\"><div>$nav</div></nav>" : '') . "<div class=\"mn" . (array_filter(array_merge(...array_column($sections, 'items')), fn($i) => $i['price'] !== '') ? '' : ' mn-free') . "\">$body</div>"
		. '<div class="mn-end"><p>С уважением и наилучшими пожеланиями</p><a href="index.html" aria-label="High Level Service — на главную"><img src="assets/img/logo.svg" alt="" width="76" height="92">High Level Service</a></div>';
}

/** Что показать на menu.php: черновик по секретной ссылке, опубликованное меню или заглушка, пока меню нет. */
function menu_page(): array {
	header('Cache-Control: no-cache');
	$key = $_GET['draft'] ?? null;
	if (is_string($key)) {
		$d = menu_load(true);
		if ($d && hash_equals($d['id'], $key)) { header('X-Robots-Tag: noindex'); return $d + ['draft' => true]; }
	}
	return menu_load() ?? ['title' => 'Меню скоро появится', 'info' => [], 'sections' => []]; // гость уже отсканировал QR: на сайт его не уводим
}
