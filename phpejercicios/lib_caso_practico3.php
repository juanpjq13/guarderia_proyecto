<?php

    /**
     * Función genérica para ejecutar consultas INSERT, UPDATE, o DELETE.
     * Esta función se llamará como 'actualizar' en otros scripts.
     * @return bool|false True si la consulta se ejecutó con éxito, False en caso de error de conexión.
     */
    function ejecutar($query, $server, $base, $usr, $pass) {
        //Conectar a la BD y comprobar
        $cnx = mysqli_connect($server, $usr, $pass, $base);
        if (mysqli_connect_errno()) {
            return false;
        }
    
        $res = mysqli_query($cnx, $query);
        mysqli_close($cnx);

        // Devuelve el resultado de la consulta (true/false)
        return $res;
    }

    /**
     * Alias para ejecutar(), utilizado para actualizar registros.
     * Esto resuelve el Fatal Error que tenías.
     */
    function actualizar($query, $server, $base, $usr, $pass) {
        // Llama a la función 'ejecutar' ya existente, que hace el trabajo
        return ejecutar($query, $server, $base, $usr, $pass);
    }
    
    // NOTA: Esta función 'insertar' está bien, pero no devuelve un booleano (devuelve el ID).
    function insertar($query, $server, $base, $usr, $pass) {
        //Conectar a la BD y comprobar
        $cnx = mysqli_connect($server, $usr, $pass, $base);
        if (mysqli_connect_errno()) {
            return false;
        }
    
        $res = mysqli_query($cnx, $query);
        $id = mysqli_insert_id($cnx);
        
        mysqli_close($cnx);

        return $id;
    }

    function seleccionar($query, $server, $base, $usr, $pass) {
    $resultados = [];
    
    //Conectar a la BD y comprobar
    $cnx = mysqli_connect($server, $usr, $pass, $base);
    if (mysqli_connect_errno()) {
        return false;
    }
    
    //Recupera registros de la base de datos
    $res = mysqli_query($cnx, $query);
    
    // CORRECCIÓN CLAVE: Usamos mysqli_fetch_assoc para obtener un array asociativo 
    // (claves con los nombres de las columnas: 'usuario', 'correo', 'telefono')
    if ($res !== false) {
        while ($registro = mysqli_fetch_assoc($res) ) {
            $resultados[] = $registro;
        }
        mysqli_free_result($res);
    }
    
    mysqli_close($cnx);
    
    return $resultados;
    }

?>