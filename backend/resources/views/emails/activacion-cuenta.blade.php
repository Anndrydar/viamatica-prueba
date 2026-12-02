<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Activa tu cuenta</title>
</head>
<body>
    <h2>Hola, {{ $nombre }}</h2>

    <p>Un administrador creó tu cuenta. Tu usuario es <strong>{{ $username }}</strong>.</p>

    <p>Para empezar, crea tu contraseña con el siguiente enlace:</p>

    <p>
        <a href="{{ $url }}">Activar mi cuenta</a>
    </p>

    <p>Este enlace vence en {{ $horas }} horas y solamente puede utilizarse una vez.
       Si vence, pide al administrador que te lo reenvíe o usa "¿Olvidaste tu contraseña?".</p>

    <p>Nadie más conoce tu contraseña: ni siquiera el administrador.</p>
</body>
</html>
