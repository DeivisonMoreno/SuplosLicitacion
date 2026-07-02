<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfertaDocumento extends Model
{
    protected $table = 'ofertas_documentos';
    protected $primaryKey = 'id';
    public $timestamps = false;

    const CREATED_AT = 'creado_en';

    protected $fillable = [
        'licitacion_id',
        'titulo',
        'descripcion',
        'archivo',
    ];

    protected $casts = [
        'creado_en' => 'datetime',
    ];

    public function oferta(): BelongsTo
    {
        return $this->belongsTo(Oferta::class, 'licitacion_id');
    }
}
