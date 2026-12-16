<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Identificador público (ULID) para las URL.
 *
 * Reemplaza el número consecutivo (/clientes/5) por un código largo y no adivinable
 * (/clientes/01jf3k8m4x9q2v7b5n6d8c1h0a). El número interno (id_cliente, id_cotizacion...)
 * sigue siendo la llave primaria y las relaciones no cambian.
 *
 * Se usa en un modelo con:  use TieneUlid;   (la tabla necesita la columna `ulid`)
 *
 * @method static void creating(\Closure|string $callback)  Solo para el editor: el método real viene de Eloquent.
 */
trait TieneUlid
{
    /** Laravel ejecuta automáticamente los métodos boot<NombreDelTrait> al iniciar el modelo. */
    public static function bootTieneUlid(): void
    {
        static::creating(function ($modelo) {
            if (empty($modelo->ulid)) {
                $modelo->ulid = strtolower((string) Str::ulid());
            }
        });
    }

    /** Le dice a Laravel qué columna usar para buscar el modelo cuando viene en la URL. */
    public function getRouteKeyName(): string
    {
        return 'ulid';
    }
}
