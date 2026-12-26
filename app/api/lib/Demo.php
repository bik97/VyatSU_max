<?php
class Demo
{
    const ROLES = ['student', 'staff', 'dean', 'uvr'];
    const TEACHER = 'Берёзина Ольга Павловна';
    const PEOPLE = ['staff' => self::TEACHER, 'dean' => 'Рябинин Глеб Андреевич', 'uvr' => 'Ветлугина Софья Викторовна'];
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

    const LOAD = [
        'l0' => ['Чтение лекций', 0, 10, 16],
        'p0' => ['Проведение практических занятий', 0, 18, 32],
        'k0' => ['Проведение консультаций', 0, 0, 4],
        'l1' => ['Чтение лекций', 1, 8, 16],
        'p1' => ['Проведение практических занятий', 1, 10, 16],
    ];

    const EV_TYPES = ['culture' => 'Культура', 'sport' => 'Спорт', 'science' => 'Наука', 'career' => 'Карьера',
        'volunteer' => 'Волонтёрство', 'life' => 'Жизнь вуза'];
    const EV_ROLES = ['viewer' => 'Зритель', 'member' => 'Участник', 'speaker' => 'Спикер', 'expert' => 'Эксперт', 'helper' => 'Волонтёр'];
    const EV_AUD = ['all' => 'Для всех', 'students' => 'Для студентов', 'staff' => 'Для сотрудников'];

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
        $this->state = self::upgrade($store->read($this->ws), $this->now);
    }

    public static function fresh($now = null)
    {
        $now = $now ?: time();
        return self::upgrade([
            'anchor' => ['date' => self::d($now), 'slot' => self::slotNow($now)],
            'seq' => 10, 'guests' => 0, 'att' => [], 'confirm' => [], 'seen' => [],
            'apps' => [['id' => 1, 'type' => 'retake', 'sid' => 1, 'text' => 'Управление брендом. В день пересдачи был на больничном, справку принёс в деканат.',
                'at' => $now - 86400, 'status' => 'new', 'comment' => '', 'doneAt' => null]],
            'work' => ['t1' => ['1' => ['text' => 'Разбор кампании городской библиотеки: цели, каналы, итоги за месяц.', 'at' => $now - 7200, 'mark' => null, 'comment' => '']], 't2' => []],
            'events' => [
                ['id' => 2, 'to' => 'group', 'title' => 'Консультация перед сессией', 'text' => 'Консультация по маркетинговым исследованиям пройдёт в аудитории 14-210. Время уточните у преподавателя.', 'go' => '', 'at' => $now - 90000],
                ['id' => 3, 'to' => 'staff', 'title' => 'Новая работа на проверку', 'text' => 'Белов К. сдал задание «Разбор коммуникационной кампании».', 'go' => 'work', 'at' => $now - 7200],
                ['id' => 4, 'to' => 'dean', 'title' => 'Новое заявление', 'text' => 'Белов К., перенос сроков пересдачи.', 'go' => 'office', 'at' => $now - 86400],
                ['id' => 5, 'to' => 'uvr', 'title' => 'Мероприятие на проверку', 'text' => 'Белов К., «Вечер настольных игр».', 'go' => 'moderation', 'at' => $now - 5400],
            ],
        ], $now);
    }

    private static function upgrade(array $d, $now)
    {
        if (!isset($d['journal'])) {
            $d['journal'] = self::journalSeed($now);
        }
        if (!isset($d['ev'])) {
            $d['ev'] = self::eventSeed($now);
            $d['bad'] = [];
        }
        return $d;
    }

    private static function journalSeed($now)
    {
        $day = new DateTime(self::d($now), new DateTimeZone('UTC'));
        $today = $day->format('Y-m-d');
        $week = (int)$day->format('W');
        $day->modify('-' . ((int)$day->format('N') - 1 + 7) . ' days');
        $out = [];
        while ($day->format('Y-m-d') < $today) {
            foreach (self::WEEK[(int)$day->format('N')] as $p) {
                if (self::SUBJECTS[$p[1]][1] === self::TEACHER) {
                    $out[] = ['id' => count($out) + 1, 'key' => $day->format('Y-m-d') . '_' . $p[0], 'row' => self::loadRow($p[1], $p[2]),
                        'hours' => 2, 'room' => self::SUBJECTS[$p[1]][2], 'locked' => (int)$day->format('W') !== $week, 'at' => $now - 86400];
                }
            }
            $day->modify('+1 day');
        }
        array_pop($out);
        return $out;
    }

    private static function loadRow($subject, $kind)
    {
        return ($kind === 'Лекция' ? 'l' : 'p') . $subject;
    }

    private static function eventSeed($now)
    {
        $e = function ($days, $from, $to, $type, $aud, $title, $place, $text, $limit, $base, $org, $more = []) use ($now) {
            return $more + ['title' => $title, 'type' => $type, 'aud' => $aud, 'date' => self::d($now + $days * 86400), 'start' => $from, 'end' => $to,
                'place' => $place, 'text' => $text, 'limit' => $limit, 'base' => $base, 'org' => $org, 'author' => 'uvr', 'status' => 'ok', 'comment' => '',
                'going' => [], 'att' => null, 'at' => $now - 86400 * 3];
        };
        $list = [
            $e(9, '09:00', '21:00', 'life', 'all', 'Обмен книгами в холле', 'Холл корпуса 14', 'Принесите книгу, которую прочитали, и заберите другую. Полка стоит весь день.', 0, 31, 'Библиотека'),
            $e(1, '17:30', '19:00', 'career', 'students', 'Как говорить на камеру', 'Ауд. 14-319', 'Практикум для тех, кому неловко в кадре. Возьмите телефон и наушники.', 25, 18, 'Кафедра журналистики и интегрированных коммуникаций', ['kinds' => ['member', 'expert']]),
            $e(2, '18:00', '20:30', 'culture', 'all', 'Концерт студенческого клуба', 'Актовый зал', 'Выступают студенческие коллективы. Вход свободный, места в зале не закреплены.', 300, 142, 'Студенческий клуб', ['hours' => 4, 'track' => true, 'kinds' => ['viewer', 'member'], 'partners' => 'Киноклуб']),
            $e(4, '15:45', '17:15', 'science', 'students', 'Разбор конкурсных заявок', 'Ауд. 14-305', 'Покажем три заявки на конкурс студенческих проектов и разберём, что в них сработало.', 30, 12, 'Отдел студенческой науки'),
            $e(5, '12:00', '13:00', 'life', 'staff', 'Чай с новыми сотрудниками', 'Комната 1-108', 'Знакомимся с теми, кто пришёл в этом семестре. Никаких презентаций.', 20, 9, 'Управление персонала'),
            $e(7, '16:00', '19:00', 'sport', 'all', 'Турнир по настольному теннису', 'Спортзал № 2', 'Студенты и преподаватели играют в одной сетке. Ракетки дадим.', 32, 27, 'Спортивный клуб', ['track' => true]),
            $e(0, '09:00', '21:00', 'volunteer', 'all', 'Сбор вещей для приюта', 'Холл корпуса 1', 'Нужны корм, пледы и миски. Приходите разбирать в любое время, смена длится три часа.', 0, 16, 'Волонтёрский центр', ['hours' => 3, 'track' => true, 'kinds' => ['member']]),
            $e(13, '18:00', '20:00', 'culture', 'all', 'Кино после пар', 'Ауд. 1-226', 'Короткий метр студентов и разговор с авторами.', 60, 24, 'Киноклуб', ['kinds' => ['viewer', 'speaker']]),
            $e(6, '17:20', '19:00', 'culture', 'students', 'Вечер настольных игр', 'Ауд. 14-210', 'Принесём пять игр, объясним правила. Приходите командой или по одному.', 24, 0, 'Белов К., РСОм-2201-04-00',
                ['author' => 's1', 'status' => 'new', 'at' => $now - 5400]),
        ];
        return array_combine(range(1, count($list)), $list);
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

    private static function who($me)
    {
        return isset(self::PEOPLE[$me]) ? self::PEOPLE[$me] : self::studentName((int)substr($me, 1));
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
            return $base + ['fio' => 'Рябинин Глеб Андреевич', 'position' => 'Специалист деканата / ОКР', 'department' => 'Деканат / ОКР', 'company' => 'ВятГУ', 'email' => 'ga_ryabinin@example.ru'];
        }
        if ($this->role === 'uvr') {
            return $base + ['fio' => self::PEOPLE['uvr'], 'position' => 'Специалист', 'department' => 'Управление воспитательной работы', 'company' => 'ВятГУ', 'email' => 'sv_vetlugina@example.ru'];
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
        if ($this->role === 'student' || $this->role === 'dean') {
            foreach (array_reverse($d['apps']) as $a) {
                if ($this->role === 'dean' || $a['sid'] === $this->sid) {
                    $out['apps'][] = ['title' => self::APP_TYPES[$a['type']][0], 'fio' => self::studentName($a['sid']), 'group' => self::GROUP,
                        'when' => self::d($a['at'], 'd.m, H:i')] + $a;
                }
            }
        }
        if ($this->role === 'student' || $this->role === 'staff') {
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
        if ($this->role === 'staff') {
            $out['journal'] = $this->journal();
        }
        return $out + ['evTypes' => self::EV_TYPES, 'evAud' => self::EV_AUD, 'evRoles' => self::EV_ROLES, 'events' => $this->calendar()];
    }

    private function journal()
    {
        $rows = [];
        foreach (self::LOAD as $id => $l) {
            $rows[$id] = ['id' => $id, 'work' => $l[0], 'subject' => self::SUBJECTS[$l[1]][0], 'group' => self::GROUP, 'done' => $l[2], 'total' => $l[3]];
        }
        $entries = [];
        $keys = [];
        foreach ($this->state['journal'] as $e) {
            list($date, $num) = explode('_', $e['key']);
            $rows[$e['row']]['done'] += $e['hours'];
            $keys[$e['key']] = true;
            $entries[] = $e + ['date' => $date, 'start' => self::SLOTS[(int)$num][0], 'work' => $rows[$e['row']]['work'], 'subject' => $rows[$e['row']]['subject']];
        }
        usort($entries, function ($a, $b) { return strcmp($b['date'] . $b['start'], $a['date'] . $a['start']); });
        $missing = [];
        foreach ($this->pairs() as $key => $p) {
            if (!isset($keys[$key]) && self::ts($p['date'], $p['start']) <= $this->now) {
                $missing[] = $p;
            }
        }
        return ['rows' => array_values($rows), 'entries' => $entries, 'missing' => array_reverse($missing)];
    }

    private function pairs()
    {
        $out = [];
        foreach ($this->schedule() as $day) {
            foreach ($day['items'] as $it) {
                $key = $day['date'] . '_' . $it['num'];
                $i = array_search($it['subject'], array_column(self::SUBJECTS, 0), true);
                $out[$key] = ['key' => $key, 'date' => $day['date'], 'start' => $it['start'], 'end' => $it['end'], 'subject' => $it['subject'],
                    'kind' => $it['kind'], 'room' => $it['room'], 'row' => self::loadRow($i, $it['kind'])];
            }
        }
        return $out;
    }

    private static function ts($date, $time)
    {
        return (new DateTime($date . ' ' . $time, new DateTimeZone('Europe/Moscow')))->getTimestamp();
    }

    private function journalAdd(array $in)
    {
        $key = isset($in['key']) && is_string($in['key']) ? $in['key'] : '';
        $row = isset($in['row']) && is_string($in['row']) ? $in['row'] : '';
        $hours = isset($in['hours']) ? (int)$in['hours'] : 0;
        $pairs = $this->pairs();
        if (!isset($pairs[$key])) {
            throw new DemoRefused('Такой пары в расписании нет.');
        }
        $p = $pairs[$key];
        if (self::ts($p['date'], $p['start']) > $this->now) {
            throw new DemoRefused('Пара ещё не началась. Внести её можно после начала.');
        }
        if (!isset(self::LOAD[$row]) || self::SUBJECTS[self::LOAD[$row][1]][0] !== $p['subject']) {
            throw new DemoRefused('Выберите строку нагрузки по этому предмету.');
        }
        if ($hours < 1 || $hours > 4) {
            throw new DemoRefused('Укажите от 1 до 4 часов.');
        }
        $now = $this->now;
        $this->change(function (&$d) use ($key, $row, $hours, $p, $now) {
            $done = self::LOAD[$row][2];
            $id = 0;
            foreach ($d['journal'] as $e) {
                if ($e['key'] === $key) {
                    throw new DemoRefused('Эта пара уже есть в журнале.');
                }
                $done += $e['row'] === $row ? $e['hours'] : 0;
                $id = max($id, $e['id']);
            }
            if ($done + $hours > self::LOAD[$row][3]) {
                throw new DemoRefused('Получится больше плана: проведено ' . $done . ' из ' . self::LOAD[$row][3] . ' ч.');
            }
            $d['journal'][] = ['id' => $id + 1, 'key' => $key, 'row' => $row, 'hours' => $hours, 'room' => $p['room'], 'locked' => false, 'at' => $now];
        });
    }

    private function mayManage(array $e)
    {
        return $this->role === 'uvr' || $e['author'] === $this->me();
    }

    private function fits($aud)
    {
        return $aud === 'all' || ($aud === 'students') === ($this->role === 'student');
    }

    private function calendar()
    {
        $me = $this->me();
        $out = [];
        foreach ($this->state['ev'] as $id => $e) {
            $own = $e['author'] === $me;
            if (!$own && $this->role !== 'uvr' && ($e['status'] !== 'ok' || ($this->role === 'student' && $e['aud'] === 'staff'))) {
                continue;
            }
            $manage = $this->mayManage($e);
            $out[] = ['id' => (int)$id, 'title' => $e['title'], 'type' => $e['type'], 'aud' => $e['aud'], 'date' => $e['date'], 'start' => $e['start'], 'end' => $e['end'],
                'place' => $e['place'], 'text' => $e['text'], 'limit' => $e['limit'], 'org' => $e['org'], 'status' => $e['status'],
                'comment' => $manage ? $e['comment'] : '', 'count' => $e['base'] + count($e['going']), 'my' => isset($e['going'][$me]), 'own' => $own,
                'hours' => isset($e['hours']) ? $e['hours'] : 0, 'dobro' => isset($e['dobro']) ? $e['dobro'] : '', 'share' => isset($e['share'][$me]),
                'track' => !empty($e['track']), 'kinds' => self::kinds($e), 'partners' => isset($e['partners']) ? $e['partners'] : '', 'as' => self::roleAt($e, $me), 'sent' => isset($e['sent'][$me]) ? $e['sent'][$me] : null, 'ready' => $manage ? count(self::toSend($e)) : 0, 'given' => $manage && isset($e['sent']) ? count($e['sent']) : 0, 'manage' => $manage,
                'can' => $this->fits($e['aud']), 'past' => self::ts($e['date'], $e['end']) <= $this->now,
                'marked' => isset($e['att']['marks'][$me]) ? self::d($e['att']['marks'][$me]['at'], 'H:i') : null, 'when' => self::d($e['at'], 'd.m, H:i')];
        }
        usort($out, function ($a, $b) { return strcmp($a['date'] . $a['start'], $b['date'] . $b['start']) ?: $a['id'] - $b['id']; });
        return $out;
    }

    private static function roleAt(array $e, $who)
    {
        return isset($e['as'][$who]) ? $e['as'][$who] : 'member';
    }

    private static function kinds(array $e)
    {
        return array_merge(isset($e['kinds']) ? $e['kinds'] : ['member', 'viewer'], empty($e['hours']) ? [] : ['helper']);
    }

    private static function toSend(array $e)
    {
        if (empty($e['track']) || empty($e['att']['marks']) || empty($e['share'])) {
            return [];
        }
        return array_keys(array_diff_key(array_intersect_key($e['att']['marks'], $e['share']), isset($e['sent']) ? $e['sent'] : []));
    }

    private function eventShare(array $in)
    {
        $id = isset($in['id']) ? (int)$in['id'] : 0;
        $on = !empty($in['on']);
        $me = $this->me();
        $now = $this->now;
        $this->change(function (&$d) use ($id, $on, $me, $now) {
            if (!isset($d['ev'][$id]) || empty($d['ev'][$id]['track']) || (!isset($d['ev'][$id]['going'][$me]) && !isset($d['ev'][$id]['att']['marks'][$me]))) {
                throw new DemoRefused('Сначала запишитесь на мероприятие, которое учитывается на Добро.РФ.');
            }
            if (isset($d['ev'][$id]['sent'][$me])) {
                throw new DemoRefused('Участие уже передано.');
            }
            if ($on) {
                $d['ev'][$id]['share'][$me] = $now;
            } else {
                unset($d['ev'][$id]['share'][$me]);
            }
        });
    }

    private function eventHours(array $in)
    {
        $id = isset($in['id']) ? (int)$in['id'] : 0;
        $now = $this->now;
        if (!isset($this->state['ev'][$id]) || !$this->mayManage($this->state['ev'][$id])) {
            throw new DemoRefused('Участие передаёт организатор.');
        }
        return $this->change(function (&$d) use ($id, $now) {
            $e = &$d['ev'][$id];
            $who = self::toSend($e);
            if (!$who) {
                throw new DemoRefused('Передавать пока нечего: нужны отметка и согласие участника.');
            }
            foreach ($who as $w) {
                $role = self::roleAt($e, $w);
                $hours = $role === 'helper' && !empty($e['hours']) ? $e['hours'] : 0;
                $e['sent'][$w] = ['role' => $role, 'hours' => $hours];
                self::event($d, $w, 'Участие передано в Добро.РФ', '«' . $e['title'] . '»: ' . mb_strtolower(self::EV_ROLES[$role]) . ($hours ? ', ' . $hours . ' ч' : '') . '.', 'events', $now);
            }
            return count($who);
        });
    }

    private static function line($v, $min, $what)
    {
        $s = is_string($v) ? trim(preg_replace('/\s+/u', ' ', mb_substr($v, 0, 100))) : '';
        if (mb_strlen($s) < $min) {
            throw new DemoRefused($what);
        }
        return $s;
    }

    private function eventSave(array $in)
    {
        $get = function ($k) use ($in) { return isset($in[$k]) ? $in[$k] : null; };
        $e = ['title' => self::line($get('title'), 5, 'Напишите название: хотя бы пять знаков.')];
        $e['type'] = is_string($get('type')) && isset(self::EV_TYPES[$in['type']]) ? $in['type'] : null;
        $e['aud'] = is_string($get('aud')) && isset(self::EV_AUD[$in['aud']]) ? $in['aud'] : null;
        if (!$e['type'] || !$e['aud']) {
            throw new DemoRefused('Выберите тип и для кого мероприятие.');
        }
        $date = is_string($get('date')) ? $in['date'] : '';
        $time = '/^([01]\d|2[0-3]):[0-5]\d$/';
        if (!preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $date, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            throw new DemoRefused('Укажите дату.');
        }
        foreach (['start', 'end'] as $k) {
            if (!is_string($get($k)) || !preg_match($time, $in[$k])) {
                throw new DemoRefused('Укажите время начала и окончания.');
            }
            $e[$k] = $in[$k];
        }
        if ($e['end'] <= $e['start']) {
            throw new DemoRefused('Окончание должно быть позже начала.');
        }
        $start = self::ts($date, $e['start']);
        if ($start <= $this->now || $start > $this->now + 366 * 86400) {
            throw new DemoRefused('Начало должно быть в будущем, не дальше года.');
        }
        $e['date'] = $date;
        $e['place'] = self::line($get('place'), 2, 'Укажите место.');
        $e['limit'] = max(0, min(5000, (int)(is_scalar($get('limit')) ? $in['limit'] : 0)));
        $e['text'] = self::text($get('text'), 10, 'Опишите мероприятие в двух словах: что будет и что взять с собой.');
        $e['hours'] = max(0, min(24, (int)(is_scalar($get('hours')) ? $in['hours'] : 0)));
        $e['dobro'] = is_string($get('dobro')) ? trim($in['dobro']) : '';
        if ($e['dobro'] !== '' && (strlen($e['dobro']) > 300 || !preg_match('~^https://(www\.)?dobro\.ru/[^\s"\'<>]*$~D', $e['dobro']))) {
            throw new DemoRefused('Ссылка должна начинаться с https://dobro.ru/');
        }
        $kinds = is_array($get('kinds')) ? $in['kinds'] : [];
        $e['kinds'] = array_values(array_intersect(['viewer', 'member', 'speaker', 'expert'], array_filter($kinds, 'is_string')));
        if (!$e['kinds'] && !$e['hours']) {
            throw new DemoRefused('Отметьте, кого ждёте.');
        }
        $e['partners'] = is_string($get('partners')) && trim($in['partners']) !== '' ? self::line($in['partners'], 2, 'Укажите партнёров полностью.') : '';
        $e['track'] = !empty($in['track']) || $e['dobro'] !== '';
        $id = isset($in['id']) ? (int)$in['id'] : 0;
        $me = $this->me();
        $uvr = $this->role === 'uvr';
        $now = $this->now;
        $name = self::short(self::who($me));
        $org = $uvr ? 'Управление воспитательной работы' : $name . ($this->role === 'student' ? ', ' . self::GROUP : '');
        $r = $this->change(function (&$d) use ($e, $id, $me, $uvr, $now, $name, $org) {
            if ($id) {
                if (!isset($d['ev'][$id]) || (!$uvr && $d['ev'][$id]['author'] !== $me)) {
                    throw new DemoRefused('Менять мероприятие может только его автор.');
                }
                $old = $d['ev'][$id];
                if ($old['status'] === 'no' || self::ts($old['date'], $old['end']) <= $now) {
                    throw new DemoRefused('Это мероприятие уже не изменить. Создайте новое.');
                }
                $e['base'] = $old['base'];
                $e += $old;
            } else {
                $wait = array_filter($d['ev'], function ($x) use ($me) { return $x['author'] === $me && $x['status'] === 'new'; });
                if (!$uvr && count($wait) >= 5) {
                    throw new DemoRefused('Пять заявок уже ждут проверки. Дождитесь ответа по ним.');
                }
                if (count($d['ev']) >= 200) {
                    throw new DemoRefused('На стенде слишком много мероприятий. Начните новый.');
                }
                $id = max(array_keys($d['ev'])) + 1;
                $e += ['base' => 0, 'org' => $org, 'author' => $me, 'going' => [], 'att' => null];
            }
            $e['status'] = $uvr ? 'ok' : 'new';
            $e['comment'] = '';
            $e['at'] = $now;
            $d['ev'][$id] = $e;
            if (!$uvr) {
                self::event($d, 'uvr', 'Мероприятие на проверку', $name . ', «' . $e['title'] . '».', 'moderation', $now);
            }
            return $id;
        });
        return ['id' => $r] + ($uvr ? [] : ['notify' => ['uvr', 'Новая заявка на мероприятие. Подробности в приложении.', 'moderation']]);
    }

    private function eventDecide(array $in)
    {
        $this->only('uvr');
        $to = isset($in['to']) && is_string($in['to']) ? $in['to'] : '';
        if (!in_array($to, ['ok', 'back', 'no'], true)) {
            throw new DemoRefused('Нет такого решения.');
        }
        $comment = $to === 'ok' ? '' : self::text(isset($in['comment']) ? $in['comment'] : null, 5, 'Напишите автору, почему: без причины вернуть или отклонить нельзя.');
        $id = isset($in['id']) ? (int)$in['id'] : 0;
        $now = $this->now;
        $author = $this->change(function (&$d) use ($id, $to, $comment, $now) {
            if (!isset($d['ev'][$id])) {
                throw new DemoRefused('Мероприятие не нашлось.');
            }
            $e = &$d['ev'][$id];
            if ($e['status'] !== 'new') {
                throw new DemoRefused('По этой заявке уже есть решение.');
            }
            if ($to === 'ok' && self::ts($e['date'], $e['start']) <= $now) {
                throw new DemoRefused('Время начала уже прошло. Верните заявку автору.');
            }
            $e['status'] = $to;
            $e['comment'] = $comment;
            $title = ['ok' => 'Мероприятие опубликовано', 'back' => 'Мероприятие вернули', 'no' => 'Мероприятие отклонили'][$to];
            self::event($d, $e['author'], $title, '«' . $e['title'] . '».' . ($comment !== '' ? ' ' . $comment : ''), 'events', $now);
            if ($to === 'ok') {
                foreach (array_slice(array_keys($e['going']), 0, 50) as $who) {
                    if ($who !== $e['author']) {
                        self::event($d, $who, 'Мероприятие изменилось', '«' . $e['title'] . '»: проверьте время и место.', 'events', $now);
                    }
                }
            }
            return $e['author'];
        });
        return ['notify' => [$author, $to === 'ok' ? 'Ваше мероприятие опубликовано в календаре.' : 'По вашему мероприятию есть ответ УВР.', 'events']];
    }

    private function eventGo(array $in)
    {
        $id = isset($in['id']) ? (int)$in['id'] : 0;
        $on = !empty($in['on']);
        $as = isset($in['as']) && is_string($in['as']) && isset(self::EV_ROLES[$in['as']]) ? $in['as'] : '';
        $me = $this->me();
        $now = $this->now;
        $this->change(function (&$d) use ($id, $on, $as, $me, $now) {
            if (!isset($d['ev'][$id]) || $d['ev'][$id]['status'] !== 'ok' || !$this->fits($d['ev'][$id]['aud'])) {
                throw new DemoRefused('Записаться на это мероприятие нельзя.');
            }
            $e = &$d['ev'][$id];
            if (self::ts($e['date'], $e['end']) <= $now) {
                throw new DemoRefused('Мероприятие уже прошло.');
            }
            if (isset($e['sent'][$me])) {
                throw new DemoRefused('Участие уже передано, изменить запись нельзя.');
            }
            $kinds = self::kinds($e);
            $as = $as === '' ? $kinds[0] : $as;
            if ($on && !in_array($as, $kinds, true)) {
                throw new DemoRefused('В этой роли сюда не записывают.');
            }
            if (!$on) {
                unset($e['going'][$me], $e['as'][$me], $e['share'][$me]);
                return;
            }
            if (!isset($e['going'][$me])) {
                if ($e['limit'] && $e['base'] + count($e['going']) >= $e['limit']) {
                    throw new DemoRefused('Мест не осталось.');
                }
                $e['going'][$me] = $now;
            }
            $e['as'][$me] = $as;
        });
    }

    private function change(callable $fn)
    {
        $now = $this->now;
        $r = $this->store->update($this->ws, function (&$d) use ($fn, $now) {
            $d = self::upgrade($d, $now);
            return $fn($d);
        });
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
                $text = self::text(isset($in['text']) ? $in['text'] : null, 5, 'Напишите чуть подробнее: сотруднику нужно понять, о чём вы просите.');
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
                        self::event($d, 's' . $a['sid'], $ok ? 'Заявление согласовано' : 'Заявление вернули', $title . '.' . ($comment !== '' ? ' Комментарий: ' . $comment : ''), 'apps', $now);
                        return 's' . $a['sid'];
                    }
                    throw new DemoRefused('Заявление не нашлось.');
                });
                return ['notify' => [$to, $ok ? 'Ваше заявление согласовано.' : 'Заявление вернули с комментарием.', 'apps']];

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
                return ['att' => $this->attendance($do, $in)];

            case 'att_check':
                $this->only('student');
                return $this->checkIn(isset($in['code']) && is_string($in['code']) ? preg_replace('/\D/', '', $in['code']) : '');

            case 'journal_add':
                $this->only('staff');
                $this->journalAdd($in);
                return [];

            case 'journal_del':
                $this->only('staff');
                $id = isset($in['id']) ? (int)$in['id'] : 0;
                $this->change(function (&$d) use ($id) {
                    foreach ($d['journal'] as $i => $e) {
                        if ($e['id'] === $id) {
                            if ($e['locked']) {
                                throw new DemoRefused('Запись утверждена, изменить её может только кафедра.');
                            }
                            array_splice($d['journal'], $i, 1);
                            return;
                        }
                    }
                    throw new DemoRefused('Запись не нашлась.');
                });
                return [];

            case 'ev_save':
                return $this->eventSave($in);

            case 'ev_decide':
                return $this->eventDecide($in);

            case 'ev_share':
                $this->eventShare($in);
                return [];

            case 'ev_hours':
                return ['count' => $this->eventHours($in)];

            case 'ev_go':
                $this->eventGo($in);
                return [];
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
        $ev = preg_match('/^ev(\d{1,6})$/', $key, $m) ? (int)$m[1] : 0;
        if ($ev) {
            $e = isset($this->state['ev'][$ev]) ? $this->state['ev'][$ev] : null;
            if (!$e || $e['status'] !== 'ok' || !$this->mayManage($e)) {
                throw new DemoRefused('Отмечать гостей может только организатор.');
            }
            if ($e['date'] !== self::d($this->now)) {
                throw new DemoRefused('Отметить гостей можно только в день мероприятия.');
            }
            $subject = $e['title'];
        } else {
            $this->only('staff');
            $pairs = $this->pairs();
            if (!isset($pairs[$key]) || $pairs[$key]['date'] !== self::d($this->now)) {
                throw new DemoRefused('Отметить можно только сегодняшнюю пару.');
            }
            $subject = $pairs[$key]['subject'];
        }
        $now = $this->now;
        $this->change(function (&$d) use ($do, $key, $ev, $in, $subject, $now) {
            if ($ev) {
                $a = &$d['ev'][$ev]['att'];
            } else {
                $a = &$d['att'][$key];
            }
            if (!$a) {
                $a = ['secret' => bin2hex(random_bytes(16)), 'open' => false, 'subject' => $subject, 'marks' => []];
            }
            if ($do === 'att_open') {
                if (!$ev) {
                    foreach ($d['att'] as $k => $other) {
                        $d['att'][$k]['open'] = false;
                    }
                }
                $a['open'] = true;
            } elseif ($do === 'att_close') {
                $a['open'] = false;
            } elseif ($do === 'att_toggle') {
                $sid = isset($in['sid']) && is_scalar($in['sid']) ? (string)$in['sid'] : '';
                if (isset($a['marks'][$sid])) {
                    unset($a['marks'][$sid]);
                } elseif ($ev ? isset($d['ev'][$ev]['going'][$sid]) : isset(self::STUDENTS[$sid])) {
                    $a['marks'][$sid] = ['at' => $now, 'by' => 'hand'];
                }
            }
        });
        $a = $ev ? $this->state['ev'][$ev]['att'] : $this->state['att'][$key];
        $list = [];
        foreach (array_unique(array_merge(array_keys($ev ? $this->state['ev'][$ev]['going'] : self::STUDENTS), array_keys($a['marks']))) as $sid) {
            $m = isset($a['marks'][$sid]) ? $a['marks'][$sid] : null;
            $list[] = ['sid' => $sid, 'fio' => $ev ? self::who($sid) . ', ' . mb_strtolower(self::EV_ROLES[self::roleAt($this->state['ev'][$ev], $sid)]) : self::studentName($sid), 'at' => $m ? self::d($m['at'], 'H:i') : null, 'by' => $m ? $m['by'] : null];
        }
        return ['key' => $key, 'event' => (bool)$ev, 'open' => $a['open'], 'subject' => $a['subject'], 'group' => $ev ? $this->state['ev'][$ev]['place'] : self::GROUP,
            'list' => $list, 'count' => count($a['marks']), 'ws' => $this->ws,
            'code' => $a['open'] ? self::code($a['secret'], intdiv($now, self::QR_STEP)) : null, 'left' => self::QR_STEP - $now % self::QR_STEP];
    }

    private function checkIn($code)
    {
        $sid = $this->sid;
        $me = $this->me();
        $now = $this->now;
        $today = self::d($now);
        $r = $this->change(function (&$d) use ($code, $sid, $me, $now, $today) {
            $bad = array_values(array_filter(isset($d['bad'][$me]) ? $d['bad'][$me] : [], function ($t) use ($now) { return $t > $now - 60; }));
            if (count($bad) >= 5) {
                return ['error' => 'Слишком много неверных кодов. Подождите минуту.'];
            }
            $step = intdiv($now, self::QR_STEP);
            $fits = function ($a) use ($code, $step) {
                for ($i = 0; $i <= self::QR_GRACE; $i++) {
                    if (hash_equals(self::code($a['secret'], $step - $i), $code)) {
                        return true;
                    }
                }
                return false;
            };
            $any = false;
            foreach ($d['att'] as $key => $a) {
                if (!$a['open'] || substr($key, 0, 10) !== $today) {
                    continue;
                }
                $any = true;
                if ($fits($a)) {
                    $d['att'][$key]['marks'] += [$sid => ['at' => $now, 'by' => 'qr']];
                    return ['subject' => $a['subject'], 'at' => self::d($d['att'][$key]['marks'][$sid]['at'], 'H:i'), 'event' => false];
                }
            }
            foreach ($d['ev'] as $id => $e) {
                if (empty($e['att']['open']) || $e['status'] !== 'ok' || $e['date'] !== $today) {
                    continue;
                }
                $any = true;
                if ($fits($e['att'])) {
                    $d['ev'][$id]['att']['marks'] += [$me => ['at' => $now, 'by' => 'qr']];
                    return ['subject' => $e['title'], 'at' => self::d($d['ev'][$id]['att']['marks'][$me]['at'], 'H:i'), 'event' => true];
                }
            }
            if (!$any) {
                return ['error' => 'Сейчас никто не отмечает: ни на паре, ни на мероприятии.'];
            }
            $bad[] = $now;
            $d['bad'][$me] = $bad;
            return ['error' => 'Код уже сменился. Отсканируйте тот, что на экране сейчас.'];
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
