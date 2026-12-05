<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>login</title>
    <link rel="stylesheet" href="style.css">
    <link rel="shortcut icon" href="logo.png" type="image/x-icon">
</head>
<body>

    <form action="login_proceso.php" method="POST">
 <fieldset class="ingresar">
        <img class="logo" src="logo.png" alt="logo">
&nbsp;
    <h1 class="log">Control de Ventas e Inventario <br> GYA Regalos</h1>
    <p class="log2">Ingrese sus credenciales para acceder al sistema</p>
&nbsp;
<label class="nom" for="Usuario">Usuario</label>
<input class="datos" type="text" name="usuario" required placeholder="Ingrese su usuario">
<label class="nom" for="Contraseña">Contraseña</label>
<input class="datos" type="password" name="password" required placeholder="Ingrese su contraseña">

<p class="nom">Roles Disponibles</p>

<div class="roles-contenedor">
    <!-- Tarjeta Admin -->
    <div class="rol-card">
        <div ><img class="icono" src="verificado.png" alt="Admin"></div> 
        <h5>Dueño/Admin</h5>
        <p class="rol">Acceso total</p>
    </div>

    <!-- Tarjeta Vendedor -->
    <div class="rol-card">
        <div ><img class="icono" src="usuario.png" alt="Vendedor"></div>
        <h5>Vendedor</h5>
        <p class="rol">Solo ventas</p>
    </div>
</div>
<button class="loginboton" type="submit">Ingresar al Sistema</button>
 </fieldset>
    </form>
</body>
</html>