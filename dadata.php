<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');

$API_KEY = '1a5ae4130c80c93f82bf066fdd39d0d67e25f34a';
$SECRET  = '0d5a33c227a3c17a85d5b95b03d2c31708e235a4';

$surname    = trim($_POST['surname'] ?? '');
$name       = trim($_POST['name'] ?? '');
$patronymic = trim($_POST['patronymic'] ?? '');

if ($surname === '' || $name === '') {
    echo "Ошибка: фамилия и имя обязательны.<br>";
    echo '<a href="form.html">Назад</a>';
    exit;
}

// Собираем строку ФИО как ввёл пользователь
$query = trim($surname . ' ' . $name . ' ' . $patronymic);

// DaData endpoint для "очистки" ФИО
$url = 'https://cleaner.dadata.ru/api/v1/clean/name';

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: Token ' . $API_KEY,
        'X-Secret: ' . $SECRET,
    ],
    CURLOPT_POSTFIELDS => json_encode([$query], JSON_UNESCAPED_UNICODE),
]);

$response = curl_exec($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

if ($response === false) {
    echo "Ошибка cURL: " . htmlspecialchars(curl_error($ch));
    curl_close($ch);
    exit;
}

curl_close($ch);

$data = json_decode($response, true);

if ($httpCode !== 200 || !is_array($data) || !isset($data[0])) {
    echo "Ошибка запроса к DaData. HTTP: $httpCode<br>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
    exit;
}

$result = $data[0];

// Тут DaData обычно возвращает: surname, name, patronymic (уже “красиво”)
$stdSurname    = $result['surname'] ?? '';
$stdName       = $result['name'] ?? '';
$stdPatronymic = $result['patronymic'] ?? '';

$fullName = trim($stdSurname . ' ' . $stdName . ' ' . $stdPatronymic);

// Инициалы
$initialName = $stdName !== '' ? mb_strtoupper(mb_substr($stdName, 0, 1, 'UTF-8')) : '';
$initialPatr = $stdPatronymic !== '' ? mb_strtoupper(mb_substr($stdPatronymic, 0, 1, 'UTF-8')) : '';

$surnameAndInitials = trim($stdSurname . ' ' . $initialName . '.' . $initialPatr . '.');

// Аббревиатура ФИО (первые буквы)
$fio = mb_strtoupper(
    (mb_substr($stdSurname, 0, 1, 'UTF-8') ?? '') .
    ($initialName ?? '') .
    ($initialPatr ?? ''),
    'UTF-8'
);

echo "<h2>Результат</h2>";
echo "Полное имя: <b>" . htmlspecialchars($fullName) . "</b><br>";
echo "Фамилия и инициалы: <b>" . htmlspecialchars($surnameAndInitials) . "</b><br>";
echo "Аббревиатура: <b>" . htmlspecialchars($fio) . "</b><br>";
echo "<br><a href='form.html'>Назад</a>";
