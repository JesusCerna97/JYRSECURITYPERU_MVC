<?php
/*
 * MODELO: contacto
 * Guarda el mensaje del formulario en la tabla "mail".
 * (Es la misma consulta que antes estaba dentro de contacto.php)
 */

function guardarMensaje($connection, $email, $subject, $message)
{
    $query = "INSERT INTO mail (email, subject, message) VALUES (?, ?, ?)";
    $result = mysqli_prepare($connection, $query);
    $result->bind_param('sss', $email, $subject, $message);
    $result->execute();
}
