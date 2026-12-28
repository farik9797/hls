<?php
/**
 * Заявки с сайта → SQLite → группа менеджеров в Telegram (@hls_catering_bot).
 * Меню на сайт: файл .docx в той же группе → черновик → «Опубликовать» (разбор в menu.inc.php, страница menu.php).
 * Сюда же Telegram шлёт обновления (вебхук, узнаём по секретному заголовку).
 *
 * Секреты и заявки лежат на уровень ВЫШЕ public_html и в git не попадают:
 *   ../hls-config.php        <?php return ['token' => '…', 'secret' => '…', 'bind' => '…', 'bot' => 'hls_catering_bot'];
 *   ../hls-data/leads.sqlite создаётся сам
 * Группу подключают ссылкой https://t.me/<bot>?startgroup=<bind> — код одноразовый, для другой группы впишите новый bind.
 */
declare(strict_types=1);

const SITE_URL = 'https://hl-service.tw1.ru/'; // при запуске hl-service.uz поменять
const PHONE = '+998 93 392-33-31'; // номер в ответах бота клиентам

/** Готовые ответы клиенту: кнопка в группе => текст. {name} и {id} подставятся. Менять можно свободно, ключи — латиницей. */
const REPLIES = [
	'got' => ['Приняли заявку', 'Здравствуйте, {name}! Это High Level Service. Получили вашу заявку №{id}, готовим предложение. Если появятся пожелания, напишите нам.'],
	'ask' => ['Уточнить детали', 'Здравствуйте, {name}! Это High Level Service. Чтобы посчитать стоимость, подскажите дату и время, число гостей, адрес и формат: фуршет, банкет или кофе-брейк.'],
	'budget' => ['Спросить бюджет', '{name}, подскажите, на какой бюджет на одного гостя вы рассчитываете? Подберем формат под него.'],
	'call' => ['Когда позвонить', '{name}, хотим обсудить детали мероприятия по телефону. Когда вам удобно поговорить?'],
	'missed' => ['Не дозвонились', 'Здравствуйте, {name}! Это High Level Service. Звонили вам по заявке №{id}, но не дозвонились. Напишите, когда удобно поговорить, или позвоните: ' . PHONE . '.'],
	'busy' => ['Дата занята', '{name}, к сожалению, на вашу дату у нас уже есть заказ. Можно ли перенести мероприятие на другой день?'],
	'remind' => ['Напомнить о КП', '{name}, удалось посмотреть наше предложение? Если нужно изменить состав или число гостей, пересчитаем.'],
	'thanks' => ['Поблагодарить', '{name}, спасибо, что выбрали High Level Service! Будем рады, если напишете пару слов о том, как все прошло.'],
];

$conf = is_file(dirname(__DIR__) . '/hls-config.php') ? require dirname(__DIR__) . '/hls-config.php' : [];

function out(array $data, int $code = 200): never {
	http_response_code($code);
	header('Content-Type: application/json; charset=utf-8');
	header('Cache-Control: no-store');
	exit(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function db(): PDO {
	static $db;
	if ($db) return $db;
	$dir = dirname(__DIR__) . '/hls-data';
	if (!is_dir($dir)) mkdir($dir, 0700);
	$db = new PDO("sqlite:$dir/leads.sqlite", null, null, [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 5]);
	$db->exec('CREATE TABLE IF NOT EXISTS leads (id INTEGER PRIMARY KEY AUTOINCREMENT, ts INTEGER, ip TEXT, code TEXT, source TEXT, name TEXT, phone TEXT,
		via TEXT, comment TEXT, msg INTEGER, prompt INTEGER, manager TEXT, client TEXT, offer INTEGER, sent INTEGER DEFAULT 0);
		CREATE TABLE IF NOT EXISTS threads (msg INTEGER PRIMARY KEY, client TEXT);
		CREATE TABLE IF NOT EXISTS kv (k TEXT PRIMARY KEY, v TEXT)');
	return $db;
}
function q(string $sql, array $args = []): PDOStatement { $s = db()->prepare($sql); $s->execute($args); return $s; }
function kv(string $k, ?string $v = null): string {
	if ($v !== null) q('REPLACE INTO kv VALUES (?, ?)', [$k, $v]);
	return (string) q('SELECT v FROM kv WHERE k = ?', [$k])->fetchColumn();
}
function lead(string $field, int|string $value): ?array { return q("SELECT * FROM leads WHERE $field = ?", [$value])->fetch() ?: null; } // $field — только из кода

/** Вызов Telegram Bot API. Возвращает result или null. */
function tg(string $method, array $args): mixed {
	global $conf;
	if (empty($conf['token'])) return null;
	$c = curl_init(($conf['api'] ?? 'https://api.telegram.org') . "/bot{$conf['token']}/$method"); // api — только для тестов
	curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_POSTFIELDS => json_encode($args),
		CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
	$d = json_decode((string) curl_exec($c), true);
	if (!empty($d['ok'])) return $d['result'];
	error_log("HLS TG $method: " . ($d['description'] ?? curl_error($c)));
	if (isset($d['parameters']['migrate_to_chat_id'])) set_chat((string) $d['parameters']['migrate_to_chat_id']);
	return null;
}
function group(string $text, array $more = []): mixed {
	return tg('sendMessage', ['chat_id' => kv('chat'), 'parse_mode' => 'HTML', 'text' => $text] + $more);
}
function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

/** Новая группа (или группа стала супергруппой): номера старых сообщений в ней ничего не значат, иначе ответ уйдёт чужому клиенту. */
function set_chat(string $chat): void {
	kv('chat', $chat);
	q('UPDATE leads SET msg = -id, prompt = NULL WHERE msg IS NOT NULL');
	q('DELETE FROM threads');
}

/** Текст заявки для группы: данные клиента + кто взял в работу. */
function lead_text(array $l): string {
	$t = "<b>Заявка №{$l['id']}</b> · " . ($l['source'] === 'chat' ? 'чат на сайте' : 'форма на сайте')
		. "\nИмя: " . e($l['name']) . "\nТелефон: " . e($l['phone']) . "\n";
	if ($l['via']) $t .= 'Связаться: ' . e($l['via']) . "\n";
	if ($l['comment']) $t .= "\n" . e($l['comment']) . "\n";
	if ($l['manager']) $t .= "\n<b>В работе:</b> " . e($l['manager']);
	if ($l['client']) $t .= "\nКлиент подключен к боту";
	return $t;
}
function lead_button(array $l): array { return ['reply_markup' => ['inline_keyboard' => [[['text' => 'Подтвердить', 'callback_data' => "ok:{$l['id']}"]]]]]; }

/** Сообщение менеджеру под взятой заявкой: список готовых ответов. */
function menu(array $l): array {
	$client = $l['client'] ? 'Клиент подключен к боту, ответ уйдет ему сразу.'
		: 'Клиент пока не подключен к боту: ответ уйдет, когда он нажмет «Старт». Быстрее открыть готовый текст в WhatsApp или Telegram: кнопки появятся под ним. Телефон: ' . e($l['phone']) . '.';
	$b = [];
	foreach (REPLIES as $k => [$title]) $b[] = ['text' => $title, 'callback_data' => "show:{$l['id']}:$k"];
	return ['text' => "Заявка №{$l['id']}: выберите готовый ответ или пришлите свой <b>ответом на это сообщение</b>, текстом или файлом (PDF). $client",
		'reply_markup' => ['inline_keyboard' => array_chunk($b, 2)]];
}
function reply_text(array $l, string $k): string { return strtr(REPLIES[$k][1], ['{name}' => $l['name'], '{id}' => $l['id']]); }

/** Готовый ответ перед отправкой. */
function preview(array $l, string $k): array {
	$text = reply_text($l, $k);
	$rows = [[['text' => $l['client'] ? 'Отправить клиенту' : 'Отправить, когда нажмет «Старт»', 'callback_data' => "send:{$l['id']}:$k"]]];
	if (!$l['client']) {
		$tel = preg_replace('/\D/', '', $l['phone']);
		if (strlen($tel) === 9) $tel = "998$tel"; // номер без кода страны
		$t = rawurlencode($text);
		$rows[] = [['text' => 'WhatsApp', 'url' => "https://wa.me/$tel?text=$t"], ['text' => 'Telegram', 'url' => "https://t.me/+$tel?text=$t"]];
	}
	$rows[] = [['text' => 'Другие ответы', 'callback_data' => "menu:{$l['id']}"]];
	return ['text' => "Заявка №{$l['id']}, текст для клиента:\n\n" . e($text), 'reply_markup' => ['inline_keyboard' => $rows]];
}

/** Отправить в группу всё, что ещё не ушло. shortcut: повтор — только при следующей заявке или событии бота; нужен строже — cron. */
function flush_leads(): void {
	if (!kv('chat')) return;
	foreach (q('SELECT * FROM leads WHERE msg IS NULL ORDER BY id LIMIT 20')->fetchAll() as $l) {
		if (!$m = group(lead_text($l), lead_button($l))) return;
		q('UPDATE leads SET msg = ? WHERE id = ?', [$m['message_id'], $l['id']]);
	}
}

/* ---------- Заявка с сайта ---------- */

function on_lead(): never {
	global $conf;
	$f = function (string $k, int $max): string {
		$v = is_string($_POST[$k] ?? null) ? mb_scrub($_POST[$k], 'UTF-8') : '';
		return mb_substr(trim(preg_replace('/[^\P{C}\n]/u', '', $v)), 0, $max);
	};
	if ($f('website', 100) !== '') out(['ok' => true, 'id' => 0]); // ловушка для ботов: поле скрыто от людей
	[$name, $phone, $comment, $via, $topic] = [$f('name', 100), $f('phone', 30), $f('comment', 1500), $f('via', 20), $f('topic', 60)];
	if (mb_strlen($name) < 2 || strlen(preg_replace('/\D/', '', $phone)) < 9) out(['ok' => false, 'error' => 'Укажите имя и телефон.'], 400);
	if (!in_array($via, ['', 'Telegram', 'WhatsApp', 'Звонок'], true)) $via = '';
	if ($topic !== '') $comment = trim("Тема: $topic\n$comment");

	$ip = hash('sha256', ($conf['secret'] ?? '') . ($_SERVER['REMOTE_ADDR'] ?? ''));
	if (q('SELECT COUNT(*) FROM leads WHERE ip = ? AND ts > ?', [$ip, time() - 600])->fetchColumn() >= 5)
		out(['ok' => false, 'error' => 'Слишком много заявок подряд. Позвоните нам: ' . PHONE], 429);

	$code = bin2hex(random_bytes(12)); // для ссылки t.me/бот?start=код
	q('INSERT INTO leads (ts, ip, code, source, name, phone, via, comment) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
		[time(), $ip, $code, $f('source', 10) === 'chat' ? 'chat' : 'form', $name, $phone, $via, $comment]);
	$id = (int) db()->lastInsertId();
	flush_leads();
	$res = ['ok' => true, 'id' => $id];
	if (!lead('id', $id)['msg']) $res['queued'] = true; // сохранена, но менеджеры её ещё не видят — сайт скажет об этом честно
	if (!empty($conf['token'])) $res['tg'] = "https://t.me/{$conf['bot']}?start=$code";
	out($res);
}

/* ---------- Вебхук Telegram ---------- */

function who(array $from): string {
	return trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? '')) ?: '@' . ($from['username'] ?? '?');
}

/** Кнопки в группе: «Подтвердить» под заявкой и готовые ответы. */
function on_button(array $q): void {
	$answer = fn(string $text) => tg('answerCallbackQuery', ['callback_query_id' => $q['id'], 'text' => $text]);
	$msg = $q['message'] ?? [];
	if ((string) ($msg['chat']['id'] ?? '') === kv('chat') && preg_match('/^site(pub|no):(\w+)$/', $q['data'] ?? '', $m)) { on_menu_button($m[1] === 'pub', $m[2], $msg['message_id'], $q['from'], $answer); return; }
	if ((string) ($msg['chat']['id'] ?? '') !== kv('chat') || !preg_match('/^(ok|menu|show|send):(\d+)(?::(\w+))?$/', $q['data'] ?? '', $m)) { $answer(''); return; }
	$id = (int) $m[2];
	if ($m[1] !== 'ok') { on_reply_button($m[1], $id, $m[3] ?? '', $msg['message_id'], $q['from'], $answer); return; }
	// Условие в самом UPDATE: если двое нажали одновременно, заявку получает один.
	if (!q('UPDATE leads SET manager = ? WHERE id = ? AND manager IS NULL', [who($q['from']), $id])->rowCount()) {
		$l = lead('id', $id);
		$answer($l ? "Заявку уже взял {$l['manager']}" : 'Заявка не найдена');
		return;
	}
	$l = lead('id', $id);
	tg('editMessageText', ['chat_id' => kv('chat'), 'message_id' => $msg['message_id'], 'parse_mode' => 'HTML', 'text' => lead_text($l)]);
	$menu = menu($l);
	$p = group($menu['text'], ['reply_to_message_id' => $msg['message_id'], 'reply_markup' => $menu['reply_markup']]);
	if ($p) q('UPDATE leads SET prompt = ? WHERE id = ?', [$p['message_id'], $id]);
	$answer("Заявка №$id ваша");
}

function on_reply_button(string $do, int $id, string $k, int $msg, array $from, callable $answer): void {
	$l = lead('id', $id);
	if (!$l || ($do !== 'menu' && !isset(REPLIES[$k]))) { $answer('Этого ответа больше нет'); return; }
	$edit = fn(array $view) => tg('editMessageText', ['chat_id' => kv('chat'), 'message_id' => $msg, 'parse_mode' => 'HTML'] + $view);
	if ($do === 'show') { kv("draft_$id", $k); $edit(preview($l, $k)); $answer(''); return; }
	if ($do === 'send') {
		// Черновик удаляется при первом нажатии: двойное нажатие не отправит клиенту два сообщения.
		if (!q('DELETE FROM kv WHERE k = ? AND v = ?', ["draft_$id", $k])->rowCount()) { $answer('Уже отправлено или выбран другой ответ'); return; }
		$answer('');
		if ($m = group(e(reply_text($l, $k)))) take_offer($l, $m['message_id'], $from);
		else { kv("draft_$id", $k); return; } // не ушло — можно нажать ещё раз
	} else $answer('');
	$edit(menu($l));
}

/** Ответ менеджера (сообщение $msg в группе): клиенту сразу или как только он нажмёт «Старт». */
function take_offer(array $l, int $msg, array $from): void {
	q('UPDATE leads SET offer = ?, sent = 0, manager = COALESCE(manager, ?) WHERE id = ?', [$msg, who($from), $l['id']]);
	if (!send_offer($l['id'])) group($l['client'] ? 'Не удалось отправить: клиент мог заблокировать бота. Телефон клиента: ' . e($l['phone'])
		: 'Ответ сохранен. Клиент еще не подключен к боту: отправлю, как только он нажмет «Старт». Телефон клиента: ' . e($l['phone']), ['reply_to_message_id' => $msg]);
}

/** Отправить клиенту предложение (копию сообщения менеджера из группы). */
function send_offer(int $id): bool {
	$l = lead('id', $id);
	if (!$l['client'] || !$l['offer'] || $l['sent']) return false;
	if (!tg('copyMessage', ['chat_id' => $l['client'], 'from_chat_id' => kv('chat'), 'message_id' => $l['offer']])) return false;
	q('UPDATE leads SET sent = 1 WHERE id = ?', [$id]);
	group("Ответ по заявке №$id отправлен клиенту в Telegram.", ['reply_to_message_id' => $l['offer']]);
	return true;
}

/* ---------- Меню на сайт из файла Word ---------- */

const MENU_HELP = 'Пришлите меню файлом Word (.docx) <b>ответом на это сообщение</b>. Я соберу страницу и покажу черновик, на сайте он появится после кнопки «Опубликовать».'
	. "\n\nОбразец файла: " . SITE_URL . 'assets/menu-obrazec.docx';

/** Файл → черновик меню и сообщение со ссылкой на него. */
function on_menu_file(array $m): void {
	global $conf;
	require_once __DIR__ . '/menu.inc.php';
	$say = fn(string $t, array $more = []) => group($t, ['reply_to_message_id' => $m['message_id']] + $more);
	$tmp = tempnam(sys_get_temp_dir(), 'hls');
	try {
		$d = $m['document'];
		if (!preg_match('/\.docx$/i', $d['file_name'] ?? '')) throw new RuntimeException('Нужен файл .docx. Откройте меню в Word и сохраните как «Документ Word (.docx)».');
		if (($d['file_size'] ?? 0) > 20_000_000) throw new RuntimeException('Файл больше 20 МБ, Telegram не отдает такие боту. Уберите из него картинки.');
		$f = tg('getFile', ['file_id' => $d['file_id']]);
		if (empty($f['file_path'])) throw new RuntimeException('Не удалось скачать файл из Telegram. Пришлите его еще раз.');
		$c = curl_init(($conf['api'] ?? 'https://api.telegram.org') . "/file/bot{$conf['token']}/{$f['file_path']}");
		curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25]);
		$body = curl_exec($c);
		if (!is_string($body) || curl_getinfo($c, CURLINFO_RESPONSE_CODE) !== 200) throw new RuntimeException('Не удалось скачать файл из Telegram. Пришлите его еще раз.');
		file_put_contents($tmp, $body);
		$menu = menu_parse($tmp) + ['id' => bin2hex(random_bytes(8))];
		menu_save($menu);
	} catch (Throwable $x) {
		if (!$x instanceof RuntimeException) error_log('HLS menu: ' . $x->getMessage());
		$say($x instanceof RuntimeException ? e($x->getMessage()) : 'Не удалось разобрать файл. Проверьте его в Word и пришлите еще раз.');
		return;
	}
	finally { @unlink($tmp); }

	$items = array_merge(...array_column($menu['sections'], 'items'));
	$noPrice = count(array_filter($items, fn($i) => $i['price'] === ''));
	if ($noPrice === count($items)) $noPrice = 0; // меню приёма: цен нет совсем, так и задумано
	$count = fn(array $items) => array_sum(array_map(fn($i) => max(1, count($i['subs'] ?? [])), $items));
	$t = '<b>Черновик: ' . e($menu['title']) . "</b>\n" . (($hid = menu_when($menu)['rest']) ? 'На странице не показываем: ' . e(implode(', ', $hid)) . "\n" : '') . 'Блюд и напитков: ' . $count($items) . ($noPrice ? ", без цены: $noPrice" : '') . "\n";
	foreach ($menu['sections'] as $s) $t .= "\n" . e($s['name'] ?: 'Без раздела') . ($s['items'] ? ': ' . $count($s['items']) : '');
	$say(mb_strimwidth($t, 0, 3500, '…') . "\n\nОткройте черновик и сверьте с файлом. Если все верно, опубликуйте.", ['reply_markup' => ['inline_keyboard' => [
		[['text' => 'Посмотреть черновик', 'url' => SITE_URL . "menu.php?draft={$menu['id']}"]],
		[['text' => 'Опубликовать', 'callback_data' => "sitepub:{$menu['id']}"], ['text' => 'Отменить', 'callback_data' => "siteno:{$menu['id']}"]]]]]);
}

function on_menu_button(bool $publish, string $id, int $msg, array $from, callable $answer): void {
	require_once __DIR__ . '/menu.inc.php';
	$d = menu_load(true);
	if (!$d || $d['id'] !== $id) { $answer('Этот черновик уже не действует. Пришлите файл еще раз.'); return; }
	if (!($publish ? rename(menu_file(true), menu_file()) : unlink(menu_file(true)))) { $answer('Не получилось, попробуйте еще раз.'); return; }
	$answer($publish ? 'Меню на сайте' : 'Черновик удален');
	tg('editMessageText', ['chat_id' => kv('chat'), 'message_id' => $msg, 'parse_mode' => 'HTML', 'text' => $publish
		? 'Меню «' . e($d['title']) . '» опубликовано: ' . SITE_URL . "menu.php\nОпубликовал(а): " . e(who($from)) : 'Черновик меню удален. На сайте ничего не изменилось.']);
}

function on_group(array $m, string $chat): void {
	global $conf;
	if (isset($m['migrate_to_chat_id'])) { if ($chat === kv('chat')) set_chat((string) $m['migrate_to_chat_id']); return; }

	// Подключение группы по одноразовой ссылке ?startgroup=<bind>.
	if (preg_match('/^\/start(?:@\w+)?\s+([\w-]+)$/', $m['text'] ?? '', $mm) && !empty($conf['bind']) && hash_equals($conf['bind'], $mm[1])) {
		$used = hash('sha256', $conf['bind']);
		if (kv('bind_used') === $used) { if ($chat !== kv('chat')) tg('sendMessage', ['chat_id' => $chat, 'text' => 'Эта ссылка уже использована.']); return; }
		set_chat($chat); kv('bind_used', $used);
		group('Группа подключена. Сюда будут приходить заявки с сайта: нажмите «Подтвердить», чтобы взять заявку, и ответьте на сообщение бота предложением.');
		return;
	}
	if ($chat !== kv('chat')) return;
	$to = $m['reply_to_message']['message_id'] ?? 0;
	if (preg_match('/^\/menu(@\w+)?$/', trim($m['text'] ?? ''))) {
		if ($p = group(MENU_HELP)) kv('menu_prompt', (string) $p['message_id']);
		return;
	}
	// Меню: файл ответом на подсказку бота или файл без ответа, где в имени или подписи есть «меню». Файл ответом на заявку уходит клиенту.
	if (isset($m['document']) && ($to ? (string) $to === kv('menu_prompt')
		: preg_match('/меню|menu/iu', ($m['document']['file_name'] ?? '') . ' ' . ($m['caption'] ?? '')))) { on_menu_file($m); return; }
	if (!$to) return;

	$reply = ['reply_to_message_id' => $m['message_id']];
	if ($l = lead('prompt', $to) ?? lead('msg', $to)) {
		take_offer($l, $m['message_id'], $m['from']);
	} elseif ($client = q('SELECT client FROM threads WHERE msg = ?', [$to])->fetchColumn()) {
		$ok = tg('copyMessage', ['chat_id' => $client, 'from_chat_id' => $chat, 'message_id' => $m['message_id']]);
		group($ok ? 'Ответ отправлен клиенту.' : 'Не удалось отправить: клиент мог заблокировать бота.', $reply);
	}
}

function on_private(array $m, string $chat): void {
	$say = fn(string $text) => tg('sendMessage', ['chat_id' => $chat, 'text' => $text]);

	// Клиент пришёл по ссылке с сайта: /start <код заявки>.
	if (preg_match('/^\/start(?:\s+(\w+))?/', $m['text'] ?? '', $mm)) {
		$l = !empty($mm[1]) ? lead('code', $mm[1]) : null;
		if (!$l) { $say('Здравствуйте! Это High Level Service. Напишите, какое мероприятие планируете, менеджер ответит здесь. Телефон: ' . PHONE); return; }
		q('UPDATE leads SET client = ? WHERE id = ?', [$chat, $l['id']]);
		$say("Здравствуйте! Заявка №{$l['id']} у нас. Менеджер подготовит предложение и пришлет его сюда.");
		$l = lead('id', $l['id']);
		// без reply_markup Telegram убирает кнопку — оставляем её, пока заявку никто не взял
		if ($l['msg'] > 0) tg('editMessageText', ['chat_id' => kv('chat'), 'message_id' => $l['msg'], 'parse_mode' => 'HTML', 'text' => lead_text($l)] + ($l['manager'] ? [] : lead_button($l)));
		send_offer($l['id']); // если менеджер уже ответил, предложение уходит сразу
		return;
	}

	// Любое другое сообщение клиента: в группу, менеджер отвечает реплаем. Автоответ — не чаще раза в сутки.
	$fwd = kv('chat') ? tg('forwardMessage', ['chat_id' => kv('chat'), 'from_chat_id' => $chat, 'message_id' => $m['message_id']]) : null;
	if (!$fwd) { $say('Сейчас не получилось передать сообщение менеджеру. Позвоните, пожалуйста: ' . PHONE); return; }
	q('REPLACE INTO threads VALUES (?, ?)', [$fwd['message_id'], $chat]);
	if ((int) kv("auto_$chat") < time() - 86400) {
		kv("auto_$chat", (string) time());
		$say('Спасибо! Передали менеджеру, ответим здесь. Срочно: ' . PHONE);
	}
}

/* ---------- Вход ---------- */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok' => false], 405);
$sign = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? null;
if ($sign === null) {
	try { on_lead(); } catch (PDOException $x) { error_log('HLS lead: ' . $x->getMessage()); out(['ok' => false, 'error' => 'Не удалось сохранить заявку. Позвоните нам: ' . PHONE], 500); }
}
if (empty($conf['secret']) || !hash_equals($conf['secret'], $sign)) out(['ok' => false], 403);
try {
	$u = json_decode(file_get_contents('php://input'), true) ?: [];
	if (isset($u['callback_query'])) on_button($u['callback_query']);
	elseif (isset($u['message'])) {
		$chat = (string) $u['message']['chat']['id'];
		$u['message']['chat']['type'] === 'private' ? on_private($u['message'], $chat) : on_group($u['message'], $chat);
	}
	flush_leads();
} catch (Throwable $x) { error_log('HLS webhook: ' . $x->getMessage()); }
out(['ok' => true]); // всегда 200, иначе Telegram будет слать то же обновление снова
