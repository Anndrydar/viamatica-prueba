<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Los indicadores se calculan en el servidor con la funcion almacenada
     * fn_indicadores_dashboard (ver migracion). Se envia la hora de la
     * aplicacion como parametro para no depender de la zona horaria de la BD.
     */
    public function indicadores(): array
    {
        $fila = DB::selectOne(
            'SELECT fn_indicadores_dashboard(?::timestamp) AS indicadores',
            [now()->toDateTimeString()]
        );

        return json_decode($fila->indicadores, true);
    }
}
