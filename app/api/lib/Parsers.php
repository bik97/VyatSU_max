<?php

class Parsers
{

    private static function xp($html)
    {
        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        return new DOMXPath($doc);
    }

    private static function c($c)
    {
        return "contains(concat(' ', normalize-space(@class), ' '), ' $c ')";
    }

    private static function t($node)
    {
        if (!$node) {
            return '';
        }
        $s = $node instanceof DOMNode ? $node->textContent : (string)$node;
        $s = str_replace("\xC2\xA0", ' ', $s);
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    private static function one(DOMXPath $x, $q, $ctx = null)
    {
        $r = $ctx ? $x->query($q, $ctx) : $x->query($q);
        return ($r && $r->length) ? $r->item(0) : null;
    }

    private static function isoDate($s)
    {
        return preg_match('/(\d{2})\.(\d{2})\.(\d{4})/', $s, $m) ? "$m[3]-$m[2]-$m[1]" : null;
    }

    private static function num($s)
    {
        $s = str_replace([' ', "\xC2\xA0", ','], ['', '', '.'], $s);
        return is_numeric($s) ? (float)$s : null;
    }

    private static function tabLabel($s)
    {
        $s = self::t($s);
        if (preg_match('/^(\d+)\s*-?й\s+семестр/u', $s, $m)) {
            return $m[1] . ' семестр';
        }
        $low = mb_strtolower($s, 'UTF-8');
        if (mb_strpos($low, 'курсов') !== false) {
            return 'Курсовые';
        }
        if (mb_strpos($low, 'практик') !== false) {
            return 'Практика';
        }
        return mb_strtoupper(mb_substr($low, 0, 1)) . mb_substr($low, 1);
    }

    private static function tabs(DOMXPath $x, $ctx = null)
    {
        $tabs = [];
        foreach ($x->query('.//*[' . self::c('tabs__control') . ']', $ctx) as $ctl) {
            $id = $ctl->getAttribute('data-tab');
            $view = self::one($x, './/*[' . self::c('tabs__view') . "][@data-tab='$id']", $ctx);
            if ($view) {
                $tabs[] = ['id' => $id, 'label' => self::tabLabel($ctl->textContent), 'view' => $view];
            }
        }
        return $tabs;
    }

    public static function profile($html)
    {
        $x = self::xp($html);
        $map = [
            'ФИО' => 'fio',
            'Номер студенческого билета' => 'studentCard',
            'Номер читательского билета' => 'libraryCard',
            'Номер телефона' => 'phone',
            'Личная электронная почта' => 'personalEmail',
            'Электронная почта' => 'email',
            'Тип обучения' => 'funding',
            'Номер договора' => 'contract',
            'Дата зачисления' => 'enrolled',
            'Форма обучения' => 'form',
            'Название формы обучения' => 'formName',
            'Текущий курс обучения' => 'course',
            'Уровень подготовки' => 'level',
            'Наименование группы' => 'groupFull',
            'Код направления' => 'dirCode',
            'Наименование направления' => 'dirName',
            'Наименование профиля' => 'profile',
            'Наименование факультета' => 'faculty',
            'Компания' => 'company',
            'Департамент' => 'department',
            'Должность' => 'position',
        ];
        $p = [];
        foreach ($x->query('//*[' . self::c('content-block__text') . ']') as $b) {
            $hint = self::one($x, './/*[' . self::c('input-block__hint') . ']', $b);
            $val = self::one($x, './/h2|.//h3', $b);
            if (!$hint || !$val) {
                continue;
            }
            $k = self::t($hint);
            if (isset($map[$k]) && !isset($p[$map[$k]])) {
                $p[$map[$k]] = self::t($val);
            }
        }
        if (!empty($p['groupFull'])) {
            $p['group'] = $p['groupFull'];
        }
        $img = self::one($x, "//img[@id='blah']");
        $p['hasPhoto'] = $img && strpos($img->getAttribute('src'), 'download_files') !== false;
        if ($p['hasPhoto']) {
            $p['photoPath'] = $img->getAttribute('src');
        }
        foreach (['phone', 'personalEmail'] as $k) {
            if (isset($p[$k]) && mb_stripos($p[$k], 'отсутств') !== false) {
                unset($p[$k]);
            }
        }
        $p['role'] = (empty($p['studentCard']) && (!empty($p['position']) || !empty($p['department']))) ? 'staff' : 'student';
        $qr = self::one($x, "//img[@alt='qr-code'][starts-with(@src, 'data:image/png;base64,')]");
        if ($qr) {
            $p['vcardPng'] = substr($qr->getAttribute('src'), strlen('data:image/png;base64,'));
        }
        return $p;
    }

    public static function schedule($html)
    {
        $x = self::xp($html);
        $days = [];
        foreach ($x->query('//*[' . self::c('day-container') . ']') as $day) {
            $head = self::t(self::one($x, './/b', $day));
            $date = self::isoDate($head);
            if (!$date) {
                continue;
            }
            $items = [];
            foreach ($x->query('.//*[' . self::c('day-pair') . ']', $day) as $pair) {
                $title = self::t(self::one($x, './div[1]', $pair));
                $num = null; $start = ''; $end = '';
                if (preg_match('/Пара:\s*(\d+)\s+(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})/u', $title, $m)) {
                    $num = (int)$m[1];
                    $start = str_pad($m[2], 5, '0', STR_PAD_LEFT);
                    $end = str_pad($m[3], 5, '0', STR_PAD_LEFT);
                }
                $merged = [];
                foreach ($x->query('.//*[' . self::c('pair_desc') . ']', $pair) as $d) {
                    $it = self::pairDesc($x, $d) + ['num' => $num, 'start' => $start, 'end' => $end];
                    $key = mb_strtolower($it['subject'] . '|' . $it['kind'] . '|' . $it['room'] . '|' . implode(',', $it['teachers']), 'UTF-8');
                    if (isset($merged[$key])) {
                        foreach ($it['groups'] as $g) {
                            if (!in_array($g, $merged[$key]['groups'], true)) {
                                $merged[$key]['groups'][] = $g;
                            }
                        }
                    } else {
                        $merged[$key] = $it;
                    }
                }
                foreach ($merged as $it) {
                    sort($it['groups']);
                    $items[] = $it;
                }
            }
            $days[] = ['date' => $date, 'items' => $items];
        }
        return $days;
    }

    private static function pairDesc(DOMXPath $x, DOMNode $d)
    {
        $teachers = [];
        foreach ($x->query('.//*[' . self::c('prepod') . ']', $d) as $s) {
            $teachers[] = self::t($s);
        }
        $groups = [];
        $sib = $d->nextSibling;
        while ($sib && $sib->nodeType !== XML_ELEMENT_NODE) {
            $sib = $sib->nextSibling;
        }
        if ($sib && strpos(' ' . $sib->getAttribute('class') . ' ', ' get_students ') !== false) {
            $g = self::t(self::one($x, './/dt//span', $sib));
            if ($g !== '') {
                $groups[] = $g;
            }
        }
        $url = '';
        $a = self::one($x, ".//a[starts-with(@href, 'http')]", $d);
        if ($a) {
            $url = $a->getAttribute('href');
        }

        $bNode = self::one($x, './/b', $d);
        if ($bNode) {
            $b = self::t($bNode);
            $rest = self::t($d);
            $rest = str_replace($b, '', $rest);
            foreach ($teachers as $tch) {
                $rest = str_replace($tch, '', $rest);
            }
            $room = trim(preg_replace('/^[\s,]+|[\s,]+$/u', '', preg_replace('/(\s*,\s*)+/u', ', ', $rest)));
            $head = $b;
        } else {
            $all = array_map('trim', explode(',', self::t($d)));
            $room = count($all) > 2 ? array_pop($all) : '';
            $head = implode(', ', $all);
        }
        if ($url !== '') {
            $room = 'Онлайн';
        }

        $elective = mb_stripos($head, 'по выбору') !== false;
        $parts = array_values(array_filter(array_map('trim', explode(',', $head)), function ($s) {
            return $s !== '' && !preg_match('/^\(.*\)$/u', $s);
        }));
        $kind = count($parts) > 1 ? array_pop($parts) : '';
        return [
            'subject' => implode(', ', $parts),
            'kind' => $kind,
            'elective' => $elective,
            'teachers' => $teachers,
            'room' => $room,
            'url' => $url,
            'groups' => $groups,
        ];
    }

    public static function instructions($html)
    {
        $x = self::xp($html);
        $out = [];
        foreach ($x->query('//*[' . self::c('bx-newslist-container') . ']') as $n) {
            $title = self::t(self::one($x, './/*[' . self::c('bx-newslist-title') . ']', $n));
            if ($title === '') {
                continue;
            }
            $a = self::one($x, './/*[' . self::c('bx-newslist-other') . "]//a[contains(@href, '/upload/')]", $n);
            $desc = self::t(self::one($x, './/*[' . self::c('bx-newslist-content') . ']', $n));
            $link = self::one($x, './/*[' . self::c('bx-newslist-content') . "]//a[starts-with(@href, 'http')]", $n);
            $out[] = [
                'title' => $title,
                'description' => mb_substr($desc, 0, 200),
                'file' => $a ? self::localPath($a->getAttribute('href')) : null,
                'url' => $link ? $link->getAttribute('href') : '',
            ];
        }
        return $out;
    }

    private static function hoursZet($s)
    {
        if (preg_match('/(\d+)\s*из\s*\d+\s*\/\s*(\d+(?:[.,]\d+)?)/u', $s, $m)) {
            return [(int)$m[1], (float)str_replace(',', '.', $m[2])];
        }
        return [null, null];
    }

    public static function grades($html)
    {
        $x = self::xp($html);
        $book = '';
        $h = self::one($x, "//h2[contains(., 'ЗАЧЕТНАЯ КНИЖКА')]/u");
        if ($h) {
            $book = self::t($h);
        }
        $terms = [];
        foreach (self::tabs($x) as $tab) {
            $rows = [];
            foreach ($x->query('.//tbody/tr', $tab['view']) as $tr) {
                $td = $x->query('./td', $tr);
                if ($td->length < 7) {
                    continue;
                }
                list($hours, $zet) = self::hoursZet(self::t($td->item(2)));
                $confirm = 0;
                $sel = self::one($x, './/select//option[@selected]', $tr);
                if ($sel) {
                    $confirm = (int)$sel->getAttribute('value');
                }
                $rows[] = [
                    'subject' => self::t($td->item(1)),
                    'hours' => $hours,
                    'zet' => $zet,
                    'type' => self::t($td->item(3)),
                    'mark' => self::t($td->item(4)),
                    'date' => self::t($td->item(5)),
                    'teacher' => self::t($td->item(6)),
                    'confirm' => $confirm,
                    'canConfirm' => (bool)$x->query('.//select', $tr)->length,
                ];
            }
            $terms[] = ['id' => $tab['id'], 'label' => $tab['label'], 'rows' => $rows];
        }
        return ['book' => $book, 'terms' => $terms];
    }

    public static function current($html)
    {
        $x = self::xp($html);
        $terms = [];
        foreach (self::tabs($x) as $tab) {
            $blocks = [];
            $dts = $x->query('.//dt', $tab['view']);
            foreach ($dts as $dt) {
                $dd = self::one($x, 'following-sibling::dd[1]', $dt);
                $rows = [];
                if ($dd) {
                    foreach ($x->query('.//tbody/tr', $dd) as $tr) {
                        $td = $x->query('./td', $tr);
                        if ($td->length < 6) {
                            continue;
                        }
                        $rows[] = [
                            'subject' => self::t($td->item(1)),
                            'form' => self::t($td->item(3)),
                            'result' => self::t($td->item(4)),
                            'teacher' => self::t($td->item(5)),
                        ];
                    }
                }
                $blocks[] = ['title' => self::t($dt), 'rows' => $rows];
            }
            $terms[] = ['id' => $tab['id'], 'label' => $tab['label'], 'blocks' => $blocks];
        }
        return $terms;
    }

    public static function pay($html)
    {
        $x = self::xp($html);
        $out = [];
        foreach ($x->query("//dt[contains(., 'Графики платежей')]") as $dt) {
            $title = self::t($dt);
            $c = ['number' => '', 'date' => '', 'state' => '', 'debt' => null, 'schedule' => [], 'payments' => []];
            if (preg_match('/№\s*(\S+)\s+от\s+(\d{2}\.\d{2}\.\d{4})\s*(.*)$/u', $title, $m)) {
                $c['number'] = $m[1];
                $c['date'] = $m[2];
                $c['state'] = trim($m[3]);
            }
            if ($c['state'] !== '' && preg_match('/([\d\s]+(?:[.,]\d+)?)\s*(?:руб|₽)?/u', $c['state'], $m2)
                && mb_stripos($c['state'], 'отсутств') === false) {
                $c['debt'] = self::num($m2[1]);
            }
            $dd = self::one($x, 'following-sibling::dd[1]', $dt);
            if ($dd) {
                foreach (self::tabs($x, $dd) as $tab) {
                    foreach ($x->query('.//*[' . self::c('table__body') . ']/*[' . self::c('table__row') . ']', $tab['view']) as $row) {
                        $cells = [];
                        foreach ($x->query('./*[' . self::c('table__cell') . ']', $row) as $cell) {
                            $cells[] = self::t($cell);
                        }
                        if (count($cells) === 3) {
                            $c['schedule'][] = ['date' => $cells[1], 'sum' => self::num($cells[2])];
                        } elseif (count($cells) >= 4) {
                            $c['payments'][] = ['kind' => $cells[1], 'date' => $cells[2], 'sum' => self::num($cells[3])];
                        }
                    }
                }
            }
            $out[] = $c;
        }
        return $out;
    }

    public static function contracts($html)
    {
        $x = self::xp($html);
        $out = [];
        foreach ($x->query('//li[' . self::c('cards__item') . ']') as $li) {
            $status = self::t(self::one($x, './/*[' . self::c('status') . ']', $li));
            $text = self::one($x, './/*[' . self::c('card__text') . ']', $li);
            $sub = $text ? trim(str_replace($status, '', self::t($text))) : '';
            $a = self::one($x, ".//a[contains(@href, 'download_files')]", $li);
            $title = self::t(self::one($x, './/*[' . self::c('card__title') . ']', $li));
            $out[] = [
                'title' => $title,
                'sub' => $sub === $title ? '' : $sub,
                'status' => $status,
                'file' => $a ? self::localPath($a->getAttribute('href')) : null,
            ];
        }
        return $out;
    }

    public static function consents($html)
    {
        $x = self::xp($html);
        $out = [];
        foreach ($x->query('//*[' . self::c('consent') . ']') as $c) {
            $nameNode = self::one($x, './/*[' . self::c('consent_name') . ']', $c);
            if (!$nameNode) {
                continue;
            }
            $signedAt = '';
            foreach ($x->query('.//*[' . self::c('toggleable') . ']/div', $c) as $d) {
                $s = self::t($d);
                if (mb_stripos($s, 'Подписано') === 0 && preg_match('/(\d{2}\.\d{2}\.\d{4})/', $s, $m)) {
                    $signedAt = $m[1];
                }
            }
            $a = self::one($x, ".//a[contains(@href, 'download_files')]", $c);
            $out[] = [
                'title' => self::t($nameNode),
                'signed' => strpos(' ' . $c->getAttribute('class') . ' ', ' signed ') !== false,
                'signedAt' => $signedAt,
                'file' => $a ? self::localPath($a->getAttribute('href')) : null,
            ];
        }
        return $out;
    }

    public static function notifications($html)
    {
        $x = self::xp($html);
        $out = [];
        foreach ($x->query('//*[' . self::c('bx-newslist-container') . ']') as $n) {
            $a = self::one($x, './/*[' . self::c('bx-newslist-title') . ']//a', $n);
            if (!$a) {
                continue;
            }
            $isNew = false;
            foreach ($x->query('.//sup', $a) as $sup) {
                $isNew = true;
                $sup->parentNode->removeChild($sup);
            }
            $id = preg_match('/ELEMENT_ID=(\d+)/', $a->getAttribute('href'), $m) ? $m[1] : null;
            $out[] = [
                'id' => $id,
                'title' => self::t($a),
                'isNew' => $isNew,
                'date' => self::t(self::one($x, './/*[' . self::c('bx-newslist-date') . ']', $n)),
                'preview' => mb_substr(self::t(self::one($x, './/*[' . self::c('bx-newslist-content') . ']', $n)), 0, 200),
            ];
        }
        return $out;
    }

    public static function notification($html)
    {
        $x = self::xp($html);
        $root = self::one($x, '//*[' . self::c('bx-newsdetail') . ']');
        if (!$root) {
            return null;
        }
        $paras = [];
        foreach ($x->query('.//*[' . self::c('bx-newsdetail-content') . ']', $root) as $c) {
            if ($x->query('.//form', $c)->length) {
                continue;
            }
            $inner = '';
            foreach ($c->childNodes as $ch) {
                $inner .= $c->ownerDocument->saveHTML($ch);
            }
            $inner = preg_replace('~<(br|/p|/div|/li|/h\d|/tr)\b[^>]*>~i', "\n", $inner);
            $text = html_entity_decode(strip_tags($inner), ENT_QUOTES, 'UTF-8');
            foreach (preg_split('/\n+/', $text) as $line) {
                $s = self::t($line);
                if ($s !== '') {
                    $paras[] = $s;
                }
            }
        }
        $files = [];
        foreach ($x->query('.//*[' . self::c('bx-newsdetail-other') . ']//a', $root) as $a) {
            $files[] = ['name' => self::t($a), 'file' => self::localPath($a->getAttribute('href'))];
        }
        return [
            'title' => self::t(self::one($x, './/*[' . self::c('bx-newsdetail-title') . ']', $root)),
            'paragraphs' => $paras,
            'files' => $files,
            'needsAck' => (bool)$x->query(".//button[@value='familiarized']", $root)->length,
        ];
    }

    public static function polls($html)
    {
        $x = self::xp($html);
        $out = [];
        foreach ($x->query('//li[' . self::c('vote-item-vote') . ']') as $li) {
            $a = self::one($x, './/*[' . self::c('vote-item-links') . ']//a', $li);
            $href = $a ? $a->getAttribute('href') : '';
            if ($href !== '' && $href[0] !== '/' && strpos($href, 'http') !== 0) {
                $href = '/account/voting/' . $href;
            }
            $out[] = [
                'title' => self::t(self::one($x, './/*[' . self::c('vote-item-title') . ']', $li)),
                'description' => mb_substr(self::t(self::one($x, './/*[' . self::c('vote-item-description') . ']', $li)), 0, 220),
                'open' => $href !== '',
                'url' => $href,
            ];
        }
        return $out;
    }

    private static function localPath($href)
    {
        $href = html_entity_decode($href, ENT_QUOTES, 'UTF-8');
        $p = parse_url($href);
        $path = isset($p['path']) ? $p['path'] : '';
        if (isset($p['query'])) {
            $path .= '?' . $p['query'];
        }
        return $path;
    }
}
