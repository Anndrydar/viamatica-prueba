<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recuperación de contraseña</title>
</head>
<body>
    <h2>Hola, {{ $nombre }}</h2>

    <p>Hemos recibido una solicitud para restablecer la contraseña de tu cuenta.</p>

    <p>Para continuar, utiliza el siguiente enlace:</p>

    <p>
        <a href="{{ $url }}">Restablecer mi contraseña</a>
    </p>

    <p>Este enlace vence en 15 minutos y solamente puede utilizarse una vez.</p>

    <p>Si no solicitaste este cambio, puedes ignorar este correo.</p>
</body>
</html>