<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no" />
    <title>Kiosk — Autoatendimento</title>
    @vite(['resources/css/app.css', 'resources/js/kiosk/main.js'])
    <style>
        * { -webkit-tap-highlight-color: transparent; }
        body { overflow: hidden; touch-action: manipulation; }
    </style>
</head>
<body class="bg-gray-900">
    <div id="kiosk-app"></div>
</body>
</html>
