<?php
class Demo
{
    const ROLES = ['student', 'staff', 'dean'];
    const GROUP = 'РСОм-2201-04-00';
    const QR_STEP = 15;
    const QR_GRACE = 2;

    const SLOTS = [1 => ['08:20', '09:50'], ['10:00', '11:30'], ['11:45', '13:15'], ['14:00', '15:30'],
        ['15:45', '17:15'], ['17:20', '18:50'], ['18:55', '20:25']];

    const SUBJECTS = [
        ['Коммуникационный менеджмент', 'Берёзина Ольга Павловна', '14-319'],
        ['Медиаобразование и медиаволонтёрство', 'Берёзина Ольга Павловна', '14-305'],
        ['Маркетинговые исследования', 'Лаврова Ирина Михайловна', '14-210'],
        ['Управление брендом', 'Орлова Татьяна Юрьевна', '14-319'],
    ];

    const WEEK = [
        1 => [[5, 0, 'Лекция'], [6, 0, 'Практическое занятие']],
        2 => [[6, 2, 'Лекция'], [7, 2, 'Практическое занятие']],
        3 => [[5, 1, 'Лекция'], [6, 3, 'Лекция']],
        4 => [[6, 3, 'Практическое занятие']],
        5 => [[4, 1, 'Практическое занятие'], [5, 2, 'Лабораторная работа'], [6, 0, 'Практическое занятие']],
        6 => [],
        7 => [],
    ];

    const STUDENTS = ['Вершинина Анна Дмитриевна', 'Белов Кирилл Романович', 'Дроздова Полина Игоревна',
        'Ефремов Лев Андреевич', 'Зимина Дарья Олеговна', 'Калинин Марк Сергеевич', 'Лобанова Вера Павловна',
        'Миронова Таисия Олеговна', 'Носов Илья Денисович', 'Панова Алиса Юрьевна', 'Рогов Тимур Ильич',
        'Сафонова Ева Максимовна'];

    const APP_TYPES = [
        'ref' => ['Справка по месту требования', 'Куда нужна справка', 'Подтверждает, что вы учитесь в ВятГУ'],
        'session' => ['Перенос сроков сессии', 'Какой экзамен и на какую дату', 'Досрочная сдача или продление'],
        'retake' => ['Перенос сроков пересдачи', 'Предмет и причина', 'Если пропустили назначенный день'],
        'split' => ['Рассрочка платежа', 'На сколько частей и почему', 'Для обучающихся по договору'],
    ];

    private $store;
    private $ws;
    private $role;
    private $sid;
    private $now;
    private $state;

    public function __construct(Store $store, array $who, $now = null)
    {
        $this->store = $store;
        $this->ws = $who['ws'];
        $this->role = $who['role'];
        $this->sid = (int)$who['sid'];
        $this->now = $now ?: time();
        $this->state = $store->read($this->ws);
    }

    public static function fresh($now = null)
    {
        $now = $now ?: time();
        return [
            'anchor' => ['date' => self::d($now), 'slot' => self::slotNow($now)],
            'seq' => 10, 'guests' => 0, 'att' => [], 'confirm' => [], 'seen' => [],
            'apps' => [['id' => 1, 'type' => 'retake', 'sid' => 1, 'text' => 'Управление брендом. В день пересдачи был на больничном, справку принёс в деканат.',
                'at' => $now - 86400, 'status' => 'new', 'comment' => '', 'doneAt' => null]],
            'work' => ['t1' => ['1' => ['text' => 'Разбор кампании городской библиотеки: цели, каналы, итоги за месяц.', 'at' => $now - 7200, 'mark' => null, 'comment' => '']], 't2' => []],
            'events' => [
                ['id' => 2, 'to' => 'group', 'title' => 'Консультация перед сессией', 'text' => 'Консультация по маркетинговым исследованиям пройдёт в аудитории 14-210. Время уточните у преподавателя.', 'go' => '', 'at' => $now - 90000],
                ['id' => 3, 'to' => 'staff', 'title' => 'Новая работа на проверку', 'text' => 'Белов К. сдал задание «Разбор коммуникационной кампании».', 'go' => 'work', 'at' => $now - 7200],
                ['id' => 4, 'to' => 'dean', 'title' => 'Новое заявление', 'text' => 'Белов К., перенос сроков пересдачи.', 'go' => 'office', 'at' => $now - 86400],
            ],
        ];
    }

    public static function joinAsGuest(Store $store, $ws)
    {
        return $store->update($ws, function (&$d) {
            if ($d['guests'] >= 200) {
                throw new DemoRefused('На этом стенде уже слишком много участников.');
            }
            return ++$d['guests'];
        });
    }

    public static function studentName($sid)
    {
        return isset(self::STUDENTS[$sid]) ? self::STUDENTS[$sid] : 'Гость ' . ($sid - count(self::STUDENTS) + 1);
    }

    private static function short($fio)
    {
        $p = explode(' ', $fio);
        return count($p) === 3 ? $p[0] . ' ' . mb_substr($p[1], 0, 1) . '.' : $fio;
    }

    private static function d($ts, $f = 'Y-m-d')
    {
        return (new DateTime('@' . $ts))->setTimezone(new DateTimeZone('Europe/Moscow'))->format($f);
    }

    private static function slotNow($ts)
    {
        $hm = self::d($ts, 'H:i');
        foreach (self::SLOTS as $n => $t) {
            if ($hm < $t[1]) {
                return $n;
            }
        }
        return count(self::SLOTS);
    }

    private function dayPlan($date, $weekday)
    {
        $today = self::d($this->now);
        if ($date !== $today) {
            return self::WEEK[$weekday];
        }
        $a = $this->state['anchor'];
        $slot = $a['date'] === $today ? $a['slot'] : self::slotNow($this->now);
        $plan = [[$slot, 0, 'Практическое занятие']];
        if ($slot > 1) {
            array_unshift($plan, [$slot - 1, 1, 'Лекция']);
        }
        if ($slot < count(self::SLOTS)) {
            $plan[] = [$slot + 1, 2, 'Лекция'];
        }
        return $plan;
    }

    private function schedule()
    {
        $teacher = $this->role === 'staff';
        $days = [];
        $mon = new DateTime(self::d($this->now), new DateTimeZone('UTC'));
        $mon->modify('-' . ((int)$mon->format('N') - 1 + 7) . ' days');
        for ($i = 0; $i < 42; $i++) {
            $date = $mon->format('Y-m-d');
            $items = [];
            foreach ($this->dayPlan($date, (int)$mon->format('N')) as $p) {
                list($subject, $who, $room) = self::SUBJECTS[$p[1]];
                if ($teacher && $who !== self::SUBJECTS[0][1]) {
                    continue;
                }
                $items[] = ['subject' => $subject, 'kind' => $p[2], 'elective' => $p[1] === 3, 'teachers' => $teacher ? [] : [$who],
                    'room' => $room, 'url' => '', 'groups' => $teacher ? [self::GROUP] : [], 'num' => $p[0],
                    'start' => self::SLOTS[$p[0]][0], 'end' => self::SLOTS[$p[0]][1]];
            }
            if ($items) {
                $days[] = ['date' => $date, 'items' => $items];
            }
            $mon->modify('+1 day');
        }
        return $days;
    }

    public function section($name)
    {
        switch ($name) {
            case 'profile': return $this->profile();
            case 'schedule': return $this->schedule();
            case 'grades': return $this->role === 'student' ? $this->grades() : ['book' => '', 'terms' => []];
            case 'current':
                $rows = [];
                foreach (self::SUBJECTS as $i => $s) {
                    $rows[] = ['subject' => $s[0], 'form' => 'Контрольная неделя', 'result' => $i === 3 ? 'Не аттестован' : 'Аттестован', 'teacher' => $s[1]];
                }
                return [['id' => '3', 'label' => '3-й семестр', 'blocks' => [['title' => 'Первая аттестация', 'rows' => $rows]]]];
            case 'pay':
                $y = (int)self::d($this->now, 'Y') - ((int)self::d($this->now, 'n') < 9 ? 1 : 0);
                return [['number' => '00-0000', 'date' => "25.08.$y", 'state' => 'Задолженность отсутствует', 'debt' => null,
                    'schedule' => [['date' => "15.09.$y", 'sum' => 60000.0], ['date' => '15.02.' . ($y + 1), 'sum' => 60000.0]],
                    'payments' => [['kind' => 'Оплата обучения', 'date' => "10.09.$y", 'sum' => 60000.0]]]];
            case 'contracts': return [['title' => 'Договор об образовании', 'sub' => 'Демонстрационный документ, файла нет', 'status' => 'Подписан', 'file' => null]];
            case 'consents': return [['title' => 'Согласие на обработку персональных данных', 'signed' => true, 'signedAt' => self::d($this->now - 86400 * 90, 'd.m.Y'), 'file' => null]];
            case 'polls': return [['title' => 'Удобно ли вам расписание этого семестра?', 'description' => '', 'open' => false, 'url' => '']];
            case 'notifications': return $this->notifications();
            case 'instructions': return [
                ['title' => 'Как отметить студентов на паре по QR-коду', 'description' => 'Откройте пару на сегодня и нажмите «Показать QR». Код меняется каждые 15 секунд.', 'file' => null, 'url' => ''],
                ['title' => 'Как проверить работу с телефона', 'description' => 'Раздел «Работы на проверку» в сервисах.', 'file' => null, 'url' => ''],
            ];
            case 'campus': return $this->campus();
        }
        return null;
    }

    private function profile()
    {
        $base = ['demo' => $this->ws, 'guest' => $this->sid > 0, 'hasPhoto' => false, 'role' => $this->role];
        if ($this->role === 'staff') {
            return $base + ['fio' => self::SUBJECTS[0][1], 'position' => 'Доцент', 'department' => 'Кафедра журналистики и интегрированных коммуникаций', 'company' => 'ВятГУ', 'email' => 'op_berezina@example.ru'];
        }
        if ($this->role === 'dean') {
            return $base + ['fio' => 'Рябинин Глеб Андреевич', 'position' => 'Специалист деканата', 'department' => 'Деканат', 'company' => 'ВятГУ', 'email' => 'ga_ryabinin@example.ru'];
        }
        return $base + ['fio' => self::studentName($this->sid), 'studentCard' => '000000', 'form' => 'Очная', 'course' => '2', 'level' => 'Магистр',
            'group' => self::GROUP, 'groupFull' => self::GROUP, 'dirCode' => '42.04.01', 'dirName' => 'Реклама и связи с общественностью', 'email' => 'student@example.ru'];
    }

    private function grades()
    {
        $y = (int)self::d($this->now, 'Y') - ((int)self::d($this->now, 'n') < 9 ? 1 : 0);
        $src = [
            ['1', '1-й семестр', [['Теория коммуникации', 'Экзамен', 'хорошо', '18.01.' . $y], ['Иностранный язык', 'Зачет', 'зачтено', '27.12.' . ($y - 1)]]],
            ['2', '2-й семестр', [['Коммуникационный менеджмент', 'Экзамен', 'отлично', '20.06.' . $y], ['Маркетинговые исследования', 'Экзамен', 'хорошо', '24.06.' . $y], ['Медиаобразование и медиаволонтёрство', 'Зачет', 'зачтено', '10.06.' . $y]]],
        ];
        $terms = [];
        foreach ($src as $t) {
            $rows = [];
            foreach ($t[2] as $i => $r) {
                $teacher = 'Лаврова Ирина Михайловна';
                foreach (self::SUBJECTS as $s) {
                    if ($s[0] === $r[0]) {
                        $teacher = $s[1];
                    }
                }
                $key = $t[0] . '_' . $i;
                $confirm = isset($this->state['confirm'][$this->sid][$key]) ? $this->state['confirm'][$this->sid][$key] : ($t[0] === '1' ? 1 : 0);
                $rows[] = ['subject' => $r[0], 'hours' => 108, 'zet' => 3.0, 'type' => $r[1], 'mark' => $r[2], 'date' => $r[3], 'teacher' => $teacher, 'confirm' => $confirm, 'canConfirm' => true, 'key' => $key];
            }
            $terms[] = ['id' => $t[0], 'label' => $t[1], 'rows' => $rows];
        }
        return ['book' => '000000', 'terms' => $terms];
    }

    private function me()
    {
        return $this->role === 'student' ? 's' . $this->sid : $this->role;
    }

    private function myEvents()
    {
        $me = $this->me();
        $list = array_filter($this->state['events'], function ($e) use ($me) {
            return $e['to'] === $me || ($e['to'] === 'group' && $me[0] === 's' && $me !== 'staff');
        });
        return array_reverse(array_values($list));
    }

    private function notifications()
    {
        $seen = isset($this->state['seen'][$this->me()]) ? $this->state['seen'][$this->me()] : [];
        return array_map(function ($e) use ($seen) {
            return ['id' => (string)$e['id'], 'title' => $e['title'], 'isNew' => !in_array($e['id'], $seen, true), 'date' => self::d($e['at'], 'd.m, H:i'), 'preview' => $e['text']];
        }, $this->myEvents());
    }

    public function notification($id)
    {
        foreach ($this->myEvents() as $e) {
            if ($e['id'] === (int)$id) {
                $me = $this->me();
                $this->change(function (&$d) use ($e, $me) {
                    $d['seen'][$me] = array_values(array_unique(array_merge(isset($d['seen'][$me]) ? $d['seen'][$me] : [], [$e['id']])));
                });
                return ['title' => $e['title'], 'paragraphs' => [$e['text']], 'files' => [], 'needsAck' => false, 'go' => $e['go']];
            }
        }
        return null;
    }

    private static function event(array &$d, $to, $title, $text, $go, $at)
    {
        $d['events'][] = ['id' => ++$d['seq'], 'to' => $to, 'title' => $title, 'text' => $text, 'go' => $go, 'at' => $at];
        $d['events'] = array_slice($d['events'], -200);
    }

    private function tasks()
    {
        return [
            't1' => ['id' => 't1', 'subject' => self::SUBJECTS[0][0], 'title' => 'Разбор коммуникационной кампании', 'about' => 'Возьмите кампанию местной организации. Опишите цель, каналы и то, что вы бы изменили.', 'due' => self::d($this->now + 3 * 86400)],
            't2' => ['id' => 't2', 'subject' => self::SUBJECTS[0][0], 'title' => 'Карта заинтересованных сторон', 'about' => 'Составьте карту для вымышленного события в вузе: кто влияет, кому важно, кого предупредить первым.', 'due' => self::d($this->now + 10 * 86400)],
        ];
    }

    private function campus()
    {
        $d = $this->state;
        $out = ['role' => $this->role, 'types' => [], 'apps' => [], 'tasks' => [], 'topics' => [
            self::SUBJECTS[0][0] => ['topic' => 'Стратегия коммуникаций: от цели к каналу', 'form' => 'Экзамен', 'materials' => ['Конспект лекции', 'Шаблон коммуникационного плана']],
            self::SUBJECTS[1][0] => ['topic' => 'Как проверять информацию', 'form' => 'Зачёт', 'materials' => ['Памятка по фактчекингу']],
            self::SUBJECTS[2][0] => ['topic' => 'Глубинное интервью', 'form' => 'Экзамен', 'materials' => ['Гид интервью']],
        ]];
        foreach (self::APP_TYPES as $k => $t) {
            $out['types'][] = ['id' => $k, 'title' => $t[0], 'ask' => $t[1], 'about' => $t[2]];
        }
        if ($this->role !== 'staff') {
            foreach (array_reverse($d['apps']) as $a) {
                if ($this->role === 'dean' || $a['sid'] === $this->sid) {
                    $out['apps'][] = ['title' => self::APP_TYPES[$a['type']][0], 'fio' => self::studentName($a['sid']), 'group' => self::GROUP,
                        'when' => self::d($a['at'], 'd.m, H:i')] + $a;
                }
            }
        }
        if ($this->role !== 'dean') {
            foreach ($this->tasks() as $id => $t) {
                $w = $d['work'][$id];
                if ($this->role === 'student') {
                    $t['my'] = isset($w[$this->sid]) ? $w[$this->sid] : null;
                } else {
                    $t['works'] = [];
                    foreach ($w as $sid => $x) {
                        $t['works'][] = $x + ['sid' => (int)$sid, 'fio' => self::studentName((int)$sid), 'when' => self::d($x['at'], 'd.m, H:i')];
                    }
                }
                $out['tasks'][] = $t;
            }
        }
        if ($this->role === 'student') {
            $out['marked'] = [];
            foreach ($d['att'] as $key => $a) {
                if (isset($a['marks'][$this->sid])) {
                    $out['marked'][$key] = self::d($a['marks'][$this->sid]['at'], 'H:i');
                }
            }
            $out['marked'] = (object)$out['marked'];
        }
        return $out;
    }

    private function change(callable $fn)
    {
        $r = $this->store->update($this->ws, $fn);
        $this->state = $this->store->read($this->ws);
        return $r;
    }

    private static function text($v, $min, $what)
    {
        $s = is_string($v) ? trim(mb_substr($v, 0, 1000)) : '';
        if (mb_strlen($s) < $min) {
            throw new DemoRefused($what);
        }
        return $s;
    }

    private function only($role)
    {
        if ($this->role !== $role) {
            throw new DemoRefused('Это действие для другой роли.');
        }
    }

    public function act($do, array $in)
    {
        $now = $this->now;
        $sid = $this->sid;
        $name = self::short(self::studentName($sid));
        switch ($do) {
            case 'apply':
                $this->only('student');
                $type = isset($in['type']) && is_string($in['type']) ? $in['type'] : '';
                if (!isset(self::APP_TYPES[$type])) {
                    throw new DemoRefused('Нет такого вида заявления.');
                }
                $text = self::text(isset($in['text']) ? $in['text'] : null, 5, 'Напишите чуть подробнее: деканату нужно понять, о чём вы просите.');
                $title = self::APP_TYPES[$type][0];
                $id = $this->change(function (&$d) use ($type, $text, $sid, $now, $name, $title) {
                    if (count($d['apps']) >= 100) {
                        throw new DemoRefused('На стенде уже сто заявлений. Начните новый.');
                    }
                    $id = ++$d['seq'];
                    $d['apps'][] = ['id' => $id, 'type' => $type, 'sid' => $sid, 'text' => $text, 'at' => $now, 'status' => 'new', 'comment' => '', 'doneAt' => null];
                    self::event($d, 'dean', 'Новое заявление', $name . ', ' . mb_strtolower($title) . '.', 'office', $now);
                    return $id;
                });
                return ['id' => $id, 'notify' => ['dean', 'Новое заявление студента. Подробности в приложении.', 'office']];

            case 'decide':
                $this->only('dean');
                $ok = !empty($in['ok']);
                $comment = $ok ? trim(mb_substr(is_string(isset($in['comment']) ? $in['comment'] : '') ? (string)(isset($in['comment']) ? $in['comment'] : '') : '', 0, 1000))
                    : self::text(isset($in['comment']) ? $in['comment'] : null, 5, 'Напишите, что исправить: без причины вернуть заявление нельзя.');
                $id = isset($in['id']) ? (int)$in['id'] : 0;
                $to = $this->change(function (&$d) use ($id, $ok, $comment, $now) {
                    foreach ($d['apps'] as &$a) {
                        if ($a['id'] !== $id) {
                            continue;
                        }
                        if ($a['status'] !== 'new') {
                            throw new DemoRefused('По этому заявлению уже есть решение.');
                        }
                        $a['status'] = $ok ? 'ok' : 'back';
                        $a['comment'] = $comment;
                        $a['doneAt'] = $now;
                        $title = self::APP_TYPES[$a['type']][0];
                        self::event($d, 's' . $a['sid'], $ok ? 'Заявление согласовано' : 'Заявление вернули', $title . '.' . ($comment !== '' ? ' Комментарий деканата: ' . $comment : ''), 'apps', $now);
                        return 's' . $a['sid'];
                    }
                    throw new DemoRefused('Заявление не нашлось.');
                });
                return ['notify' => [$to, $ok ? 'Деканат согласовал ваше заявление.' : 'Деканат вернул заявление с комментарием.', 'apps']];

            case 'submit':
                $this->only('student');
                $task = $this->task($in);
                $text = self::text(isset($in['text']) ? $in['text'] : null, 5, 'Вставьте ссылку на работу или напишите ответ.');
                $this->change(function (&$d) use ($task, $text, $sid, $now, $name) {
                    if (isset($d['work'][$task['id']][$sid]['mark'])) {
                        throw new DemoRefused('Работа уже оценена.');
                    }
                    $d['work'][$task['id']][$sid] = ['text' => $text, 'at' => $now, 'mark' => null, 'comment' => ''];
                    self::event($d, 'staff', 'Новая работа на проверку', $name . ', «' . $task['title'] . '».', 'work', $now);
                });
                return ['notify' => ['staff', 'Студент сдал работу на проверку.', 'work']];

            case 'mark':
                $this->only('staff');
                $task = $this->task($in);
                $to = isset($in['sid']) ? (int)$in['sid'] : -1;
                $mark = isset($in['mark']) ? (int)$in['mark'] : 0;
                if ($mark < 2 || $mark > 5) {
                    throw new DemoRefused('Выберите оценку от 2 до 5.');
                }
                $comment = isset($in['comment']) && is_string($in['comment']) ? trim(mb_substr($in['comment'], 0, 1000)) : '';
                $this->change(function (&$d) use ($task, $to, $mark, $comment, $now) {
                    if (!isset($d['work'][$task['id']][$to])) {
                        throw new DemoRefused('Работа не нашлась.');
                    }
                    $d['work'][$task['id']][$to]['mark'] = $mark;
                    $d['work'][$task['id']][$to]['comment'] = $comment;
                    self::event($d, 's' . $to, 'Работу проверили', '«' . $task['title'] . '», оценка ' . $mark . '.' . ($comment !== '' ? ' ' . $comment : ''), 'tasks', $now);
                });
                return ['notify' => ['s' . $to, 'Преподаватель проверил вашу работу.', 'tasks']];

            case 'confirm':
                $this->only('student');
                $key = isset($in['key']) && is_string($in['key']) ? $in['key'] : '';
                $value = !empty($in['ok']) ? 1 : 2;
                $known = [];
                foreach ($this->grades()['terms'] as $t) {
                    $known = array_merge($known, array_column($t['rows'], 'key'));
                }
                if (!in_array($key, $known, true)) {
                    throw new DemoRefused('Такой оценки нет.');
                }
                $this->change(function (&$d) use ($key, $value, $sid) {
                    $d['confirm'][$sid][$key] = $value;
                });
                return [];

            case 'att_open':
            case 'att_state':
            case 'att_close':
            case 'att_toggle':
                $this->only('staff');
                return ['att' => $this->attendance($do, $in)];

            case 'att_check':
                $this->only('student');
                return $this->checkIn(isset($in['code']) && is_string($in['code']) ? preg_replace('/\D/', '', $in['code']) : '');
        }
        throw new DemoRefused('Неизвестное действие.');
    }

    private function task(array $in)
    {
        $id = isset($in['task']) && is_string($in['task']) ? $in['task'] : '';
        $all = $this->tasks();
        if (!isset($all[$id])) {
            throw new DemoRefused('Нет такого задания.');
        }
        return $all[$id];
    }

    private static function code($secret, $step)
    {
        $h = hash_hmac('sha256', (string)$step, $secret);
        return str_pad((string)(hexdec(substr($h, 0, 8)) % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private function attendance($do, array $in)
    {
        $key = isset($in['key']) && is_string($in['key']) ? $in['key'] : '';
        $pair = null;
        foreach ($this->schedule() as $day) {
            foreach ($day['items'] as $it) {
                if ($day['date'] . '_' . $it['num'] === $key && $day['date'] === self::d($this->now)) {
                    $pair = $it;
                }
            }
        }
        if (!$pair) {
            throw new DemoRefused('Отметить можно только сегодняшнюю пару.');
        }
        $now = $this->now;
        $this->change(function (&$d) use ($do, $key, $in, $pair, $now) {
            if (!isset($d['att'][$key])) {
                $d['att'][$key] = ['secret' => bin2hex(random_bytes(16)), 'open' => false, 'subject' => $pair['subject'], 'marks' => [], 'bad' => []];
            }
            $a = &$d['att'][$key];
            if ($do === 'att_open') {
                foreach ($d['att'] as &$other) {
                    $other['open'] = false;
                }
                unset($other);
                $a['open'] = true;
            } elseif ($do === 'att_close') {
                $a['open'] = false;
            } elseif ($do === 'att_toggle') {
                $sid = isset($in['sid']) ? (int)$in['sid'] : -1;
                if (isset($a['marks'][$sid])) {
                    unset($a['marks'][$sid]);
                } elseif (isset(self::STUDENTS[$sid])) {
                    $a['marks'][$sid] = ['at' => $now, 'by' => 'hand'];
                }
            }
        });
        $a = $this->state['att'][$key];
        $list = [];
        $ids = array_unique(array_merge(array_keys(self::STUDENTS), array_map('intval', array_keys($a['marks']))));
        foreach ($ids as $sid) {
            $m = isset($a['marks'][$sid]) ? $a['marks'][$sid] : null;
            $list[] = ['sid' => $sid, 'fio' => self::studentName($sid), 'at' => $m ? self::d($m['at'], 'H:i') : null, 'by' => $m ? $m['by'] : null];
        }
        return ['key' => $key, 'open' => $a['open'], 'subject' => $a['subject'], 'group' => self::GROUP, 'list' => $list, 'count' => count($a['marks']),
            'ws' => $this->ws, 'code' => $a['open'] ? self::code($a['secret'], intdiv($now, self::QR_STEP)) : null, 'left' => self::QR_STEP - $now % self::QR_STEP];
    }

    private function checkIn($code)
    {
        $sid = $this->sid;
        $now = $this->now;
        $r = $this->change(function (&$d) use ($code, $sid, $now) {
            foreach ($d['att'] as $key => &$a) {
                if (!$a['open']) {
                    continue;
                }
                if (isset($a['marks'][$sid])) {
                    return ['subject' => $a['subject'], 'at' => self::d($a['marks'][$sid]['at'], 'H:i')];
                }
                $bad = array_values(array_filter(isset($a['bad'][$sid]) ? $a['bad'][$sid] : [], function ($t) use ($now) { return $t > $now - 60; }));
                if (count($bad) >= 5) {
                    return ['error' => 'Слишком много неверных кодов. Подождите минуту.'];
                }
                $step = intdiv($now, self::QR_STEP);
                for ($i = 0; $i <= self::QR_GRACE; $i++) {
                    if (hash_equals(self::code($a['secret'], $step - $i), $code)) {
                        $a['marks'][$sid] = ['at' => $now, 'by' => 'qr'];
                        return ['subject' => $a['subject'], 'at' => self::d($now, 'H:i')];
                    }
                }
                $bad[] = $now;
                $a['bad'][$sid] = $bad;
                return ['error' => 'Код уже сменился. Отсканируйте тот, что на экране сейчас.'];
            }
            return ['error' => 'Преподаватель сейчас не отмечает группу.'];
        });
        if (isset($r['error'])) {
            throw new DemoRefused($r['error']);
        }
        return $r;
    }

    public static function room($name)
    {
        $rooms = ['14-319' => ['floor' => '3', 'seats' => 30, 'projector' => true, 'screen' => true, 'board' => 'маркерная'],
            '14-305' => ['floor' => '3', 'seats' => 24, 'tv' => true, 'board' => 'маркерная'],
            '14-210' => ['floor' => '2', 'seats' => 60, 'projector' => true, 'sound' => true, 'board' => 'меловая']];
        return isset($rooms[$name]) ? $rooms[$name] : null;
    }

    private static function jobs()
    {
        $j = function ($id, $name, $emp, $salary, $dir, $kind, $feature, array $sections) {
            return compact('id', 'name', 'emp', 'salary', 'dir', 'kind', 'feature', 'sections');
        };
        return [
            $j(1, 'Контент-менеджер', 'Агентство «Пример Медиа»', 'от 45 000 до 60 000 ₽ на руки', [41, 8], 44, 47, ['Основные обязанности' => ['Вести сайт и страницы компании', 'Готовить контент-план на месяц'], 'Условия работы' => ['График 5/2, офис в центре Кирова', 'Наставник на первые три месяца']]),
            $j(2, 'Стажёр в отдел рекламы', 'Фабрика «Образец»', '25 000 ₽', [41], 39, 38, ['Основные обязанности' => ['Помогать с рекламными кампаниями', 'Собирать обзоры рынка'], 'Условия работы' => ['20 часов в неделю', 'Можно оформить как практику']]),
            $j(3, 'SMM-специалист на неполный день', 'Кофейня «Тестовая»', null, [8, 41], 12, 46, ['Основные обязанности' => ['Публиковать три записи в неделю', 'Отвечать на комментарии']]),
            $j(4, 'Инженер-технолог', 'Завод «Макет»', 'от 70 000 ₽', [9], 44, null, ['Основные обязанности' => ['Сопровождать производство изделий'], 'Условия работы' => ['Официальное трудоустройство']]),
            $j(5, 'Младший разработчик PHP', 'Студия «Черновик»', 'от 60 000 ₽', [40], 44, 46, ['Основные обязанности' => ['Дорабатывать внутренние сервисы', 'Писать тесты']]),
        ];
    }

    const AXES = ['direction' => [9 => 'Технические', 40 => 'Информационные (IT)', 41 => 'Социально-экономические', 8 => 'Гуманитарные'],
        'employment' => [44 => 'Постоянная работа', 12 => 'Подработка / частичная занятость', 39 => 'Стажировка / практика'],
        'feature' => [38 => 'Удобно совмещать с учёбой', 46 => 'Возможна удалённая работа', 47 => 'Без опыта работы']];

    private static function jobShort(array $v, $now)
    {
        return ['id' => $v['id'], 'name' => $v['name'], 'employer' => $v['emp'], 'salary' => $v['salary'], 'updated' => self::d($now - 86400 * $v['id']),
            'employment' => [self::AXES['employment'][$v['kind']]], 'features' => $v['feature'] ? [self::AXES['feature'][$v['feature']]] : [], 'url' => 'https://market.vyatsu.ru/vacancy'];
    }

    public function vacancies(array $in)
    {
        $has = function (array $v, $axis, $id) {
            return $axis === 'direction' ? in_array($id, $v['dir'], true) : $v[$axis === 'employment' ? 'kind' : 'feature'] === $id;
        };
        $q = isset($in['search']) && is_string($in['search']) ? mb_strtolower(trim($in['search'])) : '';
        $items = [];
        foreach (self::jobs() as $v) {
            $ok = $q === '' || mb_strpos(mb_strtolower($v['name'] . ' ' . $v['emp']), $q) !== false;
            foreach (self::AXES as $axis => $names) {
                $ids = isset($in[$axis]) && is_string($in[$axis]) ? array_map('intval', array_filter(explode(',', $in[$axis]))) : [];
                $ok = $ok && (!$ids || array_filter($ids, function ($id) use ($has, $v, $axis) { return $has($v, $axis, $id); }));
            }
            if ($ok) {
                $items[] = self::jobShort($v, $this->now);
            }
        }
        $filters = [];
        foreach (self::AXES as $axis => $names) {
            foreach ($names as $id => $n) {
                $filters[$axis][] = ['id' => $id, 'name' => $n, 'count' => count(array_filter(self::jobs(), function ($v) use ($has, $axis, $id) { return $has($v, $axis, $id); }))];
            }
        }
        return ['items' => $items, 'total' => count($items), 'page' => 1, 'pages' => 1, 'filters' => $filters];
    }

    public function vacancy($id)
    {
        foreach (self::jobs() as $v) {
            if ($v['id'] === (int)$id) {
                $sections = [];
                foreach ($v['sections'] as $t => $items) {
                    $sections[] = ['title' => $t, 'items' => $items];
                }
                return self::jobShort($v, $this->now) + ['salary_notes' => $v['salary'] ? [] : ['По результатам собеседования'], 'sections' => $sections,
                    'contacts' => ['person' => 'Отдел персонала', 'phone' => null, 'email' => 'hr@example.ru', 'additional' => []]];
            }
        }
        return null;
    }
}
