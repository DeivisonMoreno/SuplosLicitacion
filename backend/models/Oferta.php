<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Oferta extends Model
{
    protected $table = 'ofertas';
    protected $primaryKey = 'id';
    public $timestamps = true;

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'consecutivo',
        'objeto',
        'descripcion',
        'fecha_inicio',
        'fecha_cierre',
        'hora_inicio',
        'hora_cierre',
        'presupuesto',
        'moneda',
        'estado',
        'actividad_id',
    ];

    protected $casts = [
        'presupuesto' => 'float',
        'fecha_inicio' => 'date:Y-m-d',
        'fecha_cierre' => 'date:Y-m-d',
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    public function actividad(): BelongsTo
    {
        return $this->belongsTo(Actividad::class, 'actividad_id');
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(OfertaDocumento::class, 'licitacion_id');
    }

    protected static function booted(): void
    {
        static::creating(function (Oferta $oferta) {
            if (empty($oferta->consecutivo)) {
                $oferta->consecutivo = self::generarConsecutivo();
            }
        });
    }

    public static function generarConsecutivo(): string
    {
        $year = date('y');
        $last = self::where('consecutivo', 'like', "PO-%{$year}")
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = 1;
        if ($last && preg_match('/PO-(\d+)-\d{2}/', $last->consecutivo, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        }

        return sprintf('PO-%04d-%s', $nextNumber, $year);
    }
}
