<?php
declare(strict_types=1);

/**
 * Практическое задание «Визитная карточка» — изображение 600×300
 * МДК 11.02 · Тема 9.1.1 «Работа с графикой» · библиотека GD
 *
 * Запуск:
 *   CLI: php card.php            → сохранит card.png и card.jpg, выведет размеры
 *   Web: php -S localhost:8000   → http://localhost:8000/card.php (PNG в браузер)
 */

// ======================= НАСТРОЙКИ (меняйте здесь) =======================
const CARD_W = 600;
const CARD_H = 300;

$config = [
    'name'     => 'Исмоилов Иван',                                        // ФИО крупным шрифтом
    'group'    => 'Группа ИСП-34',                                        // группа
    'spec'     => 'Специальность 09.02.07',                                // специальность (строка 1)
    'spec2'    => 'Информационные системы',                                // название специальности (строка 2)
    'phone'    => 'Тел.: +7 (999) 123-45-67 · Москва',                    // телефон + город
    'email'    => 'E-mail: ismoilov.ivan@example.com',                    // почта
    'initials' => 'ИИ',                                                   // монограмма в акцентном эллипсе
    'fontRegular' => __DIR__ . '/fonts/PT_Sans-Web-Regular.ttf',          // TrueType с кириллицей
    'fontBold'    => __DIR__ . '/fonts/PT_Sans-Web-Bold.ttf',
];

foreach ([$config['fontRegular'], $config['fontBold']] as $fontFile) {
    if (!is_file($fontFile)) {
        http_response_code(500);
        exit('Не найден TrueType-шрифт: ' . $fontFile);
    }
}

// ============================== ФУНКЦИИ ==============================

/**
 * Создание холста 600×300.
 * Критерий «Холст и фон»: imagecreatetruecolor + imagefill.
 */
function createCanvas(): GdImage
{
    $img = imagecreatetruecolor(CARD_W, CARD_H);

    imagealphablending($img, true); // обычное смешивание (полупрозрачность поверх фона)
    imagesavealpha($img, true);     // сохранять альфа-канал при выводе в PNG

    $white = imagecolorallocate($img, 255, 255, 255);
    imagefill($img, 0, 0, $white);  // сплошная заливка фона

    return $img;
}

/**
 * Пункт 1: светлый фон-градиент (вертикальный).
 * Цикл по строкам + imagecolorallocate + imagefilledrectangle.
 */
function paintGradient(GdImage $img, array $from, array $to): void
{
    for ($y = 0; $y < CARD_H; $y++) {
        $t = $y / (CARD_H - 1);
        $r = (int) round($from[0] + ($to[0] - $from[0]) * $t);
        $g = (int) round($from[1] + ($to[1] - $from[1]) * $t);
        $b = (int) round($from[2] + ($to[2] - $from[2]) * $t);
        imagefilledrectangle($img, 0, $y, CARD_W - 1, $y, imagecolorallocate($img, $r, $g, $b));
    }
}

/**
 * Пункт 2: двойная рамка — основная (отступ 18 px) и тонкая внутренняя.
 */
function drawFrames(GdImage $img): void
{
    $navy  = imagecolorallocate($img, 30, 58, 138);
    $amber = imagecolorallocate($img, 245, 158, 11);

    imagesetthickness($img, 3);                                           // толщина линии 3 px
    imagerectangle($img, 18, 18, CARD_W - 19, CARD_H - 19, $navy);        // основная рамка
    imagesetthickness($img, 1);                                           // обратно к 1 px
    imagerectangle($img, 26, 26, CARD_W - 27, CARD_H - 27, $amber);       // тонкая внутренняя
}

/**
 * Пункт 2: скруглённый элемент — эмуляция скруглённого прямоугольника
 * из двух прямоугольников и четырёх залитых эллипсов (углы).
 */
function drawRoundedRectangle(GdImage $img, int $x1, int $y1, int $x2, int $y2, int $r, int $color): void
{
    if ($x2 - $r > $x1 + $r) {
        imagefilledrectangle($img, $x1 + $r, $y1, $x2 - $r, $y2, $color); // центральный блок
    }
    if ($y2 - $r > $y1 + $r) {
        imagefilledrectangle($img, $x1, $y1 + $r, $x2, $y2 - $r, $color); // средняя вертикаль
    }
    imagefilledellipse($img, $x1 + $r, $y1 + $r, 2 * $r, 2 * $r, $color); // углы
    imagefilledellipse($img, $x2 - $r, $y1 + $r, 2 * $r, 2 * $r, $color);
    imagefilledellipse($img, $x1 + $r, $y2 - $r, 2 * $r, 2 * $r, $color);
    imagefilledellipse($img, $x2 - $r, $y2 - $r, 2 * $r, 2 * $r, $color);
}

/**
 * Пункт 4: текст с тенью — сначала смещённый тёмный, потом основной цвет.
 */
function drawTextWithShadow(
    GdImage $img,
    int $x,
    int $y,
    string $text,
    int $size,
    string $font,
    int $color,
    int $shadowColor,
    int $offset = 2
): void {
    imagettftext($img, $size, 0, $x + $offset, $y + $offset, $shadowColor, $font, $text);
    imagettftext($img, $size, 0, $x, $y, $color, $font, $text);
}

/**
 * Текст, выровненный по центру заданной точки
 * (используется для монограммы в эллипсе и текста в «таблетке»).
 */
function drawTextCentered(
    GdImage $img,
    int $centerX,
    int $centerY,
    string $text,
    int $size,
    string $font,
    int $color,
    int $shadowColor
): void {
    $bbox   = imagettfbbox($size, 0, $font, $text);
    $left   = min($bbox[0], $bbox[6]);
    $right  = max($bbox[2], $bbox[4]);
    $top    = min($bbox[1], $bbox[3], $bbox[5], $bbox[7]);
    $bottom = max($bbox[1], $bbox[3], $bbox[5], $bbox[7]);

    $x = (int) round($centerX - ($left + $right) / 2);
    $y = (int) round($centerY - ($top + $bottom) / 2);

    drawTextWithShadow($img, $x, $y, $text, $size, $font, $color, $shadowColor);
}

/**
 * Пункт 3: акцентный элемент — залитый эллипс с полупрозрачностью,
 * лёгкая тень (смещённый полупрозрачный эллипс), контур и монограмма.
 */
function drawAccent(GdImage $img, int $cx, int $cy, string $initials, int $size, string $font): void
{
    $shadowColor    = imagecolorallocatealpha($img, 15, 23, 42, 85);   // тень: тёмный, ~33% непрозр.
    $fillColor      = imagecolorallocatealpha($img, 245, 158, 11, 40); // акцент: янтарный, ~69% непрозр.
    $navy           = imagecolorallocate($img, 30, 58, 138);
    $textShadow     = imagecolorallocatealpha($img, 15, 23, 42, 70);

    imagefilledellipse($img, $cx + 7, $cy + 7, 144, 144, $shadowColor); // тень со смещением
    imagefilledellipse($img, $cx, $cy, 144, 144, $fillColor);           // залитый эллипс (акцент)
    imagesetthickness($img, 2);
    imageellipse($img, $cx, $cy, 144, 144, $navy);                      // тонкий контур
    imagesetthickness($img, 1);

    drawTextCentered($img, $cx, $cy, $initials, $size, $font, $navy, $textShadow);
}

/**
 * Пункт 5: геометрический узор — сетка полупрозрачных точек
 * в правом нижнем углу (внутри рамки).
 */
function drawPattern(GdImage $img, int $color): void
{
    for ($x = 420; $x <= 560; $x += 16) {
        for ($y = 234; $y <= 266; $y += 16) {
            imagefilledellipse($img, $x, $y, 6, 6, $color);
        }
    }
}

function formatSize(int $bytes): string
{
    return number_format($bytes / 1024, 1, '.', '') . ' КБ';
}

// =============================== СБОРКА ===============================

$img = createCanvas();

// Пункт 1: градиентный фон
paintGradient($img, [248, 250, 252], [219, 234, 254]);

// Пункт 2: рамки
drawFrames($img);

// Основные цвета (итого на карточке: navy, amber, slate, белый,
// 2 оттенка градиента + 4 полупрозрачных элемента — более 5 цветов)
$navy        = imagecolorallocate($img, 30, 58, 138);
$amber       = imagecolorallocate($img, 245, 158, 11);
$slate       = imagecolorallocate($img, 51, 65, 85);
$textShadow  = imagecolorallocatealpha($img, 15, 23, 42, 70);
$pillFill    = imagecolorallocatealpha($img, 255, 255, 255, 70);   // полупрозрачная «таблетка»
$patternDot  = imagecolorallocatealpha($img, 30, 58, 138, 85);     // полупрозрачные точки узора

// Пункт 4: ФИО крупным TrueType-шрифтом с тенью
drawTextWithShadow($img, 48, 84, $config['name'], 34, $config['fontBold'], $navy, $textShadow);

// Пункт 2: декоративные линии под заголовком + фигура-ромб (многоугольник)
imagesetthickness($img, 4);
imageline($img, 48, 100, 190, 100, $amber);
imagesetthickness($img, 2);
imageline($img, 198, 100, 358, 100, $navy);
imagesetthickness($img, 1);
imagepolygon($img, [366, 94, 372, 100, 366, 106, 360, 100], $amber);

// Пункт 2: скруглённый элемент — «таблетка» с группой (текст выровнен по центру)
drawRoundedRectangle($img, 48, 116, 214, 148, 16, $pillFill);
drawTextCentered($img, 131, 132, $config['group'], 16, $config['fontBold'], $navy, $textShadow);

// Пункт 4: специальность (две строки, чтобы не залезать под эллипс)
imagettftext($img, 14, 0, 48, 168, $slate, $config['fontRegular'], $config['spec']);
imagettftext($img, 14, 0, 48, 188, $slate, $config['fontRegular'], $config['spec2']);

// Пункт 4: контактный блок (общая левая ось x = 48)
imagettftext($img, 14, 0, 48, 216, $slate, $config['fontRegular'], $config['phone']);
imagettftext($img, 14, 0, 48, 238, $slate, $config['fontRegular'], $config['email']);

// Пункт 5: геометрический узор в углу
drawPattern($img, $patternDot);

// Пункт 3: акцентный элемент с тенью и полупрозрачностью
drawAccent($img, 470, 150, $config['initials'], 46, $config['fontBold']);

// ======================= ПУНКТ 6: ВЫВОД И СОХРАНЕНИЕ =======================

$pngPath  = __DIR__ . '/card.png';
$jpegPath = __DIR__ . '/card.jpg';

imagepng($img, $pngPath);       // обязательное сохранение card.png
imagejpeg($img, $jpegPath, 90); // домашнее задание: результат и в PNG, и в JPEG

$isCli = PHP_SAPI === 'cli';

if (!$isCli) {
    header('Content-Type: image/png'); // заголовок — до любого вывода!
    imagepng($img);                    // отдача PNG в браузер
}

imagedestroy($img); // освобождение ресурса (критерий)

if ($isCli) {
    echo 'Создано: card.png (' . formatSize((int) filesize($pngPath)) . '), '
       . 'card.jpg (' . formatSize((int) filesize($jpegPath)) . ", качество 90)\n";
}
